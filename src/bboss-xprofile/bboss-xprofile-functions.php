<?php
/**
 * BuddyPress XProfile Filters.
 *
 * Business functions are where all the magic happens in BuddyPress. They will
 * handle the actual saving or manipulation of information. Usually they will
 * hand off to a database class for data access, then return
 * true or false on success or failure.
 *
 * @package BuddyBoss\XProfile
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases-pre — pluggable functions (decision 0013): a site that defined the
// pre-rename name first keeps its override, and Platform's guarded declaration below stands down.
if ( function_exists( 'bb_xprofile_safe_unserialize' ) && ! function_exists( 'bboss_xprofile_safe_unserialize' ) ) {
	// Pluggable: bb_xprofile_safe_unserialize() was defined first (bp-custom.php, a plugin); bboss_xprofile_safe_unserialize() delegates to it.
	function bboss_xprofile_safe_unserialize( $value ) {
		return bb_xprofile_safe_unserialize( $value );
	}
}
// @bbwt-com-end compat-layer

/*** Field Group Management **************************************************/

/**
 * Fetch a set of field groups, populated with fields and field data.
 *
 * Procedural wrapper for BBoss_XProfile_Group::get() method.
 *
 * @since BuddyPress 2.1.0
 *
 * @param array $args See {@link BBoss_XProfile_Group::get()} for description of arguments.
 * @return array $groups
 */
function bboss_xprofile_get_groups( $args = array() ) {

	/**
	 * For repeaters, automatically set the parameter value
	 * to determine if we should display only the template fields
	 * or only the clone fields
	 */

	if ( ! isset( $args['repeater_show_main_fields_only'] ) ) {
		$repeater_show_main_fields_only = true;

		// If on a user profile
		if ( 'profile' == bboss_current_component() ) {
			$repeater_show_main_fields_only = false;
		}

		$args['repeater_show_main_fields_only'] = apply_filters( 'bp_xprofile_get_groups_repeater_show_main_fields_only', $repeater_show_main_fields_only );
	}

	$groups = BBoss_XProfile_Group::get( $args );

	/**
	 * Filters a set of field groups, populated with fields and field data.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param array $groups Array of field groups and field data.
	 * @param array $args   Array of arguments used to query for groups.
	 */
	return apply_filters( 'bp_xprofile_get_groups', $groups, $args );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_groups' ) && ! function_exists( 'bp_xprofile_get_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_groups()}.
	 *
	 * @deprecated Use bboss_xprofile_get_groups() instead.
	 */
	function bp_xprofile_get_groups( $args = array() ) {
		return bboss_xprofile_get_groups( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Insert a new profile field group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param array|string $args {
 *    Array of arguments for field group insertion.
 *
 *    @type int|bool    $field_group_id ID of the field group to insert into.
 *    @type string|bool $name           Name of the group.
 *    @type string      $description    Field group description.
 *    @type bool        $can_delete     Whether or not the field group can be deleted.
 * }
 * @return boolean
 */
function bboss_xprofile_insert_field_group( $args = '' ) {

	// Parse the arguments.
	$r = bboss_parse_args(
		$args,
		array(
			'field_group_id' => false,
			'name'           => false,
			'description'    => '',
			'can_delete'     => true,
		),
		'xprofile_insert_field_group'
	);

	// Bail if no group name.
	if ( empty( $r['name'] ) ) {
		return false;
	}

	// Create new field group object, maybe using an existing ID.
	$field_group              = new BBoss_XProfile_Group( $r['field_group_id'] );
	$field_group->name        = $r['name'];
	$field_group->description = $r['description'];
	$field_group->can_delete  = $r['can_delete'];

	return $field_group->save();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_insert_field_group' ) && ! function_exists( 'xprofile_insert_field_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_insert_field_group()}.
	 *
	 * @deprecated Use bboss_xprofile_insert_field_group() instead.
	 */
	function xprofile_insert_field_group( $args = '' ) {
		return bboss_xprofile_insert_field_group( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a specific profile field group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $field_group_id Field group ID to fetch.
 * @return false|BBoss_XProfile_Group
 */
function bboss_xprofile_get_field_group( $field_group_id = 0 ) {

	// Try to get a specific field group by ID.
	$field_group = new BBoss_XProfile_Group( $field_group_id );

	// Bail if group was not found.
	if ( empty( $field_group->id ) ) {
		return false;
	}

	// Return field group.
	return $field_group;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_field_group' ) && ! function_exists( 'xprofile_get_field_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_field_group()}.
	 *
	 * @deprecated Use bboss_xprofile_get_field_group() instead.
	 */
	function xprofile_get_field_group( $field_group_id = 0 ) {
		return bboss_xprofile_get_field_group( $field_group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete a specific profile field group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $field_group_id Field group ID to delete.
 * @return boolean
 */
function bboss_xprofile_delete_field_group( $field_group_id = 0 ) {

	// Try to get a specific field group by ID.
	$field_group = bboss_xprofile_get_field_group( $field_group_id );

	// Bail if group was not found.
	if ( false === $field_group ) {
		return false;
	}

	// Return the results of trying to delete the field group.
	return $field_group->delete();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_delete_field_group' ) && ! function_exists( 'xprofile_delete_field_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_delete_field_group()}.
	 *
	 * @deprecated Use bboss_xprofile_delete_field_group() instead.
	 */
	function xprofile_delete_field_group( $field_group_id = 0 ) {
		return bboss_xprofile_delete_field_group( $field_group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update the position of a specific profile field group.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $field_group_id Field group ID to update.
 * @param int $position       Field group position to update to.
 * @return boolean
 */
function bboss_xprofile_update_field_group_position( $field_group_id = 0, $position = 0 ) {
	return BBoss_XProfile_Group::update_position( $field_group_id, $position );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_field_group_position' ) && ! function_exists( 'xprofile_update_field_group_position' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_field_group_position()}.
	 *
	 * @deprecated Use bboss_xprofile_update_field_group_position() instead.
	 */
	function xprofile_update_field_group_position( $field_group_id = 0, $position = 0 ) {
		return bboss_xprofile_update_field_group_position( $field_group_id, $position );
	}
}
// @bbwt-com-end compat-layer


/*** Field Management *********************************************************/

/**
 * Get details of all xprofile field types.
 *
 * @since BuddyPress 2.0.0
 *
 * @return array Key/value pairs (field type => class name).
 */
function bboss_xprofile_get_field_types() {
	$fields = array(
		'biography'      => 'BBoss_XProfile_Field_Type_Biography',
		'checkbox'       => 'BBoss_XProfile_Field_Type_Checkbox',
		'datebox'        => 'BBoss_XProfile_Field_Type_Datebox',
		'multiselectbox' => 'BBoss_XProfile_Field_Type_Multiselectbox',
		'number'         => 'BBoss_XProfile_Field_Type_Number',
		'url'            => 'BBoss_XProfile_Field_Type_URL',
		'radio'          => 'BBoss_XProfile_Field_Type_Radiobutton',
		'selectbox'      => 'BBoss_XProfile_Field_Type_Selectbox',
		'textarea'       => 'BBoss_XProfile_Field_Type_Textarea',
		'textbox'        => 'BBoss_XProfile_Field_Type_Textbox',
		'telephone'      => 'BBoss_XProfile_Field_Type_Telephone',
		'gender'         => 'BBoss_XProfile_Field_Type_Gender',
		'socialnetworks' => 'BBoss_XProfile_Field_Type_Social_Networks',
	);

	if ( function_exists( 'bboss_member_type_enable_disable' ) && true === bboss_member_type_enable_disable() ) {
		$fields['membertypes'] = 'BBoss_XProfile_Field_Type_Member_Types';
	}

	/**
	 * Filters the list of all xprofile field types.
	 *
	 * If you've added a custom field type in a plugin, register it with this filter.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param array $fields Array of field type/class name pairings.
	 */
	return apply_filters( 'bp_xprofile_get_field_types', $fields );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_field_types' ) && ! function_exists( 'bp_xprofile_get_field_types' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_field_types()}.
	 *
	 * @deprecated Use bboss_xprofile_get_field_types() instead.
	 */
	function bp_xprofile_get_field_types() {
		return bboss_xprofile_get_field_types();
	}
}
// @bbwt-com-end compat-layer


/**
 * Creates the specified field type object; used for validation and templating.
 *
 * @since BuddyPress 2.0.0
 *
 * @param string $type Type of profile field to create. See {@link bboss_xprofile_get_field_types()} for default core values.
 * @return object $value If field type unknown, returns BBoss_XProfile_Field_Type_Textarea.
 *                       Otherwise returns an instance of the relevant child class of BBoss_XProfile_Field_Type.
 */
function bboss_xprofile_create_field_type( $type ) {

	$field = bboss_xprofile_get_field_types();
	$class = isset( $field[ $type ] ) ? $field[ $type ] : '';

	/**
	 * To handle (missing) field types, fallback to a placeholder field object if a type is unknown.
	 */
	if ( $class && class_exists( $class ) ) {
		return new $class();
	} else {
		return new BBoss_XProfile_Field_Type_Placeholder();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_create_field_type' ) && ! function_exists( 'bp_xprofile_create_field_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_create_field_type()}.
	 *
	 * @deprecated Use bboss_xprofile_create_field_type() instead.
	 */
	function bp_xprofile_create_field_type( $type ) {
		return bboss_xprofile_create_field_type( $type );
	}
}
// @bbwt-com-end compat-layer


/**
 * Insert or update an xprofile field.
 *
 * @since BuddyPress 1.1.0
 *
 * @param array|string $args {
 *     Array of arguments.
 *     @type int    $field_id          Optional. Pass the ID of an existing field to edit that field.
 *     @type int    $field_group_id    ID of the associated field group.
 *     @type int    $parent_id         Optional. ID of the parent field.
 *     @type string $type              Field type. Checked against a field_types whitelist.
 *     @type string $name              Name of the new field.
 *     @type string $description       Optional. Descriptive text for the field.
 *     @type bool   $is_required       Optional. Whether users must provide a value for the field. Default: false.
 *     @type bool   $can_delete        Optional. Whether admins can delete this field in the Dashboard interface.
 *                                     Generally this is false only for the Name field, which is required throughout BP.
 *                                     Default: true.
 *     @type string $order_by          Optional. For field types that support options (such as 'radio'), this flag
 *                                     determines whether the sort order of the options will be 'default'
 *                                     (order created) or 'custom'.
 *     @type bool   $is_default_option Optional. For the 'option' field type, setting this value to true means that
 *                                     it'll be the default value for the parent field when the user has not yet
 *                                     overridden. Default: true.
 *     @type int    $option_order      Optional. For the 'option' field type, this determines the order in which the
 *                                     options appear.
 * }
 * @return bool|int False on failure, ID of new field on success.
 */
function bboss_xprofile_insert_field( $args = '' ) {

	$r = bboss_parse_args(
		$args,
		array(
			'field_id'          => null,
			'field_group_id'    => null,
			'parent_id'         => null,
			'type'              => '',
			'name'              => '',
			'description'       => '',
			'is_required'       => false,
			'can_delete'        => true,
			'order_by'          => '',
			'is_default_option' => false,
			'option_order'      => null,
			'field_order'       => null,
		)
	);

	// Field_group_id is required.
	if ( empty( $r['field_group_id'] ) ) {
		return false;
	}

	// Check this is a non-empty, valid field type.
	if ( ! in_array( $r['type'], (array) bboss()->profile->field_types ) ) {
		return false;
	}

	// Instantiate a new field object.
	if ( ! empty( $r['field_id'] ) ) {
		$field = bboss_xprofile_get_field( $r['field_id'] );
	} else {
		$field = new BBoss_XProfile_Field();
	}

	$field->group_id = $r['field_group_id'];
	$field->type     = $r['type'];

	// The 'name' field cannot be empty.
	if ( ! empty( $r['name'] ) ) {
		$field->name = $r['name'];
	}

	$field->description       = $r['description'];
	$field->order_by          = $r['order_by'];
	$field->parent_id         = (int) $r['parent_id'];
	$field->field_order       = (int) $r['field_order'];
	$field->option_order      = (int) $r['option_order'];
	$field->is_required       = (bool) $r['is_required'];
	$field->can_delete        = (bool) $r['can_delete'];
	$field->is_default_option = (bool) $r['is_default_option'];

	return $field->save();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_insert_field' ) && ! function_exists( 'xprofile_insert_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_insert_field()}.
	 *
	 * @deprecated Use bboss_xprofile_insert_field() instead.
	 */
	function xprofile_insert_field( $args = '' ) {
		return bboss_xprofile_insert_field( $args );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a profile field object.
 *
 * @since BuddyPress 1.1.0
 * @since BuddyPress 2.8.0 Added `$user_id` and `$get_data` parameters.
 *
 * @param int|object $field    ID of the field or object representing field data.
 * @param int|null   $user_id  Optional. ID of the user associated with the field.
 *                             Ignored if `$get_data` is false. If `$get_data` is
 *                             true, but no `$user_id` is provided, defaults to
 *                             logged-in user ID.
 * @param bool       $get_data Whether to fetch data for the specified `$user_id`.
 * @return BBoss_XProfile_Field|null Field object if found, otherwise null.
 */
function bboss_xprofile_get_field( $field, $user_id = null, $get_data = true ) {
	if ( $field instanceof BBoss_XProfile_Field ) {
		$_field = $field;
	} elseif ( is_object( $field ) ) {
		$_field = new BBoss_XProfile_Field();
		$_field->fill_data( $field );
	} else {
		$_field = BBoss_XProfile_Field::get_instance( $field, $user_id, $get_data );
	}

	if ( ! $_field ) {
		return null;
	}

	return $_field;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_field' ) && ! function_exists( 'xprofile_get_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_field()}.
	 *
	 * @deprecated Use bboss_xprofile_get_field() instead.
	 */
	function xprofile_get_field( $field, $user_id = null, $get_data = true ) {
		return bboss_xprofile_get_field( $field, $user_id, $get_data );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete a profile field object.
 *
 * @since BuddyPress 1.1.0
 *
 * @param int|object $field_id ID of the field or object representing field data.
 * @return bool Whether or not the field was deleted.
 */
function bboss_xprofile_delete_field( $field_id ) {
	$field = new BBoss_XProfile_Field( $field_id );
	return $field->delete();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_delete_field' ) && ! function_exists( 'xprofile_delete_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_delete_field()}.
	 *
	 * @deprecated Use bboss_xprofile_delete_field() instead.
	 */
	function xprofile_delete_field( $field_id ) {
		return bboss_xprofile_delete_field( $field_id );
	}
}
// @bbwt-com-end compat-layer


/*** Field Data Management *****************************************************/


/**
 * Fetches profile data for a specific field for the user.
 *
 * When the field value is serialized, this function unserializes and filters
 * each item in the array.
 *
 * @since BuddyPress 1.0.0
 *
 * @param mixed  $field        The ID of the field, or the $name of the field.
 * @param int    $user_id      The ID of the user.
 * @param string $multi_format How should array data be returned? 'comma' if you want a
 *                             comma-separated string; 'array' if you want an array.
 * @return mixed The profile field data.
 */
function bboss_xprofile_get_field_data( $field, $user_id = 0, $multi_format = 'array' ) {

	if ( empty( $user_id ) ) {
		$user_id = bboss_displayed_user_id();
	}

	if ( empty( $user_id ) ) {
		return false;
	}

	if ( is_numeric( $field ) ) {
		$field_id = $field;
	} else {
		$field_id = bboss_xprofile_get_field_id_from_name( $field );
	}

	if ( empty( $field_id ) ) {
		return false;
	}

	$values = bboss_xprofile_safe_unserialize( BBoss_XProfile_ProfileData::get_value_byid( $field_id, $user_id ) ); // Object injection guard.

	if ( is_array( $values ) ) {
		$data = array();
		foreach ( (array) $values as $value ) {

			/**
			 * Filters the field data value for a specific field for the user.
			 *
			 * @since BuddyPress 1.0.0
			 *
			 * @param string $value    Value saved for the field.
			 * @param int    $field_id ID of the field being displayed.
			 * @param int    $user_id  ID of the user being displayed.
			 */
			$data[] = apply_filters( 'xprofile_get_field_data', $value, $field_id, $user_id );
		}

		if ( 'comma' == $multi_format ) {
			$data = implode( ', ', $data );
		}
	} else {
		/** This filter is documented in bboss-xprofile/bboss-xprofile-functions.php */
		$data = apply_filters( 'xprofile_get_field_data', $values, $field_id, $user_id );
	}

	return $data;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_field_data' ) && ! function_exists( 'xprofile_get_field_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_field_data()}.
	 *
	 * @deprecated Use bboss_xprofile_get_field_data() instead.
	 */
	function xprofile_get_field_data( $field, $user_id = 0, $multi_format = 'array' ) {
		return bboss_xprofile_get_field_data( $field, $user_id, $multi_format );
	}
}
// @bbwt-com-end compat-layer


/**
 * A simple function to set profile data for a specific field for a specific user.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int|string $field       The ID of the field, or the $name of the field.
 * @param int        $user_id     The ID of the user.
 * @param mixed      $value       The value for the field you want to set for the user.
 * @param bool       $is_required Whether or not the field is required.
 * @return bool True on success, false on failure.
 */
function bboss_xprofile_set_field_data( $field, $user_id, $value, $is_required = false ) {

	if ( is_numeric( $field ) ) {
		$field_id = $field;
	} else {
		$field_id = bboss_xprofile_get_field_id_from_name( $field );
	}

	if ( empty( $field_id ) ) {
		return false;
	}

	$field          = bboss_xprofile_get_field( $field_id );
	$field_type     = BBoss_XProfile_Field::get_type( $field_id );
	$field_type_obj = bboss_xprofile_create_field_type( $field_type );

	/**
	 * Filter the raw submitted profile field value.
	 *
	 * Use this filter to modify the values submitted by users before
	 * doing field-type-specific validation.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param mixed                  $value          Value passed to bboss_xprofile_set_field_data().
	 * @param BBoss_XProfile_Field      $field          Field object.
	 * @param BBoss_XProfile_Field_Type $field_type_obj Field type object.
	 */
	$value = apply_filters( 'bp_xprofile_set_field_data_pre_validate', $value, $field, $field_type_obj );

	// Special-case support for integer 0 for the number field type.
	if ( $is_required && ! is_integer( $value ) && $value !== '0' && ( empty( $value ) || ! is_array( $value ) && ! strlen( trim( $value ) ) ) ) {
		return false;
	}

	/**
	 * Certain types of fields (checkboxes, multiselects) may come through empty.
	 * Save as empty array so this isn't overwritten by the default on next edit.
	 *
	 * Special-case support for integer 0 for the number field type
	 */
	if ( empty( $value ) && ! is_integer( $value ) && $value !== '0' && $field_type_obj->accepts_null_value ) {
		$value = array();
	}

	// If the value is empty, then delete any field data that exists, unless the field is of a type
	// where null values are semantically meaningful.
	if ( empty( $value ) && ! is_integer( $value ) && $value !== '0' && ! $field_type_obj->accepts_null_value ) {
		bboss_xprofile_delete_field_data( $field_id, $user_id );
		return true;
	}

	// For certain fields, only certain parameters are acceptable, so add them to the whitelist.
	if ( $field_type_obj->supports_options ) {
		$field_type_obj->set_whitelist_values( wp_list_pluck( $field->get_children(), 'name' ) );
	}

	// Check the value is in an accepted format for this form field.
	if ( ! $field_type_obj->is_valid( $value ) ) {
		return false;
	}

	$field           = new BBoss_XProfile_ProfileData();
	$field->field_id = $field_id;
	$field->user_id  = $user_id;

	// Gets un/reserialized via xprofile_sanitize_data_value_before_save()
	$field->value = maybe_serialize( $value );

	return $field->save();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_set_field_data' ) && ! function_exists( 'xprofile_set_field_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_set_field_data()}.
	 *
	 * @deprecated Use bboss_xprofile_set_field_data() instead.
	 */
	function xprofile_set_field_data( $field, $user_id, $value, $is_required = false ) {
		return bboss_xprofile_set_field_data( $field, $user_id, $value, $is_required );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set the visibility level for this field.
 *
 * @since BuddyPress 1.6.0
 *
 * @param int    $field_id         The ID of the xprofile field.
 * @param int    $user_id          The ID of the user to whom the data belongs.
 * @param string $visibility_level What the visibity setting should be.
 * @return bool True on success
 */
function bboss_xprofile_set_field_visibility_level( $field_id = 0, $user_id = 0, $visibility_level = '' ) {
	if ( empty( $field_id ) || empty( $user_id ) || empty( $visibility_level ) ) {
		return false;
	}

	// Check against a whitelist.
	$allowed_values = bboss_xprofile_get_visibility_levels();
	if ( ! array_key_exists( $visibility_level, $allowed_values ) ) {
		return false;
	}

	// Stored in an array in usermeta.
	$current_visibility_levels = bboss_get_user_meta( $user_id, 'bp_xprofile_visibility_levels', true );

	if ( ! $current_visibility_levels ) {
		$current_visibility_levels = array();
	}

	$current_visibility_levels[ $field_id ] = $visibility_level;

	// Save into separate visibility table.
	$field_visibility        = new BBoss_XProfile_Visibility( $field_id, $user_id );
	$field_visibility->value = $visibility_level;
	$field_visibility->save();

	return bboss_update_user_meta( $user_id, 'bp_xprofile_visibility_levels', $current_visibility_levels );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_set_field_visibility_level' ) && ! function_exists( 'xprofile_set_field_visibility_level' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_set_field_visibility_level()}.
	 *
	 * @deprecated Use bboss_xprofile_set_field_visibility_level() instead.
	 */
	function xprofile_set_field_visibility_level( $field_id = 0, $user_id = 0, $visibility_level = '' ) {
		return bboss_xprofile_set_field_visibility_level( $field_id, $user_id, $visibility_level );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the visibility level for a field.
 *
 * @since BuddyPress 2.0.0
 *
 * @param int $field_id The ID of the xprofile field.
 * @param int $user_id The ID of the user to whom the data belongs.
 * @return string
 */
function bboss_xprofile_get_field_visibility_level( $field_id = 0, $user_id = 0 ) {
	$current_level = '';

	if ( empty( $field_id ) || empty( $user_id ) ) {
		return $current_level;
	}

	// Use the user's stored level, unless custom visibility is disabled.
	$field = bboss_xprofile_get_field( $field_id );
	if ( isset( $field->allow_custom_visibility ) && 'disabled' === $field->allow_custom_visibility ) {
		$current_level = $field->default_visibility;
	} else {

		// Check if data available in the visibility table.
		$field_visibility = new BBoss_XProfile_Visibility( $field_id, $user_id );
		if ( ! empty( $field_visibility->id ) ) {
			$current_level = $field_visibility->value;
		} else {
			$current_levels = bboss_get_user_meta( $user_id, 'bp_xprofile_visibility_levels', true );
			$current_level  = isset( $current_levels[ $field_id ] ) ? $current_levels[ $field_id ] : '';
		}

		// If we're still empty, it means that overrides are permitted, but the
		// user has not provided a value. Use the default value.
		if ( empty( $current_level ) && isset( $field->allow_custom_visibility ) ) {
			$current_level = $field->default_visibility;
		}
	}

	return $current_level;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_field_visibility_level' ) && ! function_exists( 'xprofile_get_field_visibility_level' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_field_visibility_level()}.
	 *
	 * @deprecated Use bboss_xprofile_get_field_visibility_level() instead.
	 */
	function xprofile_get_field_visibility_level( $field_id = 0, $user_id = 0 ) {
		return bboss_xprofile_get_field_visibility_level( $field_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Delete XProfile field data.
 *
 * @since BuddyPress 1.1.0
 *
 * @param string $field   Field to delete.
 * @param int    $user_id User ID to delete field from.
 * @return bool Whether or not the field was deleted.
 */
function bboss_xprofile_delete_field_data( $field = '', $user_id = 0 ) {

	// Get the field ID.
	if ( is_numeric( $field ) ) {
		$field_id = (int) $field;
	} else {
		$field_id = bboss_xprofile_get_field_id_from_name( $field );
	}

	// Bail if field or user ID are empty.
	if ( empty( $field_id ) || empty( $user_id ) ) {
		return false;
	}

	// Get the profile field data to delete.
	$field = new BBoss_XProfile_ProfileData( $field_id, $user_id );

	// Delete the field data.
	return $field->delete();
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_delete_field_data' ) && ! function_exists( 'xprofile_delete_field_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_delete_field_data()}.
	 *
	 * @deprecated Use bboss_xprofile_delete_field_data() instead.
	 */
	function xprofile_delete_field_data( $field = '', $user_id = 0 ) {
		return bboss_xprofile_delete_field_data( $field, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check if field is a required field.
 *
 * @since BuddyPress 1.1.0
 *
 * @param int $field_id ID of the field to check for.
 * @return bool Whether or not field is required.
 */
function bboss_xprofile_check_is_required_field( $field_id ) {
	$field  = new BBoss_XProfile_Field( $field_id );
	$retval = false;

	if ( isset( $field->is_required ) ) {
		$retval = $field->is_required;
	}

	return (bool) $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_check_is_required_field' ) && ! function_exists( 'xprofile_check_is_required_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_check_is_required_field()}.
	 *
	 * @deprecated Use bboss_xprofile_check_is_required_field() instead.
	 */
	function xprofile_check_is_required_field( $field_id ) {
		return bboss_xprofile_check_is_required_field( $field_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Validate profile field.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_xprofile_validate_field( $field_id, $value, $UserId ) {
	$bb_filtered_value = apply_filters( 'bboss_xprofile_validate_field', '', $field_id, $value, $UserId );
	// @bbwt-com-start legacy-hook-names
	$bb_filtered_value = apply_filters( 'xprofile_validate_field', $bb_filtered_value, $field_id, $value, $UserId );
	// @bbwt-com-end legacy-hook-names
	return $bb_filtered_value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_validate_field' ) && ! function_exists( 'xprofile_validate_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_validate_field()}.
	 *
	 * @deprecated Use bboss_xprofile_validate_field() instead.
	 */
	function xprofile_validate_field( $field_id, $value, $UserId ) {
		return bboss_xprofile_validate_field( $field_id, $value, $UserId );
	}
}
// @bbwt-com-end compat-layer


/**
 * Returns the ID for the field based on the field name.
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $field_name The name of the field to get the ID for.
 * @return int|null $field_id on success, false on failure.
 */
function bboss_xprofile_get_field_id_from_name( $field_name ) {
	return BBoss_XProfile_Field::get_id_from_name( $field_name );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_field_id_from_name' ) && ! function_exists( 'xprofile_get_field_id_from_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_field_id_from_name()}.
	 *
	 * @deprecated Use bboss_xprofile_get_field_id_from_name() instead.
	 */
	function xprofile_get_field_id_from_name( $field_name ) {
		return bboss_xprofile_get_field_id_from_name( $field_name );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetches a random piece of profile data for the user.
 *
 * @since BuddyPress 1.0.0
 *
 * @global BuddyPress $bp           The one true BuddyPress instance.
 * @global wpdb $wpdb WordPress database abstraction object.
 * @global object     $current_user WordPress global variable containing current logged in user information.
 *
 * @param int  $user_id          User ID of the user to get random data for.
 * @param bool $exclude_fullname Optional; whether or not to exclude the full name field as random data.
 *                               Defaults to true.
 * @return string|bool The fetched random data for the user, or false if no data or no match.
 */
function bboss_xprofile_get_random_profile_data( $user_id, $exclude_fullname = true ) {
	$field_data = BBoss_XProfile_ProfileData::get_random( $user_id, $exclude_fullname );

	if ( empty( $field_data ) ) {
		return false;
	}

	$field_data[0]->value = bboss_xprofile_format_profile_field( $field_data[0]->type, $field_data[0]->value );

	if ( empty( $field_data[0]->value ) ) {
		return false;
	}

	/**
	 * Filters a random piece of profile data for the user.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param array $field_data Array holding random profile data.
	 */
	return apply_filters( 'xprofile_get_random_profile_data', $field_data );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_random_profile_data' ) && ! function_exists( 'xprofile_get_random_profile_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_random_profile_data()}.
	 *
	 * @deprecated Use bboss_xprofile_get_random_profile_data() instead.
	 */
	function xprofile_get_random_profile_data( $user_id, $exclude_fullname = true ) {
		return bboss_xprofile_get_random_profile_data( $user_id, $exclude_fullname );
	}
}
// @bbwt-com-end compat-layer


/**
 * Formats a profile field according to its type. [ TODO: Should really be moved to filters ]
 *
 * @since BuddyPress 1.0.0
 *
 * @param string $field_type  The type of field: datebox, selectbox, textbox etc.
 * @param string $field_value The actual value.
 * @return string|bool The formatted value, or false if value is empty.
 */
function bboss_xprofile_format_profile_field( $field_type, $field_value ) {

	if ( empty( $field_value ) ) {
		return false;
	}

	$field_value = bboss_unserialize_profile_field( $field_value );

	if ( 'datebox' != $field_type ) {
		$content     = $field_value;
		$field_value = str_replace( ']]>', ']]&gt;', $content );
	}

	return bboss_xprofile_filter_format_field_value_by_type( stripslashes_deep( $field_value ), $field_type );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_format_profile_field' ) && ! function_exists( 'xprofile_format_profile_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_format_profile_field()}.
	 *
	 * @deprecated Use bboss_xprofile_format_profile_field() instead.
	 */
	function xprofile_format_profile_field( $field_type, $field_value ) {
		return bboss_xprofile_format_profile_field( $field_type, $field_value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update the field position for a provided field.
 *
 * @since BuddyPress 1.1.0
 *
 * @param int $field_id       ID of the field to update.
 * @param int $position       Position to update the field to.
 * @param int $field_group_id Group ID for group the field is in.
 * @return bool
 */
function bboss_xprofile_update_field_position( $field_id, $position, $field_group_id ) {
	return BBoss_XProfile_Field::update_position( $field_id, $position, $field_group_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_field_position' ) && ! function_exists( 'xprofile_update_field_position' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_field_position()}.
	 *
	 * @deprecated Use bboss_xprofile_update_field_position() instead.
	 */
	function xprofile_update_field_position( $field_id, $position, $field_group_id ) {
		return bboss_xprofile_update_field_position( $field_id, $position, $field_group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Replace the displayed and logged-in users fullnames with the xprofile name.
 *
 * The Members component uses the raw WP display_name to set the value of
 * bboss()->loggedin_user->fullname and bboss()->displayed_user->fullname.
 * That stored value always holds the member's full name, while what a given viewer
 * may see depends on xprofile field visibility (e.g. a last name hidden from
 * logged-out visitors). Resolving through bboss_core_get_user_displayname() applies
 * the current viewer's visibility, so template tags such as
 * bboss_get_displayed_user_fullname() (RSS <link> titles, feed titles, avatar alt text,
 * theme-compat post title, oEmbed header) never expose a hidden last name.
 * It also keeps the names correct when profile sync is disabled and display_name
 * diverges from the xprofile fields.
 *
 * Runs at bp_setup_globals:100 to ensure that all components have loaded their
 * globals before attempting any overrides.
 *
 * @since BuddyPress 2.0.0
 * @since BuddyBoss 3.5.0 Always runs; no longer skipped when profile sync is enabled,
 *                              so the resolved names respect the current viewer's field visibility.
 * @since BuddyBoss 3.7.0 Skipped until the BuddyBoss tables are installed.
 */
function bboss_xprofile_override_user_fullnames() {
	// On the first request after activation the tables do not exist yet: they are
	// created later in the same request, on bp_admin_init. Keep the WP display names.
	if ( bboss_is_install() ) {
		return;
	}

	if ( bboss_loggedin_user_id() ) {
		bboss()->loggedin_user->fullname = bboss_core_get_user_displayname( bboss_loggedin_user_id() );
	}

	if ( bboss_displayed_user_id() ) {
		bboss()->displayed_user->fullname = bboss_core_get_user_displayname( bboss_displayed_user_id() );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_override_user_fullnames' ) && ! function_exists( 'xprofile_override_user_fullnames' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_override_user_fullnames()}.
	 *
	 * @deprecated Use bboss_xprofile_override_user_fullnames() instead.
	 */
	function xprofile_override_user_fullnames() {
		return bboss_xprofile_override_user_fullnames();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_setup_globals', 'xprofile_override_user_fullnames', 100 );

/**
 * Setup the avatar upload directory for a user.
 *
 * @since BuddyPress 1.0.0
 *
 * @package BuddyBoss Core
 *
 * @param string $directory The root directory name. Optional.
 * @param int    $user_id   The user ID. Optional.
 * @return array Array containing the path, URL, and other helpful settings.
 */
function bboss_xprofile_avatar_upload_dir( $directory = 'avatars', $user_id = 0 ) {

	// Use displayed user if no user ID was passed.
	if ( empty( $user_id ) ) {
		$user_id = bboss_displayed_user_id();
	}

	// Failsafe against accidentally nooped $directory parameter.
	if ( empty( $directory ) ) {
		$directory = 'avatars';
	}

	$path      = bboss_core_avatar_upload_path() . '/' . $directory . '/' . $user_id;
	$newbdir   = $path;
	$newurl    = bboss_core_avatar_url() . '/' . $directory . '/' . $user_id;
	$newburl   = $newurl;
	$newsubdir = '/' . $directory . '/' . $user_id;

	/**
	 * Filters the avatar upload directory for a user.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param array $value Array containing the path, URL, and other helpful settings.
	 */
	return apply_filters(
		'xprofile_avatar_upload_dir',
		array(
			'path'    => $path,
			'url'     => $newurl,
			'subdir'  => $newsubdir,
			'basedir' => $newbdir,
			'baseurl' => $newburl,
			'error'   => false,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_avatar_upload_dir' ) && ! function_exists( 'xprofile_avatar_upload_dir' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_avatar_upload_dir()}.
	 *
	 * @deprecated Use bboss_xprofile_avatar_upload_dir() instead.
	 */
	function xprofile_avatar_upload_dir( $directory = 'avatars', $user_id = 0 ) {
		return bboss_xprofile_avatar_upload_dir( $directory, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * When search_terms are passed to BBoss_User_Query, search against xprofile fields.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array         $sql   Clauses in the user_id SQL query.
 * @param BBoss_User_Query $query User query object.
 * @return array
 */
function bboss_xprofile_bp_user_query_search( $sql, BBoss_User_Query $query ) {
	global $wpdb;

	if ( empty( $query->query_vars['search_terms'] ) || empty( $sql['where']['search'] ) ) {
		return $sql;
	}

	static $cache = array();

	$bp = bboss();

	$search_terms_clean = bboss_esc_like( wp_kses_normalize_entities( $query->query_vars['search_terms'] ) );

	// The cached SQL embeds a viewer-dependent ID list (matches are filtered by profile-field
	// visibility below), so the viewer is part of the key - and so is the Display Name Format, which
	// bb_xprofile_filter_field_search_matches() consults to decide which name fields the format
	// hides site-wide. Both bp_core_display_name_format() and the `pre_option_bp-display-name-format`
	// option filter are filterable, so one request can legitimately see more than one format; a key
	// that omits it serves whichever context asked second the first one's answer.
	$cache_key = 'bb_xprofile_user_query_search_sql_' . sanitize_title( $search_terms_clean . '_' . $query->uid_name . '_' . $query->uid_table . '_' . bboss_core_get_viewer_user_id() . '_' . bboss_core_display_name_format() );

	// Only the search clause is cached. The rest of $sql (type, scope, per_page, page) belongs to
	// the query being run, so reusing it would hand a later query with the same search terms the
	// first one's LIMIT - e.g. the per_page=1 member count run before the directory loop.
	if ( isset( $cache[ $cache_key ] ) ) {
		$sql['where']['search'] = $cache[ $cache_key ];

		return $sql;
	}

	if ( $query->query_vars['search_wildcard'] === 'left' ) {
		$search_terms_nospace = '%' . $search_terms_clean;
		$search_terms_space   = '%' . $search_terms_clean . ' %';
	} elseif ( $query->query_vars['search_wildcard'] === 'right' ) {
		$search_terms_nospace = $search_terms_clean . '%';
		$search_terms_space   = '% ' . $search_terms_clean . '%';
	} else {
		$search_terms_nospace = '%' . $search_terms_clean . '%';
		$search_terms_space   = '%' . $search_terms_clean . '%';
	}

	// Combine the core search (against wp_users) into a single OR clause.
	// with the xprofile_data search.
	$match_subquery = $wpdb->prepare(
		"SELECT user_id FROM {$bp->profile->table_name_data} WHERE value LIKE %s OR value LIKE %s",
		$search_terms_nospace,
		$search_terms_space
	);

	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $match_subquery is the return of $wpdb->prepare() directly above; search visibility must read current values.
	$matched_user_ids = $wpdb->get_col( $match_subquery );

	// Kept so the clause below can name the match set by the query that produced it rather than by
	// its ids. The rows still have to come back: the visibility filter runs over them.
	$unfiltered_user_ids = $matched_user_ids;

	// Checked profile fields based on privacy settings of particular user while searching.
	if ( ! empty( $matched_user_ids ) ) {
		$matched_user_data = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT user_id, field_id FROM {$bp->profile->table_name_data} WHERE value LIKE %s OR value LIKE %s",
				$search_terms_nospace,
				$search_terms_space
			)
		);

		$matched_user_ids = bboss_xprofile_filter_field_search_matches( $matched_user_ids, $matched_user_data );
	}

	if ( ! empty( $matched_user_ids ) ) {
		$search_core = $sql['where']['search'];

		// Built from whichever of "who survived" and "who was removed" is smaller - this leg and
		// the display_name leg it is OR'd with were each spelling out the whole match set, which is
		// what made one member search a single 824 KB statement.
		$search_profile = bboss_core_get_search_match_clause(
			"u.{$query->uid_name}",
			$unfiltered_user_ids,
			$matched_user_ids,
			$match_subquery
		);

		$sql['where']['search'] = " ( {$search_profile} OR {$search_core} )";
	}

	$cache[ $cache_key ] = $sql['where']['search'];

	return $sql;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_bp_user_query_search' ) && ! function_exists( 'bp_xprofile_bp_user_query_search' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_bp_user_query_search()}.
	 *
	 * @deprecated Use bboss_xprofile_bp_user_query_search() instead.
	 */
	function bp_xprofile_bp_user_query_search( $sql, BBoss_User_Query $query ) {
		return bboss_xprofile_bp_user_query_search( $sql, $query );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_user_query_uid_clauses', 'bp_xprofile_bp_user_query_search', 10, 2 );

/**
 * Sync xprofile data to the standard built in WordPress profile data.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id ID of the user to sync.
 * @return bool
 */
function bboss_xprofile_sync_wp_profile_legacy( $user_id = 0, $field_id = null ) {

	// Bail if profile syncing is disabled.
	if ( bboss_disable_profile_sync() ) {
		return true;
	}

	if ( empty( $user_id ) ) {
		$user_id = bboss_loggedin_user_id();
	}

	if ( empty( $user_id ) ) {
		return false;
	}

	// Get First, Last and Nickname field id from DB.
	$firstname_id = bboss_xprofile_firstname_field_id();
	$lastname_id  = bboss_xprofile_lastname_field_id();
	$nickname_id  = bboss_xprofile_nickname_field_id();

	if ( ! $field_id || $field_id == $firstname_id ) {
		$firstname = bboss_xprofile_get_field_data( bboss_xprofile_firstname_field_id(), $user_id );
		bboss_update_user_meta( $user_id, 'first_name', $firstname );
	}

	if ( ! $field_id || $field_id == $lastname_id ) {
		$lastname = bboss_xprofile_get_field_data( bboss_xprofile_lastname_field_id(), $user_id );
		bboss_update_user_meta( $user_id, 'last_name', $lastname );
	}

	if ( ! $field_id || $field_id == $nickname_id ) {
		$nickname = bboss_xprofile_get_field_data( bboss_xprofile_nickname_field_id(), $user_id );
		bboss_update_user_meta( $user_id, 'nickname', $nickname );
	}

	bboss_xprofile_update_display_name( $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_sync_wp_profile_legacy' ) && ! function_exists( 'xprofile_sync_wp_profile' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_sync_wp_profile_legacy()}.
	 *
	 * @deprecated Use bboss_xprofile_sync_wp_profile_legacy() instead.
	 */
	function xprofile_sync_wp_profile( $user_id = 0, $field_id = null ) {
		return bboss_xprofile_sync_wp_profile_legacy( $user_id, $field_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_core_signup_user', 'xprofile_sync_wp_profile' );
add_action( 'bp_core_activated_user', 'xprofile_sync_wp_profile' );

/**
 * Update display_name in user database.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_xprofile_update_display_name( $user_id ) {
	wp_update_user(
		array(
			'ID'           => $user_id,
			'display_name' => bboss_core_get_user_displayname( $user_id, $user_id ), // Passing the same $user_id as the current user_id.
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_display_name' ) && ! function_exists( 'bp_xprofile_update_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_display_name()}.
	 *
	 * @deprecated Use bboss_xprofile_update_display_name() instead.
	 */
	function bp_xprofile_update_display_name( $user_id ) {
		return bboss_xprofile_update_display_name( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * When a user is deleted, we need to clean up the database and remove all the
 * profile data from each table. Also we need to clean anything up in the
 * usermeta table that this component uses.
 *
 * @since BuddyPress 1.0.0
 *
 * @param int $user_id The ID of the deleted user.
 */
function bboss_xprofile_remove_data( $user_id ) {
	BBoss_XProfile_ProfileData::delete_data_for_user( $user_id );
	BBoss_XProfile_Visibility::delete_data_for_user( $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_remove_data' ) && ! function_exists( 'xprofile_remove_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_remove_data()}.
	 *
	 * @deprecated Use bboss_xprofile_remove_data() instead.
	 */
	function xprofile_remove_data( $user_id ) {
		return bboss_xprofile_remove_data( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'wpmu_delete_user', 'xprofile_remove_data' );
add_action( 'delete_user', 'xprofile_remove_data' );
add_action( 'bp_make_spam_user', 'xprofile_remove_data' );

/*** XProfile Meta ****************************************************/

/**
 * Delete a piece of xprofile metadata.
 *
 * @since BuddyPress 1.5.0
 *
 * @param int         $object_id   ID of the object the metadata belongs to.
 * @param string      $object_type Type of object. 'group', 'field', or 'data'.
 * @param string|bool $meta_key    Key of the metadata being deleted. If omitted, all
 *                                 metadata for the object will be deleted.
 * @param mixed       $meta_value  Optional. If provided, only metadata that matches
 *                                 the value will be permitted.
 * @param bool        $delete_all  Optional. If true, delete matching metadata entries
 *                                 for all objects, ignoring the specified object_id. Otherwise, only
 *                                 delete matching metadata entries for the specified object.
 *                                 Default: false.
 * @return bool True on success, false on failure.
 */
function bboss_xprofile_delete_meta( $object_id, $object_type, $meta_key = false, $meta_value = false, $delete_all = false ) {
	global $wpdb;

	// Sanitize object type.
	if ( ! in_array( $object_type, array( 'group', 'field', 'data' ) ) ) {
		return false;
	}

	// Legacy - if no meta_key is passed, delete all for the item.
	if ( empty( $meta_key ) ) {
		$table_key  = 'xprofile_' . $object_type . 'meta';
		$table_name = $wpdb->{$table_key};
		$keys       = $wpdb->get_col( $wpdb->prepare( "SELECT meta_key FROM {$table_name} WHERE object_type = %s AND object_id = %d", $object_type, $object_id ) );

		// Force delete_all to false if deleting all for object.
		$delete_all = false;
	} else {
		$keys = array( $meta_key );
	}

	add_filter( 'query', 'bp_filter_metaid_column_name' );
	add_filter( 'query', 'bp_xprofile_filter_meta_query' );

	$retval = false;
	foreach ( $keys as $key ) {
		$retval = delete_metadata( 'xprofile_' . $object_type, $object_id, $key, $meta_value, $delete_all );
	}

	remove_filter( 'query', 'bp_xprofile_filter_meta_query' );
	remove_filter( 'query', 'bp_filter_metaid_column_name' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_delete_meta' ) && ! function_exists( 'bp_xprofile_delete_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_delete_meta()}.
	 *
	 * @deprecated Use bboss_xprofile_delete_meta() instead.
	 */
	function bp_xprofile_delete_meta( $object_id, $object_type, $meta_key = false, $meta_value = false, $delete_all = false ) {
		return bboss_xprofile_delete_meta( $object_id, $object_type, $meta_key, $meta_value, $delete_all );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a piece of xprofile metadata.
 *
 * Note that the default value of $single is true, unlike in the case of the
 * underlying get_metadata() function. This is for backward compatibility.
 *
 * @since BuddyPress 1.5.0
 *
 * @param int    $object_id   ID of the object the metadata belongs to.
 * @param string $object_type Type of object. 'group', 'field', or 'data'.
 * @param string $meta_key    Key of the metadata being fetched. If omitted, all
 *                            metadata for the object will be retrieved.
 * @param bool   $single      Optional. If true, return only the first value of the
 *                            specified meta_key. This parameter has no effect if meta_key is not
 *                            specified. Default: true.
 * @return mixed Meta value if found. False on failure.
 */
function bboss_xprofile_get_meta( $object_id, $object_type, $meta_key = '', $single = true ) {
	// Sanitize object type.
	if ( ! in_array( $object_type, array( 'group', 'field', 'data' ) ) ) {
		return false;
	}

	add_filter( 'query', 'bp_filter_metaid_column_name' );
	add_filter( 'query', 'bp_xprofile_filter_meta_query' );
	$retval = get_metadata( 'xprofile_' . $object_type, $object_id, $meta_key, $single );
	remove_filter( 'query', 'bp_filter_metaid_column_name' );
	remove_filter( 'query', 'bp_xprofile_filter_meta_query' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_meta' ) && ! function_exists( 'bp_xprofile_get_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_meta()}.
	 *
	 * @deprecated Use bboss_xprofile_get_meta() instead.
	 */
	function bp_xprofile_get_meta( $object_id, $object_type, $meta_key = '', $single = true ) {
		return bboss_xprofile_get_meta( $object_id, $object_type, $meta_key, $single );
	}
}
// @bbwt-com-end compat-layer


/**
 * Update a piece of xprofile metadata.
 *
 * @since BuddyPress 1.5.0
 *
 * @param int    $object_id   ID of the object the metadata belongs to.
 * @param string $object_type Type of object. 'group', 'field', or 'data'.
 * @param string $meta_key    Key of the metadata being updated.
 * @param string $meta_value  Value of the metadata being updated.
 * @param mixed  $prev_value  Optional. If specified, only update existing
 *                            metadata entries with the specified value.
 *                            Otherwise update all entries.
 * @return bool|int Returns false on failure. On successful update of existing
 *                  metadata, returns true. On successful creation of new metadata,
 *                  returns the integer ID of the new metadata row.
 */
function bboss_xprofile_update_meta( $object_id, $object_type, $meta_key, $meta_value, $prev_value = '' ) {
	add_filter( 'query', 'bp_filter_metaid_column_name' );
	add_filter( 'query', 'bp_xprofile_filter_meta_query' );
	$retval = update_metadata( 'xprofile_' . $object_type, $object_id, $meta_key, $meta_value, $prev_value );
	remove_filter( 'query', 'bp_xprofile_filter_meta_query' );
	remove_filter( 'query', 'bp_filter_metaid_column_name' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_meta' ) && ! function_exists( 'bp_xprofile_update_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_meta()}.
	 *
	 * @deprecated Use bboss_xprofile_update_meta() instead.
	 */
	function bp_xprofile_update_meta( $object_id, $object_type, $meta_key, $meta_value, $prev_value = '' ) {
		return bboss_xprofile_update_meta( $object_id, $object_type, $meta_key, $meta_value, $prev_value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Add a piece of xprofile metadata.
 *
 * @since BuddyPress 2.0.0
 *
 * @param int    $object_id   ID of the object the metadata belongs to.
 * @param string $object_type Type of object. 'group', 'field', or 'data'.
 * @param string $meta_key    Metadata key.
 * @param mixed  $meta_value  Metadata value.
 * @param bool   $unique      Optional. Whether to enforce a single metadata value
 *                            for the given key. If true, and the object already
 *                            has a value for the key, no change will be made.
 *                            Default false.
 * @return int|bool The meta ID on successful update, false on failure.
 */
function bboss_xprofile_add_meta( $object_id, $object_type, $meta_key, $meta_value, $unique = false ) {
	add_filter( 'query', 'bp_filter_metaid_column_name' );
	add_filter( 'query', 'bp_xprofile_filter_meta_query' );
	$retval = add_metadata( 'xprofile_' . $object_type, $object_id, $meta_key, $meta_value, $unique );
	remove_filter( 'query', 'bp_filter_metaid_column_name' );
	remove_filter( 'query', 'bp_xprofile_filter_meta_query' );

	return $retval;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_add_meta' ) && ! function_exists( 'bp_xprofile_add_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_add_meta()}.
	 *
	 * @deprecated Use bboss_xprofile_add_meta() instead.
	 */
	function bp_xprofile_add_meta( $object_id, $object_type, $meta_key, $meta_value, $unique = false ) {
		return bboss_xprofile_add_meta( $object_id, $object_type, $meta_key, $meta_value, $unique );
	}
}
// @bbwt-com-end compat-layer


/**
 * Updates the fieldgroup metadata.
 *
 * @since BuddyPress 1.5.0
 *
 * @param int    $field_group_id Group ID for the group field belongs to.
 * @param string $meta_key       Meta key to update.
 * @param string $meta_value     Meta value to update to.
 * @return bool|int
 */
function bboss_xprofile_update_fieldgroup_meta( $field_group_id, $meta_key, $meta_value ) {
	return bboss_xprofile_update_meta( $field_group_id, 'group', $meta_key, $meta_value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_fieldgroup_meta' ) && ! function_exists( 'bp_xprofile_update_fieldgroup_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_fieldgroup_meta()}.
	 *
	 * @deprecated Use bboss_xprofile_update_fieldgroup_meta() instead.
	 */
	function bp_xprofile_update_fieldgroup_meta( $field_group_id, $meta_key, $meta_value ) {
		return bboss_xprofile_update_fieldgroup_meta( $field_group_id, $meta_key, $meta_value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Updates the field metadata.
 *
 * @since BuddyPress 1.5.0
 *
 * @param int    $field_id   Field ID to update.
 * @param string $meta_key   Meta key to update.
 * @param string $meta_value Meta value to update to.
 * @return bool|int
 */
function bboss_xprofile_update_field_meta( $field_id, $meta_key, $meta_value ) {
	return bboss_xprofile_update_meta( $field_id, 'field', $meta_key, $meta_value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_field_meta' ) && ! function_exists( 'bp_xprofile_update_field_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_field_meta()}.
	 *
	 * @deprecated Use bboss_xprofile_update_field_meta() instead.
	 */
	function bp_xprofile_update_field_meta( $field_id, $meta_key, $meta_value ) {
		return bboss_xprofile_update_field_meta( $field_id, $meta_key, $meta_value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Updates the fielddata metadata.
 *
 * @since BuddyPress 1.5.0
 *
 * @param int    $field_data_id Field ID to update.
 * @param string $meta_key      Meta key to update.
 * @param string $meta_value    Meta value to update to.
 * @return bool|int
 */
function bboss_xprofile_update_fielddata_meta( $field_data_id, $meta_key, $meta_value ) {
	return bboss_xprofile_update_meta( $field_data_id, 'data', $meta_key, $meta_value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_fielddata_meta' ) && ! function_exists( 'bp_xprofile_update_fielddata_meta' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_fielddata_meta()}.
	 *
	 * @deprecated Use bboss_xprofile_update_fielddata_meta() instead.
	 */
	function bp_xprofile_update_fielddata_meta( $field_data_id, $meta_key, $meta_value ) {
		return bboss_xprofile_update_fielddata_meta( $field_data_id, $meta_key, $meta_value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the field ID for the Full Name xprofile field.
 *
 * @since BuddyPress 2.0.0
 *
 * @return int Field ID.
 */
function bboss_xprofile_fullname_field_id() {
	$id = wp_cache_get( 'fullname_field_id', 'bp_xprofile' );

	if ( false === $id ) {
		global $wpdb;

		$bp = bboss();

		if ( isset( $bp->profile->table_name_fields ) ) {
			$id = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$bp->profile->table_name_fields} WHERE name = %s", addslashes( bboss_xprofile_fullname_field_name() ) ) );
		} else {
			$table = bboss_core_get_table_prefix() . 'bp_xprofile_fields';
			$id    = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE name = %s", addslashes( bboss_xprofile_fullname_field_name() ) ) );
		}

		wp_cache_set( 'fullname_field_id', $id, 'bp_xprofile' );
	}

	return absint( $id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_fullname_field_id' ) && ! function_exists( 'bp_xprofile_fullname_field_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_fullname_field_id()}.
	 *
	 * @deprecated Use bboss_xprofile_fullname_field_id() instead.
	 */
	function bp_xprofile_fullname_field_id() {
		return bboss_xprofile_fullname_field_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the group id of the base name field
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_xprofile_base_group_id( $defalut = 1, $get_option = true ) {
	if ( is_multisite() ) {
		$field_id = get_site_option( 'bp-xprofile-base-group-id' );
	}

	if ( empty( $field_id ) && $get_option ) {
		$field_id = bboss_get_option( 'bp-xprofile-base-group-id', $defalut );
	}

	return (int) apply_filters( 'bp_xprofile_base_group_id', $field_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_base_group_id' ) && ! function_exists( 'bp_xprofile_base_group_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_base_group_id()}.
	 *
	 * @deprecated Use bboss_xprofile_base_group_id() instead.
	 */
	function bp_xprofile_base_group_id( $defalut = 1, $get_option = true ) {
		return bboss_xprofile_base_group_id( $defalut, $get_option );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the field id of the first name field
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_xprofile_firstname_field_id( $defalut = 1, $get_option = true ) {
	$field_id = 0;

	if ( is_multisite() ) {
		$field_id = get_site_option( 'bp-xprofile-firstname-field-id' );
	}

	if ( empty( $field_id ) && $get_option ) {
		$field_id = bboss_get_option( 'bp-xprofile-firstname-field-id', $defalut );
	}

	return (int) apply_filters( 'bp_xprofile_firstname_field_id', $field_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_firstname_field_id' ) && ! function_exists( 'bp_xprofile_firstname_field_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_firstname_field_id()}.
	 *
	 * @deprecated Use bboss_xprofile_firstname_field_id() instead.
	 */
	function bp_xprofile_firstname_field_id( $defalut = 1, $get_option = true ) {
		return bboss_xprofile_firstname_field_id( $defalut, $get_option );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the field id of the last name field
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_xprofile_lastname_field_id( $defalut = 0, $get_option = true ) {
	$field_id = 0;

	if ( is_multisite() ) {
		$field_id = get_site_option( 'bp-xprofile-lastname-field-id' );
	}

	if ( empty( $field_id ) && $get_option ) {
		$field_id = bboss_get_option( 'bp-xprofile-lastname-field-id', $defalut );
	}

	return (int) apply_filters( 'bp_xprofile_lastname_field_id', $field_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_lastname_field_id' ) && ! function_exists( 'bp_xprofile_lastname_field_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_lastname_field_id()}.
	 *
	 * @deprecated Use bboss_xprofile_lastname_field_id() instead.
	 */
	function bp_xprofile_lastname_field_id( $defalut = 0, $get_option = true ) {
		return bboss_xprofile_lastname_field_id( $defalut, $get_option );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the field id of the nick name field, fallback to default fullname field
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_xprofile_nickname_field_id( $no_fallback = false, $get_option = true ) {
	$field_id = 0;

	if ( is_multisite() ) {
		$field_id = get_site_option( 'bp-xprofile-nickname-field-id', $no_fallback ? 0 : 0 );
	}

	if ( empty( $field_id ) && $get_option ) {
		$field_id = bboss_get_option( 'bp-xprofile-nickname-field-id', $no_fallback ? 0 : 0 );
	}

	// Set nickname field id to 0(zero) if first name and nickname both are same.
	$first_name_id = bboss_xprofile_firstname_field_id();
	if ( $first_name_id === (int) $field_id ) {
		$field_id = 0;
	}

	return (int) apply_filters( 'bp_xprofile_nickname_field_id', $field_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_nickname_field_id' ) && ! function_exists( 'bp_xprofile_nickname_field_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_nickname_field_id()}.
	 *
	 * @deprecated Use bboss_xprofile_nickname_field_id() instead.
	 */
	function bp_xprofile_nickname_field_id( $no_fallback = false, $get_option = true ) {
		return bboss_xprofile_nickname_field_id( $no_fallback, $get_option );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return the field name for the Full Name xprofile field.
 *
 * @since BuddyPress 1.5.0
 *
 * @return string The field name.
 */
function bboss_xprofile_fullname_field_name() {
	$field_name = BBOSS_XPROFILE_FULLNAME_FIELD_NAME;

	/**
	 * Get the nickname field if is set
	 *
	 * @since BuddyBoss 1.0.0
	 */
	if ( $nickname_field_id = bboss_xprofile_nickname_field_id( true ) ) {
		$field_name = bboss_xprofile_get_field( $nickname_field_id )->name;
	}

	/**
	 * Filters the field name for the Full Name xprofile field.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param string $value BP_XPROFILE_FULLNAME_FIELD_NAME Full name field constant.
	 */
	return apply_filters( 'bp_xprofile_fullname_field_name', $field_name );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_fullname_field_name' ) && ! function_exists( 'bp_xprofile_fullname_field_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_fullname_field_name()}.
	 *
	 * @deprecated Use bboss_xprofile_fullname_field_name() instead.
	 */
	function bp_xprofile_fullname_field_name() {
		return bboss_xprofile_fullname_field_name();
	}
}
// @bbwt-com-end compat-layer


/**
 * Is rich text enabled for this profile field?
 *
 * By default, rich text is enabled for textarea fields and disabled for all other field types.
 *
 * @since BuddyPress 2.4.0
 *
 * @param int|null $field_id Optional. Default current field ID.
 * @return bool
 */
function bboss_xprofile_is_richtext_enabled_for_field( $field_id = null ) {
	if ( ! $field_id ) {
		$field_id = bboss_get_the_profile_field_id();
	}

	$field = bboss_xprofile_get_field( $field_id );

	$enabled = false;
	if ( $field instanceof BBoss_XProfile_Field ) {
		$enabled = (bool) $field->type_obj->supports_richtext;
	}

	/**
	 * Filters whether richtext is enabled for the given field.
	 *
	 * @since BuddyPress 2.4.0
	 *
	 * @param bool $enabled  True if richtext is enabled for the field, otherwise false.
	 * @param int  $field_id ID of the field.
	 */
	return apply_filters( 'bp_xprofile_is_richtext_enabled_for_field', $enabled, $field_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_is_richtext_enabled_for_field' ) && ! function_exists( 'bp_xprofile_is_richtext_enabled_for_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_is_richtext_enabled_for_field()}.
	 *
	 * @deprecated Use bboss_xprofile_is_richtext_enabled_for_field() instead.
	 */
	function bp_xprofile_is_richtext_enabled_for_field( $field_id = null ) {
		return bboss_xprofile_is_richtext_enabled_for_field( $field_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get visibility levels out of the $bp global.
 *
 * @since BuddyPress 1.6.0
 *
 * @return array
 */
function bboss_xprofile_get_visibility_levels() {

	/**
	 * Filters the visibility levels out of the $bp global.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param array $visibility_levels Array of visibility levels.
	 */
	return apply_filters( 'bp_xprofile_get_visibility_levels', bboss()->profile->visibility_levels );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_visibility_levels' ) && ! function_exists( 'bp_xprofile_get_visibility_levels' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_visibility_levels()}.
	 *
	 * @deprecated Use bboss_xprofile_get_visibility_levels() instead.
	 */
	function bp_xprofile_get_visibility_levels() {
		return bboss_xprofile_get_visibility_levels();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the ids of fields that are hidden for this displayed/loggedin user pair.
 *
 * This is the function primarily responsible for profile field visibility. It works by determining
 * the relationship between the displayed_user (ie the profile owner) and the current_user (ie the
 * profile viewer). Then, based on that relationship, we query for the set of fields that should
 * be excluded from the profile loop.
 *
 * @since BuddyPress 1.6.0
 *
 * @see BBoss_XProfile_Group::get()
 *   or if you have added your own custom levels.
 *
 * @param int $displayed_user_id The id of the user the profile fields belong to.
 * @param int $current_user_id   The id of the user viewing the profile. 0 resolves the viewer from
 *                               the current request; bboss_core_guest_viewer_id() forces the public,
 *                               logged-out view.
 * @return array An array of field ids that should be excluded from the profile query
 */
function bboss_xprofile_get_hidden_fields_for_user( $displayed_user_id = 0, $current_user_id = 0 ) {
	if ( ! $displayed_user_id ) {
		$displayed_user_id = bboss_displayed_user_id();
	}

	if ( ! $displayed_user_id ) {
		return array();
	}

	if ( ! $current_user_id ) {
		$current_user_id = bboss_loggedin_user_id();
	}

	// @todo - This is where you'd swap out for current_user_can() checks
	$hidden_levels = bboss_xprofile_get_hidden_field_types_for_user( $displayed_user_id, $current_user_id );
	$hidden_fields = bboss_xprofile_get_fields_by_visibility_levels( $displayed_user_id, $hidden_levels );

	/**
	 * Filters the ids of fields that are hidden for this displayed/loggedin user pair.
	 *
	 * @since BuddyPress 1.6.0
	 *
	 * @param array $hidden_fields     Array of hidden fields for the displayed/logged in user.
	 * @param int   $displayed_user_id ID of the displayed user.
	 * @param int   $current_user_id   ID of the current user. Can be bboss_core_guest_viewer_id() (-1),
	 *                                 an explicit "anonymous visitor" viewer used when the audience
	 *                                 is provably not a member. Test for a logged-out viewer with
	 *                                 that helper as well as with `empty()`, or a guest resolution
	 *                                 will take the logged-in branch of a listener.
	 */
	return apply_filters( 'bp_xprofile_get_hidden_fields_for_user', $hidden_fields, $displayed_user_id, $current_user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_hidden_fields_for_user' ) && ! function_exists( 'bp_xprofile_get_hidden_fields_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_hidden_fields_for_user()}.
	 *
	 * @deprecated Use bboss_xprofile_get_hidden_fields_for_user() instead.
	 */
	function bp_xprofile_get_hidden_fields_for_user( $displayed_user_id = 0, $current_user_id = 0 ) {
		return bboss_xprofile_get_hidden_fields_for_user( $displayed_user_id, $current_user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the visibility levels that should be hidden for this user pair.
 *
 * Field visibility is determined based on the relationship between the
 * logged-in user, the displayed user, and the visibility setting for the
 * current field. (See bboss_xprofile_get_hidden_fields_for_user().) This
 * utility function speeds up this matching by fetching the visibility levels
 * that should be hidden for the current user pair.
 *
 * @since BuddyPress 1.8.2
 *
 * @see bboss_xprofile_get_hidden_fields_for_user()
 *
 * @param int $displayed_user_id The id of the user the profile fields belong to.
 * @param int $current_user_id   The id of the user viewing the profile. 0 resolves the viewer from
 *                               the current request; bboss_core_guest_viewer_id() forces the public,
 *                               logged-out view.
 * @return array An array of visibility levels hidden to the current user.
 */
function bboss_xprofile_get_hidden_field_types_for_user( $displayed_user_id = 0, $current_user_id = 0 ) {

	// An explicit anonymous viewer - see bb_core_guest_viewer_id(). Checked before the
	// "logged in" branch because the sentinel is a non-empty ID and would otherwise be treated
	// as a member, and before bp_user_can() because it is not a real user row.
	if ( bboss_core_guest_viewer_id() === (int) $current_user_id ) {
		$hidden_levels = array( 'friends', 'loggedin', 'adminsonly' );

		// Current user is logged in.
	} elseif ( ! empty( $current_user_id ) ) {

		// The moderator override must be evaluated for the VIEWER ($current_user_id) - the same
		// identity the friendship branch below uses - not the global actor. They are the same on
		// every normal request, but a WP personal-data export runs as an administrator while asking
		// for a specific data subject's view: using the actor there would treat the admin as able to
		// see everyone's hidden fields and defeat the redaction. Keep bp_current_user_can() (with its
		// BP-specific filters) for the common viewer==actor path so nothing else changes.
		$viewer_can_moderate = ( bboss_loggedin_user_id() === (int) $current_user_id )
			? bboss_current_user_can( 'bp_moderate' )
			: bboss_user_can( (int) $current_user_id, 'bp_moderate' );

		// Nothing's private when viewing your own profile, or when the
		// current user is an admin.
		if ( (int) $displayed_user_id === (int) $current_user_id || $viewer_can_moderate ) {
			$hidden_levels = array();

			// If the current user and displayed user are friends, show all.
		} elseif ( bboss_is_active( 'friends' ) && bboss_friends_check_friendship( (int) $displayed_user_id, (int) $current_user_id ) ) {
			$hidden_levels = array( 'adminsonly' );

			// Current user is logged in but not friends, so exclude friends-only.
		} else {
			$hidden_levels = array( 'friends', 'adminsonly' );
		}

		// Current user is not logged in, so exclude friends-only, loggedin, and adminsonly.
	} else {
		$hidden_levels = array( 'friends', 'loggedin', 'adminsonly' );
	}

	/**
	 * Filters the visibility levels that should be hidden for this user pair.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param array $hidden_fields     Array of hidden fields for the displayed/logged in user.
	 * @param int   $displayed_user_id ID of the displayed user.
	 * @param int   $current_user_id   ID of the current user. Can be bboss_core_guest_viewer_id() (-1),
	 *                                 an explicit "anonymous visitor" viewer used when the audience
	 *                                 is provably not a member. Test for a logged-out viewer with
	 *                                 that helper as well as with `empty()`, or a guest resolution
	 *                                 will take the logged-in branch of a listener.
	 */
	return apply_filters( 'bp_xprofile_get_hidden_field_types_for_user', $hidden_levels, $displayed_user_id, $current_user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_hidden_field_types_for_user' ) && ! function_exists( 'bp_xprofile_get_hidden_field_types_for_user' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_hidden_field_types_for_user()}.
	 *
	 * @deprecated Use bboss_xprofile_get_hidden_field_types_for_user() instead.
	 */
	function bp_xprofile_get_hidden_field_types_for_user( $displayed_user_id = 0, $current_user_id = 0 ) {
		return bboss_xprofile_get_hidden_field_types_for_user( $displayed_user_id, $current_user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fetch an array of the xprofile fields that a given user has marked with certain visibility levels.
 *
 * @since BuddyPress 1.6.0
 *
 * @see bboss_xprofile_get_hidden_fields_for_user()
 *
 * @param int   $user_id The id of the profile owner.
 * @param array $levels  An array of visibility levels ('public', 'friends', 'loggedin', 'adminsonly' etc) to be
 *                       checked against.
 *
 * @return array $field_ids The fields that match the requested visibility levels for the given user.
 */
function bboss_xprofile_get_fields_by_visibility_levels( $user_id, $levels = array() ) {
	if ( ! is_array( $levels ) ) {
		$levels = (array) $levels;
	}

	$default_visibility_levels = BBoss_XProfile_Group::fetch_default_visibility_levels();

	if ( BBoss_XProfile_Visibility::user_data_exists( $user_id ) ) {

		// Get the field ids based on visibility.
		$field_ids = BBoss_XProfile_Visibility::get_user_field_ids_by_visibility_levels( $user_id, $levels );

		// Parse the user-provided visibility levels with the default levels, which may take precedence.
		foreach ( (array) $default_visibility_levels as $d_field_id => $defaults ) {

			// If the admin has forbidden custom visibility levels for this field, replace
			// the user-provided setting with the default specified by the admin.
			if (
				isset( $defaults['allow_custom'] ) &&
				isset( $defaults['default'] ) &&
				'disabled' === $defaults['allow_custom']
			) {

				// Custom level but disabled custom visibility and custom visibility is not specific level then unset field id.
				if (
					in_array( $d_field_id, $field_ids, true ) &&
					! in_array( $defaults['default'], $levels, true )
				) {
					unset( $field_ids[ $d_field_id ] );

					// Disabled custom visibility and custom visibility is in specific level add field id.
				} elseif ( in_array( $defaults['default'], $levels, true ) ) {
					$field_ids[ $d_field_id ] = $d_field_id;
				}
			}
		}

	} else {

		$user_visibility_levels = bboss_get_user_meta( $user_id, 'bp_xprofile_visibility_levels', true );
		if ( empty( $user_visibility_levels ) && ! is_array( $user_visibility_levels ) ) {
			$user_visibility_levels = array();
		}

		foreach ( (array) $default_visibility_levels as $d_field_id => $defaults ) {
			// If the admin has forbidden custom visibility levels for this field, replace
			// the user-provided setting with the default specified by the admin.
			if (
				isset( $defaults['allow_custom'] ) &&
				isset( $defaults['default'] ) &&
				(
					empty( $user_visibility_levels[ $d_field_id ] ) ||
					'disabled' === $defaults['allow_custom']
				)
			) {
				$user_visibility_levels[ $d_field_id ] = $defaults['default'];
			}
		}

		$field_ids = array();
		if ( ! empty( $user_visibility_levels ) ) {
			foreach ( (array) $user_visibility_levels as $field_id => $field_visibility ) {
				if ( in_array( $field_visibility, $levels, true ) ) {
					$field_ids[] = $field_id;
				}
			}
		}
	}

	// Never allow the Nickname field to be excluded.
	$nickname_field_id = bboss_xprofile_nickname_field_id();
	if ( in_array( $nickname_field_id, $field_ids ) ) {
		$key = array_search( $nickname_field_id, $field_ids );
		unset( $field_ids[ $key ] );
	}

	return $field_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_fields_by_visibility_levels' ) && ! function_exists( 'bp_xprofile_get_fields_by_visibility_levels' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_fields_by_visibility_levels()}.
	 *
	 * @deprecated Use bboss_xprofile_get_fields_by_visibility_levels() instead.
	 */
	function bp_xprofile_get_fields_by_visibility_levels( $user_id, $levels = array() ) {
		return bboss_xprofile_get_fields_by_visibility_levels( $user_id, $levels );
	}
}
// @bbwt-com-end compat-layer


/**
 * Narrow a matched set to the members who could have a profile field hidden from a viewer.
 *
 * The search-visibility filters have to decide, per matched member, whether the field their hit
 * came from is one this viewer may see. Resolving that is the expensive part, and it is only ever
 * interesting for a member who has actually restricted something: where nothing on the profile
 * carries a level this viewer is denied, bboss_xprofile_get_hidden_fields_for_user() returns an empty
 * list and the member is kept. Spending the candidate budget on the rest - and DROPPING whatever
 * sorted past it - discarded search results that no privacy rule applied to.
 *
 * "Could be hidden" follows bboss_xprofile_get_fields_by_visibility_levels() exactly, because that is
 * what the keep-test will ask. It has two branches and they treat a field's own default visibility
 * very differently:
 *
 * - A member with ANY row in the visibility table is resolved from those rows. A field they never
 *   set is simply NOT hidden - the default does not reach them.
 * - A member with no rows at all is resolved from the `bp_xprofile_visibility_levels` user meta,
 *   and there a field with no entry DOES fall back to the field's default.
 * - `allow_custom_visibility = 'disabled'` overrides both: the admin default replaces every
 *   member's own setting, so the field is restricted for the whole community.
 *
 * Over-inclusion is safe and under-inclusion is not, so every uncertain case is kept as a
 * candidate: a member returned here is still decided properly by the caller's keep-test, whereas a
 * member wrongly left out would be kept without being checked.
 *
 * Cost is proportional to the RESTRICTED population, not to the set handed in. Two queries answer
 * "who restricted something" and "who has any row at all" for the whole batch; the only per-member
 * read left is the user-meta fallback, and that is reached solely by members with no visibility row
 * - the pre-migration shape, not the populated one. An earlier revision primed a visibility memo
 * and a user-meta row for every id instead, which cost ~230 MB for 50,000 ids and so had to be
 * abandoned above a ceiling; the ceiling then propagated into the callers as a result cull, because
 * "cannot narrow" is indistinguishable from "narrowing does not apply" once it reaches them.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param array $user_ids Member IDs to narrow.
 * @param array $levels   Visibility levels hidden from this viewer. Defaults to every non-public
 *                        level unioned with whatever the site filters in, which is the widest
 *                        (safest) reading.
 * @return array|false|null Three distinct answers, and the callers must tell them apart:
 *                          - array, the subset that could have something hidden. Empty means
 *                            nobody can be, which is an authoritative "withhold nothing".
 *                          - null, the narrowing does not APPLY: a field's default is forced on the
 *                            whole community through 'disabled' custom visibility, so no candidate
 *                            set is smaller than the set handed in. The caller keeps all of it.
 *                          - false, the narrowing could not be RESOLVED: a read failed. The caller
 *                            must fail closed, and must not read this as a narrowing or as a reason
 *                            to serve a truncated set.
 */
function bboss_xprofile_filter_possible_hidden_users( $user_ids, $levels = array() ) {
	global $wpdb;

	$user_ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $user_ids ) ) ) );

	if ( empty( $user_ids ) || ! bboss_is_active( 'xprofile' ) || ! class_exists( 'BBoss_XProfile_Visibility' ) ) {
		return null;
	}

	$levels = array_values( array_filter( array_map( 'strval', (array) $levels ) ) );

	if ( empty( $levels ) ) {
		// Union, never replace: `bp_xprofile_get_hidden_field_types_for_user` is the released,
		// filterable answer to this question, and a site that adds a level there has its name
		// fields redacted by that level - so a member holding it has to stay a candidate. Unioned
		// rather than substituted so a listener that REMOVES a level cannot narrow this set and
		// widen the leak. Resolved for the logged-out viewer, the widest audience and the one this
		// default stands in for.
		$levels = array_values(
			array_filter(
				array_unique(
					array_merge(
						array( 'friends', 'loggedin', 'adminsonly' ),
						array_map( 'strval', (array) bboss_xprofile_get_hidden_field_types_for_user( 0, bboss_core_guest_viewer_id() ) )
					)
				)
			)
		);
	}

	$table = BBoss_XProfile_Visibility::get_visibility_table_name();

	if ( empty( $table ) ) {
		return false;
	}

	// Does any field fall back to a level this viewer is denied? Read live -
	// fetch_default_visibility_levels() is object-cached and dropped when a field is saved, so a
	// changed default is picked up without a second memo to invalidate.
	$default_reaches_unset_fields = false;

	foreach ( (array) BBoss_XProfile_Group::fetch_default_visibility_levels() as $defaults ) {
		if ( ! isset( $defaults['default'] ) || ! in_array( $defaults['default'], $levels, true ) ) {
			continue;
		}

		// The admin default replaces every member's own setting on BOTH branches, so the field is
		// restricted community-wide and no candidate set is smaller than the whole match set.
		if ( isset( $defaults['allow_custom'] ) && 'disabled' === $defaults['allow_custom'] ) {
			return null;
		}

		$default_reaches_unset_fields = true;
	}

	$quoted_levels = implode(
		',',
		array_map(
			function ( $level ) use ( $wpdb ) {
				return $wpdb->prepare( '%s', $level );
			},
			$levels
		)
	);

	$candidates = array();

	// Members with no visibility row at all: the user-meta branch, where an unset field falls back
	// to the field default. Accumulated chunk by chunk below rather than derived at the end from a
	// materialised "who has a row" set - see the chunk loop for why that set must never be built.
	$no_rows = array();

	// A missing visibility table is not an error and must not be answered like one: it is the
	// pre-migration shape of this install, where NO member has a row and every member's visibility
	// resolves from the `bp_xprofile_visibility_levels` user meta - exactly what
	// BB_XProfile_Visibility::user_data_exists() reports for such a site. Skipping the two reads
	// below leaves every id in the no-row branch, which is the correct and complete answer there.
	//
	// A probe that FAILED is the opposite case and reports null: the table may be there and full of
	// restricting rows, so carrying on as if it were absent would narrow this set with rows that
	// were never read. Fail closed instead, the same way a failed read of the table itself does.
	$visibility_table_exists = BBoss_XProfile_Visibility::visibility_table_exists();

	if ( is_null( $visibility_table_exists ) ) {
		return false;
	}

	if ( $visibility_table_exists ) {
		// Chunked, and the "who has a row" answer consumed inside the chunk rather than collected.
		//
		// Both reads are bounded by the set handed in, and that set is the CALLER'S WHOLE MATCH SET
		// - bb_xprofile_filter_field_search_matches() passes every member a profile-field search
		// matched, before pagination, on a request an anonymous visitor can issue. Unchunked, a
		// 70,000-member match sent these two statements at 410 KB each.
		//
		// Chunking alone would not have been enough. The second read returns one row per member who
		// has a row, and on a migrated community that is EVERY member - 70,470 of 70,452 here - so
		// collecting it across chunks rebuilds the same 70,000-entry PHP array the chunking was
		// meant to avoid, just in 71 instalments. The rows exist only to work out which ids have no
		// row, and that is a question about the chunk, so it is answered and discarded per chunk.
		// What survives the loop is $candidates (bounded by the restricted population - 19 members
		// of 70,452 here) and $no_rows (bounded by the unmigrated remainder, which the per-member
		// meta read below walks anyway).
		foreach ( array_chunk( $user_ids, 1000 ) as $id_chunk ) {
			$ids_sql = implode( ',', $id_chunk );

			// One read answers both questions this loop asks. A returned row means the member HAS a
			// visibility row, which is what decides the branch
			// bp_xprofile_get_fields_by_visibility_levels() will take for them; the aggregate says
			// whether any of their rows sits at a level hidden from this viewer, which is what makes
			// them a candidate. Asked together rather than as two statements because they are two
			// questions about the same rows: it halves the round trips on a large match set, and it
			// removes the window in which a concurrent visibility write could land between a
			// "restricted" read and a separate "has a row" read and have the two disagree about the
			// same member.
			//
			// Not through the per-member memo: the memo answers the same question, but filling it
			// for the batch also stores an entry per id and pulled a user-meta cache fill alongside
			// it, and that pair - not the query - is what forced the abandoned ceiling.
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- levels are prepared above, ids are ints.
			$rows = $wpdb->get_results(
				"SELECT user_id, MAX( CASE WHEN value IN ( {$quoted_levels} ) THEN 1 ELSE 0 END ) AS bb_restricted FROM {$table} WHERE user_id IN ( {$ids_sql} ) GROUP BY user_id"
			);

			// A failed query must be reported as "could not resolve", never read as "nobody
			// restricted anything". It cannot be detected from $rows: wpdb::get_results()
			// initialises its return and an error and an empty result set are indistinguishable in
			// it. Ask $wpdb directly - wpdb::query() clears last_error through flush() before every
			// query, so this reports on the query just issued. Getting this wrong is not a degraded
			// search, it is the leak: both callers treat an array as an authoritative narrowing, and
			// the field-search one returns the whole matched set unfiltered when it comes back
			// empty.
			//
			// Checked per chunk, so a failure on chunk 40 of 71 fails closed rather than returning
			// the 39 chunks that happened to succeed as if they were the whole answer.
			if ( ! empty( $wpdb->last_error ) ) {
				return false;
			}

			$with_rows = array();

			foreach ( (array) $rows as $row ) {
				$row_user_id               = (int) $row->user_id;
				$with_rows[ $row_user_id ] = true;

				if ( ! empty( $row->bb_restricted ) ) {
					$candidates[ $row_user_id ] = true;
				}
			}

			foreach ( $id_chunk as $user_id ) {
				if ( isset( $with_rows[ $user_id ] ) ) {
					continue;
				}

				$no_rows[] = $user_id;
			}

			unset( $rows, $with_rows );
		}
	} else {
		// No table means no member has a row, so every id takes the user-meta branch - the same
		// answer the per-id loop above produces when both reads come back empty.
		$no_rows = $user_ids;
	}

	if ( ! empty( $no_rows ) ) {
		if ( $default_reaches_unset_fields ) {
			// The default alone makes every one of them a candidate, so no read is needed at all.
			foreach ( $no_rows as $user_id ) {
				$candidates[ $user_id ] = true;
			}
		} else {
			// Chunked because update_meta_cache() builds an IN () list and a cache fill
			// proportional to the batch handed to it.
			foreach ( array_chunk( $no_rows, 1000 ) as $prime_chunk ) {
				update_meta_cache( 'user', $prime_chunk );

				foreach ( $prime_chunk as $user_id ) {
					$stored = bboss_get_user_meta( $user_id, 'bp_xprofile_visibility_levels', true );

					if ( is_array( $stored ) && array_intersect( $levels, array_map( 'strval', array_values( $stored ) ) ) ) {
						$candidates[ $user_id ] = true;
					}
				}
			}
		}
	}

	return array_map( 'intval', array_keys( $candidates ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_filter_possible_hidden_users' ) && ! function_exists( 'bb_xprofile_filter_possible_hidden_users' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_filter_possible_hidden_users()}.
	 *
	 * @deprecated Use bboss_xprofile_filter_possible_hidden_users() instead.
	 */
	function bb_xprofile_filter_possible_hidden_users( $user_ids, $levels = array() ) {
		return bboss_xprofile_filter_possible_hidden_users( $user_ids, $levels );
	}
}
// @bbwt-com-end compat-layer


/**
 * Prime the caches bboss_xprofile_get_hidden_fields_for_user() reads, for a batch of users.
 *
 * Resolving one member's hidden fields costs up to three uncached reads: the
 * BBoss_XProfile_Visibility::user_data_exists() probe, the field-ids lookup for the viewer's hidden
 * level set, and - for members with no visibility row - the `bp_xprofile_visibility_levels` user
 * meta. Anything that resolves visibility once per row (a member loop, an activity stream, a
 * member search re-testing its matches) therefore pays that per member. This fills all three for
 * the whole batch in a handful of queries.
 *
 * Purely a query-count optimisation: every cache filled here is one the single-user path already
 * consults, so nothing about the answer changes. Where a key cannot be predicted - a site that
 * filters the hidden level set to something other than what this computes - the per-user call
 * simply misses the memo and behaves exactly as it does today.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param array $user_ids  User IDs whose hidden fields are about to be resolved.
 * @param int   $viewer_id Optional. Viewer the visibility will be evaluated for. Defaults to the
 *                         current viewer, which is what the per-user calls will use.
 */
function bboss_xprofile_prime_hidden_fields_for_users( $user_ids, $viewer_id = 0 ) {
	$user_ids = array_filter( array_map( 'intval', (array) $user_ids ) );

	if ( empty( $user_ids ) || ! bboss_is_active( 'xprofile' ) || ! class_exists( 'BBoss_XProfile_Visibility' ) ) {
		return;
	}

	if ( empty( $viewer_id ) ) {
		$viewer_id = bboss_core_get_viewer_user_id();
	}

	// Chunked, because both reads below build an `IN ( … )` list and an object-cache fill in
	// proportion to the batch handed to them, and the batch here is the caller's whole match set -
	// not a budgeted candidate set. Unchunked, a 70,000-member match produced a single 823 KB
	// statement. The sibling primer in bb_xprofile_filter_possible_hidden_users() already chunks at
	// the same size; this one was missed.
	foreach ( array_chunk( $user_ids, 1000 ) as $prime_chunk ) {
		// (a) The "does this member have any visibility row at all" probe, which decides which of
		// the two branches below bp_xprofile_get_fields_by_visibility_levels() takes.
		BBoss_XProfile_Visibility::prime_user_data_exists_cache( $prime_chunk );

		// (b) The user-meta branch, taken by every member who has no visibility row - on a
		// community that has never used custom visibility that is ALL of them. update_meta_cache()
		// queries only the ids the object cache does not already hold.
		update_meta_cache( 'user', $prime_chunk );
	}

	// (c) The field-ids memo, primed per distinct hidden-level set. The level set is read from
	// bp_xprofile_get_hidden_field_types_for_user() per user rather than re-derived here, so a
	// site that filters those levels still gets keys that match what the loop will ask for.
	$by_levels = array();
	foreach ( $user_ids as $user_id ) {
		$levels = (array) bboss_xprofile_get_hidden_field_types_for_user( $user_id, $viewer_id );

		if ( empty( $levels ) ) {
			// Self or a moderator: the getter returns before it queries.
			continue;
		}

		sort( $levels );
		$by_levels[ implode( ',', $levels ) ][] = $user_id;
	}

	foreach ( $by_levels as $levels => $grouped_ids ) {
		// Chunked for the same reason as the two reads above: on a community that has never used
		// custom visibility every member shares one level set, so $grouped_ids is the whole match
		// set and this built the single largest statement of the three.
		foreach ( array_chunk( $grouped_ids, 1000 ) as $level_chunk ) {
			BBoss_XProfile_Visibility::prime_field_ids_cache( $level_chunk, explode( ',', $levels ) );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_prime_hidden_fields_for_users' ) && ! function_exists( 'bb_xprofile_prime_hidden_fields_for_users' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_prime_hidden_fields_for_users()}.
	 *
	 * @deprecated Use bboss_xprofile_prime_hidden_fields_for_users() instead.
	 */
	function bb_xprofile_prime_hidden_fields_for_users( $user_ids, $viewer_id = 0 ) {
		return bboss_xprofile_prime_hidden_fields_for_users( $user_ids, $viewer_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Formats datebox field values passed through a POST request.
 *
 * @since BuddyPress 2.8.0
 *
 * @param int $field_id The id of the current field being looped through.
 * @return void This function only changes the global $_POST that should contain
 *              the datebox data.
 */
function bboss_xprofile_maybe_format_datebox_post_data( $field_id ) {
	if ( ! isset( $_POST[ 'field_' . $field_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by the calling handlers: xprofile_screen_edit_profile(), BP_XProfile_User_Admin::user_admin_load(), bp_core_screen_signup().
		if ( ! empty( $_POST[ 'field_' . $field_id . '_day' ] ) && ! empty( $_POST[ 'field_' . $field_id . '_month' ] ) && ! empty( $_POST[ 'field_' . $field_id . '_year' ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by the calling handlers: xprofile_screen_edit_profile(), BP_XProfile_User_Admin::user_admin_load(), bp_core_screen_signup().
			// Concatenate the values.
			$date_value = sanitize_text_field( wp_unslash( $_POST[ 'field_' . $field_id . '_day' ] ) ) . ' ' . sanitize_text_field( wp_unslash( $_POST[ 'field_' . $field_id . '_month' ] ) ) . ' ' . sanitize_text_field( wp_unslash( $_POST[ 'field_' . $field_id . '_year' ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked by the calling handlers: xprofile_screen_edit_profile(), BP_XProfile_User_Admin::user_admin_load(), bp_core_screen_signup().

			$timestamp = strtotime( $date_value );

			// Check that the concatenated value can be turned into a timestamp.
			if ( false !== $timestamp ) {

				// Add the timestamp to the global $_POST that should contain the datebox data.
				$_POST[ 'field_' . $field_id ] = gmdate( 'Y-m-d H:i:s', $timestamp );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_maybe_format_datebox_post_data' ) && ! function_exists( 'bp_xprofile_maybe_format_datebox_post_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_maybe_format_datebox_post_data()}.
	 *
	 * @deprecated Use bboss_xprofile_maybe_format_datebox_post_data() instead.
	 */
	function bp_xprofile_maybe_format_datebox_post_data( $field_id ) {
		return bboss_xprofile_maybe_format_datebox_post_data( $field_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Determine a user's "mentionname", the name used for that user in @-mentions.
 *
 * @since BuddyPress 1.9.0
 *
 * @param int|string $user_id ID of the user to get @-mention name for.
 * @return string $mentionname User name appropriate for @-mentions.
 */
function bboss_activity_get_user_mentionname( $user_id ) {
	$mentionname = '';

	$userdata = bboss_core_get_core_userdata( $user_id );

	if ( $userdata ) {
		if ( bboss_is_username_compatibility_mode() ) {
			$mentionname = str_replace( ' ', '-', $userdata->user_login );
		} else {
			$mentionname = get_user_meta( $userdata->ID, 'nickname', true );
		}
	}

	return $mentionname;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_activity_get_user_mentionname' ) && ! function_exists( 'bp_activity_get_user_mentionname' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_activity_get_user_mentionname()}.
	 *
	 * @deprecated Use bboss_activity_get_user_mentionname() instead.
	 */
	function bp_activity_get_user_mentionname( $user_id ) {
		return bboss_activity_get_user_mentionname( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Options for at mention js script
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_at_mention_default_options() {
	return apply_filters(
		'bp_at_mention_js_options',
		array(
			'selectors'     => array( '.bp-suggestions', '#comments form textarea', '.wp-editor-area', '.bbp-the-content' ),
			'insert_tpl'    => '@${ID}',
			'display_tpl'   => '<li data-value="@${ID}"><img src="${image}" /><span class="username">@${ID}</span><small>${name}</small></li>',
			'extra_options' => array(),
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_at_mention_default_options' ) && ! function_exists( 'bp_at_mention_default_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_at_mention_default_options()}.
	 *
	 * @deprecated Use bboss_at_mention_default_options() instead.
	 */
	function bp_at_mention_default_options() {
		return bboss_at_mention_default_options();
	}
}
// @bbwt-com-end compat-layer


/**
 * Social Networks xprofile field provider.
 *
 * @since BuddyBoss 1.0.0
 *
 * @return array
 */
function bboss_xprofile_social_network_provider() {

	$options = array();

	$options[] = (object) array(
		'id'                => 1,
		'is_default_option' => false,
		'name'              => __( 'Facebook', 'buddyboss' ),
		'value'             => 'facebook',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path fill="#333" d="M16 0c-8.8 0-16 7.2-16 16s7.2 16 16 16c8.8 0 16-7.2 16-16s-7.2-16-16-16v0zM20.192 10.688h-1.504c-1.184 0-1.376 0.608-1.376 1.408v1.792h2.784l-0.384 2.816h-2.4v7.296h-2.912v-7.296h-2.496v-2.816h2.496v-2.080c-0.096-2.496 1.408-3.808 3.616-3.808 0.992 0 1.888 0.096 2.176 0.096v2.592z"></path></svg>',
	);
	$options[] = (object) array(
		'id'                => 2,
		'is_default_option' => false,
		'name'              => __( 'Flickr', 'buddyboss' ),
		'value'             => 'flickr',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path fill="#333" d="M16 0c-8.837 0-16 7.212-16 16.109s7.163 16.109 16 16.109 16-7.212 16-16.109-7.163-16.109-16-16.109zM9 21c-2.761 0-5-2.239-5-5s2.239-5 5-5 5 2.239 5 5c0 2.761-2.239 5-5 5zM23 21c-2.761 0-5-2.239-5-5s2.239-5 5-5 5 2.239 5 5c0 2.761-2.239 5-5 5z"></path></svg>',
	);
	$options[] = (object) array(
		'id'                => 4,
		'is_default_option' => false,
		'name'              => __( 'Instagram', 'buddyboss' ),
		'value'             => 'instagram',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path fill="#333" d="M16 19.104c-1.696 0-3.104-1.408-3.104-3.104 0-1.728 1.408-3.104 3.104-3.104 1.728 0 3.104 1.376 3.104 3.104 0 1.696-1.376 3.104-3.104 3.104zM19.616 12.896c-0.32 0-0.512-0.192-0.416-0.384v-2.208c0-0.192 0.192-0.416 0.416-0.416h2.176c0.224 0 0.416 0.224 0.416 0.416v2.208c0 0.192-0.192 0.384-0.416 0.384h-2.176zM16 0c-8.8 0-16 7.2-16 16s7.2 16 16 16c8.8 0 16-7.2 16-16s-7.2-16-16-16v0zM24 22.112c0 0.992-0.896 1.888-1.888 1.888h-12.224c-0.992 0-1.888-0.8-1.888-1.888v-12.224c0-1.088 0.896-1.888 1.888-1.888h12.224c0.992 0 1.888 0.8 1.888 1.888v12.224zM20.896 16c0 2.688-2.208 4.896-4.896 4.896s-4.896-2.208-4.896-4.896c0-0.416 0.096-0.896 0.192-1.312h-1.504v7.008c0 0.192 0.224 0.416 0.416 0.416h11.488c0.192 0 0.416-0.224 0.416-0.416v-7.008h-1.504c0.192 0.416 0.288 0.896 0.288 1.312z"></path></svg>',
	);
	$options[] = (object) array(
		'id'                => 5,
		'is_default_option' => false,
		'name'              => __( 'LinkedIn', 'buddyboss' ),
		'value'             => 'linkedIn',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#333" d="M10 0.4c-5.302 0-9.6 4.298-9.6 9.6s4.298 9.6 9.6 9.6 9.6-4.298 9.6-9.6-4.298-9.6-9.6-9.6zM7.65 13.979h-1.944v-6.256h1.944v6.256zM6.666 6.955c-0.614 0-1.011-0.435-1.011-0.973 0-0.549 0.409-0.971 1.036-0.971s1.011 0.422 1.023 0.971c0 0.538-0.396 0.973-1.048 0.973zM14.75 13.979h-1.944v-3.467c0-0.807-0.282-1.355-0.985-1.355-0.537 0-0.856 0.371-0.997 0.728-0.052 0.127-0.065 0.307-0.065 0.486v3.607h-1.945v-4.26c0-0.781-0.025-1.434-0.051-1.996h1.689l0.089 0.869h0.039c0.256-0.408 0.883-1.010 1.932-1.010 1.279 0 2.238 0.857 2.238 2.699v3.699z"></path></svg>',
	);
	$options[] = (object) array(
		'id'                => 6,
		'is_default_option' => false,
		'name'              => __( 'Medium', 'buddyboss' ),
		'value'             => 'medium',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 28 28"><path fill="#333" d="M9.328 6.578v18.328c0 0.484-0.234 0.938-0.766 0.938-0.187 0-0.359-0.047-0.516-0.125l-7.266-3.641c-0.438-0.219-0.781-0.781-0.781-1.25v-17.813c0-0.391 0.187-0.75 0.609-0.75 0.25 0 0.469 0.125 0.688 0.234l7.984 4c0.016 0.016 0.047 0.063 0.047 0.078zM10.328 8.156l8.344 13.531-8.344-4.156v-9.375zM28 8.437v16.469c0 0.516-0.297 0.875-0.812 0.875-0.266 0-0.516-0.078-0.734-0.203l-6.891-3.437zM27.953 6.563c0 0.063-8.078 13.172-8.703 14.172l-6.094-9.906 5.063-8.234c0.172-0.281 0.484-0.438 0.812-0.438 0.141 0 0.281 0.031 0.406 0.094l8.453 4.219c0.031 0.016 0.063 0.047 0.063 0.094z"></path></svg>',
	);
	$options[] = (object) array(
		'id'                => 7,
		'is_default_option' => false,
		'name'              => __( 'Meetup', 'buddyboss' ),
		'value'             => 'meetup',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path fill="#333" d="M31.971 26.984c-0.405-2.575-5.165-0.592-5.461-3.412-0.417-3.997 5.533-12.612 5.063-15.963-0.417-3.007-2.455-3.64-4.22-3.675-1.712-0.027-2.164 0.243-2.744 0.58-0.337 0.195-0.816 0.58-1.483-0.055-0.445-0.424-0.743-0.715-1.207-1.092-0.243-0.189-0.621-0.432-1.26-0.527-0.635-0.095-1.464 0-1.989 0.223-0.527 0.229-0.936 0.621-1.368 0.999-0.431 0.377-1.529 1.597-2.548 1.145-0.447-0.193-1.944-0.941-3.029-1.407-2.084-0.903-5.096 0.56-6.181 2.488-1.617 2.865-4.8 14.137-5.285 15.62-1.079 3.336 1.376 6.053 4.679 5.899 1.403-0.068 2.333-0.573 3.216-2.184 0.512-0.924 5.305-13.449 5.664-14.057 0.263-0.431 1.125-1.004 1.853-0.633 0.735 0.377 0.883 1.159 0.775 1.895-0.181 1.193-3.559 8.839-3.695 9.7-0.216 1.471 0.479 2.285 2.009 2.365 1.045 0.055 2.089-0.316 2.912-1.88 0.465-0.869 5.799-11.555 6.269-12.269 0.52-0.781 0.937-1.039 1.471-1.011 0.412 0.020 1.065 0.128 0.904 1.355-0.163 1.207-4.457 9.040-4.901 10.961-0.608 2.569 0.803 5.165 3.121 6.304 1.483 0.728 7.96 1.968 7.436-1.369z"></path></svg>',
	);
	$options[] = (object) array(
		'id'                => 8,
		'is_default_option' => false,
		'name'              => __( 'Pinterest', 'buddyboss' ),
		'value'             => 'pinterest',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 28"><path fill="#333" d="M24 14c0 6.625-5.375 12-12 12-1.188 0-2.312-0.172-3.406-0.5 0.453-0.719 0.969-1.641 1.219-2.562 0 0 0.141-0.531 0.844-3.297 0.406 0.797 1.625 1.5 2.922 1.5 3.859 0 6.484-3.516 6.484-8.234 0-3.547-3.016-6.875-7.609-6.875-5.688 0-8.563 4.094-8.563 7.5 0 2.063 0.781 3.906 2.453 4.594 0.266 0.109 0.516 0 0.594-0.313 0.063-0.203 0.187-0.734 0.25-0.953 0.078-0.313 0.047-0.406-0.172-0.672-0.484-0.578-0.797-1.313-0.797-2.359 0-3.031 2.266-5.75 5.906-5.75 3.219 0 5 1.969 5 4.609 0 3.453-1.531 6.375-3.813 6.375-1.25 0-2.188-1.031-1.891-2.312 0.359-1.516 1.062-3.156 1.062-4.25 0-0.984-0.531-1.813-1.625-1.813-1.281 0-2.312 1.328-2.312 3.109 0 0 0 1.141 0.391 1.906-1.313 5.563-1.547 6.531-1.547 6.531-0.219 0.906-0.234 1.922-0.203 2.766-4.234-1.859-7.187-6.078-7.187-11 0-6.625 5.375-12 12-12s12 5.375 12 12z"></path></svg>',
	);
	$options[] = (object) array(
		'id'                => 9,
		'is_default_option' => false,
		'name'              => __( 'Quora', 'buddyboss' ),
		'value'             => 'quora',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 28 28"><path fill="#333" d="M19.609 12.297c0-6.516-2.031-9.859-6.797-9.859-4.688 0-6.719 3.344-6.719 9.859 0 6.484 2.031 9.797 6.719 9.797 0.75 0 1.422-0.078 2.047-0.266v0c-0.969-1.906-2.109-3.828-4.328-3.828-0.422 0-0.844 0.063-1.234 0.25l-0.766-1.516c0.922-0.797 2.406-1.422 4.312-1.422 2.984 0 4.5 1.437 5.719 3.266 0.703-1.563 1.047-3.672 1.047-6.281zM25.703 22.172h1.828c0.109 1.125-0.453 5.828-5.563 5.828-3.094 0-4.719-1.797-5.953-3.891v0c-1.016 0.281-2.109 0.422-3.203 0.422-6.25 0-12.359-4.984-12.359-12.234 0-7.313 6.125-12.297 12.359-12.297 6.359 0 12.406 4.953 12.406 12.297 0 4.094-1.906 7.422-4.672 9.562 0.891 1.344 1.813 2.234 3.094 2.234 1.406 0 1.969-1.078 2.063-1.922z"></path></svg>',
	);
	$options[] = (object) array(
		'id'                => 10,
		'is_default_option' => false,
		'name'              => __( 'Reddit', 'buddyboss' ),
		'value'             => 'reddit',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 28 28"><path fill="#333" d="M17.109 18.234c0.141 0.141 0.141 0.359 0 0.484-0.891 0.891-2.609 0.969-3.109 0.969s-2.219-0.078-3.109-0.969c-0.141-0.125-0.141-0.344 0-0.484 0.125-0.125 0.344-0.125 0.469 0 0.562 0.578 1.781 0.766 2.641 0.766s2.063-0.187 2.641-0.766c0.125-0.125 0.344-0.125 0.469 0zM12.313 15.406c0 0.766-0.625 1.391-1.391 1.391-0.781 0-1.406-0.625-1.406-1.391 0-0.781 0.625-1.406 1.406-1.406 0.766 0 1.391 0.625 1.391 1.406zM18.484 15.406c0 0.766-0.625 1.391-1.406 1.391-0.766 0-1.391-0.625-1.391-1.391 0-0.781 0.625-1.406 1.391-1.406 0.781 0 1.406 0.625 1.406 1.406zM22.406 13.531c0-1.031-0.844-1.859-1.875-1.859-0.531 0-1 0.219-1.344 0.562-1.266-0.875-2.969-1.437-4.859-1.5l0.984-4.422 3.125 0.703c0 0.766 0.625 1.391 1.391 1.391 0.781 0 1.406-0.641 1.406-1.406s-0.625-1.406-1.406-1.406c-0.547 0-1.016 0.328-1.25 0.781l-3.453-0.766c-0.172-0.047-0.344 0.078-0.391 0.25l-1.078 4.875c-1.875 0.078-3.563 0.641-4.828 1.516-0.344-0.359-0.828-0.578-1.359-0.578-1.031 0-1.875 0.828-1.875 1.859 0 0.75 0.438 1.375 1.062 1.687-0.063 0.281-0.094 0.578-0.094 0.875 0 2.969 3.344 5.375 7.453 5.375 4.125 0 7.469-2.406 7.469-5.375 0-0.297-0.031-0.609-0.109-0.891 0.609-0.313 1.031-0.938 1.031-1.672zM28 14c0 7.734-6.266 14-14 14s-14-6.266-14-14 6.266-14 14-14 14 6.266 14 14z"></path></svg>',
	);
	$options[] = (object) array(
		'id'                => 11,
		'is_default_option' => false,
		'name'              => __( 'Snapchat', 'buddyboss' ),
		'value'             => 'snapchat',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"><path d="M12 0c-6.627 0-12 5.373-12 12s5.373 12 12 12 12-5.373 12-12-5.373-12-12-12zm5.126 16.475c-.057.077-.103.4-.178.655-.086.295-.356.262-.656.203-.437-.085-.827-.109-1.281-.034-.785.131-1.601 1.292-2.969 1.292-1.472 0-2.238-1.156-3.054-1.292-.832-.138-1.31.084-1.597.084-.221 0-.307-.135-.34-.247-.074-.251-.12-.581-.178-.66-.565-.087-1.84-.309-1.873-.878-.008-.148.096-.279.243-.303 1.872-.308 3.063-2.419 2.869-2.877-.138-.325-.735-.442-.986-.541-.648-.256-.739-.55-.7-.752.053-.28.395-.468.68-.468.275 0 .76.367 1.138.158-.055-.982-.194-2.387.156-3.171.667-1.496 2.129-2.236 3.592-2.236 1.473 0 2.946.75 3.608 2.235.349.783.212 2.181.156 3.172.357.197.799-.167 1.107-.167.302 0 .712.204.719.545.005.267-.233.497-.708.684-.255.101-.848.217-.986.541-.198.468 1.03 2.573 2.869 2.876.146.024.251.154.243.303-.033.569-1.314.791-1.874.878z"/></svg>',
	);
	$options[] = (object) array(
		'id'                => 12,
		'is_default_option' => false,
		'name'              => __( 'Telegram', 'buddyboss' ),
		'value'             => 'telegram',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 2000 2000"><g fill="#333" transform="matrix(0.10801485,0,0,-0.10804828,-68.2169,2112.9105)"><path d="M 9680,19553 C 8348,19524 7000,19183 5730,18554 4664,18027 3741,17331 3029,16520 2267,15650 1708,14741 1295,13700 1016,12998 825,12287 721,11570 609,10796 602,9963 701,9170 895,7612 1551,5987 2501,4710 2989,4053 3482,3554 4165,3023 5450,2027 7020,1358 8610,1130 c 484,-69 716,-85 1280,-85 477,0 563,4 930,41 1173,117 2426,511 3535,1110 837,451 1651,1068 2209,1673 999,1083 1678,2232 2129,3606 591,1800 606,3697 43,5510 -173,559 -328,930 -620,1490 -539,1035 -1238,1989 -1882,2572 -1057,956 -2188,1616 -3514,2051 -985,324 -2018,478 -3040,455 z m 4495,-5612 c 28,-14 81,-55 118,-92 115,-114 153,-230 144,-436 -4,-108 -68,-414 -771,-3723 -421,-1983 -778,-3651 -792,-3707 -106,-428 -321,-562 -684,-424 -126,48 -12,-34 -2045,1475 -214,159 -394,289 -401,290 -6,1 -258,-237 -559,-529 -301,-291 -582,-556 -624,-587 -128,-97 -288,-168 -378,-168 -18,0 -33,5 -33,10 0,17 180,2323 183,2342 1,9 457,432 1012,940 556,508 1529,1397 2163,1976 633,579 1159,1066 1167,1082 36,70 6,103 -98,108 -67,3 -77,1 -147,-35 -41,-22 -739,-458 -1550,-969 C 8047,9709 7059,9088 7042,9083 c -10,-2 -535,154 -1168,347 -632,193 -1186,362 -1230,376 -104,31 -195,90 -230,151 -71,120 -1,279 172,393 100,66 167,93 989,410 402,155 984,380 1295,500 311,120 1011,390 1555,600 545,210 1661,641 2480,957 820,316 1744,673 2055,793 311,120 619,239 685,265 210,81 267,95 380,92 82,-2 109,-6 150,-26 z" /></g></svg>',
	);
	$options[] = (object) array(
		'id'                => 13,
		'is_default_option' => false,
		'name'              => __( 'Tumblr', 'buddyboss' ),
		'value'             => 'tumblr',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#333" d="M10 0.4c-5.302 0-9.6 4.298-9.6 9.6s4.298 9.6 9.6 9.6 9.6-4.298 9.6-9.6-4.298-9.6-9.6-9.6zM12.577 14.141c-0.393 0.188-0.748 0.318-1.066 0.395-0.318 0.074-0.662 0.113-1.031 0.113-0.42 0-0.791-0.055-1.114-0.162s-0.598-0.26-0.826-0.459c-0.228-0.197-0.386-0.41-0.474-0.633-0.088-0.225-0.132-0.549-0.132-0.973v-3.262h-1.016v-1.314c0.359-0.119 0.67-0.289 0.927-0.512 0.257-0.221 0.464-0.486 0.619-0.797s0.263-0.707 0.322-1.185h1.307v2.35h2.18v1.458h-2.18v2.385c0 0.539 0.028 0.885 0.085 1.037 0.056 0.154 0.161 0.275 0.315 0.367 0.204 0.123 0.437 0.185 0.697 0.185 0.466 0 0.928-0.154 1.388-0.461v1.468z"></path></svg>',
	);
	$options[] = (object) array(
		'id'                => 14,
		'is_default_option' => false,
		'name'              => __( 'Twitch', 'buddyboss' ),
		'value'             => 'twitch',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 333334 333334" fill-rule="evenodd" clip-rule="evenodd"><path fill="#333" d="M166667 0c92047 0 166667 74620 166667 166667s-74620 166667-166667 166667S0 258714 0 166667 74620 0 166667 0zm-55369 98779v105771h35251v20048c545-519 851-797 1144-1090 5944-5930 11904-11845 17813-17811 843-851 1685-1196 2882-1192 12319 40 24639 48 36958-24 905-5 2030-472 2674-1108 7680-7575 15274-15237 22935-22831 859-851 1170-1700 1169-2885-30-25681-22-51361-22-77043v-1836H111299zm95369 75234h-14630v-44767h14630v44767zm-40077-44764v44706h-14896v-44706h14896zm-40007 120108v-19807H86463c-40-830-98-1472-98-2115-4-37267-4-74534 18-111802 1-1078 192-2200 529-3224 2956-8996 5991-17968 8931-26969 381-1166 861-1584 2105-1596h60c49098 38 98194 33 147291 33 481-1 963 0 1647 0v2079c0 32119-8 64237 29 96356v63c-11 1306-409 2217-1339 3143-14244 14187-28460 28404-42648 42649-941 945-1864 1340-3205 1331-8642-61-17285 9-25927-67-1656-15-2839 418-4017 1622-5701 5827-11486 11572-17287 17300-551 545-1418 1083-2144 1090-3620 35-7240 47-10860 49h-2173c-3379-2-6758-8-10137-13-170 0-341-61-654-121z"/></svg>',
	);
	$options[] = (object) array(
		'id'                => 15,
		'is_default_option' => false,
		'name'              => __( 'Twitter', 'buddyboss' ),
		'value'             => 'twitter',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path fill="#333" d="M16 0c-8.8 0-16 7.2-16 16s7.2 16 16 16c8.8 0 16-7.2 16-16s-7.2-16-16-16v0zM22.4 12.704v0.384c0 4.32-3.296 9.312-9.312 9.312-1.888 0-3.584-0.512-4.992-1.504h0.8c1.504 0 3.008-0.512 4.096-1.408-1.376 0-2.592-0.992-3.104-2.304 0.224 0 0.416 0.128 0.608 0.128 0.32 0 0.608 0 0.896-0.128-1.504-0.288-2.592-1.6-2.592-3.2v0c0.416 0.224 0.896 0.416 1.504 0.416-0.896-0.608-1.504-1.6-1.504-2.688 0-0.608 0.192-1.216 0.416-1.728 1.6 2.016 4 3.328 6.784 3.424-0.096-0.224-0.096-0.512-0.096-0.704 0-1.792 1.504-3.296 3.296-3.296 0.896 0 1.792 0.384 2.4 0.992 0.704-0.096 1.504-0.416 2.112-0.8-0.224 0.8-0.8 1.408-1.408 1.792 0.704-0.096 1.312-0.288 1.888-0.48-0.576 0.8-1.184 1.376-1.792 1.792v0z"></path></svg>',
	);
	$options[] = (object) array(
		'id'                => 16,
		'is_default_option' => false,
		'name'              => __( 'VK', 'buddyboss' ),
		'value'             => 'vk',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#333" d="M 10,0 C 4.4770833,0 0,4.4770833 0,10 0,15.522917 4.4770833,20 10,20 15.522917,20 20,15.522917 20,10 20,4.4770833 15.522917,0 10,0 Z m 3.845833,11.282292 c 0,0 0.884375,0.872916 1.102084,1.278125 0.0062,0.0083 0.0094,0.01667 0.01146,0.02083 0.08854,0.148958 0.109375,0.264583 0.06563,0.351042 -0.07292,0.14375 -0.322917,0.214583 -0.408333,0.220833 h -1.5625 c -0.108334,0 -0.335417,-0.02813 -0.610417,-0.217708 -0.211458,-0.147917 -0.419792,-0.390625 -0.622917,-0.627084 -0.303125,-0.352083 -0.565625,-0.65625 -0.830208,-0.65625 a 0.31770833,0.31770833 0 0 0 -0.09896,0.01563 c -0.2,0.06458 -0.45625,0.35 -0.45625,1.110417 0,0.2375 -0.1875,0.373958 -0.319792,0.373958 H 9.4 c -0.24375,0 -1.5135417,-0.08542 -2.6385417,-1.271875 C 5.384375,10.427083 4.1447917,7.5125 4.134375,7.4854167 4.05625,7.296875 4.2177083,7.1958333 4.39375,7.1958333 h 1.578125 c 0.2104167,0 0.2791667,0.128125 0.3270833,0.2416667 0.05625,0.1322917 0.2625,0.6583333 0.6010417,1.25 0.5489583,0.9645833 0.8854167,1.35625 1.1552083,1.35625 A 0.3125,0.3125 0 0 0 8.2,10.00625 C 8.5520833,9.8104167 8.4864583,8.5552083 8.4708333,8.2947917 c 0,-0.048958 -0.00104,-0.5614584 -0.18125,-0.8072917 C 8.1604167,7.309375 7.940625,7.2416667 7.8072917,7.2166667 A 0.57291667,0.57291667 0 0 1 8.0145833,7.040625 C 8.25625,6.9197917 8.6916667,6.9020833 9.1239583,6.9020833 h 0.240625 c 0.4687497,0.00625 0.5895837,0.036458 0.7593747,0.079167 0.34375,0.082292 0.351042,0.3041667 0.320834,1.0635417 -0.0094,0.215625 -0.01875,0.459375 -0.01875,0.746875 0,0.0625 -0.0031,0.1291666 -0.0031,0.2 -0.01042,0.3864583 -0.02292,0.825 0.25,1.0052083 a 0.225,0.225 0 0 0 0.11875,0.034375 c 0.09479,0 0.380208,0 1.153125,-1.3260414 A 10.122917,10.122917 0 0 0 12.564608,7.378125 c 0.01563,-0.027083 0.06146,-0.1104167 0.115625,-0.1427083 A 0.27708333,0.27708333 0 0 1 12.8094,7.2052083 h 1.855208 c 0.202084,0 0.340625,0.030208 0.366667,0.1083334 C 15.077105,7.4375 15.022975,7.815625 14.176067,8.9625 l -0.378125,0.4989583 c -0.767709,1.0062497 -0.767709,1.0572917 0.04792,1.8208337 z" /></svg>',
	);
	$options[] = (object) array(
		'id'                => 17,
		'is_default_option' => false,
		'name'              => __( 'WhatsApp', 'buddyboss' ),
		'value'             => 'whatsapp',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 960 960"><g fill="#333" transform="matrix(0.1202871,0,0,-0.12028135,-73.507161,1105.1649)"><path d="m 4370,9183 c -19,-1 -87,-8 -150,-14 C 3870,9137 3530,9058 3200,8935 2127,8532 1268,7673 865,6600 547,5752 527,4817 809,3953 1236,2644 2331,1636 3676,1315 c 519,-125 1088,-142 1622,-49 362,62 742,189 1092,363 763,380 1401,1017 1781,1781 283,569 420,1148 421,1780 1,836 -241,1607 -720,2297 -226,325 -550,659 -877,905 -696,521 -1550,804 -2410,796 -99,0 -196,-3 -215,-5 z m 650,-1443 c 356,-55 643,-159 930,-338 567,-354 938,-843 1106,-1457 72,-264 99,-493 91,-782 -5,-215 -24,-362 -67,-528 -75,-286 -203,-555 -384,-811 -387,-545 -896,-880 -1536,-1013 -197,-40 -310,-51 -529,-51 -380,-1 -709,74 -1060,241 -68,33 -131,59 -140,59 -9,0 -70,-18 -136,-39 -329,-107 -1223,-391 -1232,-391 -13,0 4,54 246,773 l 191,567 -51,92 c -145,261 -251,591 -290,903 -19,151 -16,474 5,629 78,569 328,1063 737,1461 314,305 644,498 1048,614 124,36 374,84 491,95 112,10 449,-3 580,-24 z" /><path d="m 4400,7329 c -514,-63 -1008,-330 -1338,-724 -258,-307 -425,-687 -478,-1090 -25,-187 -14,-465 25,-656 50,-242 130,-450 248,-645 36,-60 75,-125 86,-145 l 21,-36 -127,-374 c -69,-205 -124,-375 -122,-377 2,-2 175,50 384,117 208,66 387,121 397,121 9,0 51,-20 93,-45 174,-101 416,-200 591,-239 169,-39 276,-50 465,-50 322,1 596,60 872,189 570,266 991,772 1143,1373 46,184 62,313 62,512 0,201 -18,353 -61,516 -101,383 -293,709 -578,984 -304,294 -665,478 -1079,551 -136,24 -477,34 -604,18 z m -389,-860 c 10,-5 26,-24 38,-42 36,-58 221,-565 221,-605 0,-52 -43,-121 -139,-224 -101,-109 -102,-118 -28,-241 125,-210 308,-413 487,-539 111,-79 338,-198 378,-198 31,0 83,49 211,200 40,47 82,93 93,103 44,38 93,19 446,-169 108,-57 205,-114 215,-126 21,-26 22,-84 1,-185 -30,-145 -78,-221 -186,-295 -209,-141 -443,-175 -658,-95 -551,205 -714,298 -986,563 -280,274 -578,711 -666,979 -71,216 -53,449 49,635 45,80 193,231 243,248 39,13 254,6 281,-9 z" /></g></svg>',
	);
	$options[] = (object) array(
		'id'                => 18,
		'is_default_option' => false,
		'name'              => __( 'YouTube', 'buddyboss' ),
		'value'             => 'youTube',
		'svg'               => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><path fill="#333" d="M16 0c-8.8 0-16 7.2-16 16s7.2 16 16 16c8.8 0 16-7.2 16-16s-7.2-16-16-16v0zM24 16.608c0 1.28-0.192 2.592-0.192 2.592s-0.192 1.088-0.608 1.6c-0.608 0.608-1.312 0.608-1.6 0.704-2.208 0.192-5.6 0.192-5.6 0.192s-4.192 0-5.408-0.192c-0.384-0.096-1.184 0-1.792-0.704-0.512-0.512-0.608-1.6-0.608-1.6s-0.192-1.312-0.192-2.592v-1.216c0-1.28 0.192-2.592 0.192-2.592s0.224-1.088 0.608-1.6c0.608-0.608 1.312-0.608 1.6-0.704 2.208-0.192 5.6-0.192 5.6-0.192s3.392 0 5.6 0.192c0.288 0 0.992 0 1.6 0.704 0.512 0.512 0.608 1.6 0.608 1.6s0.192 1.312 0.192 2.592v1.216zM14.304 18.112l4.384-2.304-4.384-2.208v4.512z"></path></svg>',
	);

	$options[] = (object) array(
		'id'                => 19,
		'is_default_option' => false,
		'name'              => __( 'X', 'buddyboss' ),
		'value'             => 'x',
		'svg'               => '<svg viewBox="0 0 24 24" fill="none"><path d="M8.54996 6.78142H7.54716L15.462 17.2186H16.4548L8.54996 6.78142Z" fill="#333"/><path d="M12 24C18.6274 24 24 18.6274 24 12C24 5.37258 18.6274 0 12 0C5.37258 0 0 5.37258 0 12C0 18.6274 5.37258 24 12 24ZM5 5.5H9.15412L12.3916 9.77458L15.8503 5.51925H18.1382L13.4978 11.2352L19 18.5H14.8583L11.3528 13.8773L7.61027 18.4872H5.31001L10.2446 12.416L5 5.5Z" fill="#333"/></svg>',
	);

	$options[] = (object) array(
		'id'                => 20,
		'is_default_option' => false,
		'name'              => __( 'TikTok', 'buddyboss' ),
		'value'             => 'tiktok',
		'svg'               => '<svg viewBox="0 0 24 24" fill="none"><path d="M12 24C18.6274 24 24 18.6274 24 12C24 5.37258 18.6274 0 12 0C5.37258 0 0 5.37258 0 12C0 18.6274 5.37258 24 12 24ZM14.0095 5.99995C14.0095 6.16452 14.0687 6.4765 14.233 6.88207C14.3919 7.27458 14.6292 7.70455 14.9344 8.0998C15.5563 8.90546 16.3669 9.45802 17.2849 9.45802C17.7268 9.45802 18.0849 9.81619 18.0849 10.258C18.0849 10.6998 17.7268 11.058 17.2849 11.058C15.8965 11.058 14.7908 10.3368 14.0095 9.48384V14.9032C14.0095 17.0573 12.259 18.8 10.1043 18.8C7.94963 18.8 6.19922 17.0573 6.19922 14.9032C6.19922 12.749 7.94963 11.0064 10.1043 11.0064C10.5462 11.0064 10.9043 11.3646 10.9043 11.8064C10.9043 12.2482 10.5462 12.6064 10.1043 12.6064C8.82923 12.6064 7.79922 13.6367 7.79922 14.9032C7.79922 16.1696 8.82923 17.2 10.1043 17.2C11.3795 17.2 12.4095 16.1696 12.4095 14.9032V5.99995C12.4095 5.55812 12.7676 5.19995 13.2095 5.19995C13.6513 5.19995 14.0095 5.55812 14.0095 5.99995Z" fill="#333"/></svg>',
	);

	return apply_filters( 'bp_xprofile_fields_social_networks_provider', $options );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_social_network_provider' ) && ! function_exists( 'bp_xprofile_social_network_provider' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_social_network_provider()}.
	 *
	 * @deprecated Use bboss_xprofile_social_network_provider() instead.
	 */
	function bp_xprofile_social_network_provider() {
		return bboss_xprofile_social_network_provider();
	}
}
// @bbwt-com-end compat-layer


/**
 * Add social networks button to the member header area.
 *
 * @return string
 * @since BuddyBoss 1.0.0
 */
function bboss_get_user_social_networks_urls( $user_id = null ) {

	global $wpdb;
	global $bp;

	$social_networks_field = $wpdb->get_row( "SELECT a.id, a.name FROM {$bp->table_prefix}bp_xprofile_fields a WHERE parent_id = 0 AND type = 'socialnetworks' " ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- constant query; $bp->table_prefix is the BuddyBoss table prefix.
	$social_networks_id    = $social_networks_field->id;
	$social_networks_text  = $social_networks_field->name;

	$is_enabled_header_social_networks  = bboss_enabled_profile_header_layout_element( 'social-networks' ) && function_exists( 'bboss_enabled_member_social_networks' ) && bboss_enabled_member_social_networks();

	$html = '';

	$original_option_values = array();

	$user = ( $user_id !== null && $user_id > 0 ) ? $user_id : bboss_displayed_user_id();

	if ( $social_networks_id > 0 ) {
		$providers = bboss_xprofile_social_network_provider();

		$original_option_values = bboss_xprofile_safe_unserialize( BBoss_XProfile_ProfileData::get_value_byid( $social_networks_id, $user ) ); // Object injection guard.

		$social_settings_field   = bboss_xprofile_get_field( $social_networks_id, $user_id );
		$social_settings_options = $social_settings_field->get_children();

		if (
			isset( $original_option_values ) &&
			! empty( $original_option_values ) &&
			is_array( $original_option_values ) &&
			! empty( $social_settings_options )
		) {

			$original_option_values = array_intersect_key( $original_option_values, array_flip( array_column( $social_settings_options, 'name' ) ) );

			$i            = 0;
			$is_more_link = count( array_filter( $original_option_values ) ) > 3;
			foreach ( $original_option_values as $key => $original_option_value ) {
				if ( '' !== $original_option_value ) {
					$key = bboss_social_network_search_key( $key, $providers );

					if ( $is_more_link && 2 === $i ) {
						$html .= '<span class="social-more-link social"><a target="_blank" data-balloon-pos="up" data-balloon="' . esc_html__( 'See all', 'buddyboss' ) . '" href="#social-networks-popup" class="show-action-popup"><i class="bb-icon-rf bb-icon-ellipsis-h"></i></a></span>';
						break;
					}
					$html .= '<span class="social ' . esc_attr( $providers[ $key ]->value ) . '"><a target="_blank" data-balloon-pos="up" data-balloon="' . esc_attr( $providers[ $key ]->name ) . '" href="' . esc_url( $original_option_value ) . '"><i class="bb-icon-rf bb-icon-brand-' . esc_attr( strtolower( $providers[ $key ]->value ) ) . '"></i></a></span>';
				}
				$i++;
			}
			if ( $is_more_link ) {
				$html .= '<div style="display: none" class="bb-action-popup" id="social-networks-popup">
							<div class="modal-mask bb-white bbm-model-wrap">
								<div class="action-popup-overlay"></div>
								<div class="modal-wrapper">
									<div class="modal-container">
										<header class="bb-model-header">
											<h4>
												<span class="target_name">' . esc_attr( $social_networks_text ) . '</span>
											</h4>
											<a class="bb-close-action-popup bb-model-close-button" href="#" aria-label="' . esc_attr__( 'Close', 'buddyboss' ) . '"><span class="bb-icon-l bb-icon-times"></span></a>
										</header>
										<div class="bb-action-popup-content">';
										foreach ( $original_option_values as $key => $original_option_value ) {
											if ( '' !== $original_option_value ) {
												$key   = bboss_social_network_search_key( $key, $providers );
												$html .= '<span class="social ' . esc_attr( $providers[ $key ]->value ) . '"><a target="_blank" data-balloon-pos="up" data-balloon="' . esc_attr( $providers[ $key ]->name ) . '" href="' . esc_url( $original_option_value ) . '"><i class="bb-icon-rf bb-icon-brand-' . esc_attr( strtolower( $providers[ $key ]->value ) ) . '"></i></a></span>';
											}
										}
										$html .= '</div>
									</div>
								</div>
							</div>
						</div>';
			}
		}
	}

	if ( $html !== '' ) {
		$level = bboss_xprofile_get_field_visibility_level( $social_networks_id, bboss_displayed_user_id() );

		if ( bboss_displayed_user_id() === bboss_loggedin_user_id() ) {
			$html = '<div class="social-networks-wrap">' . $html . '</div>';
		} elseif ( 'public' === $level ) {
			$html = '<div class="social-networks-wrap">' . $html . '</div>';
		} elseif ( 'loggedin' === $level && is_user_logged_in() ) {
			$html = '<div class="social-networks-wrap">' . $html . '</div>';
		} elseif ( 'friends' === $level && is_user_logged_in() ) {
			$member_friend_status = bboss_friends_check_friendship_status( bboss_loggedin_user_id(), bboss_displayed_user_id() );

			if ( 'is_friend' === $member_friend_status ) {
				$html = '<div class="social-networks-wrap">' . $html . '</div>';
			} else {
				$html = '';
			}
		}
	}

	return apply_filters( 'bp_get_user_social_networks_urls', $html, $original_option_values, $social_networks_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_social_networks_urls' ) && ! function_exists( 'bp_get_user_social_networks_urls' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_social_networks_urls()}.
	 *
	 * @deprecated Use bboss_get_user_social_networks_urls() instead.
	 */
	function bp_get_user_social_networks_urls( $user_id = null ) {
		return bboss_get_user_social_networks_urls( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Decide need to add profile field select box or not.
 *
 * @since BuddyBoss 1.1.3
 *
 * @return bool
 */
function bboss_check_member_type_field_have_options() {

	$arr = array();

	// Get posts of custom post type selected.
	$cache_key = 'bp_get_all_member_types_posts';
	$posts     = wp_cache_get( $cache_key, 'bp_member_member_type' );

	if ( false === $posts ) {
		$posts = new \WP_Query(
			array(
				'posts_per_page' => - 1,
				'post_type'      => bboss_get_member_type_post_type(),
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		wp_cache_set( $cache_key, $posts, 'bp_member_member_type' );
	}
	if ( $posts ) {
		foreach ( $posts->posts as $post ) {
			$enabled = get_post_meta( $post->ID, '_bp_member_type_enable_profile_field', true );
			if ( '' === $enabled || '1' === $enabled ) {
				$arr[] = $post->ID;
			}
		}
	}

	if ( empty( $arr ) ) {
		return false;
	} else {
		return true;
	}

}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_check_member_type_field_have_options' ) && ! function_exists( 'bp_check_member_type_field_have_options' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_check_member_type_field_have_options()}.
	 *
	 * @deprecated Use bboss_check_member_type_field_have_options() instead.
	 */
	function bp_check_member_type_field_have_options() {
		return bboss_check_member_type_field_have_options();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get the display_name for member based on user_id
 *
 * @since BuddyBoss 1.0.0
 * @since BuddyBoss 3.8.3 The cached name is refreshed when the member's profile data changes.
 *
 * @param string $display_name
 * @param int    $user_id
 *
 * @return string
 */
function bboss_xprofile_get_member_display_name( $user_id = null ) {
	static $cache;
	// some cases it calls the filter directly, therefore no user id is passed
	if ( ! $user_id ) {
		return false;
	}

	global $bb_default_display_avatar;

	$cache_key = 'bp_xprofile_get_member_display_name_' . trim( $user_id ) . '_' . bboss_xprofile_member_display_name_cache_version( $user_id );
	if ( isset( $cache[ $cache_key ] ) && ! $bb_default_display_avatar ) {
		return $cache[ $cache_key ];
	}

	$user = get_userdata( $user_id );

	// empty user or deleted user check.
	if ( empty( $user ) ) {
		return false;
	}

	$format = bboss_core_display_name_format();

	$display_name = '';

	switch ( $format ) {
		case 'first_name':
			// Get First Name Field Id.
			$first_name_id = (int) bboss_get_option( 'bp-xprofile-firstname-field-id' );

			$display_name = bboss_xprofile_get_field_data( $first_name_id, $user_id );

			if ( '' === $display_name ) {
				$display_name = get_user_meta( $user_id, 'first_name', true );
				if ( empty( $display_name ) ) {
					$display_name = get_user_meta( $user_id, 'nickname', true );
				}
				if ( ! bboss_xprofile_is_display_name_self_heal_suspended() ) {
					bboss_xprofile_set_field_data( $first_name_id, $user_id, $display_name );
				}
			}

			// Get Nick Name Field Id.
			$nickname_id = (int) bboss_get_option( 'bp-xprofile-nickname-field-id' );
			$nick_name   = bboss_xprofile_get_field_data( $nickname_id, $user_id );

			if ( '' === trim( $nick_name ) ) {
				// make sure nickname is valid
				$nickname = get_user_meta( $user_id, 'nickname', true );
				$nickname = sanitize_title( $nickname );
				$invalid  = bboss_xprofile_validate_nickname_value( '', $nickname_id, $nickname, $user_id );

				// or use the user_nicename
				if ( ! $nickname || $invalid ) {
					$nickname = ( isset( $user->user_nicename ) ) ? $user->user_nicename : '';
				}
				if ( ! bboss_xprofile_is_display_name_self_heal_suspended() ) {
					bboss_xprofile_set_field_data( $nickname_id, $user_id, $nickname );
				}
			}

			break;
		case 'first_last_name':
			// Get First Name Field Id.
			$first_name_id = (int) bboss_get_option( 'bp-xprofile-firstname-field-id' );
			// Get Last Name Field Id.
			$last_name_id      = (int) bboss_get_option( 'bp-xprofile-lastname-field-id' );
			$result_first_name = bboss_xprofile_get_field_data( $first_name_id, $user_id );
			$result_last_name  = bboss_xprofile_get_field_data( $last_name_id, $user_id );

			if ( '' === $result_first_name ) {
				$result_first_name = get_user_meta( $user_id, 'first_name', true );
				if ( empty( $result_first_name ) ) {
					$result_first_name = get_user_meta( $user_id, 'nickname', true );
				}
				if ( ! bboss_xprofile_is_display_name_self_heal_suspended() ) {
					bboss_xprofile_set_field_data( $first_name_id, $user_id, $result_first_name );
				}
			}

			if ( '' === $result_last_name ) {
				$result_last_name = get_user_meta( $user_id, 'last_name', true );
				if ( ! bboss_xprofile_is_display_name_self_heal_suspended() ) {
					bboss_xprofile_set_field_data( $last_name_id, $user_id, $result_last_name );
				}
			}

			$display_name = implode(
				' ',
				array_filter(
					array(
						isset( $result_first_name ) ? $result_first_name : '',
						isset( $result_last_name ) ? $result_last_name : '',
					)
				)
			);

			// Get Nick Name Field Id.
			$nickname_id = (int) bboss_get_option( 'bp-xprofile-nickname-field-id' );
			$nick_name   = bboss_xprofile_get_field_data( $nickname_id, $user_id );

			if ( '' === trim( $nick_name ) ) {
				// make sure nickname is valid
				$nickname = get_user_meta( $user_id, 'nickname', true );
				$nickname = sanitize_title( $nickname );
				$invalid  = bboss_xprofile_validate_nickname_value( '', $nickname_id, $nickname, $user_id );

				// or use the user_nicename
				if ( ! $nickname || $invalid ) {
					$nickname = $user->user_nicename;
				}
				if ( ! bboss_xprofile_is_display_name_self_heal_suspended() ) {
					bboss_xprofile_set_field_data( $nickname_id, $user_id, $nickname );
				}
			}

			break;
		case 'nickname':
			// Get Nick Name Field Id.
			$nickname_id  = (int) bboss_get_option( 'bp-xprofile-nickname-field-id' );
			$display_name = bboss_xprofile_get_field_data( $nickname_id, $user_id );

			if ( '' === trim( $display_name ) ) {
				// make sure nickname is valid
				$nickname = get_user_meta( $user_id, 'nickname', true );
				$nickname = sanitize_title( $nickname );
				$invalid  = bboss_xprofile_validate_nickname_value( '', $nickname_id, $nickname, $user_id );

				// or use the user_nicename
				if ( ! $nickname || $invalid ) {
					$nickname = $user->user_nicename;
				}
				if ( ! bboss_xprofile_is_display_name_self_heal_suspended() ) {
					bboss_xprofile_set_field_data( $nickname_id, $user_id, $nickname );
				}
				$display_name = $nickname;

			}
			break;
	}

	$name = apply_filters( 'bp_xprofile_get_member_display_name', trim( $display_name ), $user_id );

	// While the self-heal is suspended this resolution is a READ of someone else's name performed
	// for a third party (a search re-test), not a visit to that member. Caching it would let the
	// suspended answer stand in for the next legitimate call in the same request and silently skip
	// the repair that call would have performed. The value itself is identical either way - only
	// the persistence differs - so not caching costs one resolution, never correctness.
	if ( ! bboss_xprofile_is_display_name_self_heal_suspended() ) {
		// Store under the member's version as it is now: a self-heal write above advances it, and
		// caching under the pre-resolution key would make every later call miss and heal again.
		$cache_key           = 'bp_xprofile_get_member_display_name_' . trim( $user_id ) . '_' . bboss_xprofile_member_display_name_cache_version( $user_id );
		$cache[ $cache_key ] = $name;
	}

	return $name;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_member_display_name' ) && ! function_exists( 'bp_xprofile_get_member_display_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_member_display_name()}.
	 *
	 * @deprecated Use bboss_xprofile_get_member_display_name() instead.
	 */
	function bp_xprofile_get_member_display_name( $user_id = null ) {
		return bboss_xprofile_get_member_display_name( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether bboss_xprofile_get_member_display_name() must resolve without repairing stored fields.
 *
 * It is a self-healing resolver: when a name field has no
 * stored value it back-fills it from the WordPress user meta, and an empty back-fill value makes
 * bboss_xprofile_set_field_data() DELETE the row. That is correct on a profile view - the member is
 * present and the repair is a side effect of showing them their own data - but the same resolver
 * is reached from member search, which re-tests other members' names to decide whether a match is
 * visible. A search is a read: one GET would otherwise issue one destructive write per re-tested
 * candidate, against members who are not even in the results.
 *
 * Suspension changes nothing about the value returned; it only stops the repair being persisted,
 * so the next request that legitimately resolves that member still performs it.
 *
 * Nested like bboss_core_is_resolving_user_displayname(): callers raise it with `true`, lower it with
 * `false` in a `finally`, and read it with no argument.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param bool|null $suspend Optional. True to suspend the self-heal, false to release one
 *                           suspension, null (default) to only read the current state.
 * @return bool Whether the self-heal is currently suspended.
 */
function bboss_xprofile_is_display_name_self_heal_suspended( $suspend = null ) {
	static $depth = 0;

	if ( true === $suspend ) {
		++$depth;
	} elseif ( false === $suspend ) {
		$depth = max( 0, $depth - 1 );
	}

	return $depth > 0;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_is_display_name_self_heal_suspended' ) && ! function_exists( 'bb_xprofile_is_display_name_self_heal_suspended' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_is_display_name_self_heal_suspended()}.
	 *
	 * @deprecated Use bboss_xprofile_is_display_name_self_heal_suspended() instead.
	 */
	function bb_xprofile_is_display_name_self_heal_suspended( $suspend = null ) {
		return bboss_xprofile_is_display_name_self_heal_suspended( $suspend );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sync the standard built in WordPress profile data to xprofile data.
 *
 * @since BuddyBoss 1.4.7
 *
 * @param int $user_id sync specified user id first name, last name and nickname.
 *
 * @return void
 */
function bboss_xprofile_sync_bp_profile( $user_id ) {

	if ( empty( $user_id ) ) {
		return;
	}

	$user              = get_user_by( 'id', $user_id );
	$visibility_levels = get_user_meta( $user_id, 'bp_xprofile_visibility_levels', true );

	if ( isset( $user->first_name ) ) {
		$firstname_field_id = bboss_xprofile_firstname_field_id();
		bboss_xprofile_set_field_data( $firstname_field_id, $user->ID, $user->first_name );

		// Check if firstname field visibility level is not set.
		if ( empty( $visibility_levels ) || empty( $visibility_levels[ $firstname_field_id ] ) ) {
			$visibility         = bboss_xprofile_get_field_visibility_level( $firstname_field_id, $user_id );
			bboss_xprofile_set_field_visibility_level( $firstname_field_id, $user_id, $visibility );
		}
	}

	if ( isset( $user->last_name ) ) {
		$lastname_field_id  = bboss_xprofile_lastname_field_id();
		bboss_xprofile_set_field_data( $lastname_field_id, $user->ID, $user->last_name );

		// Check if lastname field visibility level is not set.
		if ( empty( $visibility_levels ) || empty( $visibility_levels[ $lastname_field_id ] ) ) {
			$visibility         = bboss_xprofile_get_field_visibility_level( $lastname_field_id, $user_id );
			bboss_xprofile_set_field_visibility_level( $lastname_field_id, $user_id, $visibility );
		}
	}

	if ( isset( $user->nickname ) ) {
		$nickname_field_id  = bboss_xprofile_nickname_field_id();
		bboss_xprofile_set_field_data( $nickname_field_id, $user->ID, $user->nickname );

		// Check if nickname field visibility level is not set.
		if ( empty( $visibility_levels ) || empty( $visibility_levels[ $nickname_field_id ] ) ) {
			$visibility         = bboss_xprofile_get_field_visibility_level( $nickname_field_id, $user_id );
			bboss_xprofile_set_field_visibility_level( $nickname_field_id, $user_id, $visibility );
		}
	}

	$bio_field_id = bboss_xprofile_bio_field_id();

	if ( $bio_field_id && isset( $user->description ) ) {

		// Guard against the reverse sync writing straight back to user meta.
		bboss_xprofile_bio_syncing( true );

		bboss_xprofile_set_field_data( $bio_field_id, $user->ID, $user->description );

		bboss_xprofile_bio_syncing( false );

		// Check if bio field visibility level is not set.
		if ( empty( $visibility_levels ) || empty( $visibility_levels[ $bio_field_id ] ) ) {
			$visibility = bboss_xprofile_get_field_visibility_level( $bio_field_id, $user_id );
			bboss_xprofile_set_field_visibility_level( $bio_field_id, $user_id, $visibility );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_sync_bp_profile' ) && ! function_exists( 'bp_xprofile_sync_bp_profile' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_sync_bp_profile()}.
	 *
	 * @deprecated Use bboss_xprofile_sync_bp_profile() instead.
	 */
	function bp_xprofile_sync_bp_profile( $user_id ) {
		return bboss_xprofile_sync_bp_profile( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'profile_update', 'bp_xprofile_sync_bp_profile', 999, 1 );

/**
 * Get the ID of the Bio profile field, if one has been created.
 *
 * The Bio field is a singleton: only one field of type `biography` may exist,
 * because every field of that type reads from and writes to the same WordPress
 * user meta key (`description`, shown as "Biographical Info" in wp-admin).
 *
 * @since BuddyBoss 3.3.0
 *
 * @return int Field ID, or 0 when no Bio field exists.
 */
function bboss_xprofile_bio_field_id() {
	global $wpdb;

	$field_id = wp_cache_get( 'bb_xprofile_bio_field_id', 'bp_xprofile' );

	if ( false === $field_id ) {
		$bp = bboss();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Result is cached below.
		$field_id = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM {$bp->profile->table_name_fields} WHERE parent_id = 0 AND type = %s ORDER BY id ASC LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'biography'
			)
		);

		wp_cache_set( 'bb_xprofile_bio_field_id', $field_id, 'bp_xprofile' );
	}

	/**
	 * Filters the ID of the Bio profile field.
	 *
	 * @since BuddyBoss 3.3.0
	 *
	 * @param int $field_id ID of the Bio field, or 0 when none exists.
	 */
	return (int) apply_filters( 'bb_xprofile_bio_field_id', (int) $field_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_bio_field_id' ) && ! function_exists( 'bb_xprofile_bio_field_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_bio_field_id()}.
	 *
	 * @deprecated Use bboss_xprofile_bio_field_id() instead.
	 */
	function bb_xprofile_bio_field_id() {
		return bboss_xprofile_bio_field_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Read or set the Bio sync guard.
 *
 * The Bio field syncs in both directions, so each direction has to be able to
 * tell whether it was triggered by the other one. Without this guard, writing
 * user meta from the xProfile side could re-enter the WordPress side (and vice
 * versa) and overwrite a value mid-flight.
 *
 * Tracked as a depth counter rather than a boolean. `bboss_xprofile_sync_bp_profile()`
 * raises the guard without first checking it, so with a plain boolean a nested
 * sync — a third-party callback on an xProfile save hook calling `wp_update_user()`,
 * for instance — would lower it on the way out while the outer sync was still
 * inside its critical section, leaving the rest of that outer pass unguarded and
 * able to write back over the value being saved. Not reachable through core alone,
 * but the counter costs nothing and removes the failure mode.
 *
 * @since BuddyBoss 3.3.0
 *
 * @param bool|null $syncing Pass true to enter a sync, false to leave one, or null
 *                           to read the guard.
 *
 * @return bool True while any sync is in progress.
 */
function bboss_xprofile_bio_syncing( $syncing = null ) {
	static $depth = 0;

	if ( null !== $syncing ) {
		if ( $syncing ) {
			++$depth;
		} else {
			// Never below zero: an unbalanced false must not make the guard
			// impossible to raise again for the rest of the request.
			$depth = max( 0, $depth - 1 );
		}
	}

	return $depth > 0;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_bio_syncing' ) && ! function_exists( 'bb_xprofile_bio_syncing' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_bio_syncing()}.
	 *
	 * @deprecated Use bboss_xprofile_bio_syncing() instead.
	 */
	function bb_xprofile_bio_syncing( $syncing = null ) {
		return bboss_xprofile_bio_syncing( $syncing );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sync the Bio profile field to the WordPress "Biographical Info" user field.
 *
 * Hooked to `xprofile_data_after_save` rather than `xprofile_updated_profile`
 * so that every write path is covered: the front-end profile edit form, the
 * wp-admin Extended Profile metabox, the REST API, and direct calls to
 * `bboss_xprofile_set_field_data()`.
 *
 * No length validation is applied. WordPress renders Biographical Info as a
 * plain textarea with no maximum length, so a bio saved from wp-admin must
 * never be rejected when the member later saves their profile.
 *
 * @since BuddyBoss 3.3.0
 *
 * @param BBoss_XProfile_ProfileData $data Profile data object that was just saved.
 *
 * @return void
 */
function bboss_xprofile_sync_wp_bio( $data ) {

	if ( bboss_xprofile_bio_syncing() ) {
		return;
	}

	if ( ! $data instanceof BBoss_XProfile_ProfileData || empty( $data->user_id ) ) {
		return;
	}

	$bio_field_id = bboss_xprofile_bio_field_id();

	if ( ! $bio_field_id || (int) $data->field_id !== $bio_field_id ) {
		return;
	}

	/*
	 * WordPress kses-filters `pre_user_description` when a bio is saved through
	 * wp-admin, but `update_user_meta()` does not fire that filter. Apply the same
	 * treatment here so the Bio field cannot be used to store markup that wp-admin
	 * would have stripped.
	 *
	 * This is deliberately unconditional, with no `unfiltered_html` exemption:
	 * core registers the `pre_user_description` filter in default-filters.php
	 * and `kses_remove_filters()` never removes it, so even administrators and
	 * multisite super admins get their bio filtered. Exempting them here would
	 * make the Bio field a way to store markup that wp-admin itself strips.
	 *
	 * `$data->value` is the slashed value headed for the xProfile table and
	 * `update_metadata()` unslashes what it is handed, so the slashes have to survive
	 * this call — hence the explicit unslash/slash around the kses pass. `wp_kses()`
	 * with the `user_description` context rather than `wp_filter_kses()`, which would
	 * fall back to the basic tag set and strip the `a[rel]`/`a[target]` that xProfile
	 * itself keeps, leaving the two stores holding different markup.
	 */
	$value = wp_slash( wp_kses( wp_unslash( $data->value ), 'user_description' ) );

	bboss_xprofile_bio_syncing( true );

	update_user_meta( (int) $data->user_id, 'description', $value );

	bboss_xprofile_bio_syncing( false );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_sync_wp_bio' ) && ! function_exists( 'bb_xprofile_sync_wp_bio' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_sync_wp_bio()}.
	 *
	 * @deprecated Use bboss_xprofile_sync_wp_bio() instead.
	 */
	function bb_xprofile_sync_wp_bio( $data ) {
		return bboss_xprofile_sync_wp_bio( $data );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_data_after_save', 'bb_xprofile_sync_wp_bio', 10, 1 );

/**
 * Clear the WordPress "Biographical Info" field when the Bio field is emptied.
 *
 * `bboss_xprofile_set_field_data()` deletes the row instead of saving it when a field
 * is submitted empty, so an emptied Bio never reaches `xprofile_data_after_save`.
 * Without this, clearing a bio on the profile would leave the old text in user
 * meta — and still showing in the blog author box.
 *
 * Hooked to `xprofile_data_before_delete` rather than `..._after_delete`, because
 * `BBoss_XProfile_ProfileData::delete()` returns early when the DELETE affects no rows
 * and never reaches the after hook. That zero-row case is not an edge case here: a
 * pre-existing member has a WordPress bio and no xProfile row at all, so the first
 * time they clear the field there is nothing to delete, the after hook never fires,
 * user meta is left untouched, and the read-through fallback puts the old bio
 * straight back on the next page load — a clear that silently does nothing.
 *
 * @since BuddyBoss 3.3.0
 *
 * @param BBoss_XProfile_ProfileData $data Profile data object about to be deleted.
 *
 * @return void
 */
function bboss_xprofile_clear_wp_bio( $data ) {

	if ( bboss_xprofile_bio_syncing() ) {
		return;
	}

	if ( ! $data instanceof BBoss_XProfile_ProfileData || empty( $data->user_id ) ) {
		return;
	}

	$bio_field_id = bboss_xprofile_bio_field_id();

	if ( ! $bio_field_id || (int) $data->field_id !== $bio_field_id ) {
		return;
	}

	/*
	 * Leave user meta alone when the whole user's xProfile data is being wiped.
	 * `xprofile_remove_data()` loops every field through `xprofile_delete_field_data()`
	 * and runs on `delete_user`, `wpmu_delete_user` and `bp_make_spam_user`. Clearing
	 * the WordPress bio there would be wrong in the first two (the user's meta is
	 * about to go anyway, so there is nothing to gain) and destructive in the third:
	 * marking a member as spam is reversible via `bp_make_ham_user`, but the bio text
	 * would not come back.
	 *
	 * A plugin calling `xprofile_remove_data()` outside those actions still clears the
	 * mirrored value, which is the right outcome for a caller deliberately wiping all
	 * xProfile data.
	 */
	if (
		doing_action( 'delete_user' ) ||
		doing_action( 'wpmu_delete_user' ) ||
		doing_action( 'bp_make_spam_user' )
	) {
		return;
	}

	bboss_xprofile_bio_syncing( true );

	update_user_meta( (int) $data->user_id, 'description', '' );

	bboss_xprofile_bio_syncing( false );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_clear_wp_bio' ) && ! function_exists( 'bb_xprofile_clear_wp_bio' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_clear_wp_bio()}.
	 *
	 * @deprecated Use bboss_xprofile_clear_wp_bio() instead.
	 */
	function bb_xprofile_clear_wp_bio( $data ) {
		return bboss_xprofile_clear_wp_bio( $data );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_data_before_delete', 'bb_xprofile_clear_wp_bio', 10, 1 );

/**
 * Resolve the user whose profile the current xProfile loop is rendering.
 *
 * The `bp_get_the_profile_field_*_value` filters only receive the field, not the
 * user, so the fallback below has to work the user out from the loop globals.
 *
 * Order matters. `$profile_template->user_id` is authoritative whenever a loop is
 * running. `bboss_displayed_user_id()` is the fallback for callers that apply the value
 * filters without a loop — chiefly `BBoss_REST_XProfile_Fields_Endpoint`, which wraps
 * its `apply_filters( 'bp_get_the_profile_field_value', ... )` in a
 * `bp_displayed_user_id` filter set to the requested user for exactly this reason.
 * Do not drop that fallback: without it the Bio field renders escaped over REST.
 *
 * The remaining gap is bespoke code that renders a field value with no loop and a
 * displayed user pointing at somebody else; there is no signal available here to
 * detect that, since the value filters are passed the field but never the user.
 * Callers in that position must set up `$profile_template->user_id`. This is the
 * same constraint BuddyPress's own loop-dependent value filters carry.
 *
 * @since BuddyBoss 3.3.0
 *
 * @return int User ID, or 0 when it cannot be determined.
 */
function bboss_xprofile_bio_loop_user_id() {
	global $profile_template;

	if ( isset( $profile_template->user_id ) && ! empty( $profile_template->user_id ) ) {
		return (int) $profile_template->user_id;
	}

	if ( function_exists( 'bboss_displayed_user_id' ) && bboss_displayed_user_id() ) {
		return (int) bboss_displayed_user_id();
	}

	return 0;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_bio_loop_user_id' ) && ! function_exists( 'bb_xprofile_bio_loop_user_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_bio_loop_user_id()}.
	 *
	 * @deprecated Use bboss_xprofile_bio_loop_user_id() instead.
	 */
	function bb_xprofile_bio_loop_user_id() {
		return bboss_xprofile_bio_loop_user_id();
	}
}
// @bbwt-com-end compat-layer


/**
 * Filter a bio value with the same allowed HTML WordPress uses for user descriptions.
 *
 * Deliberately `wp_kses()` and not `wp_filter_kses()`. The latter is
 * `addslashes( wp_kses( stripslashes( $data ), current_filter() ) )` — a write-path
 * helper whose slashing exists because `pre_*` filters receive already-slashed
 * `$_POST` data and `$wpdb` expects it back the same way. On a read path the input is
 * already unslashed, so its `stripslashes()` does nothing and its `addslashes()` is
 * pure corruption: every apostrophe renders as `\'` and every double quote as `\"`.
 *
 * It also passes `current_filter()` as the kses *context*, and an unrecognized context
 * falls back to the basic `$allowedtags` global — which drops the `a[rel]` and
 * `a[target]` that `bboss_xprofile_filter_kses()` explicitly permits. Naming the
 * `user_description` context keeps the Bio field aligned with both WordPress's
 * Biographical Info and xProfile's own filtering.
 *
 * @since BuddyBoss 3.3.0
 *
 * @param mixed $value Bio value to filter.
 *
 * @return mixed Filtered value; non-strings are returned untouched.
 */
function bboss_xprofile_bio_kses( $value ) {

	if ( ! is_string( $value ) || '' === $value ) {
		return $value;
	}

	return wp_kses( $value, 'user_description' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_bio_kses' ) && ! function_exists( 'bb_xprofile_bio_kses' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_bio_kses()}.
	 *
	 * @deprecated Use bboss_xprofile_bio_kses() instead.
	 */
	function bb_xprofile_bio_kses( $value ) {
		return bboss_xprofile_bio_kses( $value );
	}
}
// @bbwt-com-end compat-layer


/**
 * Fall back to the WordPress bio when the Bio field has no stored value.
 *
 * The xProfile row for the Bio field is only written once the member (or an
 * admin) saves a profile after the field exists. Every user who already had a
 * "Biographical Info" value — which is all of them, on any established site —
 * would otherwise see an empty Bio field until something happened to re-save
 * their profile. The same applies to any bio written straight to user meta by an
 * importer, WP-CLI, or another plugin, none of which fire `profile_update`.
 *
 * Reading through to user meta keeps WordPress's value authoritative until the
 * member edits their bio on the community side, at which point the normal
 * two-way sync takes over.
 *
 * @since BuddyBoss 3.3.0
 *
 * @param mixed $value    Stored field value.
 * @param int   $field_id ID of the field being read.
 * @param int   $user_id  ID of the user being read.
 *
 * @return mixed Field value, or the WordPress bio when the field is empty.
 */
function bboss_xprofile_bio_value_fallback( $value, $field_id, $user_id = 0 ) {

	// Only fill in when nothing is stored; never override a real value.
	if ( ! empty( $value ) || empty( $user_id ) ) {
		return $value;
	}

	$bio_field_id = bboss_xprofile_bio_field_id();

	if ( ! $bio_field_id || (int) $field_id !== $bio_field_id ) {
		return $value;
	}

	$description = get_user_meta( (int) $user_id, 'description', true );

	if ( '' === (string) $description ) {
		return $value;
	}

	/*
	 * Core's `xprofile_filter_kses` runs on this same filter at priority 1, so it has
	 * already seen the empty stored value by the time this substitutes user meta at 10.
	 * Filter here or the fallback hands back whatever is in `description` verbatim —
	 * and an importer, WP-CLI, or another plugin writing that meta directly never
	 * passes through `pre_user_description`.
	 */
	return bboss_xprofile_bio_kses( $description );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_bio_value_fallback' ) && ! function_exists( 'bb_xprofile_bio_value_fallback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_bio_value_fallback()}.
	 *
	 * @deprecated Use bboss_xprofile_bio_value_fallback() instead.
	 */
	function bb_xprofile_bio_value_fallback( $value, $field_id, $user_id = 0 ) {
		return bboss_xprofile_bio_value_fallback( $value, $field_id, $user_id );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'xprofile_get_field_data', 'bb_xprofile_bio_value_fallback', 10, 3 );

/**
 * Apply the Bio fallback inside the xProfile template loop.
 *
 * Runs at priority 0 so the value it supplies still passes through the whole
 * sanitize/escape/format chain that BuddyBoss hooks from priority 1 onwards.
 *
 * @since BuddyBoss 3.3.0
 *
 * @param mixed  $value    Stored field value.
 * @param string $type     Field type.
 * @param int    $field_id ID of the field being rendered.
 *
 * @return mixed Field value, or the WordPress bio when the field is empty.
 */
function bboss_xprofile_bio_template_value_fallback( $value, $type, $field_id = 0 ) {

	if ( 'biography' !== $type || ! empty( $value ) ) {
		return $value;
	}

	return bboss_xprofile_bio_value_fallback( $value, $field_id, bboss_xprofile_bio_loop_user_id() );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_bio_template_value_fallback' ) && ! function_exists( 'bb_xprofile_bio_template_value_fallback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_bio_template_value_fallback()}.
	 *
	 * @deprecated Use bboss_xprofile_bio_template_value_fallback() instead.
	 */
	function bb_xprofile_bio_template_value_fallback( $value, $type, $field_id = 0 ) {
		return bboss_xprofile_bio_template_value_fallback( $value, $type, $field_id );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_get_the_profile_field_edit_value', 'bb_xprofile_bio_template_value_fallback', 0, 3 );
add_filter( 'bp_get_the_profile_field_value', 'bb_xprofile_bio_template_value_fallback', 0, 3 );

/**
 * Render the Bio field's HTML instead of escaping it.
 *
 * `bboss_xprofile_escape_field_data()` runs `esc_html()` on any field whose type does
 * not support richtext, and the Bio field deliberately does not — it mirrors the
 * plain textarea WordPress uses for Biographical Info. WordPress, however, stores
 * that value kses-filtered and renders it as HTML (the blog author box does), so
 * escaping here would print tags literally on the profile.
 *
 * Re-reads the value and applies the same allowed HTML WordPress uses for
 * `user_description`, so the profile shows exactly the markup wp-admin would have
 * kept — and no more.
 *
 * @since BuddyBoss 3.3.0
 *
 * @param mixed  $value    Escaped field value.
 * @param string $type     Field type.
 * @param int    $field_id ID of the field being rendered.
 *
 * @return mixed Field value with the allowed HTML intact.
 */
function bboss_xprofile_bio_render_allowed_html( $value, $type, $field_id = 0 ) {

	if ( 'biography' !== $type ) {
		return $value;
	}

	/*
	 * Both callers of this filter — `bp_get_the_profile_field_value()` and the REST
	 * fields endpoint — set the `$field` global to the field being rendered before
	 * applying it. If that global is missing or points at a different field, the
	 * request did not come through either of them and there is no way to tell whose
	 * bio is being rendered, so hand the value back untouched rather than re-reading
	 * somebody's bio on a guess.
	 */
	global $field;

	if ( empty( $field->id ) || (int) $field->id !== (int) $field_id ) {
		return $value;
	}

	$user_id = bboss_xprofile_bio_loop_user_id();

	if ( empty( $user_id ) ) {
		return $value;
	}

	$raw = bboss_xprofile_get_field_data( $field_id, $user_id );

	if ( ! is_string( $raw ) || '' === $raw ) {
		return $value;
	}

	$value = nl2br( bboss_xprofile_bio_kses( $raw ) );

	return str_replace( array( "\r\n", "\r", "\n" ), '', $value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_bio_render_allowed_html' ) && ! function_exists( 'bb_xprofile_bio_render_allowed_html' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_bio_render_allowed_html()}.
	 *
	 * @deprecated Use bboss_xprofile_bio_render_allowed_html() instead.
	 */
	function bb_xprofile_bio_render_allowed_html( $value, $type, $field_id = 0 ) {
		return bboss_xprofile_bio_render_allowed_html( $value, $type, $field_id );
	}
}
// @bbwt-com-end compat-layer


/*
 * Priority 11 -- after wpautop() at 10, deliberately. wpautop() contains
 * preg_replace( '|<br />\s*<br />|', "\n\n", ... ), so it turns a double <br> back
 * into a paragraph break and splits the bio into separate <p> blocks. Running last
 * keeps the flat <br> markup the blog author box produces.
 */
add_filter( 'bp_get_the_profile_field_value', 'bb_xprofile_bio_render_allowed_html', 11, 3 );

/**
 * Keep the Bio field in the profile loop when only WordPress holds the value.
 *
 * Profile view screens run the loop with `hide_empty_fields` on, and that check
 * happens against the raw data rows inside `BBoss_XProfile_Group::get()` — before
 * any value filter can act. A member whose bio lives only in user meta would
 * therefore have the Bio field dropped from the loop entirely, and the
 * read-through fallback would never get the chance to fill it in.
 *
 * Re-adding the field here (rather than writing a data row) keeps WordPress's
 * "Biographical Info" the single source of truth until the member edits their
 * bio on the community side.
 *
 * Hooked to `bp_xprofile_get_groups` rather than `xprofile_group_fields`, because
 * only the former is passed the loop's resolved arguments. A field's absence from
 * a group is ambiguous on its own: it can mean "no data row was ever written", but
 * it equally means "excluded by `exclude_fields`" or "hidden from this viewer by
 * visibility settings". `BBoss_XProfile_Group::get()` enforces visibility as a SQL
 * `NOT IN` before the fields array exists, and the comment on that code explicitly
 * warns against overriding it via `exclude_fields`. Restoring on presence alone
 * would do exactly that — leaking a bio the member had restricted, and undoing the
 * deliberate wp-admin exclusion in `bboss_xprofile_exclude_bio_field_from_user_admin()`.
 * So every reason the field might legitimately be absent is checked here first.
 *
 * @since BuddyBoss 3.3.0
 *
 * @param array $groups Field groups returned for this loop.
 * @param array $args   Resolved arguments the loop was built with.
 *
 * @return array Groups, with the Bio field restored when applicable.
 */
function bboss_xprofile_bio_restore_in_profile_groups( $groups, $args = array() ) {

	if ( empty( $groups ) || ! is_array( $args ) ) {
		return $groups;
	}

	$bio_field_id = bboss_xprofile_bio_field_id();

	if ( ! $bio_field_id ) {
		return $groups;
	}

	// Nothing to attach a field or a value to.
	if ( empty( $args['fetch_fields'] ) || empty( $args['fetch_field_data'] ) ) {
		return $groups;
	}

	// The caller explicitly excluded this field. wp-admin's Extended Profile
	// metabox does exactly that, to avoid a second editable input for a value
	// WordPress already renders its own field for.
	if ( ! empty( $args['exclude_fields'] ) && in_array( $bio_field_id, wp_parse_id_list( $args['exclude_fields'] ), true ) ) {
		return $groups;
	}

	// The caller asked for a specific field allowlist that does not include this one.
	if ( ! empty( $args['include_fields'] ) && ! in_array( $bio_field_id, wp_parse_id_list( $args['include_fields'] ), true ) ) {
		return $groups;
	}

	$user_id = ! empty( $args['user_id'] ) ? (int) $args['user_id'] : 0;

	if ( empty( $user_id ) ) {
		return $groups;
	}

	/*
	 * Visibility. Restoring a field the viewer is not allowed to see would expose a
	 * bio the member restricted — and because the xProfile row is absent for every
	 * pre-existing member until they re-save their profile, that is the default
	 * state, not an edge case.
	 */
	$hidden_fields = bboss_xprofile_get_hidden_fields_for_user( $user_id );

	if ( ! empty( $hidden_fields ) && in_array( $bio_field_id, wp_parse_id_list( $hidden_fields ), true ) ) {
		return $groups;
	}

	/*
	 * Member-type restriction. This is a third, independent gate in
	 * `BP_XProfile_Group::get()`: it builds its own `AND id IN (...)` from the field's
	 * `member_type` meta and the displayed user's type, so it shows up in neither
	 * `exclude_fields` nor `include_fields` and the checks above cannot see it.
	 * Mirrors the same conditions core applies, so a Bio field restricted to profile
	 * types the member does not have stays out of their loop.
	 */
	if ( bboss_get_member_types() ) {
		$member_type_arg = isset( $args['member_type'] ) ? $args['member_type'] : false;

		if ( $user_id || false !== $member_type_arg ) {
			$member_types = $member_type_arg;

			if ( $user_id ) {
				$member_types = bboss_get_member_type( $user_id, false );

				if ( empty( $member_types ) ) {
					$member_types = array( 'null' );
				}
			}

			$allowed_fields = BBoss_XProfile_Field::get_fields_for_member_type( $member_types );

			if ( ! in_array( $bio_field_id, wp_parse_id_list( array_keys( (array) $allowed_fields ) ), true ) ) {
				return $groups;
			}
		}
	}

	$description = get_user_meta( $user_id, 'description', true );

	if ( '' === (string) $description ) {
		return $groups;
	}

	$bio_field = bboss_xprofile_get_field( $bio_field_id, null, false );

	if ( empty( $bio_field ) ) {
		return $groups;
	}

	/*
	 * A repeating field set shows only its clones: `BP_XProfile_Group::get()` drops
	 * every template field from the loop with a SQL `NOT IN`. That exclusion is not
	 * expressed through `exclude_fields`, so none of the checks above can see it, and
	 * restoring the Bio template here would undo it — putting a second, editable Bio
	 * block above the repeat sets, carrying whatever `user_description` holds. Bio and
	 * repeaters are kept apart at registration now, so this only matters for sets that
	 * already reached that state — there is no migration, so the guard is what keeps
	 * the duplicate off those profiles permanently.
	 */
	if ( bboss_xprofile_is_repeater_group( $bio_field->group_id ) ) {
		return $groups;
	}

	foreach ( $groups as $group ) {
		if ( ! isset( $group->id ) || (int) $group->id !== (int) $bio_field->group_id ) {
			continue;
		}

		if ( ! isset( $group->fields ) || ! is_array( $group->fields ) ) {
			$group->fields = array();
		}

		// Already present — the member has a stored value, so leave it alone.
		foreach ( $group->fields as $field ) {
			if ( isset( $field->id ) && (int) $field->id === $bio_field_id ) {
				return $groups;
			}
		}

		// Clone so the cached field object does not gain this user's data.
		$restored = clone $bio_field;

		$restored->data        = new stdClass();
		$restored->data->id    = 0;
		$restored->data->value = bboss_xprofile_bio_kses( $description );

		$group->fields[] = $restored;

		// Restore the admin-defined field order.
		usort(
			$group->fields,
			function ( $a, $b ) {
				return (int) $a->field_order - (int) $b->field_order;
			}
		);

		break;
	}

	return $groups;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_bio_restore_in_profile_groups' ) && ! function_exists( 'bb_xprofile_bio_restore_in_profile_groups' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_bio_restore_in_profile_groups()}.
	 *
	 * @deprecated Use bboss_xprofile_bio_restore_in_profile_groups() instead.
	 */
	function bb_xprofile_bio_restore_in_profile_groups( $groups, $args = array() ) {
		return bboss_xprofile_bio_restore_in_profile_groups( $groups, $args );
	}
}
// @bbwt-com-end compat-layer

add_filter( 'bp_xprofile_get_groups', 'bb_xprofile_bio_restore_in_profile_groups', 10, 2 );

/**
 * Supply the WordPress bio to profile data objects that have no stored row.
 *
 * The REST API (and any other consumer that builds a `BBoss_XProfile_ProfileData`
 * object directly) reads `$data->value` rather than going through
 * `bboss_xprofile_get_field_data()`, so it needs the fallback applied at the source.
 *
 * @since BuddyBoss 3.3.0
 *
 * @param BBoss_XProfile_ProfileData $data Profile data object that was just populated.
 *
 * @return void
 */
function bboss_xprofile_bio_populate_fallback( $data ) {

	if ( ! $data instanceof BBoss_XProfile_ProfileData || ! empty( $data->value ) || empty( $data->user_id ) ) {
		return;
	}

	$bio_field_id = bboss_xprofile_bio_field_id();

	if ( ! $bio_field_id || (int) $data->field_id !== $bio_field_id ) {
		return;
	}

	$description = get_user_meta( (int) $data->user_id, 'description', true );

	if ( '' === (string) $description ) {
		return;
	}

	/*
	 * Nothing filters `bp_xprofile_data_after_populate`, and REST reads `$data->value`
	 * straight off the object, so this is the only place the fallback value can be
	 * filtered before a client sees it.
	 */
	$data->value = bboss_xprofile_bio_kses( $description );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_bio_populate_fallback' ) && ! function_exists( 'bb_xprofile_bio_populate_fallback' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_bio_populate_fallback()}.
	 *
	 * @deprecated Use bboss_xprofile_bio_populate_fallback() instead.
	 */
	function bb_xprofile_bio_populate_fallback( $data ) {
		return bboss_xprofile_bio_populate_fallback( $data );
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_xprofile_data_after_populate', 'bb_xprofile_bio_populate_fallback', 10, 1 );

/**
 * Clear the cached Bio field ID when profile fields change.
 *
 * @since BuddyBoss 3.3.0
 *
 * @return void
 */
function bboss_xprofile_clear_bio_field_id_cache() {
	wp_cache_delete( 'bb_xprofile_bio_field_id', 'bp_xprofile' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_clear_bio_field_id_cache' ) && ! function_exists( 'bb_xprofile_clear_bio_field_id_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_clear_bio_field_id_cache()}.
	 *
	 * @deprecated Use bboss_xprofile_clear_bio_field_id_cache() instead.
	 */
	function bb_xprofile_clear_bio_field_id_cache() {
		return bboss_xprofile_clear_bio_field_id_cache();
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_fields_saved_field', 'bb_xprofile_clear_bio_field_id_cache' );
add_action( 'xprofile_fields_deleted_field', 'bb_xprofile_clear_bio_field_id_cache' );
add_action( 'xprofile_field_after_save', 'bb_xprofile_clear_bio_field_id_cache' );

/**
 * Sync the standard built in xprofile data to WordPress data.
 *
 * @since BuddyBoss 1.4.7
 * @since BuddyBoss 3.8.3 When some fields failed, still syncs the name fields that were saved.
 *
 * @param int   $user_id          ID for the user whose profile is being saved.
 * @param array $posted_field_ids Array of field IDs that were edited.
 * @param bool  $errors           Whether or not any errors occurred.
 * @param array $old_values       Array of original values before update.
 * @param array $new_values       Array of newly saved values after update.
 *
 * @return void
 */
function bboss_xprofile_sync_wp_profile( $user_id, $posted_field_ids, $errors, $old_values, $new_values ) {

	if ( ! empty( $errors ) ) {
		bboss_xprofile_sync_wp_profile_saved_names( $user_id, $old_values, $new_values );
		return;
	}

	foreach ( $new_values as $field_id => $new_value ) {

		// Get First, Last and Nickname field id from DB.
		$firstname_id = bboss_xprofile_firstname_field_id();
		$lastname_id  = bboss_xprofile_lastname_field_id();
		$nickname_id  = bboss_xprofile_nickname_field_id();

		if ( ! $field_id || $field_id == $firstname_id ) {
			bboss_update_user_meta( $user_id, 'first_name', $new_value['value'] );
		}

		if ( ! $field_id || $field_id == $lastname_id ) {
			bboss_update_user_meta( $user_id, 'last_name', $new_value['value'] );
		}

		if ( ! $field_id || $field_id == $nickname_id ) {
			bboss_update_user_meta( $user_id, 'nickname', $new_value['value'] );
		}
	}

	bboss_xprofile_update_display_name( $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_sync_wp_profile' ) && ! function_exists( 'bp_xprofile_sync_wp_profile' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_sync_wp_profile()}.
	 *
	 * @deprecated Use bboss_xprofile_sync_wp_profile() instead.
	 */
	function bp_xprofile_sync_wp_profile( $user_id, $posted_field_ids, $errors, $old_values, $new_values ) {
		return bboss_xprofile_sync_wp_profile( $user_id, $posted_field_ids, $errors, $old_values, $new_values );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_updated_profile', 'bp_xprofile_sync_wp_profile', 999, 5 );

/**
 * Sync the name fields that were saved when other fields of the same save failed.
 *
 * The multi-field REST endpoint (used by the App) and the profile forms save every valid field
 * and only then fire `xprofile_updated_profile` with `$errors` set. A renamed member must not
 * keep matching their old name in @mentions and member search because an unrelated field was
 * refused, so the WordPress name and `display_name` are still refreshed for the name fields
 * that changed.
 *
 * `$new_values` holds the posted values in the form callers, including values the save refused,
 * so the value is read back from the database and compared with the value before the save.
 *
 * Every name field is copied, not only the one that changed: refreshing the display
 * name runs wp_update_user(), whose `profile_update` hook (bboss_xprofile_sync_bp_profile()) copies
 * the user meta back into the profile name fields, so a drifted copy - for example an empty
 * `first_name` meta - would otherwise overwrite that field. An empty profile value is copied only
 * for a posted field, so it cannot wipe the WordPress copy of a field the save did not include.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int   $user_id    ID for the user whose profile was saved.
 * @param array $old_values Array of original values before update, keyed by field ID.
 * @param array $new_values Array of values after update, keyed by field ID.
 *
 * @return void
 */
function bboss_xprofile_sync_wp_profile_saved_names( $user_id, $old_values, $new_values ) {
	if ( empty( $user_id ) || empty( $new_values ) || ! is_array( $new_values ) ) {
		return;
	}

	$name_meta_keys = array(
		'first_name' => (int) bboss_xprofile_firstname_field_id(),
		'last_name'  => (int) bboss_xprofile_lastname_field_id(),
		'nickname'   => (int) bboss_xprofile_nickname_field_id(),
	);

	$stored_values = array();
	$posted        = array();
	$changed       = false;

	foreach ( $name_meta_keys as $meta_key => $field_id ) {
		if ( empty( $field_id ) ) {
			continue;
		}

		$stored_values[ $meta_key ] = bboss_xprofile_get_field_data( $field_id, $user_id );

		if ( ! array_key_exists( $field_id, $new_values ) ) {
			continue;
		}

		$posted[ $meta_key ] = true;

		$old_value = isset( $old_values[ $field_id ]['value'] ) ? $old_values[ $field_id ]['value'] : null;

		// Synced only when a stored value changed: a refused or unchanged save writes nothing.
		if ( $stored_values[ $meta_key ] !== $old_value ) {
			$changed = true;
		}
	}

	if ( ! $changed ) {
		return;
	}

	foreach ( $stored_values as $meta_key => $stored_value ) {
		// A posted name field is always copied, so an empty one stays empty; the others only when set.
		if ( isset( $posted[ $meta_key ] ) || '' !== $stored_value ) {
			bboss_update_user_meta( $user_id, $meta_key, $stored_value );
		}
	}

	bboss_xprofile_update_display_name( $user_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_sync_wp_profile_saved_names' ) && ! function_exists( 'bb_xprofile_sync_wp_profile_saved_names' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_sync_wp_profile_saved_names()}.
	 *
	 * @deprecated Use bboss_xprofile_sync_wp_profile_saved_names() instead.
	 */
	function bb_xprofile_sync_wp_profile_saved_names( $user_id, $old_values, $new_values ) {
		return bboss_xprofile_sync_wp_profile_saved_names( $user_id, $old_values, $new_values );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return Transient name using logged in User ID.
 *
 * @param string $key - Transient prefix key
 * @param int    $widget_id - Widget id part of transient name string
 *
 * @return string $transient_name
 *
 * @since BuddyBoss 1.4.9
 */
function bboss_xprofile_get_profile_completion_transient_name( $key, $widget_id ) {

	$user_id        = get_current_user_id();
	$transient_name = $key . $user_id . $widget_id;

	return apply_filters( 'bp_xprofile_get_profile_completion_transient_name', $transient_name );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_profile_completion_transient_name' ) && ! function_exists( 'bp_xprofile_get_profile_completion_transient_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_profile_completion_transient_name()}.
	 *
	 * @deprecated Use bboss_xprofile_get_profile_completion_transient_name() instead.
	 */
	function bp_xprofile_get_profile_completion_transient_name( $key, $widget_id ) {
		return bboss_xprofile_get_profile_completion_transient_name( $key, $widget_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function returns user progress data by checking if data already exists in transient first. IF NO then follow
 * checking the progress logic.
 *
 * Clear transient when 1) Widget form settings update. 2) When Logged user profile updated. 3) When new profile fields
 * added/updated/deleted.
 *
 * @param array $settings - set of fieldset selected to show in progress & profile or cover photo selected to show in
 *                        progress.
 *
 * @return array $user_progress - user progress to render profile completion
 *
 * @since BuddyBoss 1.5.3
 */
function bboss_xprofile_get_user_profile_progress_data( $settings ) {

	$user_progress         = array();
	$user_progress_options = bboss_xprofile_get_selected_options_user_progress( $settings );

	// Do not proceed if no fields found based on settings.
	if ( isset( $user_progress_options['total_fields'] ) && $user_progress_options['total_fields'] <= 0 ) {
		return $user_progress;
	}

	// Format User Progress array to pass on to the template.
	$user_progress = bboss_xprofile_get_user_progress_formatted( $user_progress_options );

	return $user_progress;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_user_profile_progress_data' ) && ! function_exists( 'bp_xprofile_get_user_profile_progress_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_user_profile_progress_data()}.
	 *
	 * @deprecated Use bboss_xprofile_get_user_profile_progress_data() instead.
	 */
	function bp_xprofile_get_user_profile_progress_data( $settings ) {
		return bboss_xprofile_get_user_profile_progress_data( $settings );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function returns logged in user progress based on options selected in the widget form.
 *
 * @param array $group_ids - set of fieldset selected to show in progress
 * @param array $photo_types - profile or cover photo selected to show in progress
 *
 * @return array progress_details - raw details to calculate user progress
 *
 * @since BuddyBoss 1.4.9
 */
function bboss_xprofile_get_user_progress( $group_ids, $photo_types ) {

	if ( empty( $group_ids ) ) {
		$group_ids = array();
	}

	/* User Progress specific VARS. */
	$user_id                = get_current_user_id();
	$progress_details       = array();
	$grand_total_fields     = 0;
	$grand_completed_fields = 0;

	/* Profile Photo */

	// check if profile photo option still enabled.
	$is_profile_photo_disabled = bboss_disable_avatar_uploads();
	if ( ! $is_profile_photo_disabled && in_array( 'profile_photo', $photo_types ) ) {

		++ $grand_total_fields;

		$is_profile_photo_uploaded = ( bboss_get_user_has_avatar( $user_id ) ) ? 1 : 0;

		if ( $is_profile_photo_uploaded ) {
			++ $grand_completed_fields;
		} else {

			// check if profile gravatar option enabled.
			// blank setting will remove gravatar also
			if ( bboss_enable_profile_gravatar() && 'blank' !== get_option( 'avatar_default', 'mystery' ) ) {

				/**
				 * There is not any direct way to check gravatar set for user.
				 * Need to check $profile_url is send 200 status or not.
				 */
				$profile_url = get_avatar_url( $user_id, array( 'default' => '404' ) );

				$headers = get_headers( $profile_url, 1 );
				if ( ( ! empty( $headers ) ) && $headers[0] === 'HTTP/1.1 200 OK' && isset( $headers['Link'] ) ) {
					$is_profile_photo_uploaded = 1;
					++ $grand_completed_fields;
				}
			}
		}

		$progress_details['photo_type']['profile_photo'] = array(
			'is_uploaded' => $is_profile_photo_uploaded,
			'name'        => __( 'Profile Photo', 'buddyboss' ),
		);

	}

	/* Cover Photo */

	// check if cover photo option still enabled.
	$is_cover_photo_disabled = bboss_disable_cover_image_uploads();
	if ( ! $is_cover_photo_disabled && in_array( 'cover_photo', $photo_types ) ) {

		++ $grand_total_fields;

		$is_cover_photo_uploaded = ( bboss_attachments_get_user_has_cover_image( $user_id ) ) ? 1 : 0;

		if ( $is_cover_photo_uploaded ) {
			++ $grand_completed_fields;
		}

		$progress_details['photo_type']['cover_photo'] = array(
			'is_uploaded' => $is_cover_photo_uploaded,
			'name'        => __( 'Cover Photo', 'buddyboss' ),
		);

	}

	/* Groups Fields */

	// Get Groups and Group fields with Loggedin user data.
	$profile_groups = bboss_xprofile_get_groups(
		array(
			'fetch_fields'                   => true,
			'fetch_field_data'               => true,
			'user_id'                        => $user_id,
			'repeater_show_main_fields_only' => false,
			'fetch_social_network_fields'    => true,
		)
	);

	foreach ( $profile_groups as $single_group_details ) {

		if ( empty( $single_group_details->fields ) ) {
			continue;
		}

		/* Single Group Specific VARS */
		$group_id              = $single_group_details->id;
		$single_group_progress = array();

		// Consider only selected Groups ids from the widget form settings, skip all others.
		if ( ! in_array( $group_id, $group_ids ) ) {
			continue;
		}

		// Check if Current Group is repeater if YES then get number of fields inside current group.
		$is_group_repeater_str = bboss_xprofile_get_meta( $group_id, 'group', 'is_repeater_enabled', true );
		$is_group_repeater     = ( 'on' === $is_group_repeater_str ) ? true : false;

		/* Loop through all the fields and check if fields completed or not. */
		$group_total_fields     = 0;
		$group_completed_fields = 0;
		foreach ( $single_group_details->fields as $group_single_field ) {

			/**
			 * Added support for display name format support from platform.
			 * Get the current display settings from BuddyBoss > Settings > Profiles > Display Name Format.
			 */
			if ( function_exists( 'bboss_core_hide_display_name_field' ) && true === bboss_core_hide_display_name_field( $group_single_field->id ) ) {
				continue;
			}

			// If current group is repeater then only consider first set of fields.
			if ( $is_group_repeater ) {

				// If field not a "clone number 1" then stop. That means proceed with the first set of fields and restrict others.
				$field_id     = $group_single_field->id;
				$clone_number = bboss_xprofile_get_meta( $field_id, 'field', '_clone_number', true );
				if ( $clone_number > 1 ) {
					continue;
				}
			}

			// For Social networks field check child field is completed or not
			if  ( 'socialnetworks' == $group_single_field->type ){
				$field_data_value = bboss_xprofile_safe_unserialize( $group_single_field->data->value ); // Object injection guard.
				$children = $group_single_field->type_obj->field_obj->get_children();
				foreach ( $children as $child ){
					if ( isset( $field_data_value[$child->name] ) &&  ! empty( $field_data_value[$child->name] ) ) {
						++ $group_completed_fields;
					}
					++ $group_total_fields;
				}
			} else{
				$field_data_value = bboss_xprofile_safe_unserialize( $group_single_field->data->value ); // Object injection guard.

				if ( ! empty( $field_data_value ) ) {
					++ $group_completed_fields;
				}

				++ $group_total_fields;
			}
		}

		/* Prepare array to return group specific progress details */
		$single_group_progress['group_name']             = $single_group_details->name;
		$single_group_progress['group_total_fields']     = $group_total_fields;
		$single_group_progress['group_completed_fields'] = $group_completed_fields;

		$grand_total_fields     += $group_total_fields;
		$grand_completed_fields += $group_completed_fields;

		$progress_details['groups'][ $group_id ] = $single_group_progress;

	}

	/* Total Fields vs completed fields to calculate progress percentage. */
	$progress_details['total_fields']     = $grand_total_fields;
	$progress_details['completed_fields'] = $grand_completed_fields;

	/**
	 * Filter returns User Progress array.
	 *
	 * @since BuddyBoss 1.2.5
	 */
	$bb_filtered_value = apply_filters( 'bboss_xprofile_pc_user_progress', $progress_details );
	// @bbwt-com-start legacy-hook-names
	$bb_filtered_value = apply_filters( 'xprofile_pc_user_progress', $bb_filtered_value );
	// @bbwt-com-end legacy-hook-names
	return $bb_filtered_value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_user_progress' ) && ! function_exists( 'bp_xprofile_get_user_progress' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_user_progress()}.
	 *
	 * @deprecated Use bboss_xprofile_get_user_progress() instead.
	 */
	function bp_xprofile_get_user_progress( $group_ids, $photo_types ) {
		return bboss_xprofile_get_user_progress( $group_ids, $photo_types );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function formats user progress to pass on to templates.
 *
 * @param array $user_progress_arr - raw details to calculate user progress
 *
 * @return array $user_prgress_formatted - user progress to render profile completion
 *
 * @since BuddyBoss 1.4.9
 */
function bboss_xprofile_get_user_progress_formatted( $user_progress_arr ) {

	/* Groups */

	$loggedin_user_domain = bboss_loggedin_user_domain();
	$profile_slug         = bboss_get_profile_slug();

	// Calculate Total Progress percentage.
	// Default to 0% when there are no total fields to prevent division by zero errors.
	// This can occur when no profile groups or photo types are selected in widget settings.
	$profile_completion_percentage = 0;
	if ( isset( $user_progress_arr['total_fields'] ) && $user_progress_arr['total_fields'] > 0 ) {
		$profile_completion_percentage = round( ( $user_progress_arr['completed_fields'] * 100 ) / $user_progress_arr['total_fields'] );
	}
	$user_prgress_formatted        = array(
		'completion_percentage' => $profile_completion_percentage,
	);

	// Group specific details
	$listing_number = 1;
	if ( isset( $user_progress_arr['groups'] ) ) {
		foreach ( $user_progress_arr['groups'] as $group_id => $group_details ) {

			$group_link = trailingslashit( $loggedin_user_domain . $profile_slug . '/edit/group/' . $group_id );

			/*
			 * Translate at render time: the progress array is cached per user without a language,
			 * so the cache keeps the raw group name and each request filters it in its own language.
			 */
			/* This filter is documented in bboss-xprofile/bboss-xprofile-template.php */
			$group_label = apply_filters( 'bp_get_the_profile_group_name', $group_details['group_name'] );

			$user_prgress_formatted['groups'][] = array(
				'number'             => $listing_number,
				'label'              => $group_label,
				'link'               => $group_link,
				'is_group_completed' => ( $group_details['group_total_fields'] === $group_details['group_completed_fields'] ) ? true : false,
				'total'              => $group_details['group_total_fields'],
				'completed'          => $group_details['group_completed_fields'],
			);

			$listing_number ++;
		}
	}

	/* Profile Photo */
	if ( isset( $user_progress_arr['photo_type']['profile_photo'] ) ) {

		$change_avatar_link  = trailingslashit( $loggedin_user_domain . $profile_slug . '/change-avatar' );
		$is_profile_uploaded = ( 1 === $user_progress_arr['photo_type']['profile_photo']['is_uploaded'] );

		$user_prgress_formatted['groups'][] = array(
			'number'             => $listing_number,
			// Translated here, not from the cached name, so the label follows the current language.
			'label'              => __( 'Profile Photo', 'buddyboss' ),
			'link'               => $change_avatar_link,
			'is_group_completed' => ( $is_profile_uploaded ) ? true : false,
			'total'              => 1,
			'completed'          => ( $is_profile_uploaded ) ? 1 : 0,
		);

		$listing_number ++;
	}

	/* Cover Photo */
	if ( isset( $user_progress_arr['photo_type']['cover_photo'] ) ) {

		$change_cover_link = trailingslashit( $loggedin_user_domain . $profile_slug . '/change-cover-image' );
		$is_cover_uploaded = ( 1 === $user_progress_arr['photo_type']['cover_photo']['is_uploaded'] );

		$user_prgress_formatted['groups'][] = array(
			'number'             => $listing_number,
			// Translated here, not from the cached name, so the label follows the current language.
			'label'              => __( 'Cover Photo', 'buddyboss' ),
			'link'               => $change_cover_link,
			'is_group_completed' => ( $is_cover_uploaded ) ? true : false,
			'total'              => 1,
			'completed'          => ( $is_cover_uploaded ) ? 1 : 0,
		);

		$listing_number ++;
	}

	/**
	 * Filter returns User Progress array in the template friendly format.
	 *
	 * @since BuddyBoss 1.2.5
	 */
	$bb_filtered_value = apply_filters( 'bboss_xprofile_pc_user_progress_formatted', $user_prgress_formatted );
	// @bbwt-com-start legacy-hook-names
	$bb_filtered_value = apply_filters( 'xprofile_pc_user_progress_formatted', $bb_filtered_value );
	// @bbwt-com-end legacy-hook-names
	return $bb_filtered_value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_user_progress_formatted' ) && ! function_exists( 'bp_xprofile_get_user_progress_formatted' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_user_progress_formatted()}.
	 *
	 * @deprecated Use bboss_xprofile_get_user_progress_formatted() instead.
	 */
	function bp_xprofile_get_user_progress_formatted( $user_progress_arr ) {
		return bboss_xprofile_get_user_progress_formatted( $user_progress_arr );
	}
}
// @bbwt-com-end compat-layer


/**
 * Reset cover image position while uploading/deleting profile cover photo.
 *
 * @since BuddyBoss 1.5.1
 *
 * @param int $user_id User ID.
 */
function bboss_xprofile_reset_cover_image_position( $user_id ) {
	if ( ! empty( (int) $user_id ) ) {
		bboss_delete_user_meta( (int) $user_id, 'bp_cover_position' );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_reset_cover_image_position' ) && ! function_exists( 'bp_xprofile_reset_cover_image_position' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_reset_cover_image_position()}.
	 *
	 * @deprecated Use bboss_xprofile_reset_cover_image_position() instead.
	 */
	function bp_xprofile_reset_cover_image_position( $user_id ) {
		return bboss_xprofile_reset_cover_image_position( $user_id );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_cover_image_uploaded', 'bp_xprofile_reset_cover_image_position', 10, 1 );
add_action( 'xprofile_cover_image_deleted', 'bp_xprofile_reset_cover_image_position', 10, 1 );

/**
 * Function will return the users id based on given xprofile field id and field value.
 *
 * @param int    $field_id  to check against the filed id.
 * @param string $field_val to check against the filed value.
 *
 * @since BuddyBoss 1.5.7
 *
 * @return bool|array
 */
function bboss_xprofile_get_users_by_field_value( $field_id, $field_val ) {
	global $wpdb, $bp;

	$bp_table = $bp->profile->table_name_data;

	$get_desired = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT U.ID " .
			"FROM $bp_table B, $wpdb->users U " .
			"WHERE B.user_id = U.ID " .
			"AND B.field_id = %d " .
			"AND B.value = %s"
			, $field_id
			, $field_val
		)
	);

	if( count( $get_desired ) ) {
		return $get_desired;
	} else {
		return false;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_users_by_field_value' ) && ! function_exists( 'bp_xprofile_get_users_by_field_value' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_users_by_field_value()}.
	 *
	 * @deprecated Use bboss_xprofile_get_users_by_field_value() instead.
	 */
	function bp_xprofile_get_users_by_field_value( $field_id, $field_val ) {
		return bboss_xprofile_get_users_by_field_value( $field_id, $field_val );
	}
}
// @bbwt-com-end compat-layer


/**
 * Enabled the social networks for members or not.
 *
 * @since BuddyBoss 1.9.1
 *
 * @return bool True if enabled the social networks otherwise false.
 */
function bboss_enabled_member_social_networks() {
	static $social_networks_id = '';

	if ( '' === $social_networks_id ) {
		global $wpdb, $bp;

		$social_networks_id = (int) $wpdb->get_var( "SELECT a.id FROM {$bp->table_prefix}bp_xprofile_fields a WHERE parent_id = 0 AND type = 'socialnetworks' " ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	return apply_filters( 'bb_enabled_member_social_networks', (bool) $social_networks_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_enabled_member_social_networks' ) && ! function_exists( 'bb_enabled_member_social_networks' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_enabled_member_social_networks()}.
	 *
	 * @deprecated Use bboss_enabled_member_social_networks() instead.
	 */
	function bb_enabled_member_social_networks() {
		return bboss_enabled_member_social_networks();
	}
}
// @bbwt-com-end compat-layer


/**
 * Get social networks field values.
 *
 * @since BuddyBoss 1.9.1
 *
 * @param int|null $user_id ID of the user or null. Default current displayed user profile ID.
 *
 * @return array
 */
function bboss_get_user_social_networks_field_value( $user_id = null ) {
	global $wpdb, $bp;

	$social_networks_id = (int) $wpdb->get_var( "SELECT a.id FROM {$bp->table_prefix}bp_xprofile_fields a WHERE parent_id = 0 AND type = 'socialnetworks' " ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	$original_option_values = array();

	$user = ( null !== $user_id && 0 < $user_id ) ? $user_id : bboss_displayed_user_id();

	if ( $social_networks_id > 0 ) {
		$original_option_values = bboss_xprofile_safe_unserialize( BBoss_XProfile_ProfileData::get_value_byid( $social_networks_id, $user ) ); // Object injection guard.
	}

	return $original_option_values;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_user_social_networks_field_value' ) && ! function_exists( 'bb_get_user_social_networks_field_value' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_user_social_networks_field_value()}.
	 *
	 * @deprecated Use bboss_get_user_social_networks_field_value() instead.
	 */
	function bb_get_user_social_networks_field_value( $user_id = null ) {
		return bboss_get_user_social_networks_field_value( $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Get a profile Field Type object.
 *
 * @since BuddyBoss 2.3.70
 *
 * @param int $field_id ID of the field.
 *
 * @return BBoss_XProfile_Field_Type|null Field Type object if found, otherwise null.
 */
function bboss_xprofile_get_field_type( $field_id ) {
	$field_type = null;
	$field      = bboss_xprofile_get_field( $field_id, null, false );

	if ( $field instanceof BBoss_XProfile_Field ) {
		$field_type = $field->type_obj;
	}

	return $field_type;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_field_type' ) && ! function_exists( 'bb_xprofile_get_field_type' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_field_type()}.
	 *
	 * @deprecated Use bboss_xprofile_get_field_type() instead.
	 */
	function bb_xprofile_get_field_type( $field_id ) {
		return bboss_xprofile_get_field_type( $field_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to update xprofile social networks field values.
 *
 * @since BuddyBoss 2.4.30
 *
 * @return void
 */
function bboss_xprofile_update_social_network_fields() {
	global $wpdb, $bb_background_updater;

	/**
	 * Check the google+ was setup or not in social network field.
	 */
	$table_name      = bboss_core_get_table_prefix() . 'bp_xprofile_fields';
	$social_networks = $wpdb->get_col( "SELECT id FROM {$table_name} a WHERE type = 'socialnetworks'" ); //phpcs:ignore
	if (
		! empty( $social_networks ) &&
		! is_wp_error( $social_networks )
	) {
		foreach ( $social_networks as $network_field_id ) {
			$field = bboss_xprofile_get_field( $network_field_id );
			if ( ! empty( $field->id ) ) {
				$field_name      = 'google';
				$sql             = $wpdb->prepare( "SELECT id from {$table_name} WHERE parent_id = %d AND name = %s", $field->id, $field_name ); // phpcs:ignore
				$google_field_id = $wpdb->get_var( $sql ); //phpcs:ignore

				if ( ! empty( $google_field_id ) ) {
					$wpdb->query( "DELETE FROM {$table_name} WHERE id = {$google_field_id}" ); //phpcs:ignore

					$bb_background_updater->data(
						array(
							'type'     => 'xprofile',
							'group'    => 'bb_remove_google_plus_fields',
							'data_id'  => $network_field_id,
							'priority' => 5,
							'callback' => 'bboss_remove_google_plus_fields',
							'args'     => array( $network_field_id, $field_name ),
						)
					);

					$bb_background_updater->save();
				}
			}
		}
		$bb_background_updater->dispatch();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_social_network_fields' ) && ! function_exists( 'bb_xprofile_update_social_network_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_social_network_fields()}.
	 *
	 * @deprecated Use bboss_xprofile_update_social_network_fields() instead.
	 */
	function bb_xprofile_update_social_network_fields() {
		return bboss_xprofile_update_social_network_fields();
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to remove google+ field values from xprofile data.
 *
 * @since BuddyBoss 2.4.30
 *
 * @param int    $field_id   To check against the filed id.
 * @param string $field_name To check against the filed name.
 *
 * @return void
 */
function bboss_remove_google_plus_fields( $field_id, $field_name ) {
	global $wpdb, $bb_background_updater;
	if ( empty( $field_name ) || empty( $field_id ) ) {
		return;
	}

	$table_name = bboss_core_get_table_prefix() . 'bp_xprofile_data';
	$user_ids   = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT user_id FROM {$table_name} WHERE field_id = %d and value like %s limit 0, 20", $field_id, '%' . $wpdb->esc_like( $field_name ) . '%' ) ); // phpcs:ignore

	if (
		! empty( $user_ids ) &&
		! is_wp_error( $user_ids )
	) {
		foreach ( $user_ids as $user_id ) {
			$field_data = new BBoss_XProfile_ProfileData( $field_id, $user_id );
			$data_value = bboss_xprofile_safe_unserialize( $field_data->value ); // Object injection guard.
			if ( ! empty( $data_value ) && isset( $data_value[ $field_name ] ) ) {
				$field_value = $data_value[ $field_name ];
				unset( $data_value[ $field_name ] );
				update_user_meta( $user_id, 'bb_xprofile_social_google_plus', $field_value );
				$field_data->value = maybe_serialize( $data_value );
				$field_data->save();
			}
		}

		$bb_background_updater->data(
			array(
				'type'     => 'xprofile',
				'group'    => 'bb_remove_google_plus_fields',
				'data_id'  => $field_id,
				'priority' => 5,
				'callback' => 'bboss_remove_google_plus_fields',
				'args'     => array( $field_id, $field_name ),
			)
		);

		$bb_background_updater->save()->dispatch();
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_remove_google_plus_fields' ) && ! function_exists( 'bb_remove_google_plus_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_remove_google_plus_fields()}.
	 *
	 * @deprecated Use bboss_remove_google_plus_fields() instead.
	 */
	function bb_remove_google_plus_fields( $field_id, $field_name ) {
		return bboss_remove_google_plus_fields( $field_id, $field_name );
	}
}
// @bbwt-com-end compat-layer


/**
 * Function to save the xprofile fields data.
 *
 * @since BuddyBoss 2.5.90
 *
 * @param array $posted_field_ids Request array.
 * @param array $is_required      Field is required or not.
 *
 * @return bool
 */
function bboss_xprofile_save_fields( $posted_field_ids = array(), $is_required = array() ) {
	$errors = false;

	// Now we've checked for required fields, lets save the values.
	$old_values = $new_values = array();

	if ( ! empty( $posted_field_ids ) ) {
		// bb_xprofile_can_change_field_visibility() resolves the capability from
		// allow_custom_visibility field meta. Prime the whole set in one query so the gate
		// does not issue a meta lookup per posted field on a cold cache.
		bboss_xprofile_update_meta_cache( array( 'field' => wp_parse_id_list( $posted_field_ids ) ) );

		foreach ( (array) $posted_field_ids as $field_id ) {

			// Certain types of fields (checkboxes, multiselects) may come through empty. Save them as an empty array so that they don't get overwritten by the default on the next edit.
			$value = bboss_sanitize_posted_content( $_POST[ 'field_' . $field_id ] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce checked in xprofile_screen_edit_profile(); sanitised on save by xprofile_sanitize_data_value_before_save() (xprofile_data_value_before_save), which expects the slashed value.

			$visibility_level = ! empty( $_POST[ 'field_' . $field_id . '_visibility' ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'field_' . $field_id . '_visibility' ] ) ) : 'public'; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in xprofile_screen_edit_profile().

			// Save the old and new values. They will be
			// passed to the filter and used to determine
			// whether an activity item should be posted.
			$old_values[ $field_id ] = array(
				'value'      => bboss_xprofile_get_field_data( $field_id, bboss_displayed_user_id() ),
				'visibility' => bboss_xprofile_get_field_visibility_level( $field_id, bboss_displayed_user_id() ),
			);

			// Update the field data and visibility level. Locked fields (enforced visibility or
			// display-name format) never render a control, so their stored level is left untouched.
			//
			// Levels smuggled onto a locked field before this gate existed are handled per
			// lock type. An enforced field keeps allow_custom_visibility='disabled', so
			// xprofile_get_field_visibility_level() substitutes the admin default and the
			// stored value is inert - no cleanup needed. A display-name-locked field keeps
			// 'allowed', so the same getter returns the stored value and
			// bp_xprofile_get_hidden_fields_for_user() acts on it - verified on the first-name
			// field, which a stale 'adminsonly' drops from the guest profile loop entirely
			// (the nickname field happens to be excluded downstream; first name is not).
			// Gating every writer stops new values; the one-time cleanup for existing ones is
			// tracked separately. See PROD-10323 section 13f.
			if ( bboss_xprofile_can_change_field_visibility( $field_id ) ) {
				bboss_xprofile_set_field_visibility_level( $field_id, bboss_displayed_user_id(), $visibility_level );
			}
			$field_updated = bboss_xprofile_set_field_data( $field_id, bboss_displayed_user_id(), $value, ( $is_required[ $field_id ] ?? false ) );

			// We need to pass post value here.
			// If we get value from xprofile_get_field_data function then date format change and it will not validate as per Y-m-d 00:00:00 format.
			$new_values[ $field_id ] = array(
				'value'      => $value,
				'visibility' => bboss_xprofile_get_field_visibility_level( $field_id, bboss_displayed_user_id() ),
			);

			$value = bboss_xprofile_get_field_data( $field_id, bboss_displayed_user_id() );

			if ( ! $field_updated ) {
				$errors = true;
			} else {

				/**
				 * Fires on each iteration of an XProfile field being saved with no error.
				 *
				 * @since BuddyPress 1.1.0
				 *
				 * @param int    $field_id ID of the field that was saved.
				 * @param string $value    Value that was saved to the field.
				 */
				do_action( 'xprofile_profile_field_data_updated', $field_id, $value );
			}
		}
	}

	/**
	 * Fires after all XProfile fields have been saved for the current profile.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int   $value            Displayed user ID.
	 * @param array $posted_field_ids Array of field IDs that were edited.
	 * @param bool  $errors           Whether or not any errors occurred.
	 * @param array $old_values       Array of original values before updated.
	 * @param array $new_values       Array of newly saved values after update.
	 */
	do_action( 'xprofile_updated_profile', bboss_displayed_user_id(), $posted_field_ids, $errors, $old_values, $new_values );

	return $errors;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_save_fields' ) && ! function_exists( 'bb_xprofile_save_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_save_fields()}.
	 *
	 * @deprecated Use bboss_xprofile_save_fields() instead.
	 */
	function bb_xprofile_save_fields( $posted_field_ids = array(), $is_required = array() ) {
		return bboss_xprofile_save_fields( $posted_field_ids, $is_required );
	}
}
// @bbwt-com-end compat-layer


/**
 * Background job for migrating the user profile visibility data's to visibility table.
 *
 * @since BuddyBoss 2.6.50
 *
 * @param bool $background True if run in the background.
 * @param int  $page       Page number as offset for getting users.
 *
 * @return void|array
 */
function bboss_migrate_xprofile_visibility( $background = false, $page = 1 ) {
	global $wpdb, $bb_background_updater;

	$page = ! empty( $_POST['offset'] ) ? (int) $_POST['offset'] : $page; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in bp_admin_repair_tools_wrapper_function() when run as a repair tool.
	$bp   = bboss();
	$args = array(
		'number' => apply_filters( 'bb_migrate_xprofile_visibility_users_number', 100 ),
		'paged'  => $page,
		'fields' => 'ID',
	);

	$users = get_users( $args );

	// Delete old count status on starting migration from repair community or no users exists.
	if ( ( ! $background && 1 === $page ) || empty( $users ) ) {
		delete_site_option( 'bb_xprofile_visibility_migrated_count' );
	}

	// No more users to process.
	if ( empty( $users ) ) {

		if ( ! $background ) {
			/* translators: Status of current action. */
			$statement = __( 'Migrate visibility settings of profile fields to the new structure&hellip; %s', 'buddyboss' );

			// All done!
			return array(
				'status'  => 1,
				'message' => sprintf( $statement, __( 'Complete!', 'buddyboss' ) ),
			);
		}

		return;
	}

	foreach ( $users as $user_id ) {

		$visibility_levels = get_user_meta( $user_id, 'bp_xprofile_visibility_levels', true );
		if ( ! empty( $visibility_levels ) ) {
			$default_field_ids = array(
				bboss_xprofile_firstname_field_id(),
				bboss_xprofile_lastname_field_id(),
				bboss_xprofile_nickname_field_id(),
			);

			foreach ( $default_field_ids as $default_field_id ) {
				if ( empty( $visibility_levels[ $default_field_id ] ) ) {
					$visibility_level = bboss_xprofile_get_field_visibility_level( $default_field_id, $user_id );
					bboss_xprofile_set_field_visibility_level( $default_field_id, $user_id, $visibility_level );
				}
			}
		} else {
			// Get all profile field data for the user and set the visibility levels.
			$profile_data = BBoss_XProfile_ProfileData::get_all_for_user( $user_id );
			foreach ( $profile_data as $field_name => $field_data ) {
				if ( ! empty( $field_data ) && ! empty( $field_data['field_id'] ) ) {
					$visibility_level = bboss_xprofile_get_field_visibility_level( $field_data['field_id'], $user_id );
					bboss_xprofile_set_field_visibility_level( $field_data['field_id'], $user_id, $visibility_level );
				}
			}
		}

		$visibility_levels = get_user_meta( $user_id, 'bp_xprofile_visibility_levels', true );
		if ( ! empty( $visibility_levels ) ) {

			// Query existing entries for the user.
			$existing_entries = $wpdb->get_results(
				$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
					"SELECT field_id, value FROM {$bp->profile->table_name_visibility} WHERE user_id = %d",
					$user_id
				),
				OBJECT_K
			);

			// Prepare placeholders for the insert and update queries.
			$update_placeholders = array();
			$insert_placeholders = array();
			$delete_placeholders = array();

			// Collect field IDs that need to be deleted.
			$fields_to_delete = array_diff_key( $existing_entries, $visibility_levels );

			if ( ! empty( $fields_to_delete ) ) {
				foreach ( $fields_to_delete as $field_id => $entry ) {
					$delete_placeholders[] = $wpdb->prepare( '%d', $field_id );
				}
			}

			$current_time = bboss_core_current_time();
			foreach ( $visibility_levels as $field_id => $level ) {
				if ( isset( $existing_entries[ $field_id ] ) ) {
					if ( $existing_entries[ $field_id ]->value !== $level ) {

						// Prepare an update query.
						$update_placeholders[] = $wpdb->prepare(
							// phpcs:ignore
							"UPDATE {$bp->profile->table_name_visibility} SET value = %s, last_updated = %s WHERE user_id = %d AND field_id = %d",
							$level,
							$current_time,
							$user_id,
							$field_id
						);
					}
				} else {
					// Prepare an insert query.
					$insert_placeholders[] = $wpdb->prepare( '(%d, %d, %s, %s)', $field_id, $user_id, $level, $current_time );
				}
			}

			// Execute delete queries.
			if ( ! empty( $delete_placeholders ) ) {
				$delete_placeholders = implode( ', ', $delete_placeholders );
				$delete_query        = "DELETE FROM {$bp->profile->table_name_visibility} WHERE user_id = %d AND field_id IN ({$delete_placeholders})";
				$wpdb->query( $wpdb->prepare( $delete_query, $user_id ) ); // phpcs:ignore
			}

			// Execute update queries.
			foreach ( $update_placeholders as $update_query ) {
				$wpdb->query( $update_query ); // phpcs:ignore
			}

			// Insert new entries.
			if ( ! empty( $insert_placeholders ) ) {
				$insert_placeholders = implode( ', ', $insert_placeholders );
				$insert_query        = "INSERT INTO {$bp->profile->table_name_visibility} ( field_id, user_id, value, last_updated ) VALUES {$insert_placeholders}";
				$wpdb->query( $insert_query ); // phpcs:ignore
			}
		} else {

			// Delete if somehow old data exists and no visibility user meta data exists.
			$delete_query = "DELETE FROM {$bp->profile->table_name_visibility} WHERE user_id = %d";
			$wpdb->query( $wpdb->prepare( $delete_query, $user_id ) ); // phpcs:ignore
		}
	}

	// This batch wrote visibility rows directly (bypassing BB_XProfile_Visibility's own
	// invalidation), so clear the per-request field-ids memo in case a read for a migrated user
	// runs later in the same request.
	if ( class_exists( 'BBoss_XProfile_Visibility' ) ) {
		BBoss_XProfile_Visibility::flush_field_ids_cache();
	}

	// If running in the background, schedule the next batch.
	if ( $background ) {
		$bb_background_updater->data(
			array(
				'type'     => 'migrate_xprofile_visibility',
				'group'    => 'bb_migrate_xprofile_visibility',
				'priority' => 3,
				'callback' => 'bboss_migrate_xprofile_visibility',
				'args'     => array( true, $page + 1 ),
			)
		);

		$bb_background_updater->save()->dispatch();

	} else {

		$total = ( (int) get_site_option( 'bb_xprofile_visibility_migrated_count', 0 ) + count( $users ) );
		update_site_option( 'bb_xprofile_visibility_migrated_count', $total );

		$records_updated = sprintf(
		/* translators: total users */
			_n( '%s user visibility data migrated successfully', '%s users visibility data migrated successfully', $total, 'buddyboss' ),
			bboss_core_number_format( $total )
		);

		return array(
			'status'  => 'running',
			'offset'  => $page + 1,
			'records' => $records_updated,
		);
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_migrate_xprofile_visibility' ) && ! function_exists( 'bb_migrate_xprofile_visibility' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_migrate_xprofile_visibility()}.
	 *
	 * @deprecated Use bboss_migrate_xprofile_visibility() instead.
	 */
	function bb_migrate_xprofile_visibility( $background = false, $page = 1 ) {
		return bboss_migrate_xprofile_visibility( $background, $page );
	}
}
// @bbwt-com-end compat-layer


if ( ! function_exists( 'bboss_xprofile_safe_unserialize' ) ) {

	/**
	 * Safely unserialize an xProfile field value that originates from, or may
	 * contain, untrusted input — without ever instantiating PHP objects.
	 *
	 * Profile values for checkbox, multiselectbox and socialnetworks fields may be
	 * stored or submitted as a serialized array. Passing untrusted input straight
	 * to maybe_unserialize() (a bare unserialize()) enables PHP object injection: a
	 * crafted serialized object would be instantiated and its magic methods
	 * (__wakeup/__destruct) executed, potentially triggering a POP gadget chain.
	 *
	 * This helper mirrors maybe_unserialize() for all legitimate data — it returns
	 * the value unchanged when it is not a serialized string, and returns the
	 * unserialized array/scalar otherwise — but uses the native allowed_classes
	 * option so any object in the payload is decoded as an inert
	 * __PHP_Incomplete_Class instead of a real instance. No magic methods run.
	 *
	 * The platform requires PHP 7.4+, where the allowed_classes option is always
	 * available, so no older-PHP fallback is needed.
	 *
	 * @since BuddyBoss 3.0.5
	 *
	 * @param mixed $value Possibly-serialized value.
	 *
	 * @return mixed Unserialized value with objects disallowed, or the original value when not serialized.
	 */
	function bboss_xprofile_safe_unserialize( $value ) {
		if ( ! is_string( $value ) || ! is_serialized( $value ) ) {
			return $value;
		}

		// phpcs:ignore PHPCompatibility.FunctionUse.NewFunctionParameters.unserialize_optionsFound,WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize -- The options arg is available on PHP 7+ (platform requires 7.4+); object injection is mitigated by allowed_classes => false, so no objects are ever instantiated from the input.
		return unserialize( $value, array( 'allowed_classes' => false ) );
	}
	// @bbwt-com-start compat-layer
	// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
	if ( function_exists( 'bboss_xprofile_safe_unserialize' ) && ! function_exists( 'bb_xprofile_safe_unserialize' ) ) {
		/**
		 * Backward-compatible alias of {@see bboss_xprofile_safe_unserialize()}.
		 *
		 * @deprecated Use bboss_xprofile_safe_unserialize() instead.
		 */
		function bb_xprofile_safe_unserialize( $value ) {
			return bboss_xprofile_safe_unserialize( $value );
		}
	}
	// @bbwt-com-end compat-layer

}

/**
 * Check whether a profile field's visibility level may be changed on a member's behalf.
 *
 * Resolves the two site-level locks that hide a field's visibility control:
 *
 * - The admin "Enforce field visibility" setting and the display-name-format rules carried
 *   by the `bp_xprofile_change_field_visibility` capability, which is read from the
 *   profile-loop globals. Save handlers run outside that loop, so the globals are set for
 *   the duration of the check and restored afterwards.
 * - `bboss_core_hide_display_name_field()`, which hides a name component from every form
 *   depending on the display-name format. The capability does not cover the same fields as
 *   this one, so both are consulted - see the inline note below.
 *
 * Despite the name, the answer is a property of the *field*, not of the acting user: the
 * only user-dependent branch in `bboss_xprofile_map_meta_caps()` compares `$profile_user_id`
 * with `bboss_displayed_user_id()`, and with no cap args passed those are the same value, so
 * it never fires. Do not rely on this returning true for administrators or moderators -
 * a locked field is locked for everyone, which is what the renderers already do.
 *
 * Use it wherever a visibility level is written on behalf of a member, so the locks are
 * honoured on save and not only when the control is rendered.
 *
 * @since BuddyBoss 3.4.4
 *
 * @param int $field_id ID of the profile field.
 *
 * @return bool True when the field's visibility level may be written.
 */
function bboss_xprofile_can_change_field_visibility( $field_id ) {
	$field_id = (int) $field_id;
	if ( empty( $field_id ) ) {
		return false;
	}

	$field_object = bboss_xprofile_get_field( $field_id, null, false );
	if ( ! $field_object instanceof BBoss_XProfile_Field || empty( $field_object->id ) ) {
		return false;
	}

	// The capability and bp_core_hide_display_name_field() lock overlapping but different
	// sets: the capability locks the nickname field always and the first-name field under
	// the first-name / first-last-name formats, while bp_core_hide_display_name_field()
	// locks the last-name field under the first-name / nickname formats and the first-name
	// field under the nickname format. Both are site rules that stop the control being
	// rendered, so a writer must honour the union or a crafted POST reaches a field that no
	// screen offers.
	if ( function_exists( 'bboss_core_hide_display_name_field' ) && true === bboss_core_hide_display_name_field( $field_id ) ) {
		return false;
	}

	$had_template    = array_key_exists( 'profile_template', $GLOBALS );
	$had_field       = array_key_exists( 'field', $GLOBALS );
	$template_backup = $had_template ? $GLOBALS['profile_template'] : null;
	$field_backup    = $had_field ? $GLOBALS['field'] : null;

	// The capability map and the display-name-format filters read the field from the loop globals.
	$GLOBALS['profile_template']              = new stdClass();
	$GLOBALS['profile_template']->in_the_loop = true;
	$GLOBALS['field']                         = $field_object;

	$can_change = bboss_current_user_can( 'bp_xprofile_change_field_visibility' );

	if ( $had_template ) {
		$GLOBALS['profile_template'] = $template_backup;
	} else {
		unset( $GLOBALS['profile_template'] );
	}

	if ( $had_field ) {
		$GLOBALS['field'] = $field_backup;
	} else {
		unset( $GLOBALS['field'] );
	}

	return (bool) $can_change;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_can_change_field_visibility' ) && ! function_exists( 'bb_xprofile_can_change_field_visibility' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_can_change_field_visibility()}.
	 *
	 * @deprecated Use bboss_xprofile_can_change_field_visibility() instead.
	 */
	function bb_xprofile_can_change_field_visibility( $field_id ) {
		return bboss_xprofile_can_change_field_visibility( $field_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Default ceiling on how many matches ONE PASS of a search may re-resolve in PHP.
 *
 * Two independent budgets apply the same contract - the per-member visibility pass and the
 * profile-field pass - and both fire on a single search. Holding the number in one place keeps them
 * from drifting apart, which would make the ceiling a site hits depend on which leg it hit first.
 * The filter is what sites tune; this is only the default it is handed.
 *
 * @since BuddyBoss 3.5.0
 *
 * @return int Default candidate limit.
 */
function bboss_xprofile_default_search_candidate_limit() {
	return 500;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_default_search_candidate_limit' ) && ! function_exists( 'bb_xprofile_default_search_candidate_limit' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_default_search_candidate_limit()}.
	 *
	 * @deprecated Use bboss_xprofile_default_search_candidate_limit() instead.
	 */
	function bb_xprofile_default_search_candidate_limit() {
		return bboss_xprofile_default_search_candidate_limit();
	}
}
// @bbwt-com-end compat-layer


/**
 * Whether every name part is readable by this viewer, so no name search of theirs can be filtered.
 *
 * A moderator reads every field, so no match can be hidden from them - and that has to be answered
 * once, for BOTH halves of the name-search rule. The per-member half and the site-wide Display Name
 * Format half are resolved in different places; when only the first one asked, a moderator searching
 * under a format hide had their own match dropped by the half that never checked.
 *
 * The guest sentinel is not a real user row, so it never reaches bboss_user_can().
 *
 * @since BuddyBoss 3.5.0
 *
 * @param int $viewer_id Viewer the visibility is evaluated for.
 * @return bool True when no name part can be hidden from this viewer.
 */
function bboss_xprofile_search_viewer_sees_every_name( $viewer_id ) {
	$viewer_id = (int) $viewer_id;

	if ( empty( $viewer_id ) ) {
		return false;
	}

	if ( bboss_core_guest_viewer_id() === $viewer_id ) {
		return false;
	}

	return (bool) bboss_user_can( $viewer_id, 'bp_moderate' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_search_viewer_sees_every_name' ) && ! function_exists( 'bb_xprofile_search_viewer_sees_every_name' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_search_viewer_sees_every_name()}.
	 *
	 * @deprecated Use bboss_xprofile_search_viewer_sees_every_name() instead.
	 */
	function bb_xprofile_search_viewer_sees_every_name( $viewer_id ) {
		return bboss_xprofile_search_viewer_sees_every_name( $viewer_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Users whose name-search match lies only in a name part hidden from the viewer.
 *
 * BBoss_User_Query resolves `search_terms` with `SELECT ID FROM wp_users WHERE display_name LIKE ...`.
 * The `display_name` column always stores the member's full name, so under the "First Name & Last
 * Name" format it contains the surname even when that field's visibility hides it. The row itself
 * is never rendered — bboss_core_get_user_displayname() redacts the name before output — but the
 * *match* is the disclosure: searching a guessed surname and getting exactly one member back
 * confirms it. A directory that hides a surname must not answer questions about it either.
 *
 * The candidate set is deliberately narrow. Two sources feed it: members with an explicit
 * non-public visibility row on a name field, and members whose stored value for a name field with a
 * non-public `default_visibility` matches the term. Under the "First Name & Last Name" format on a
 * community where nobody restricts a name field, neither produces anything and this costs one
 * indexed query. (The third source - a name field the Display Name Format hides site-wide - is a
 * property of the match set rather than of a member, and lives in
 * bboss_xprofile_filter_user_search_matches() where the match set is.)
 *
 * Both sources re-test in PHP, because the field they turn on can be restricted for
 * an individual member and only a per-viewer resolution can answer that. That work is bounded by
 * `bb_xprofile_user_search_visibility_candidate_limit` - and bounded on the CANDIDATE set, which is
 * the restricted population intersected with the matches, never on the match set itself. Past the
 * bound the candidates that could not be re-tested are withheld, and nothing else is: they are the
 * members who CAN have a name part hidden from this viewer, so withholding them is fail-closed,
 * while every other match is served untouched. Only a read this cannot resolve withholds the
 * caller's whole leg, because there the candidate set itself is unknown.
 *
 * The re-test is also read-only. It runs with bboss_xprofile_is_display_name_self_heal_suspended()
 * raised, so a search never persists the name-field repair bboss_xprofile_get_member_display_name()
 * performs for a member who is actually being viewed.
 *
 * Removal is decided by re-running the *same* LIKE pattern against the name this viewer would
 * actually see. A member whose visible name still matches (searching "Peter" for "Peter
 * Zebrastripe" with the surname hidden) is kept; only a match that exists solely in the hidden part
 * is dropped.
 *
 * This is the per-member half of that rule, and it is deliberately answered WITHOUT a match set.
 * Both producers that need it - BBoss_User_Query and the site-wide search engine - previously handed
 * their matches in so the sets could be intersected, which made the cost of resolving a handful of
 * restricted members proportional to how many people the term matched: reading 70,000 matched IDs
 * into PHP to discover that 13 members on the whole install have restricted a name field costs
 * 36 MB, and the mechanisms added to bound THAT went on to discard matches nothing was hidden from.
 * Asked this way the cost is proportional to the restricted population instead, and a caller
 * intersects (or, for the search engine, `NOT IN`s) the small answer afterwards.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param array $like_patterns The LIKE patterns the display_name comparison was made with.
 * @param int   $viewer_id     Optional. Viewer to evaluate visibility for. Defaults to the current
 *                             viewer.
 * @return array|false User IDs whose display_name match lies only in a name part hidden from this
 *                     viewer - empty when nothing is hidden, which is the usual case and means
 *                     "exclude nobody". Past the re-test budget the whole candidate set is returned
 *                     instead, un-re-tested: those members are withheld, the rest of the caller's
 *                     match set is not. false ONLY when a read failed and the candidate set itself
 *                     could not be established: the caller must then withhold its display_name leg
 *                     entirely rather than serve part of it.
 */
function bboss_xprofile_get_hidden_name_search_user_ids( $like_patterns, $viewer_id = null ) {
	global $wpdb;

	$like_patterns = array_filter( (array) $like_patterns );

	if ( empty( $like_patterns ) || ! bboss_is_active( 'xprofile' ) ) {
		return array();
	}

	if ( is_null( $viewer_id ) ) {
		$viewer_id = bboss_core_get_viewer_user_id();
	}
	$viewer_id = (int) $viewer_id;

	if ( bboss_xprofile_search_viewer_sees_every_name( $viewer_id ) ) {
		return array();
	}

	$name_field_ids = array_unique(
		array_filter(
			array(
				(int) bboss_xprofile_firstname_field_id(),
				(int) bboss_xprofile_lastname_field_id(),
				(int) bboss_xprofile_nickname_field_id(),
			)
		)
	);

	if ( empty( $name_field_ids ) ) {
		return array();
	}

	// Levels that can be hidden from this viewer, before the per-target friendship test. 'loggedin'
	// is only ever hidden from a logged-out visitor; 'friends' depends on the pair and is narrowed
	// below by the per-user resolution.
	//
	// bb_core_guest_viewer_id() (-1) is an explicit "resolve this as an anonymous visitor" marker,
	// and it is a non-empty id - a bare truthy test reads it as a logged-in member and drops
	// 'loggedin' from the hidden set, under-protecting a "Logged-in Users only" name field for an
	// audience that is provably not logged in. Checked the same way, and for the same reason, as
	// bp_xprofile_get_hidden_field_types_for_user().
	$is_guest_viewer = ( bboss_core_guest_viewer_id() === $viewer_id );

	$hidden_levels = ( $viewer_id && ! $is_guest_viewer )
		? array( 'friends', 'adminsonly' )
		: array( 'loggedin', 'friends', 'adminsonly' );

	// Union, never replace, with the released `bp_xprofile_get_hidden_field_types_for_user` answer
	// for this viewer. That filter is what bp_core_get_user_displayname() resolves the redaction
	// through, so a site adding a level there redacts a name this function would otherwise never
	// select as a candidate - leaving the search confirmation this exists to close wide open.
	// Unioned rather than substituted so a listener that REMOVES a level cannot widen the leak.
	$hidden_levels = array_values(
		array_filter(
			array_unique(
				array_merge(
					$hidden_levels,
					array_map( 'strval', (array) bboss_xprofile_get_hidden_field_types_for_user( 0, $viewer_id ) )
				)
			)
		)
	);

	$bp            = bboss();
	$candidate_ids = array();
	$field_ids_sql = implode( ',', $name_field_ids );

	// Every producer that consumes this compares `display_name` against these same patterns, so a
	// member whose display_name does not match is in nobody's match set and can never be dropped.
	// Excluding them here is what makes the candidate set exactly "restricted AND matched" - the
	// ideal set - while still never reading a match set: it is a correlated subquery bounded by the
	// term, not an IN () list of whoever the term happened to match.
	// Aliased, and every column inside it qualified. Both of the tables this subquery is nested in
	// carry an `id` column of their own, so an unqualified `ID` here is correct only by MySQL's
	// innermost-scope-first rule - the same rule that silently mis-bound the format predicate's
	// correlated EXISTS. Spelling the alias out removes the question instead of relying on it.
	$name_match_placeholders = implode( ' OR ', array_fill( 0, count( $like_patterns ), 'bb_name_u.display_name LIKE %s' ) );
	$level_placeholders      = implode( ',', array_fill( 0, count( $hidden_levels ), '%s' ) );

	// (1) Members who explicitly restricted one of the name fields.
	//
	// Asked of the RESTRICTED POPULATION, with no match set involved at all. The population that
	// can possibly be hidden is the members carrying a non-public row on a name field - on this
	// install 13 of 70,440 - while the match set on a short term is most of the member table.
	// Bounding by the match set meant sending a 70,000-element IN () list to resolve a set of 13,
	// and every mechanism built on top of that bound went on to drop matches nothing was hidden
	// from.
	//
	// A missing table is not an error here either: it is the pre-migration shape, where no member
	// has a row and this source is genuinely empty. Source (2) and the narrowing read the user meta
	// that such a site resolves visibility from, so nothing is missed by skipping this.
	//
	// A probe that could not answer reports null, and that is NOT the same case: the table may hold
	// every restricting row on the install. Treating it as absent skips source (1) altogether and
	// serves the members it exists to suppress, so withhold this leg instead.
	$visibility_table_exists = BBoss_XProfile_Visibility::visibility_table_exists();

	if ( is_null( $visibility_table_exists ) ) {
		return false;
	}

	if ( $visibility_table_exists ) {
		$table_name_visibility = BBoss_XProfile_Visibility::get_visibility_table_name();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- visibility filtering must read current values.
		$restricted = $wpdb->get_col(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- table names and the placeholder lists are trusted, field ids are ints, every user value is bound below.
				"SELECT DISTINCT user_id FROM {$table_name_visibility} WHERE field_id IN ( {$field_ids_sql} ) AND value IN ( {$level_placeholders} ) AND user_id IN ( SELECT bb_name_u.ID FROM {$wpdb->users} bb_name_u WHERE {$name_match_placeholders} )",
				array_merge( array_values( $hidden_levels ), array_values( $like_patterns ) )
			)
		);

		// A failed query returns the same empty array as "nobody restricted anything" -
		// wpdb::get_col() initialises its return to array() and never hands back null - and an empty
		// candidate set means nobody is re-tested, which serves exactly the matches this function
		// exists to suppress. Fail closed by telling the caller to withhold this leg's results
		// entirely: it ORs the display_name comparison with user_login, user_nicename, user_email,
		// user meta and the profile fields, so a search still answers, and a transient read failure
		// produces no result at all from the one comparison that cannot be verified. It must NOT be
		// answered by serving part of the match set, which is neither private nor complete.
		if ( ! empty( $wpdb->last_error ) ) {
			return false;
		}

		if ( ! empty( $restricted ) ) {
			$candidate_ids = array_map( 'intval', $restricted );
		}
	}

	// (2) Name fields whose site-wide default visibility is itself hidden from this viewer. Those
	// members have no per-user row, so step (1) cannot see them; bound the set by the members whose
	// stored value for that field is what the term matched.
	foreach ( $name_field_ids as $field_id ) {
		$default_visibility = bboss_xprofile_get_meta( $field_id, 'field', 'default_visibility' );

		if ( empty( $default_visibility ) || ! in_array( $default_visibility, $hidden_levels, true ) ) {
			continue;
		}

		// One %s placeholder per pattern, all bound through a single prepare() call.
		$value_placeholders = implode( ' OR ', array_fill( 0, count( $like_patterns ), 'value LIKE %s' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- visibility filtering must read current values.
		$by_value = $wpdb->get_col(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- table names and placeholder lists are built from trusted values, every user value is bound below.
				"SELECT DISTINCT user_id FROM {$bp->profile->table_name_data} WHERE field_id = %d AND ( {$value_placeholders} ) AND user_id IN ( SELECT bb_name_u.ID FROM {$wpdb->users} bb_name_u WHERE {$name_match_placeholders} )",
				array_merge( array( $field_id ), array_values( $like_patterns ), array_values( $like_patterns ) )
			)
		);

		// Same fail-closed test source (1) makes, and for the same reason: wpdb::get_col()
		// initialises its return to array() and never hands back null, so a failed read and "nobody
		// stored a matching value" are the same value. Read as the latter it produces an empty
		// candidate set, nobody is re-tested, and the matches this function exists to suppress are
		// served - the one direction this file calls the leak. Ask $wpdb directly; wpdb::query()
		// clears last_error through flush() before every statement, so this reports on the query
		// just issued.
		if ( ! empty( $wpdb->last_error ) ) {
			return false;
		}

		if ( ! empty( $by_value ) ) {
			$candidate_ids = array_merge( $candidate_ids, array_map( 'intval', $by_value ) );
		}
	}

	$display_name_format = bboss_core_display_name_format();

	/**
	 * Filters how many matches ONE PASS of a search may re-resolve in PHP before it stops.
	 *
	 * Re-testing a candidate resolves a full display name for them. That is cheap per member and
	 * ruinous in bulk: on a community where a name field's default visibility is restricted, every
	 * matched member carries a row, and this filter runs before pagination on a request an
	 * anonymous visitor can issue. Raise it only on an install whose member table can afford it.
	 *
	 * This bounds WORK. A candidate is a member who COULD have a name part hidden, not one who has:
	 * on this install 13 members of 70,440 carry a non-public visibility row. Past the budget the
	 * candidate set is withheld un-re-tested and NOTHING ELSE is - not the first N of it (an
	 * unordered set has no meaningful first N) and not the producer's whole display_name
	 * comparison, which would take the feature down for every member the term matches.
	 *
	 * The site-wide format hide is not bounded by this: it is decided in SQL and resolves no names.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param int    $limit               Maximum number of matches ONE PASS may re-resolve, not one
	 *                                    search: this filter is dispatched by the per-member
	 *                                    visibility pass and by the profile-field pass, which both
	 *                                    run for a single search, so a site tuning this is setting
	 *                                    a per-pass ceiling and the worst case is twice the value.
	 *                                    0 removes the bound entirely. Default 500.
	 * @param string $display_name_format Active Display Name Format.
	 * @param int    $viewer_id           Viewer the visibility is evaluated for.
	 */
	$candidate_limit = (int) apply_filters( 'bb_xprofile_user_search_visibility_candidate_limit', bboss_xprofile_default_search_candidate_limit(), $display_name_format, $viewer_id );

	$candidate_ids = array_unique( $candidate_ids );

	// A member is never hidden from themselves.
	$candidate_ids = array_diff( $candidate_ids, array( $viewer_id ) );

	// Source (2) turns on a field's DEFAULT visibility and is bounded only by whose stored value
	// the term matched - but that default does not reach a member who has their own row for the
	// field, because bp_xprofile_get_fields_by_visibility_levels() resolves such a member from the
	// table and leaves a field they never set un-hidden. Those members are fully permitted, yet
	// they were consuming the budget below and whatever sorted past it was dropped: on a community
	// whose Last Name default is restricted, 599 permitted members returned 499 to a logged-out
	// visitor.
	//
	// Applied before the filter that follows, so a site adding its own candidates back is not
	// narrowed away. null means the narrowing does not apply - the default is forced community-wide
	// through 'disabled' custom visibility - and the whole candidate set stays in play. false means
	// a read failed, which is the one answer that cannot be worked around: withhold this leg.
	$possible_hidden = bboss_xprofile_filter_possible_hidden_users( $candidate_ids, $hidden_levels );

	if ( false === $possible_hidden ) {
		return false;
	}

	if ( is_array( $possible_hidden ) ) {
		$candidate_ids = array_intersect( $candidate_ids, $possible_hidden );
	}

	/**
	 * Filters the users whose search match has to be re-tested against their viewer-visible name.
	 *
	 * A site that hides name fields through the `bp_xprofile_get_hidden_fields_for_user` filter
	 * rather than through stored visibility levels has no row for this function to find; adding the
	 * affected user IDs here restores the protection for those members.
	 *
	 * The second argument is the LIKE patterns rather than the matched user IDs: this is resolved
	 * once for the term, independently of any one producer's match set, so that a search does not
	 * pay for reading its matches into PHP to find a handful of restricted members.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param array $candidate_ids User IDs to re-test.
	 * @param array $like_patterns LIKE patterns the display_name comparison was made with.
	 * @param int   $viewer_id     Viewer the visibility is evaluated for.
	 */
	$candidate_ids = array_filter( array_map( 'intval', (array) apply_filters( 'bb_xprofile_user_search_visibility_candidates', $candidate_ids, $like_patterns, $viewer_id ) ) );

	// Re-applied after the filter: a listener must not be able to make a member invisible to
	// themselves.
	$candidate_ids = array_values( array_diff( $candidate_ids, array( $viewer_id ) ) );

	$remove_ids = array();

	// Sources (1) and (2) are bounded by stored rows rather than by the term, but "bounded" is not
	// "small": on a community whose name field default is restricted with custom visibility forced,
	// the narrowing above stands down and every matched member carries that default.
	//
	// Past the budget the CANDIDATES are withheld - never the caller's whole leg. Three answers were
	// possible here and the other two are both wrong:
	//
	// Truncating - re-test the first N candidates and drop the tail - decides membership of the
	// results by a member's POSITION in an unordered set, and the tail it dropped was
	// overwhelmingly members with nothing hidden at all.
	//
	// Withholding the leg - return false, so the producer drops its whole display_name comparison -
	// bounds RESULTS, not work: every member whose name matches only in the display_name column
	// vanishes from search for every viewer, including the members nothing is hidden from, and
	// including the drifted-column population this function exists to serve. The released code
	// narrowed that comparison by nothing at all, so this took a working feature down.
	//
	// Withholding the candidate set is neither. It is position-independent (no candidate is
	// re-tested, so none is kept or dropped for where it sorted), it is fail-closed (a candidate is
	// by construction a member who CAN have a name part hidden from this viewer - the narrowing
	// above has already dropped the members a restricted default cannot reach), and it leaves every
	// other match alone. The residual cost is a member whose term matches BOTH a hidden and a
	// visible part of their name: they are dropped where a re-test would have kept them. That is a
	// cull of a narrow subset of an already-narrow set, against a whole comparison going dark.
	//
	// No new PHP cost: $candidate_ids is fully materialised above, before this test.
	if ( $candidate_limit > 0 && count( $candidate_ids ) > $candidate_limit ) {
		return array_values( array_unique( array_map( 'intval', $candidate_ids ) ) );
	}

	if ( ! empty( $candidate_ids ) ) {
		// Resolving a name is several cached reads; prime them for the whole candidate set at once.
		if ( function_exists( 'bboss_core_prime_user_displayname_caches' ) ) {
			bboss_core_prime_user_displayname_caches( $candidate_ids, $viewer_id );
		}

		// A search is a read. bp_core_get_user_displayname() reaches
		// bp_xprofile_get_member_display_name(), which back-fills missing name fields and DELETEs
		// the row when the back-filled value is empty - one destructive write per re-tested
		// candidate, against members who are not even in the results. Suspend that repair for the
		// duration of the loop; the resolved value is unchanged, only the persistence is skipped.
		// try/finally because leaving the suspension raised would silence the repair for the rest
		// of the request.
		bboss_xprofile_is_display_name_self_heal_suspended( true );

		try {
			foreach ( $candidate_ids as $candidate_id ) {
				$visible_name = bboss_core_get_user_displayname( $candidate_id, $viewer_id );

				if ( ! is_string( $visible_name ) ) {
					$visible_name = '';
				}

				$still_matches = false;
				foreach ( $like_patterns as $pattern ) {
					// The search term was normalised with wp_kses_normalize_entities() before it became a
					// LIKE pattern, while the resolved name is plain text. Test both forms so a name
					// containing an entity-encodable character is not dropped by that asymmetry alone.
					if (
						bboss_core_sql_like_match( $pattern, $visible_name )
						|| bboss_core_sql_like_match( $pattern, wp_kses_normalize_entities( $visible_name ) )
					) {
						$still_matches = true;
						break;
					}
				}

				if ( ! $still_matches ) {
					$remove_ids[] = (int) $candidate_id;
				}
			}
		} finally {
			bboss_xprofile_is_display_name_self_heal_suspended( false );
		}
	}

	return array_values( array_unique( array_map( 'intval', $remove_ids ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_hidden_name_search_user_ids' ) && ! function_exists( 'bb_xprofile_get_hidden_name_search_user_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_hidden_name_search_user_ids()}.
	 *
	 * @deprecated Use bboss_xprofile_get_hidden_name_search_user_ids() instead.
	 */
	function bb_xprofile_get_hidden_name_search_user_ids( $like_patterns, $viewer_id = null ) {
		return bboss_xprofile_get_hidden_name_search_user_ids( $like_patterns, $viewer_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Remove users from a name search whose only match is a name part hidden from the viewer.
 *
 * The rule, and why a directory that hides a surname must not answer questions about it either, is
 * documented on bboss_xprofile_get_hidden_name_search_user_ids(), which resolves the per-member half
 * of it. This applies that answer to one producer's match set and adds the one source that is a
 * property of the match set rather than of a member: the site-wide Display Name Format hide.
 *
 * (3) The Display Name Format can leave a name field out of the visible name for EVERY member at
 * once, independently of any visibility level: under "First Name" the surname is not part of the
 * name at all, and under "Nickname" neither the surname nor the first name is.
 * bboss_core_get_user_displayname() already honours that hide - it appends the Last Name field to the
 * hidden-field list - so the rendered name is redacted while the match, without this, still answers
 * the question.
 *
 * Unlike the per-member sources this one is not bounded by a stored restriction: the hide applies
 * to the whole community, and the value that leaks lives in the `display_name` COLUMN, which drifts
 * away from the fields (an import, the wp-admin "Display name publicly as" dropdown, a third-party
 * write). Resolving a name for every matched member - before pagination, on an anonymous request -
 * is an unbounded amount of work; on this install a one-word term matching 70,000 members exhausted
 * 512 MB. So it is answered in SQL, and completely: since the visible name is ASSEMBLED from the
 * fields rather than subtracted out of the drifted column (bboss_core_build_visible_display_name()),
 * every value the resolver can return under these formats lives in a column
 * bboss_xprofile_get_format_visible_name_matches() compares. A match in none of them cannot be in the
 * name this viewer is shown.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param array $matched_user_ids User IDs matched by the display_name comparison.
 * @param array $like_patterns    The LIKE patterns used to produce $matched_user_ids.
 * @param int   $viewer_id        Optional. Viewer to evaluate visibility for. Defaults to the
 *                                current viewer.
 * @return array $matched_user_ids without the users whose match is not visible to the viewer. Empty
 *               when the visibility answer could not be resolved - see the false return on
 *               bboss_xprofile_get_hidden_name_search_user_ids() - because the only alternatives there
 *               are serving unverified matches or serving an arbitrary part of them.
 */
function bboss_xprofile_filter_user_search_matches( $matched_user_ids, $like_patterns, $viewer_id = null ) {
	$matched_user_ids = array_filter( array_map( 'intval', (array) $matched_user_ids ) );
	$like_patterns    = array_filter( (array) $like_patterns );

	if ( empty( $matched_user_ids ) || empty( $like_patterns ) || ! bboss_is_active( 'xprofile' ) ) {
		return array_values( $matched_user_ids );
	}

	if ( is_null( $viewer_id ) ) {
		$viewer_id = bboss_core_get_viewer_user_id();
	}
	$viewer_id = (int) $viewer_id;

	// Asked here as well as inside the per-member resolver: the format source below is a second,
	// independent half of the same rule, and a moderator must be exempt from both.
	if ( bboss_xprofile_search_viewer_sees_every_name( $viewer_id ) ) {
		return array_values( $matched_user_ids );
	}

	$hidden_ids = bboss_xprofile_get_hidden_name_search_user_ids( $like_patterns, $viewer_id );

	if ( false === $hidden_ids ) {
		return array();
	}

	// Resolved for the term rather than for this match set, so intersect it here. An empty answer
	// means nothing is hidden from this viewer, never that the answer was cut short.
	$remove_ids = array_intersect( $hidden_ids, $matched_user_ids );

	$display_name_format = bboss_core_display_name_format();

	if ( in_array( $display_name_format, array( 'first_name', 'nickname' ), true ) ) {
		$explained_ids = bboss_xprofile_get_format_visible_name_matches( $display_name_format, $like_patterns );

		// A failed read is not "nothing is visible". Treated as an empty set it would drop every
		// match, which reads as a complete, private answer and is neither. Withhold the leg the same
		// way an unresolvable per-member answer does.
		if ( false === $explained_ids ) {
			return array();
		}

		// A member is never hidden from themselves, so the viewer is never a drop candidate.
		$remove_ids = array_merge( $remove_ids, array_diff( $matched_user_ids, $explained_ids, array( $viewer_id ) ) );
	}

	if ( empty( $remove_ids ) ) {
		return array_values( $matched_user_ids );
	}

	return array_values( array_diff( $matched_user_ids, $remove_ids ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_filter_user_search_matches' ) && ! function_exists( 'bb_xprofile_filter_user_search_matches' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_filter_user_search_matches()}.
	 *
	 * @deprecated Use bboss_xprofile_filter_user_search_matches() instead.
	 */
	function bb_xprofile_filter_user_search_matches( $matched_user_ids, $like_patterns, $viewer_id = null ) {
		return bboss_xprofile_filter_user_search_matches( $matched_user_ids, $like_patterns, $viewer_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * User IDs whose search match lies in a name source the Display Name Format still shows.
 *
 * Answers, in SQL, the question bboss_xprofile_filter_user_search_matches() would otherwise answer by
 * resolving a display name for every matched member.
 *
 * The answer is COMPLETE, which is what lets the caller drop everything this does not return.
 * bboss_core_build_visible_display_name() assembles the visible name out of stored values rather than
 * subtracting a hidden part from the derived `display_name` column, so under these two formats the
 * resolved name is always one of exactly five stored things: the profile field the format shows and
 * the WordPress user meta that field falls back to, the Nickname profile field and the `nickname`
 * user meta it falls back to, and user_nicename, the last resort. Each is a column, so each is
 * compared - by bboss_xprofile_get_format_visible_name_sql(), whose subquery this simply reads the
 * IDs out of, so that the site-wide search engine (which applies the same subquery as an IN ()
 * inside its own SQL rather than materialising this list) cannot drift from this answer. A match
 * in none of those columns is provably not in the name this viewer is shown.
 *
 * Complete, but not indiscriminate: the five are a FALLBACK CHAIN, and a later link is only the
 * visible name for a member whose every earlier link is empty. The subquery gates them that way
 * (see bboss_xprofile_get_format_visible_name_sources()), because admitting a later link
 * unconditionally is how a `user_nicename` of `john-smith` came to prove that a member shown only
 * `John` matched a search for `Smith`.
 *
 * (Before the name was rebuilt this could not be complete: the resolver returned the drifted column
 * minus the surname, a residue that exists in no column at all, and every such member had to be
 * re-resolved in PHP - an unbounded amount of work on an anonymous request.)
 *
 * Deliberately NOT a source: `user_login`. It is never returned as a display name - the fallback
 * chain ends at user_nicename - so treating a login match as proof would keep a member whose
 * visible name does not match, which is the leak. (The site-wide search engine compares user_login
 * on a separate leg of its own query, which this exclusion list is never applied to.)
 *
 * Nor does this decide per-viewer visibility: the shown field can itself be restricted for an
 * individual member. Those members are reached by sources (1) and (2) in the caller, which are
 * unioned in independently and re-tested.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string $display_name_format Active Display Name Format. Only 'first_name' and 'nickname'
 *                                    hide a name part site-wide.
 * @param array  $like_patterns       LIKE patterns the match was produced with.
 * @return array|false User IDs matched by a visible name source. false when the read failed, which
 *                     is NOT an empty answer: the caller drops everything this does not return, so
 *                     it must withhold its leg rather than read a failure as "nothing is visible".
 */
function bboss_xprofile_get_format_visible_name_matches( $display_name_format, $like_patterns ) {
	global $wpdb;

	$like_patterns = array_values( array_filter( (array) $like_patterns ) );

	if ( empty( $like_patterns ) ) {
		return array();
	}

	// One query, two applications: the site-wide search engine applies this same subquery as
	// `ID IN ( ... )` inside its own SQL. Sharing the query rather than only the source list is
	// what keeps the member directory and the search engine from answering the same question
	// differently, which is the whole failure mode this area exists to prevent.
	$subquery = bboss_xprofile_get_format_visible_name_sql( $display_name_format, $like_patterns );

	if ( '' === $subquery['sql'] ) {
		return array();
	}

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- visibility filtering must read current values.
	$explained_ids = $wpdb->get_col(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- the subquery is built from trusted table names and placeholder lists; every user value is bound here.
			"SELECT DISTINCT user_id FROM ( {$subquery['sql']} ) AS bb_visible_name_sources",
			$subquery['values']
		)
	);

	// The caller drops everything this does not return, so an answer that is empty because the read
	// failed culls 100% of its display_name leg while reading as "complete" - the one property this
	// docblock promises. wpdb::get_col() initialises its return to array() and never hands back
	// null, so the failure is invisible in $explained_ids; ask $wpdb, which wpdb::query() flushes
	// before every statement. false says "not resolved" in the shape the caller already handles for
	// bb_xprofile_get_hidden_name_search_user_ids().
	if ( ! empty( $wpdb->last_error ) ) {
		return false;
	}

	return array_values( array_unique( array_map( 'intval', (array) $explained_ids ) ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_format_visible_name_matches' ) && ! function_exists( 'bb_xprofile_get_format_visible_name_matches' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_format_visible_name_matches()}.
	 *
	 * @deprecated Use bboss_xprofile_get_format_visible_name_matches() instead.
	 */
	function bb_xprofile_get_format_visible_name_matches( $display_name_format, $like_patterns ) {
		return bboss_xprofile_get_format_visible_name_matches( $display_name_format, $like_patterns );
	}
}
// @bbwt-com-end compat-layer


/**
 * The stored sources a Display Name Format still shows.
 *
 * One definition of "which columns can hold the name this viewer is shown", consumed both by
 * bboss_xprofile_get_format_visible_name_matches(), which turns it into a set of user IDs, and by
 * bboss_xprofile_get_format_visible_name_sql(), which turns it into a WHERE predicate for a producer
 * that must not read its match set into PHP. The two shapes exist because the callers differ; the
 * rule must not, or the member directory and the site-wide search would answer the same question
 * differently - which is the defect this whole area exists to close.
 *
 * Returned as an ORDERED FALLBACK CHAIN, not a flat list, because that is what the resolver is. A
 * later group is only ever the visible name for a member whose every earlier group is empty:
 * bboss_core_build_visible_display_name() returns the shown name part when it has a value and reaches
 * bboss_core_get_name_fallback_label() only when it does not, and that label tries the Nickname field,
 * then the `nickname` user meta, then `user_nicename`, stopping at the first non-empty one.
 *
 * Treating a later group as an unconditional source is the leak this shape exists to close. Under
 * "First Name", WordPress derives `user_nicename` from sanitize_title( display_name ) at
 * registration - so `John Smith` becomes `john-smith` by default, and switching the format never
 * rewrites it (bboss_members_handle_display_name_format_change() touches field meta only). Admitted
 * unconditionally, a `user_nicename` match said "the term is in the name this viewer is shown" for
 * a member shown only `John`, which let an anonymous visitor confirm a withheld surname by
 * searching it. The same held for the Nickname field and the `nickname` meta, which under "First
 * Name" are not the visible name for anybody who has a first name.
 *
 * This is the rule the exclusion of `user_login` already states: a source that is not the name this
 * viewer is shown must not be treated as proof that the name matches. The three groups below simply
 * apply it per member instead of per site.
 *
 * Deliberately NOT a source at all: `user_login`. It is never returned as a display name - the
 * chain ends at user_nicename - so treating a login match as proof would keep a member whose
 * visible name does not match.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string $display_name_format Active Display Name Format.
 * @return array List of source groups in resolver order. Each group is:
 *               array {
 *                   @type array $field_ids xprofile field IDs whose stored value can be the name.
 *                   @type array $meta_keys WordPress user meta keys those fields fall back to.
 *                   @type array $columns   wp_users columns that can be the name.
 *               }
 *               A group is a source only for members whose every preceding group is empty.
 */
function bboss_xprofile_get_format_visible_name_sources( $display_name_format ) {
	$chain = array();

	// The name part the format shows outright. Under "Nickname" there is none - neither name field
	// is part of the visible name - so the chain starts at the nickname.
	if ( 'nickname' !== $display_name_format ) {
		$chain[] = array(
			'field_ids' => array_values( array_filter( array( (int) bboss_xprofile_firstname_field_id() ) ) ),
			'meta_keys' => array( 'first_name' ),
			'columns'   => array(),
		);
	}

	// bb_core_get_name_fallback_label() step one: the Nickname FIELD, then the `nickname` user meta
	// it falls back to. One group, because bb_core_get_name_field_value() reads them in that order
	// and returns the first non-empty of the pair.
	$chain[] = array(
		'field_ids' => array_values( array_filter( array( (int) bboss_xprofile_nickname_field_id() ) ) ),
		'meta_keys' => array( 'nickname' ),
		'columns'   => array(),
	);

	// The last resort. WordPress guarantees a non-empty user_nicename for every real user, so
	// nothing follows it and no group ever has to test it for emptiness.
	$chain[] = array(
		'field_ids' => array(),
		'meta_keys' => array(),
		'columns'   => array( 'user_nicename' ),
	);

	return $chain;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_format_visible_name_sources' ) && ! function_exists( 'bb_xprofile_get_format_visible_name_sources' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_format_visible_name_sources()}.
	 *
	 * @deprecated Use bboss_xprofile_get_format_visible_name_sources() instead.
	 */
	function bb_xprofile_get_format_visible_name_sources( $display_name_format ) {
		return bboss_xprofile_get_format_visible_name_sources( $display_name_format );
	}
}
// @bbwt-com-end compat-layer


/**
 * The same answer as bboss_xprofile_get_format_visible_name_matches(), as a SQL subquery.
 *
 * A producer that assembles its own SQL against wp_users - the site-wide search engine - cannot use
 * the ID list: under a format hide the explained set is as large as the match set, so materialising
 * it would put a 70,000-element IN () list into the query, which is the cost the ID-list shape
 * exists to avoid everywhere else. This returns the same rule as a subquery yielding `user_id`,
 * built from the same sources (bboss_xprofile_get_format_visible_name_sources()), with nothing read
 * into PHP. bboss_xprofile_get_format_visible_name_matches() is itself implemented on top of it, so
 * the two shapes cannot drift: there is one query, applied two ways.
 *
 * Deliberately UNCORRELATED, and deliberately without an "outer id column" parameter. An earlier
 * revision took one and spliced it into `EXISTS ( SELECT 1 FROM wp_bp_xprofile_data d WHERE
 * d.user_id = <column> ... )`. That table has its own `id` column, so the natural argument - the
 * bare `ID` of the enclosing `SELECT ID FROM wp_users` - bound to `d.id` instead of to the outer
 * row: MySQL reported the subquery as SUBQUERY rather than DEPENDENT SUBQUERY, evaluated it once,
 * and applied the result to every member. Both outcomes are silent and both are severe - constant
 * TRUE serves members whose visible name does not match (the disclosure this whole area exists to
 * close), constant FALSE removes the entire display_name comparison. Measured on this install:
 * a term of "john" admitted 14 members where 1 was correct, and a term of "Alex" admitted 0 where
 * 1 was correct.
 *
 * Nothing here references the enclosing query, so no argument can be mis-bound: the caller applies
 * the result as `<its own id column> IN ( ... )`, where that column is resolved in the caller's own
 * scope and a wrong one is a loud "Unknown column" rather than a quiet wrong answer.
 *
 * Returned unprepared, as a fragment plus its bound values, because the caller assembles one
 * statement and prepares it once: handing back an already-prepared string would put literal `%`
 * characters from the LIKE patterns into that outer prepare(), where they read as placeholders.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param string $display_name_format Active Display Name Format.
 * @param array  $like_patterns       LIKE patterns the match was produced with.
 * @return array {
 *     @type string $sql    A self-contained subquery selecting a `user_id` column, with %s/%d
 *                          placeholders. '' when the format hides nothing.
 *     @type array  $values Values to bind, in placeholder order.
 * }
 */
function bboss_xprofile_get_format_visible_name_sql( $display_name_format, $like_patterns ) {
	global $wpdb;

	$empty = array(
		'sql'    => '',
		'values' => array(),
	);

	$like_patterns = array_values( array_filter( (array) $like_patterns ) );

	if ( empty( $like_patterns ) || ! bboss_is_active( 'xprofile' ) ) {
		return $empty;
	}

	$bp    = bboss();
	$chain = bboss_xprofile_get_format_visible_name_sources( $display_name_format );

	$selects = array();
	$values  = array();

	// "Has a value in any group before this one", carried forward group by group as a list of
	// NOT EXISTS tests. A later group is the visible name only for a member where every one of
	// these holds, so each of that group's legs carries them.
	//
	// NOT EXISTS correlated on the leg's own row, not NOT IN ( big UNION ) and not a gate on a
	// derived table wrapping the legs. Both alternatives were measured on this install, on the
	// one-character term that produces the largest candidate sets:
	//
	// Flat and ungated, the shape that leaked, cost ~30 ms. Gating it with NOT IN ( has-value
	// UNION ) cost ~800 ms: it materialises 140,000 rows to answer a question about a handful.
	// Gating a derived table that wraps the legs cost ~460 ms: MySQL merges that derived table
	// away, so the gate is evaluated over the whole user_nicename index scan rather than over the
	// rows the LIKE kept. Gating the leg itself, which is what this does, costs ~35 ms: the LIKE
	// filters first and the gate runs on what survives, over each table's (user_id) index.
	//
	// This is a correlated subquery, which is the shape that once bound a bare `ID` to
	// wp_bp_xprofile_data's own `id` column and collapsed the predicate to a constant. It is safe
	// here because the outer reference is always a fully qualified column of the leg's own uniquely
	// aliased table (`bb_srcN_d.user_id`, `bb_srcN_m.user_id`, `bb_srcN_u.ID`), and those aliases
	// exist nowhere inside the subquery - so a wrong one is an "Unknown column" error rather than a
	// quiet wrong answer - and because every inner column is qualified too.
	//
	// TRIM() and <> '' stand in for the resolver's empty test, which also trims Unicode spaces: a
	// value this reads as present can be empty to PHP, which withholds a member rather than serving
	// one - the safe direction.
	$earlier_has_value_tests  = array();
	$earlier_has_value_values = array();

	foreach ( $chain as $index => $group ) {
		// Each entry is the leg's SQL with %%OUTER_ID%% standing in for its own user id column,
		// plus the values it binds. The gate is appended below, once per leg, so its values land in
		// placeholder order.
		$group_legs = array();

		if ( ! empty( $group['field_ids'] ) ) {
			$value_placeholders = implode( ' OR ', array_fill( 0, count( $like_patterns ), "bb_src{$index}_d.value LIKE %s" ) );
			$field_placeholders = implode( ',', array_fill( 0, count( $group['field_ids'] ), '%d' ) );

			$group_legs[] = array(
				'sql'    => "SELECT bb_src{$index}_d.user_id FROM {$bp->profile->table_name_data} bb_src{$index}_d WHERE bb_src{$index}_d.field_id IN ( {$field_placeholders} ) AND ( {$value_placeholders} )",
				'id'     => "bb_src{$index}_d.user_id",
				'values' => array_merge( $group['field_ids'], $like_patterns ),
			);
		}

		if ( ! empty( $group['meta_keys'] ) ) {
			$meta_placeholders     = implode( ' OR ', array_fill( 0, count( $like_patterns ), "bb_src{$index}_m.meta_value LIKE %s" ) );
			$meta_key_placeholders = implode( ',', array_fill( 0, count( $group['meta_keys'] ), '%s' ) );

			$group_legs[] = array(
				'sql'    => "SELECT bb_src{$index}_m.user_id FROM {$wpdb->usermeta} bb_src{$index}_m WHERE bb_src{$index}_m.meta_key IN ( {$meta_key_placeholders} ) AND ( {$meta_placeholders} )",
				'id'     => "bb_src{$index}_m.user_id",
				'values' => array_merge( $group['meta_keys'], $like_patterns ),
			);
		}

		// user_nicename is a column on wp_users rather than a field/meta pair. Aliased to user_id so
		// every branch of the union presents the same column.
		if ( in_array( 'user_nicename', (array) $group['columns'], true ) ) {
			$nicename_placeholders = implode( ' OR ', array_fill( 0, count( $like_patterns ), "bb_src{$index}_u.user_nicename LIKE %s" ) );

			$group_legs[] = array(
				'sql'    => "SELECT bb_src{$index}_u.ID AS user_id FROM {$wpdb->users} bb_src{$index}_u WHERE ( {$nicename_placeholders} )",
				'id'     => "bb_src{$index}_u.ID",
				'values' => $like_patterns,
			);
		}

		foreach ( $group_legs as $leg ) {
			if ( empty( $earlier_has_value_tests ) ) {
				// The first group is shown outright, so nothing gates it.
				$selects[] = $leg['sql'];
				$values    = array_merge( $values, $leg['values'] );

				continue;
			}

			$gate      = str_replace( '%%OUTER_ID%%', $leg['id'], implode( ' AND ', $earlier_has_value_tests ) );
			$selects[] = $leg['sql'] . ' AND ' . $gate;
			$values    = array_merge( $values, $leg['values'], $earlier_has_value_values );
		}

		// Extend the "an earlier group has a value" test with this group, for the groups after it.
		// %%OUTER_ID%% is the user id column of whichever leg the test ends up gating, substituted
		// above - the tests are built once per group and reused by every later leg.
		if ( ! empty( $group['field_ids'] ) ) {
			$field_placeholders = implode( ',', array_fill( 0, count( $group['field_ids'] ), '%d' ) );

			$earlier_has_value_tests[] = "NOT EXISTS ( SELECT 1 FROM {$bp->profile->table_name_data} bb_has{$index}_d WHERE bb_has{$index}_d.user_id = %%OUTER_ID%% AND bb_has{$index}_d.field_id IN ( {$field_placeholders} ) AND TRIM( bb_has{$index}_d.value ) <> '' )";
			$earlier_has_value_values  = array_merge( $earlier_has_value_values, $group['field_ids'] );
		}

		if ( ! empty( $group['meta_keys'] ) ) {
			$meta_key_placeholders = implode( ',', array_fill( 0, count( $group['meta_keys'] ), '%s' ) );

			$earlier_has_value_tests[] = "NOT EXISTS ( SELECT 1 FROM {$wpdb->usermeta} bb_has{$index}_m WHERE bb_has{$index}_m.user_id = %%OUTER_ID%% AND bb_has{$index}_m.meta_key IN ( {$meta_key_placeholders} ) AND TRIM( bb_has{$index}_m.meta_value ) <> '' )";
			$earlier_has_value_values  = array_merge( $earlier_has_value_values, $group['meta_keys'] );
		}
	}

	if ( empty( $selects ) ) {
		return $empty;
	}

	// UNION ALL, not UNION: the consumers are IN () and a DISTINCT, so de-duplicating here would
	// only buy a sort.
	return array(
		'sql'    => implode( ' UNION ALL ', $selects ),
		'values' => array_values( $values ),
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_format_visible_name_sql' ) && ! function_exists( 'bb_xprofile_get_format_visible_name_sql' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_format_visible_name_sql()}.
	 *
	 * @deprecated Use bboss_xprofile_get_format_visible_name_sql() instead.
	 */
	function bb_xprofile_get_format_visible_name_sql( $display_name_format, $like_patterns ) {
		return bboss_xprofile_get_format_visible_name_sql( $display_name_format, $like_patterns );
	}
}
// @bbwt-com-end compat-layer



/**
 * Drop users from a profile-field search whose every matching field is hidden from the viewer.
 *
 * A search over `xprofile_data.value` matches restricted fields as readily as public ones, so
 * without this a visitor can confirm the contents of a field they are not allowed to read by
 * observing whether the member comes back in the results.
 *
 * Two things this corrects over the per-row checks it replaces:
 *
 * - the visibility test is `bboss_xprofile_get_hidden_fields_for_user()`, the same predicate the
 *   profile screens and the REST endpoints use, so the `loggedin` level is honoured (a logged-out
 *   visitor could previously search a "Members only" field) and so is any site filter on that hook.
 *   The previous code only recognised `adminsonly` and `friends`, and gated them on the
 *   `administrator` role rather than the `bp_moderate` capability.
 * - a member is only removed when *every* field they matched on is hidden. Matching a public field
 *   and a restricted one is a legitimate, visible hit, and used to be discarded.
 *
 * The set to decide is as large as the match count: this producer matches on xprofile VALUES, so a
 * one-word term on a large community can be the whole member table, and this runs before
 * pagination on a request an anonymous visitor can issue. Two things keep that bounded. The
 * per-member visibility reads are primed for the whole set in a handful of queries
 * (bboss_xprofile_prime_hidden_fields_for_users()), and the set that still has to be decided after the
 * narrowing is capped by `bb_xprofile_user_search_visibility_candidate_limit` - the same budget the
 * display-name producer uses, with the same answer past it: the members who could not be decided
 * are withheld, and only those. Serving an arbitrary part of them would decide the results by
 * position; withholding the whole leg would drop the matches the narrowing has already proved
 * nothing is hidden from.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param array $matched_user_ids  User IDs matched by the value comparison.
 * @param array $matched_user_data Rows of the same comparison, each with `user_id` and `field_id`.
 * @param int   $viewer_id         Optional. Viewer to evaluate visibility for. Defaults to the
 *                                 current viewer.
 * @return array Filtered $matched_user_ids.
 */
function bboss_xprofile_filter_field_search_matches( $matched_user_ids, $matched_user_data, $viewer_id = null ) {
	$matched_user_ids = array_filter( array_map( 'intval', (array) $matched_user_ids ) );

	if ( empty( $matched_user_ids ) || empty( $matched_user_data ) ) {
		return $matched_user_ids;
	}

	if ( is_null( $viewer_id ) ) {
		$viewer_id = bboss_core_get_viewer_user_id();
	}
	$viewer_id = (int) $viewer_id;

	// A moderator sees every field, so nothing can be hidden from them. Asked through the shared
	// helper rather than transcribed, because the two filters answer the same question about the
	// same viewer and must not disagree about who a guest is - and a rule written out twice is a
	// rule that can drift. The helper also keeps the guest sentinel away from bp_user_can(), which
	// has no user row to read for it.
	if ( bboss_xprofile_search_viewer_sees_every_name( $viewer_id ) ) {
		return $matched_user_ids;
	}

	// The site-wide Display Name Format can leave a name field out of the visible name for EVERY
	// member at once, independently of any visibility level, and that hide never enters
	// bp_xprofile_get_hidden_fields_for_user() - bp_core_get_user_displayname() appends it
	// separately. Without it a member matched only on a format-hidden name field is kept here, and
	// the hit confirms the very name part the format suppresses. This mirrors the same source in
	// bb_xprofile_filter_user_search_matches(): one rule, two filters, and they must agree.
	$format_hidden_field_ids = array();
	$display_name_format     = bboss_core_display_name_format();

	// Gated on bp_core_hide_display_name_field(), which is the predicate that decides whether the
	// FIELD is withheld rather than whether the name part is in the display name. They are not the
	// same question and this filter answers the first one: it runs over xprofile VALUES, and the
	// format can leave the surname out of the display name while the Last Name field stays on the
	// public profile - that is the default ("bp-hide-last-name = 1" means SHOW, see
	// bp_xprofile_exclude_display_name_profile_fields()). Without the gate a member whose only
	// match is a publicly rendered surname is dropped from the results, while the producer that
	// fed those rows deliberately searched that same field (bboss-core-functions.php, the
	// $enabled_fields['lastname'] branch). Members who additionally restricted the field for this
	// viewer are still caught by the visibility list merged in below.
	if ( in_array( $display_name_format, array( 'first_name', 'nickname' ), true ) ) {
		$format_last_name_field_id = (int) bboss_xprofile_lastname_field_id();
		if ( $format_last_name_field_id > 0 && bboss_core_hide_display_name_field( $format_last_name_field_id ) ) {
			$format_hidden_field_ids[] = $format_last_name_field_id;
		}

		// Under "Nickname" the visible name is the nickname alone, so the first name is out too.
		if ( 'nickname' === $display_name_format ) {
			$format_first_name_field_id = (int) bboss_xprofile_firstname_field_id();
			if ( $format_first_name_field_id > 0 && bboss_core_hide_display_name_field( $format_first_name_field_id ) ) {
				$format_hidden_field_ids[] = $format_first_name_field_id;
			}
		}
	}

	// Group the matched field ids per user, so a user is judged on all of their matches at once.
	// Restricted to the matched rows here rather than inside the loop: only a matched row can be
	// removed, and the per-row in_array() this replaces scanned the whole matched list once per
	// matched user - quadratic on a term that matches a large part of the member table.
	$is_matched     = array_flip( $matched_user_ids );
	$fields_by_user = array();
	foreach ( (array) $matched_user_data as $row ) {
		if ( empty( $row->user_id ) || empty( $row->field_id ) || ! isset( $is_matched[ (int) $row->user_id ] ) ) {
			continue;
		}
		$fields_by_user[ (int) $row->user_id ][] = (int) $row->field_id;
	}

	if ( empty( $fields_by_user ) ) {
		return array_values( $matched_user_ids );
	}

	/** This filter is documented in bboss-xprofile/bboss-xprofile-functions.php */
	$candidate_limit = (int) apply_filters( 'bb_xprofile_user_search_visibility_candidate_limit', bboss_xprofile_default_search_candidate_limit(), $display_name_format, $viewer_id );

	$remove_ids = array();

	// Only a member who has actually restricted something can be redacted here, so only those need
	// deciding - and only those should consume the budget below. Every other matched member
	// provably resolves to an empty hidden-field list, which is exactly what the keep-test in the
	// loop concludes, so they are kept without a visibility read. Applying the budget to the whole
	// match set instead dropped ordinary, fully-public members for no reason beyond their position
	// in an unordered match set: 600 members with a public first name returned 500 to a logged-out
	// visitor.
	//
	// null means the narrowing does not apply - a field's default is forced on the whole community
	// through 'disabled' custom visibility - and then the whole matched set stays in play and the
	// bound below does the work. false means a read failed and the narrowing could not be resolved
	// at all; that one cannot be worked around, so withhold this leg. The caller ORs it with the
	// wp_users comparison, so a search still answers - it just returns nothing from the profile-field
	// comparison it was unable to verify. Culling to the budget instead, which is what an
	// undifferentiated null did, turned one transient read failure into a 90% result cull:
	// 5,000 matches in, 500 out, and 4,500 of the dropped members had nothing hidden.
	$possible_hidden = bboss_xprofile_filter_possible_hidden_users( array_keys( $fields_by_user ) );

	if ( false === $possible_hidden ) {
		return array();
	}

	// The site-wide format hide reaches members who have restricted nothing, so it has to be
	// unioned into the candidate set rather than replace the narrowing with "everybody": a member
	// who matched no format-hidden field and restricted nothing provably keeps every one of their
	// matches, and letting them consume the budget dropped ordinary, fully-public members purely
	// on their position in an unordered match set - 600 members matched on a public Nickname
	// returned 500 to a logged-out visitor. Union, so nobody who COULD be redacted is narrowed
	// away; null still means no narrowing at all.
	if ( ! empty( $format_hidden_field_ids ) && is_array( $possible_hidden ) ) {
		$format_hidden_lookup = array_flip( $format_hidden_field_ids );
		$format_candidates    = array();

		foreach ( $fields_by_user as $matched_user_id => $matched_field_ids ) {
			foreach ( $matched_field_ids as $matched_field_id ) {
				if ( isset( $format_hidden_lookup[ $matched_field_id ] ) ) {
					$format_candidates[] = (int) $matched_user_id;
					break;
				}
			}
		}

		$possible_hidden = array_values( array_unique( array_merge( $possible_hidden, $format_candidates ) ) );
	}

	if ( is_array( $possible_hidden ) ) {
		$fields_by_user = array_intersect_key( $fields_by_user, array_flip( $possible_hidden ) );

		// Nobody in this match set has restricted anything, so there is nothing to withhold.
		if ( empty( $fields_by_user ) ) {
			return array_values( $matched_user_ids );
		}
	}

	// Deciding one member costs a visibility resolution, and this producer matches on xprofile
	// VALUES, so the set it has to decide can still be as large as the match count once the
	// narrowing above does not apply - a one-word term on a large community can be the whole member
	// table, before pagination, on a request an anonymous visitor can issue. Bound it with the same
	// budget its sibling uses, and give the same answer past the bound: withhold the CANDIDATES.
	//
	// Not the first N of them - that decides membership of the results by a member's POSITION in an
	// unordered set, and the members it dropped had, measurably, nothing hidden at all. And not the
	// whole leg either, which is what an earlier revision did: returning array() here removes every
	// matched member from the profile-field comparison, including the ones the narrowing has just
	// proved can be redacted by nothing. Withholding exactly the members who COULD be redacted is
	// fail-closed and leaves the rest of the match set served.
	if ( $candidate_limit > 0 && count( $fields_by_user ) > $candidate_limit ) {
		return array_values( array_diff( $matched_user_ids, array_keys( $fields_by_user ) ) );
	}

	// Resolving a member's hidden fields is up to three uncached reads; fill them for the whole
	// set at once so the loop below is array lookups rather than queries per matched row.
	bboss_xprofile_prime_hidden_fields_for_users( array_keys( $fields_by_user ), $viewer_id );

	foreach ( $fields_by_user as $user_id => $field_ids ) {
		$hidden_fields = array_map( 'intval', (array) bboss_xprofile_get_hidden_fields_for_user( $user_id, $viewer_id ) );

		if ( ! empty( $format_hidden_field_ids ) ) {
			$hidden_fields = array_unique( array_merge( $hidden_fields, $format_hidden_field_ids ) );
		}

		if ( empty( $hidden_fields ) ) {
			continue;
		}

		// Keep the user when at least one field they matched on is visible to this viewer.
		if ( array_diff( array_unique( $field_ids ), $hidden_fields ) ) {
			continue;
		}

		$remove_ids[] = (int) $user_id;
	}

	if ( empty( $remove_ids ) ) {
		return array_values( $matched_user_ids );
	}

	return array_values( array_diff( $matched_user_ids, $remove_ids ) );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_filter_field_search_matches' ) && ! function_exists( 'bb_xprofile_filter_field_search_matches' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_filter_field_search_matches()}.
	 *
	 * @deprecated Use bboss_xprofile_filter_field_search_matches() instead.
	 */
	function bb_xprofile_filter_field_search_matches( $matched_user_ids, $matched_user_data, $viewer_id = null ) {
		return bboss_xprofile_filter_field_search_matches( $matched_user_ids, $matched_user_data, $viewer_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Sanitize a profile field value posted on a registration form, before it is kept with the signup.
 *
 * The sanitizer follows the field type: free text is filtered with the tags the field allows (the same filter
 * the value passes when it is saved to the profile), web addresses with esc_url_raw(), and every other type
 * (options, dates, numbers, telephone) with sanitize_text_field(). The value comes in and goes out slashed, as
 * the signup functions expect.
 *
 * @since BuddyBoss [BBVERSION]
 *
 * @param int          $field_id Profile field ID.
 * @param string|array $value    Posted value, slashed.
 *
 * @return string|array
 */
function bboss_xprofile_sanitize_signup_field_value( $field_id, $value ) {
	// @bbwt-com-start legacy-fallbacks
	// Unless the stricter checks are on, this edition keeps the value as submitted, cleaned of control
	// characters; xprofile_set_field_data() filters it when it is saved to the profile.
	if ( ! bboss_rest_strict_access() ) {
		return bboss_sanitize_posted_content( $value );
	}
	// @bbwt-com-end legacy-fallbacks

	$field_id = (int) $field_id;
	$field    = bboss_xprofile_get_field( $field_id, null, false );
	$type     = isset( $field->type ) ? $field->type : '';
	$value    = wp_unslash( $value );

	if ( in_array( $type, array( 'textbox', 'textarea', 'biography' ), true ) ) {
		$value = map_deep(
			$value,
			static function ( $text ) use ( $field_id ) {
				return is_string( $text ) ? bboss_xprofile_filter_kses( $text, null, $field_id ) : $text;
			}
		);
	} elseif ( in_array( $type, array( 'url', 'socialnetworks' ), true ) ) {
		$value = map_deep( $value, 'esc_url_raw' );
	} else {
		$value = map_deep( $value, 'sanitize_text_field' );
	}

	return wp_slash( $value );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_sanitize_signup_field_value' ) && ! function_exists( 'bb_xprofile_sanitize_signup_field_value' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_sanitize_signup_field_value()}.
	 *
	 * @deprecated Use bboss_xprofile_sanitize_signup_field_value() instead.
	 */
	function bb_xprofile_sanitize_signup_field_value( $field_id, $value ) {
		return bboss_xprofile_sanitize_signup_field_value( $field_id, $value );
	}
}
// @bbwt-com-end compat-layer

