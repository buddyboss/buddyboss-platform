<?php
/**
 * BuddyPress XProfile Caching Functions.
 *
 * Caching functions handle the clearing of cached objects and pages on specific
 * actions throughout BuddyPress.
 *
 * @package BuddyBoss\XProfile
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Determine which xprofile fields do not have cached values for a user.
 *
 * @since BuddyPress 2.2.0
 *
 * @param int   $user_id   User ID to check.
 * @param array $field_ids XProfile field IDs.
 * @return array
 */
function bboss_xprofile_get_non_cached_field_ids( $user_id = 0, $field_ids = array() ) {
	$uncached_fields = array();

	foreach ( $field_ids as $field_id ) {
		$field_id  = (int) $field_id;
		$cache_key = "{$user_id}:{$field_id}";
		if ( false === wp_cache_get( $cache_key, 'bp_xprofile_data' ) ) {
			$uncached_fields[] = $field_id;
		}
	}

	return $uncached_fields;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_get_non_cached_field_ids' ) && ! function_exists( 'bp_xprofile_get_non_cached_field_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_get_non_cached_field_ids()}.
	 *
	 * @deprecated Use bboss_xprofile_get_non_cached_field_ids() instead.
	 */
	function bp_xprofile_get_non_cached_field_ids( $user_id = 0, $field_ids = array() ) {
		return bboss_xprofile_get_non_cached_field_ids( $user_id, $field_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Slurp up xprofilemeta for a specified set of profile objects.
 *
 * We do not use bboss_update_meta_cache() for the xprofile component. This is
 * because the xprofile component has three separate object types (group,
 * field, and data) and three corresponding cache groups. Using the technique
 * in bboss_update_meta_cache(), pre-fetching would take three separate database
 * queries. By grouping them together, we can reduce the required queries to
 * one.
 *
 * This function is called within a bboss_has_profile() loop.
 *
 * @since BuddyPress 2.0.0
 *
 * @param array $object_ids Multi-dimensional array of object_ids, keyed by
 *                          object type ('group', 'field', 'data').
 * @return bool
 */
function bboss_xprofile_update_meta_cache( $object_ids = array() ) {
	static $xprofile_update_meta_cache = array();
	global $wpdb;

	// Bail if no objects.
	if ( empty( $object_ids ) ) {
		return false;
	}

	$bp = bboss();

	// Define the array where uncached object IDs will be stored.
	$uncached_object_ids = array(
		'group',
		'field',
		'data',
	);

	// Define the cache groups for the 3 types of XProfile metadata.
	$cache_groups = array(
		'group' => 'xprofile_group_meta',
		'field' => 'xprofile_field_meta',
		'data'  => 'xprofile_data_meta',
	);

	// No reason to query yet.
	$do_query = false;

	// Loop through object types and look for uncached data.
	foreach ( $uncached_object_ids as $object_type ) {

		// Skip if empty object type.
		if ( empty( $object_ids[ $object_type ] ) ) {
			continue;
		}

		// Sanitize $object_ids passed to the function.
		$object_type_ids = wp_parse_id_list( $object_ids[ $object_type ] );

		// Get non-cached IDs for each object type.
		$uncached_object_ids[ $object_type ] = bboss_get_non_cached_ids( $object_type_ids, $cache_groups[ $object_type ] );

		// Set the flag to do the meta query.
		if ( ! empty( $uncached_object_ids[ $object_type ] ) && ( false === $do_query ) ) {
			$do_query = true;
		}
	}

	// Bail if no uncached items.
	if ( false === $do_query ) {
		return;
	}

	// Setup where conditions for query.
	$where_sql        = '';
	$where_conditions = array();

	// Loop through uncached objects and prepare to query for them.
	foreach ( $uncached_object_ids as $otype => $oids ) {

		// Skip empty object IDs.
		if ( empty( $oids ) ) {
			continue;
		}

		// Compile WHERE query conditions for uncached metadata.
		$oids_sql           = implode( ',', wp_parse_id_list( $oids ) );
		$where_conditions[] = $wpdb->prepare( "( object_type = %s AND object_id IN ({$oids_sql}) )", $otype );
	}

	// Bail if no where conditions.
	if ( empty( $where_conditions ) ) {
		return;
	}

	// Setup the WHERE query part.
	$where_sql = implode( ' OR ', $where_conditions );

	// Attempt to query meta values.
	$cache_key = 'xprofile_update_meta_cache_' . md5( maybe_serialize( $uncached_object_ids ) );
	if ( ! isset( $xprofile_update_meta_cache[ $cache_key ] ) ) {
		$meta_list = $wpdb->get_results( "SELECT object_id, object_type, meta_key, meta_value FROM {$bp->profile->table_name_meta} WHERE {$where_sql}" );

		$xprofile_update_meta_cache[ $cache_key ] = $meta_list;
	} else {
		$meta_list = $xprofile_update_meta_cache[ $cache_key ];
	}

	// Bail if no results found.
	if ( empty( $meta_list ) || is_wp_error( $meta_list ) ) {
		return;
	}

	// Setup empty cache array.
	$cache = array();

	// Loop through metas.
	foreach ( $meta_list as $meta ) {
		$oid    = $meta->object_id;
		$otype  = $meta->object_type;
		$okey   = $meta->meta_key;
		$ovalue = $meta->meta_value;

		// Force subkeys to be array type.
		if ( ! isset( $cache[ $otype ][ $oid ] ) || ! is_array( $cache[ $otype ][ $oid ] ) ) {
			$cache[ $otype ][ $oid ] = array();
		}

		if ( ! isset( $cache[ $otype ][ $oid ][ $okey ] ) || ! is_array( $cache[ $otype ][ $oid ][ $okey ] ) ) {
			$cache[ $otype ][ $oid ][ $okey ] = array();
		}

		// Add to the cache array.
		$cache[ $otype ][ $oid ][ $okey ][] = bboss_xprofile_safe_unserialize( $ovalue ); // Object injection guard.
	}

	// Loop through data and cache to the appropriate object.
	foreach ( $cache as $object_type => $object_caches ) {

		// Determine the cache group for this data.
		$cache_group = $cache_groups[ $object_type ];

		// Loop through objects and cache appropriately.
		foreach ( $object_caches as $object_id => $object_cache ) {
			wp_cache_set( $object_id, $object_cache, $cache_group );
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_meta_cache' ) && ! function_exists( 'bp_xprofile_update_meta_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_meta_cache()}.
	 *
	 * @deprecated Use bboss_xprofile_update_meta_cache() instead.
	 */
	function bp_xprofile_update_meta_cache( $object_ids = array() ) {
		return bboss_xprofile_update_meta_cache( $object_ids );
	}
}
// @bbwt-com-end compat-layer


/**
 * Clear cached XProfile field group data.
 *
 * @since BuddyPress 2.1.0
 *
 * @param object $group_obj Groub object to clear.
 */
function bboss_xprofile_clear_profile_groups_object_cache( $group_obj ) {
	wp_cache_delete( 'all', 'bp_xprofile_groups' );
	wp_cache_delete( $group_obj->id, 'bp_xprofile_groups' );
	// Invalidates the per-profile-type keys of bp_profile_get_field_groups() too.
	wp_cache_delete( 'last_changed', 'bp_xprofile_groups' );
	wp_cache_delete( 'bp_xprofile_delete_for_group_' . $group_obj->id, 'bp_xprofile' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_clear_profile_groups_object_cache' ) && ! function_exists( 'xprofile_clear_profile_groups_object_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_clear_profile_groups_object_cache()}.
	 *
	 * @deprecated Use bboss_xprofile_clear_profile_groups_object_cache() instead.
	 */
	function xprofile_clear_profile_groups_object_cache( $group_obj ) {
		return bboss_xprofile_clear_profile_groups_object_cache( $group_obj );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_group_after_delete', 'xprofile_clear_profile_groups_object_cache' );
add_action( 'xprofile_group_after_save', 'xprofile_clear_profile_groups_object_cache' );

/**
 * Clear caches when a field object is modified.
 *
 * @since BuddyPress 2.0.0
 *
 * @param BBoss_XProfile_Field $field_obj Field object cache to delete.
 */
function bboss_xprofile_clear_profile_field_object_cache( $field_obj ) {

	// Clear default visibility level cache.
	wp_cache_delete( 'default_visibility_levels', 'bp_xprofile' );

	// Modified fields can alter parent group status, in particular when
	// the group goes from empty to non-empty. Bust its cache, as well as
	// the global 'all' cache.
	wp_cache_delete( 'all', 'bp_xprofile_groups' );
	wp_cache_delete( $field_obj->group_id, 'bp_xprofile_groups' );
	// Invalidates the per-profile-type keys of bp_profile_get_field_groups() too.
	wp_cache_delete( 'last_changed', 'bp_xprofile_groups' );
	wp_cache_delete( 'bp_xprofile_field_get_type_' . $field_obj->id, 'bp_xprofile' );
	wp_cache_delete( 'bp_xprofile_is_valid_field_' . $field_obj->id, 'bp_xprofile' );
	wp_cache_delete( 'bp_xprofile_delete_for_group_' . $field_obj->group_id, 'bp_xprofile' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_clear_profile_field_object_cache' ) && ! function_exists( 'xprofile_clear_profile_field_object_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_clear_profile_field_object_cache()}.
	 *
	 * @deprecated Use bboss_xprofile_clear_profile_field_object_cache() instead.
	 */
	function xprofile_clear_profile_field_object_cache( $field_obj ) {
		return bboss_xprofile_clear_profile_field_object_cache( $field_obj );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_fields_saved_field', 'xprofile_clear_profile_field_object_cache' );
add_action( 'xprofile_fields_deleted_field', 'xprofile_clear_profile_field_object_cache' );

/**
 * Clears member_type cache when a field's profile types are updated.
 *
 * @since BuddyPress 2.4.0
 * @since BuddyBoss [BBVERSION] Also invalidates the cached profile field groups.
 */
function bboss_xprofile_clear_member_type_cache() {
	wp_cache_delete( 'field_member_types', 'bp_xprofile' );

	// Which fields each profile type sees has changed.
	wp_cache_delete( 'last_changed', 'bp_xprofile_groups' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_clear_member_type_cache' ) && ! function_exists( 'bp_xprofile_clear_member_type_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_clear_member_type_cache()}.
	 *
	 * @deprecated Use bboss_xprofile_clear_member_type_cache() instead.
	 */
	function bp_xprofile_clear_member_type_cache() {
		return bboss_xprofile_clear_member_type_cache();
	}
}
// @bbwt-com-end compat-layer

add_action( 'bp_xprofile_field_set_member_type', 'bp_xprofile_clear_member_type_cache' );

/**
 * Clear caches when a user's updates a field data object.
 *
 * @since BuddyPress 2.0.0
 *
 * @param BBoss_XProfile_ProfileData $data_obj Field data object to delete.
 */
function bboss_xprofile_clear_profiledata_object_cache( $data_obj ) {
	wp_cache_delete( "{$data_obj->user_id}:{$data_obj->field_id}", 'bp_xprofile_data' );
	wp_cache_delete( 'bp_xprofile_field_get_type_' . $data_obj->field_id, 'bp_xprofile' );
	wp_cache_delete( 'bp_xprofile_is_valid_field_' . $data_obj->field_id, 'bp_xprofile' );
	wp_cache_delete( 'bp_get_last_updated_' . $data_obj->user_id, 'bp_xprofile' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_clear_profiledata_object_cache' ) && ! function_exists( 'xprofile_clear_profiledata_object_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_clear_profiledata_object_cache()}.
	 *
	 * @deprecated Use bboss_xprofile_clear_profiledata_object_cache() instead.
	 */
	function xprofile_clear_profiledata_object_cache( $data_obj ) {
		return bboss_xprofile_clear_profiledata_object_cache( $data_obj );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_data_after_save', 'xprofile_clear_profiledata_object_cache' );
add_action( 'xprofile_data_after_delete', 'xprofile_clear_profiledata_object_cache' );

/**
 * Get, or advance, the per-request version of a member's resolved display name.
 *
 * The resolvers bboss_xprofile_filter_get_user_display_name() and bboss_xprofile_get_member_display_name()
 * keep the name they resolve in a per-request static cache, and every request resolves the
 * logged-in member's name at `bp_setup_globals` - before a profile form or REST update is
 * processed. Both include this version in their cache key, so advancing it when the member's
 * profile data changes makes the rest of the request resolve the new name instead of the one
 * cached before the save.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param int  $user_id ID of the member whose name is resolved.
 * @param bool $advance Optional. True to invalidate the member's cached name. Default false.
 *
 * @return int The member's current display-name cache version.
 */
function bboss_xprofile_member_display_name_cache_version( $user_id, $advance = false ) {
	static $versions = array();

	$user_id = (int) $user_id;

	if ( $advance ) {
		$versions[ $user_id ] = ( isset( $versions[ $user_id ] ) ? $versions[ $user_id ] : 0 ) + 1;
	}

	return isset( $versions[ $user_id ] ) ? $versions[ $user_id ] : 0;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_member_display_name_cache_version' ) && ! function_exists( 'bb_xprofile_member_display_name_cache_version' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_member_display_name_cache_version()}.
	 *
	 * @deprecated Use bboss_xprofile_member_display_name_cache_version() instead.
	 */
	function bb_xprofile_member_display_name_cache_version( $user_id, $advance = false ) {
		return bboss_xprofile_member_display_name_cache_version( $user_id, $advance );
	}
}
// @bbwt-com-end compat-layer


/**
 * Invalidate a member's resolved display name when their profile data is saved or deleted.
 *
 * Any field, not only the name fields: `bp_xprofile_get_member_display_name` is filterable, and a
 * site may build the name from other profile fields.
 *
 * @since BuddyBoss 3.8.3
 *
 * @param BBoss_XProfile_ProfileData $data_obj Field data object that was saved or deleted.
 */
function bboss_xprofile_clear_member_display_name_cache( $data_obj ) {
	if ( empty( $data_obj->user_id ) ) {
		return;
	}

	bboss_xprofile_member_display_name_cache_version( $data_obj->user_id, true );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_clear_member_display_name_cache' ) && ! function_exists( 'bb_xprofile_clear_member_display_name_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_clear_member_display_name_cache()}.
	 *
	 * @deprecated Use bboss_xprofile_clear_member_display_name_cache() instead.
	 */
	function bb_xprofile_clear_member_display_name_cache( $data_obj ) {
		return bboss_xprofile_clear_member_display_name_cache( $data_obj );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_data_after_save', 'bb_xprofile_clear_member_display_name_cache' );
add_action( 'xprofile_data_after_delete', 'bb_xprofile_clear_member_display_name_cache' );

/**
 * Clear fullname_field_id cache when bp-xprofile-fullname-field-name is updated.
 *
 * Note for future developers: Dating from an early version of BuddyPress where
 * the fullname field (field #1) did not have a title that was editable in the
 * normal Profile Fields admin interface, we have the bp-xprofile-fullname-field-name
 * option. In many places throughout BuddyPress, the ID of the fullname field
 * is queried using this setting. However, this is no longer strictly necessary,
 * because we essentially hardcode (in the xprofile admin save routine, as well
 * as the xprofile schema definition) that the fullname field will be 1. The
 * presence of the non-hardcoded versions (and thus this bit of cache
 * invalidation) is thus for backward compatibility only.
 *
 * @since BuddyPress 2.0.0
 */
function bboss_xprofile_clear_fullname_field_id_cache() {
	wp_cache_delete( 'fullname_field_id', 'bp_xprofile' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_clear_fullname_field_id_cache' ) && ! function_exists( 'xprofile_clear_fullname_field_id_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_clear_fullname_field_id_cache()}.
	 *
	 * @deprecated Use bboss_xprofile_clear_fullname_field_id_cache() instead.
	 */
	function xprofile_clear_fullname_field_id_cache() {
		return bboss_xprofile_clear_fullname_field_id_cache();
	}
}
// @bbwt-com-end compat-layer

add_action( 'update_option_bp-xprofile-fullname-field-name', 'xprofile_clear_fullname_field_id_cache' );

/**
 * Clear a field's caches.
 *
 * @since BuddyPress 2.4.0
 * @since BuddyBoss [BBVERSION] Also invalidates the cached profile field groups, runs after a
 *                              field is deleted, and clears the field meta from its real cache
 *                              group (xprofile_field_meta, was xprofile_meta).
 *
 * @param int|BBoss_XProfile_Field $field A field ID or a field object.
 * @return bool False on failure.
 */
function bboss_xprofile_clear_field_cache( $field ) {
	if ( is_numeric( $field ) ) {
		$field_id = (int) $field;
	} elseif ( $field instanceof BBoss_XProfile_Field ) {
		$field_id = (int) $field->id;
	}

	if ( ! isset( $field_id ) ) {
		return false;
	}

	wp_cache_delete( $field_id, 'bp_xprofile_fields' );
	// Field meta is cached by get_metadata( 'xprofile_field', ... ) in this group.
	wp_cache_delete( $field_id, 'xprofile_field_meta' );
	wp_cache_delete( 'bp_xprofile_field_get_type_' . $field_id, 'bp_xprofile' );
	wp_cache_delete( 'bp_xprofile_is_valid_field_' . $field_id, 'bp_xprofile' );

	// Invalidates every cached bp_profile_get_field_groups() key ('all' and per profile type).
	wp_cache_delete( 'last_changed', 'bp_xprofile_groups' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_clear_field_cache' ) && ! function_exists( 'bp_xprofile_clear_field_cache' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_clear_field_cache()}.
	 *
	 * @deprecated Use bboss_xprofile_clear_field_cache() instead.
	 */
	function bp_xprofile_clear_field_cache( $field ) {
		return bboss_xprofile_clear_field_cache( $field );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_field_after_save', 'bp_xprofile_clear_field_cache' );
add_action( 'xprofile_field_after_delete', 'bp_xprofile_clear_field_cache' );

/**
 * Clear the field-name cache.
 *
 * @since BuddyPress 2.8.0
 */
function bboss_xprofile_reset_fields_by_name_cache_incrementor() {
	bboss_core_reset_incrementor( 'bp_xprofile_fields_by_name' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_reset_fields_by_name_cache_incrementor' ) && ! function_exists( 'bp_xprofile_reset_fields_by_name_cache_incrementor' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_reset_fields_by_name_cache_incrementor()}.
	 *
	 * @deprecated Use bboss_xprofile_reset_fields_by_name_cache_incrementor() instead.
	 */
	function bp_xprofile_reset_fields_by_name_cache_incrementor() {
		return bboss_xprofile_reset_fields_by_name_cache_incrementor();
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_field_before_save', 'bp_xprofile_reset_fields_by_name_cache_incrementor' );

// List actions to clear super cached pages on, if super cache is installed.
add_action( 'xprofile_updated_profile', 'bp_core_clear_cache' );
