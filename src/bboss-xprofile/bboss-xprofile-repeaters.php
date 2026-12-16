<?php
/**
 * BuddyPress XProfile Repeater Fields and field sets.
 *
 * @package BuddyBoss\XProfile
 * @since BuddyBoss 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Set maximum number of field sets
 *
 * @since BuddyBoss 1.0.0
 * @return int
 */
function bboss_profile_field_set_max_cap() {
	return 100;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_field_set_max_cap' ) && ! function_exists( 'bp_profile_field_set_max_cap' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_field_set_max_cap()}.
	 *
	 * @deprecated Use bboss_profile_field_set_max_cap() instead.
	 */
	function bp_profile_field_set_max_cap() {
		return bboss_profile_field_set_max_cap();
	}
}
// @bbwt-com-end compat-layer


/**
 * Return repeater template field ids
 *
 * @since BuddyBoss 1.0.0
 * @global wpdb $wpdb WordPress database abstraction object.
 * @param type $field_group_id
 * @return type
 */
function bboss_get_repeater_template_field_ids( $field_group_id ) {
	static $bp_group_template_field_ids = array();
	global $wpdb;
	$bp = bboss();

	$cache_key = 'bp_group_template_field_ids_' . $field_group_id;
	if ( isset( $bp_group_template_field_ids[ $cache_key ] ) ) {
		return $bp_group_template_field_ids[ $cache_key ];
	}

	$group_field_ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$bp->profile->table_name_fields} WHERE group_id = %d AND parent_id = 0", $field_group_id ) );
	if ( empty( $group_field_ids ) || is_wp_error( $group_field_ids ) ) {
		return array();
	}

	// Table name from $bp->profile; one %d placeholder per field ID (IDs read from the fields table above).
	$clone_field_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT object_id FROM {$bp->profile->table_name_meta} "
			. " WHERE object_type = 'field' AND object_id IN (" . implode( ',', array_fill( 0, count( $group_field_ids ), '%d' ) ) . ") AND meta_key = '_is_repeater_clone' AND meta_value = 1",
			$group_field_ids
		)
	);

	if ( empty( $clone_field_ids ) || is_wp_error( $clone_field_ids ) ) {
		$template_field_ids = $group_field_ids;
	} else {
		$template_field_ids = array_diff( $group_field_ids, $clone_field_ids );
	}

	$bp_group_template_field_ids[ $cache_key ] = $template_field_ids;

	return $template_field_ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_repeater_template_field_ids' ) && ! function_exists( 'bp_get_repeater_template_field_ids' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_repeater_template_field_ids()}.
	 *
	 * @deprecated Use bboss_get_repeater_template_field_ids() instead.
	 */
	function bp_get_repeater_template_field_ids( $field_group_id ) {
		return bboss_get_repeater_template_field_ids( $field_group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return ids of one field sets repeated instances.
 *
 * @since BuddyBoss 1.0.0
 * @global wpdb $wpdb           WordPress database abstraction object.
 *
 * @param int $field_group_id Field Group id.
 * @param int $count          Current user field set count.
 *
 * @return array
 */
function bboss_get_repeater_clone_field_ids_subset( $field_group_id, $count ) {
	static $bp_clone_ids_subset = array();
	global $wpdb;
	$bp = bboss();

	$ids = array();

	$cache_key = $field_group_id . '_' . $count;

	if ( isset( $bp_clone_ids_subset[ $cache_key ] ) ) {
		return $bp_clone_ids_subset[ $cache_key ];
	}

	$template_field_ids = bboss_get_repeater_template_field_ids( $field_group_id );

	if ( empty( $template_field_ids ) ) {
		return $ids;
	}

	foreach ( $template_field_ids as $template_field_id ) {
		$sql     = $wpdb->prepare( "select m1.object_id, CAST(m2.meta_value AS DECIMAL) AS 'clone_number' FROM {$bp->profile->table_name_meta} as m1
		   JOIN {$bp->profile->table_name_meta} AS m2 ON m1.object_id = m2.object_id
		   WHERE m1.meta_key = '_cloned_from' AND m1.meta_value = %d
		   AND m2.meta_key = '_clone_number' ORDER BY m2.object_id, m2.meta_value ASC", $template_field_id );
		$results = $wpdb->get_results( $sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is $wpdb->prepare()'d on the preceding lines.


		for ( $i = 1; $i <= $count; $i++ ) {
			// is there a clone already?
			$clone_id = false;

			if ( ! empty( $results ) && ! is_wp_error( $results ) ) {
				foreach ( $results as $row ) {
					if ( $row['clone_number'] == $i ) {
						$clone_id = $row['object_id'];
						break;
					}
				}
			}

			// if not create one!
			if ( ! $clone_id ) {
				$checked_cloned_from = bboss_xprofile_get_meta( $template_field_id, 'field', '_is_repeater_clone' );
				if ( ! $checked_cloned_from ) {
					$clone_id = bboss_clone_field_for_repeater_sets( $template_field_id, $field_group_id, $i );
				}
			}

			if ( $clone_id ) {
				$ids[] = $clone_id;
			}
		}
	}

	$bp_clone_ids_subset[ $cache_key ] = $ids;

	return $ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_repeater_clone_field_ids_subset' ) && ! function_exists( 'bp_get_repeater_clone_field_ids_subset' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_repeater_clone_field_ids_subset()}.
	 *
	 * @deprecated Use bboss_get_repeater_clone_field_ids_subset() instead.
	 */
	function bp_get_repeater_clone_field_ids_subset( $field_group_id, $count ) {
		return bboss_get_repeater_clone_field_ids_subset( $field_group_id, $count );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return ids of all field sets repeated instances.
 *
 * @since BuddyBoss 1.0.0
 *
 * @param int $field_group_id Xprofile group ID.
 *
 * @return array
 * @global wpdb $wpdb           WordPress database abstraction object.
 */
function bboss_get_repeater_clone_field_ids_all( $field_group_id ) {
	static $bp_clone_field_ids_all = array();
	global $wpdb;
	$bp        = bboss();
	$cache_key = 'group_' . $field_group_id;

	$ids = array();

	if ( isset( $bp_clone_field_ids_all[ $cache_key ] ) ) {
		return $bp_clone_field_ids_all[ $cache_key ];
	}

	$template_field_ids = bboss_get_repeater_template_field_ids( $field_group_id );

	if ( empty( $template_field_ids ) ) {
		return $ids;
	}

	foreach ( $template_field_ids as $template_field_id ) {
		$sql     = $wpdb->prepare( "select m1.object_id FROM {$bp->profile->table_name_meta} as m1 WHERE m1.meta_key = '_cloned_from' AND m1.meta_value = %d", $template_field_id );
		$results = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is $wpdb->prepare()'d on the preceding line.

		if ( ! empty( $results ) && ! is_wp_error( $results ) ) {
			$ids = array_merge( $ids, $results );
		}
	}

	$bp_clone_field_ids_all[ $cache_key ] = $ids;

	return $ids;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_repeater_clone_field_ids_all' ) && ! function_exists( 'bp_get_repeater_clone_field_ids_all' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_repeater_clone_field_ids_all()}.
	 *
	 * @deprecated Use bboss_get_repeater_clone_field_ids_all() instead.
	 */
	function bp_get_repeater_clone_field_ids_all( $field_group_id ) {
		return bboss_get_repeater_clone_field_ids_all( $field_group_id );
	}
}
// @bbwt-com-end compat-layer


add_action( 'xprofile_updated_profile', 'bp_profile_repeaters_update_field_data', 11, 5 );
add_action( 'bb_xprofile_error_on_updated_profile', 'bp_profile_repeaters_update_field_data', 11, 5 );

/**
 * Update/Sort repeater fields when profile data is updated.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_profile_repeaters_update_field_data( $user_id, $posted_field_ids, $errors, $old_values, $new_values ) {

	if ( is_admin() ) {
		return;
	}

	global $wpdb;
	$bp = bboss();

	$field_group_id = 0;

	if ( isset( $posted_field_ids[0] ) ) {
		$field_group_id = $wpdb->get_var( $wpdb->prepare( "SELECT group_id FROM {$bp->profile->table_name_fields} WHERE id = %d", $posted_field_ids[0] ) );
	}

	$is_repeater_enabled = 'on' == BBoss_XProfile_Group::get_group_meta( $field_group_id, 'is_repeater_enabled' ) ? true : false;
	if ( ! $is_repeater_enabled ) {
		return;
	}

	// First, clear the data for deleted fields, if any
	if ( isset( $_POST['deleted_field_ids'] ) && ! empty( $_POST['deleted_field_ids'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in xprofile_screen_edit_profile(), which fires xprofile_updated_profile through bb_xprofile_save_fields(); REST requests pass a permission callback.
		$deleted_field_ids = wp_parse_id_list( wp_unslash( $_POST['deleted_field_ids'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in xprofile_screen_edit_profile(), which fires xprofile_updated_profile through bb_xprofile_save_fields(); REST requests pass a permission callback.
		foreach ( $deleted_field_ids as $deleted_field_id ) {
			bboss_xprofile_delete_field_data( $deleted_field_id, $user_id );
		}
	}

	$field_set_sequence = isset( $_POST['repeater_set_sequence'] ) ? wp_parse_id_list( wp_unslash( $_POST['repeater_set_sequence'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in xprofile_screen_edit_profile(), which fires xprofile_updated_profile through bb_xprofile_save_fields(); REST requests pass a permission callback.

	// We'll take the data from all clone fields and dump it into the main/template field.
	// This is done to ensure that search etc, work smoothly.
	$main_field_data = array();

	// Posted field IDs go into an IN() list: integers only.
	$posted_field_ids_in = implode( ',', array_map( 'absint', (array) $posted_field_ids ) );

	$counter = 1;
	foreach ( (array) $field_set_sequence as $field_set_number ) {
		// Find all fields in this set, take their values and update the data for corresponding fields in set number $counter
		$fields_of_current_set = $wpdb->get_col(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- internal table name; $posted_field_ids_in is absint-mapped above.
				"SELECT object_id FROM {$bp->profile->table_name_meta} WHERE meta_key = '_clone_number' AND meta_value = %d AND object_id IN (" . $posted_field_ids_in . ") and object_type = 'field' ",
				absint( $field_set_number )
			)
		);

		if ( ! empty( $fields_of_current_set ) && ! is_wp_error( $fields_of_current_set ) ) {
			foreach ( $fields_of_current_set as $field_of_current_set ) {
				$cloned_from = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$bp->profile->table_name_meta} WHERE object_id = %d AND meta_key = '_cloned_from' ", $field_of_current_set ) );

				$sql                    = $wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name from $bp->profile->table_name_meta; values bound via %d below.
					"SELECT m1.object_id FROM {$bp->profile->table_name_meta} AS m1 JOIN {$bp->profile->table_name_meta} AS m2 ON m1.object_id = m2.object_id "
					. " WHERE m1.object_type = 'field' AND m1.meta_key = '_cloned_from' AND m1.meta_value = %d "
					. ' AND m2.meta_key = \'_clone_number\' AND m2.meta_value = %d ',
					absint( $cloned_from ),
					absint( $counter )
				);
				$corresponding_field_id = $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is $wpdb->prepare()'d above.
				if ( ! empty( $corresponding_field_id ) ) {
					$new_data             = isset( $new_values[ $field_of_current_set ]['value'] ) ? $new_values[ $field_of_current_set ]['value'] : '';
					$new_visibility_level = isset( $new_values[ $field_of_current_set ]['visibility'] ) ? $new_values[ $field_of_current_set ]['visibility'] : '';
					bboss_xprofile_set_field_visibility_level( $corresponding_field_id, $user_id, $new_visibility_level );

					$type = $wpdb->get_var( $wpdb->prepare( "SELECT `type` FROM {$bp->table_prefix}bp_xprofile_fields WHERE id = %d", $corresponding_field_id ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- $bp->table_prefix is the BuddyBoss table prefix; the id is bound (%d).

					if ( 'datebox' === $type && ! empty( $new_data ) ) {
						$new_data = gmdate( 'Y-m-d 00:00:00', strtotime( $new_data ) );
					}

					bboss_xprofile_set_field_data( $corresponding_field_id, $user_id, $new_data );

					if ( ! isset( $main_field_data[ $cloned_from ] ) ) {
						$main_field_data[ $cloned_from ] = array();
					}

					$main_field_data[ $cloned_from ][] = is_array( $new_values[ $field_of_current_set ]['value'] ) ? implode( ' ', $new_values[ $field_of_current_set ]['value'] ) : $new_values[ $field_of_current_set ]['value'];
				}
			}
		}

		$counter++;
	}

	if ( ! empty( $main_field_data ) ) {
		foreach ( $main_field_data as $main_field_id => $values ) {
			if ( bboss_xprofile_skip_repeater_template_mirror( $main_field_id ) ) {
				continue;
			}

			$values_str = implode( ' ', $values );
			bboss_xprofile_set_field_data( $main_field_id, $user_id, $values_str );
		}
	}

	if ( isset( $_POST['repeater_set_sequence'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in xprofile_screen_edit_profile(), which fires xprofile_updated_profile through bb_xprofile_save_fields(); REST requests pass a permission callback.
		bboss_set_profile_field_set_count( $field_group_id, $user_id, count( $field_set_sequence ) );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_repeaters_update_field_data' ) && ! function_exists( 'bp_profile_repeaters_update_field_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_repeaters_update_field_data()}.
	 *
	 * @deprecated Use bboss_profile_repeaters_update_field_data() instead.
	 */
	function bp_profile_repeaters_update_field_data( $user_id, $posted_field_ids, $errors, $old_values, $new_values ) {
		return bboss_profile_repeaters_update_field_data( $user_id, $posted_field_ids, $errors, $old_values, $new_values );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_xprofile_set_field_data_pre_validate', 'bp_repeater_set_field_data_pre_validate', 10, 2 );

/**
 * Prevalidate repeater set data.
 *
 * bp_xprofile_field_type_is_valid filter doesn't pass the $field object.
 * So we hook into bp_xprofile_set_field_data_pre_validate filter and save the $field object in a global variable.
 * We then use this global variable later, in bp_xprofile_field_type_is_valid hook.
 *
 * @since BuddyBoss 1.0.0
 *
 * @global \BP_XProfile_Field $bp_profile_repeater_last_field
 * @param mixed              $value
 * @param \BBoss_XProfile_Field $field
 *
 * @return mixed
 */
function bboss_repeater_set_field_data_pre_validate( $value, $field ) {
	global $bp_profile_repeater_last_field;
	$bp_profile_repeater_last_field = $field;
	return $value;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_repeater_set_field_data_pre_validate' ) && ! function_exists( 'bp_repeater_set_field_data_pre_validate' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_repeater_set_field_data_pre_validate()}.
	 *
	 * @deprecated Use bboss_repeater_set_field_data_pre_validate() instead.
	 */
	function bp_repeater_set_field_data_pre_validate( $value, $field ) {
		return bboss_repeater_set_field_data_pre_validate( $value, $field );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_xprofile_field_type_is_valid', 'bp_profile_repeater_is_data_valid_for_template_fields', 10, 3 );

/**
 * @todo Add Title/Description
 *
 * @global \BP_XProfile_Field $bp_profile_repeater_last_field
 *
 * @param boolean                 $validated
 * @param array                   $values
 * @param \BBoss_XProfile_Field_Type $field_type_obj
 */
function bboss_profile_repeater_is_data_valid_for_template_fields( $validated, $values, $field_type_obj ) {
	global $bp_profile_repeater_last_field;

	if ( empty( $bp_profile_repeater_last_field ) ) {
		return $validated;
	}

	if ( $validated ) {
		$bp_profile_repeater_last_field = false;// reset
		return $validated;
	}

	$field_id = $bp_profile_repeater_last_field->id;

	$field_group_id      = $bp_profile_repeater_last_field->group_id;
	$is_repeater_enabled = 'on' == bboss_xprofile_get_meta( $field_group_id, 'group', 'is_repeater_enabled' ) ? true : false;

	if ( ! $is_repeater_enabled ) {
		$bp_profile_repeater_last_field = false;// reset
		return $validated;
	}

	$cloned_from = bboss_xprofile_get_meta( $field_id, 'field', '_cloned_from', true );
	if ( ! empty( $cloned_from ) ) {
		// This is a clone field. We needn't do anything
		$bp_profile_repeater_last_field = false;// reset
		return $validated;
	}

	// This is a template field
	$values_arr = explode( ' ', $values );

	// If there's a whitelist set, make sure that each value is a whitelisted value.
	$validation_whitelist = $field_type_obj->get_whitelist_values();

	if ( ! empty( $validation_whitelist ) ) {
		$values_valid = true;

		foreach ( (array) $values_arr as $value ) {
			if ( ! in_array( $value, $validation_whitelist ) ) {
				$values_valid = false;
				break;
			}
		}

		$validated = $values_valid;
	}

	$bp_profile_repeater_last_field = false;// reset
	return $validated;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_repeater_is_data_valid_for_template_fields' ) && ! function_exists( 'bp_profile_repeater_is_data_valid_for_template_fields' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_repeater_is_data_valid_for_template_fields()}.
	 *
	 * @deprecated Use bboss_profile_repeater_is_data_valid_for_template_fields() instead.
	 */
	function bp_profile_repeater_is_data_valid_for_template_fields( $validated, $values, $field_type_obj ) {
		return bboss_profile_repeater_is_data_valid_for_template_fields( $validated, $values, $field_type_obj );
	}
}
// @bbwt-com-end compat-layer


/**
 * Copy form fields for field sets that repeat.
 *
 * @since BuddyBoss 1.0.0
 *
 * @global wpdb $wpdb           WordPress database abstraction object.
 *
 * @param int $field_id       Field ID.
 * @param int $field_group_id Field Group ID.
 * @param int $current_count  Current Field Set count.
 *
 * @return false|int
 */
function bboss_clone_field_for_repeater_sets( $field_id, $field_group_id, $current_count = 0 ) {
	static $metas_cache = array();
	global $wpdb;
	$bp = bboss();

	$user_id = bboss_loggedin_user_id();
	if ( ! $user_id ) {
		return false;
	}

	$db_row = wp_cache_get( $field_id, 'bp_xprofile_fields' );
	if ( false === $db_row ) {
		$db_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$bp->profile->table_name_fields} WHERE id = %d", $field_id ) );

		// Added in cache.
		wp_cache_set( $field_id, $db_row, 'bp_xprofile_fields' );
	}

	if ( ! empty( $db_row ) && ! is_wp_error( $db_row ) ) {
		$template_field_id = $db_row->id;

		$new_field_column_data_types = array( '%d', '%d', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s', '%d' );

		$new_field_column_data = array(
			'group_id'          => $db_row->group_id,
			'parent_id'         => $db_row->parent_id,
			'type'              => $db_row->type,
			'name'              => $db_row->name,
			'description'       => $db_row->description,
			'is_required'       => $db_row->is_required,
			'is_default_option' => $db_row->is_default_option,
			'field_order'       => $db_row->field_order,
			'option_order'      => $db_row->option_order,
			'order_by'          => $db_row->order_by,
			'can_delete'        => $db_row->can_delete,
		);

		$inserted = $wpdb->insert(
			$bp->profile->table_name_fields,
			$new_field_column_data,
			$new_field_column_data_types
		);
		if ( $inserted ) {
			$new_field_id = $wpdb->insert_id;

			// A field was added: invalidate every cached bp_profile_get_field_groups() key.
			wp_cache_delete( 'last_changed', 'bp_xprofile_groups' );

			$metas_cache_key = 'field_meta_' . $template_field_id;
			if ( ! isset( $metas_cache[ $metas_cache_key ] ) ) {
				$metas = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$bp->profile->table_name_meta} WHERE object_id = %d AND object_type = 'field'", $template_field_id ), ARRAY_A );

				$metas_cache[ $metas_cache_key ] = $metas;
			} else {
				$metas = $metas_cache[ $metas_cache_key ];
			}

			if ( ! empty( $metas ) && ! is_wp_error( $metas ) ) {
				foreach ( $metas as $meta ) {
					if ( ! empty( $meta['meta_key'] ) && $meta['meta_key'] === 'member_type' ) {
						$meta_data = bboss_xprofile_get_meta( $new_field_id, 'field', $meta['meta_key'] );
						if ( ! empty( $meta_data ) && ! in_array( $meta['meta_value'], (array) $meta_data ) ) {
							bboss_xprofile_add_meta( $new_field_id, 'field', $meta['meta_key'], $meta['meta_value'] );
						} else {
							bboss_xprofile_update_meta( $new_field_id, 'field', $meta['meta_key'], $meta['meta_value'] );
						}
					} else {
						bboss_xprofile_update_meta( $new_field_id, 'field', $meta['meta_key'], $meta['meta_value'] );
					}
				}
			}

			if ( $current_count ) {
				$current_clone_number = $current_count;
			} else {
				$current_clone_number = 1;
				// get all clones of the template field.
				$all_clones = $wpdb->get_col( $wpdb->prepare( "SELECT object_id FROM {$bp->profile->table_name_meta} WHERE meta_key = '_cloned_from' AND meta_value = %d", $template_field_id ) );
				if ( ! empty( $all_clones ) && ! is_wp_error( $all_clones ) ) {
					// Table name from $bp->profile; one %d placeholder per clone field ID (IDs read from the meta table above).
					$last_max_clone_number = $wpdb->get_var(
						$wpdb->prepare(
							"SELECT MAX( meta_value ) FROM {$bp->profile->table_name_meta} WHERE meta_key = '_clone_number' AND object_id IN (" . implode( ',', array_fill( 0, count( $all_clones ), '%d' ) ) . ')',
							$all_clones
						)
					);
					$last_max_clone_number = ! empty( $last_max_clone_number ) ? absint( $last_max_clone_number ) : 0;
					$current_clone_number  = $last_max_clone_number + 1;
				}
			}

			bboss_xprofile_update_meta( $new_field_id, 'field', '_is_repeater_clone', true );
			bboss_xprofile_update_meta( $new_field_id, 'field', '_cloned_from', $template_field_id );
			bboss_xprofile_update_meta( $new_field_id, 'field', '_clone_number', $current_clone_number );

			// fix field order.
			$field_order = ( (int) $current_clone_number * bboss_profile_field_set_max_cap() ) + (int) $db_row->field_order;
			$wpdb->update(
				$bp->profile->table_name_fields,
				array( 'field_order' => $field_order ),
				array( 'id' => $new_field_id ),
				array( '%d' ),
				array( '%d' )
			);

			return $new_field_id;
		}
	}

	return false;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_clone_field_for_repeater_sets' ) && ! function_exists( 'bp_clone_field_for_repeater_sets' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_clone_field_for_repeater_sets()}.
	 *
	 * @deprecated Use bboss_clone_field_for_repeater_sets() instead.
	 */
	function bp_clone_field_for_repeater_sets( $field_id, $field_group_id, $current_count = 0 ) {
		return bboss_clone_field_for_repeater_sets( $field_id, $field_group_id, $current_count );
	}
}
// @bbwt-com-end compat-layer


add_action( 'xprofile_fields_saved_field', 'xprofile_update_clones_on_template_update' );

/**
 * Update repeater/clone fields when the main/template field is updated.
 *
 * @param \BBoss_XProfile_Field $field Description
 */
function bboss_xprofile_update_clones_on_template_update( $field ) {
	global $wpdb;
	$bp = bboss();

	// get all clone field ids
	$clone_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT f.id FROM {$bp->profile->table_name_fields} AS f JOIN {$bp->profile->table_name_meta} AS fm ON f.id = fm.object_id "
			. " WHERE f.parent_id = 0 AND fm.meta_key = '_cloned_from' AND fm.meta_value = %d ",
			$field->id
		)
	);

	if ( empty( $clone_ids ) || is_wp_error( $clone_ids ) ) {
		return;
	}

	$db_row = wp_cache_get( $field->id, 'bp_xprofile_fields' );
	if ( false === $db_row ) {
		$db_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$bp->profile->table_name_fields} WHERE id = %d", $field->id ) );

		// Added in cache.
		wp_cache_set( $field->id, $db_row, 'bp_xprofile_fields' );
	}

	if ( ! empty( $db_row ) && ! is_wp_error( $db_row ) ) {
		$clone_ids_in = implode( ',', array_map( 'absint', $clone_ids ) );
		// phpcs:disable WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name from $bp->profile->table_name_fields (internal); IN() list is absint-mapped above; scalars bound via placeholders.
		$sql          = $wpdb->prepare(
			"UPDATE {$bp->profile->table_name_fields} SET group_id = %d, parent_id = %d, type = %s, name = %s, description = %s, is_required = %d, is_default_option = %d, option_order = %d, order_by = %d, can_delete = %d WHERE id IN ( " . $clone_ids_in . ' )',
			$db_row->group_id,
			$db_row->parent_id,
			$db_row->type,
			$db_row->name,
			$db_row->description,
			$db_row->is_required,
			$db_row->is_default_option,
			$db_row->option_order,
			$db_row->order_by,
			$db_row->can_delete
		);

		$wpdb->query( $sql );
		// phpcs:enable WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter

		$metas = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$bp->profile->table_name_meta} WHERE object_id = %d AND object_type = 'field'", $field->id ), ARRAY_A );
		if ( ! empty( $metas ) && ! is_wp_error( $metas ) ) {
			$field_member_types = array();
			foreach ( $clone_ids as $clone_id ) {
				foreach ( $metas as $meta ) {
					if ( $meta['meta_key'] != 'member_type' ) {
						bboss_xprofile_update_meta( $clone_id, 'field', $meta['meta_key'], $meta['meta_value'] );
					} else {
						$field_member_types[] = $meta;
						bboss_xprofile_delete_meta( $clone_id, 'field', 'member_type' );
					}
				}
			}

			if ( ! empty( $field_member_types ) ) {
				foreach ( $clone_ids as $clone_id ) {
					foreach ( $field_member_types as $meta ) {
						bboss_xprofile_add_meta( $clone_id, 'field', $meta['meta_key'], $meta['meta_value'] );
					}
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_clones_on_template_update' ) && ! function_exists( 'xprofile_update_clones_on_template_update' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_clones_on_template_update()}.
	 *
	 * @deprecated Use bboss_xprofile_update_clones_on_template_update() instead.
	 */
	function xprofile_update_clones_on_template_update( $field ) {
		return bboss_xprofile_update_clones_on_template_update( $field );
	}
}
// @bbwt-com-end compat-layer


add_action( 'xprofile_fields_deleted_field', 'xprofile_delete_clones_on_template_delete' );

/**
 * Delete repeater/clone fields when the main/template field is deleted.
 *
 * @param \BBoss_XProfile_Field $field Description
 */
function bboss_xprofile_delete_clones_on_template_delete( $field ) {
	global $wpdb;
	$bp = bboss();

	// get all clone field ids
	$clone_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT f.id FROM {$bp->profile->table_name_fields} AS f JOIN {$bp->profile->table_name_meta} AS fm ON f.id = fm.object_id "
			. " WHERE f.parent_id = 0 AND fm.meta_key = '_cloned_from' AND fm.meta_value = %d ",
			$field->id
		)
	);

	if ( empty( $clone_ids ) || is_wp_error( $clone_ids ) ) {
		return;
	}

	foreach ( $clone_ids as $clone_id ) {
		$clone_field = bboss_xprofile_get_field( $clone_id );
		$clone_field->delete( true );
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_delete_clones_on_template_delete' ) && ! function_exists( 'xprofile_delete_clones_on_template_delete' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_delete_clones_on_template_delete()}.
	 *
	 * @deprecated Use bboss_xprofile_delete_clones_on_template_delete() instead.
	 */
	function xprofile_delete_clones_on_template_delete( $field ) {
		return bboss_xprofile_delete_clones_on_template_delete( $field );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bboss_xprofile_updated_field_position', 'xprofile_update_clone_positions_on_template_position_update', 10, 3 );
// @bbwt-com-start legacy-hook-names
remove_action( 'bboss_xprofile_updated_field_position', 'xprofile_update_clone_positions_on_template_position_update', 10 );
add_action( 'xprofile_updated_field_position', 'xprofile_update_clone_positions_on_template_position_update', 10, 3 );
// @bbwt-com-end legacy-hook-names

/**
 * Update position and group_id for all clone fields when a template/main field's order is changed.
 *
 * @since BuddyBoss 1.0.0
 *
 * @global wpdb $wpdb WordPress database abstraction object.
 * @param int $template_field_id
 * @param int $new_position
 * @param int $template_field_group_id
 * @return type
 */
function bboss_xprofile_update_clone_positions_on_template_position_update( $template_field_id, $new_position, $template_field_group_id ) {

	//
	// Check if template field is now moved to another field set
	// If so
	// - If the new field set is also a repeater
	// - Update clone fields, update their group id and sorting numbers
	// If not
	// - Update clone fields, update their sorting numbers
	//

	global $wpdb;
	$bp = bboss();

	$clone_field_ids = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT object_id FROM {$bp->profile->table_name_meta} WHERE object_type = 'field' AND meta_key = '_cloned_from' AND meta_value = %d",
			$template_field_id
		)
	);

	if ( empty( $clone_field_ids ) || is_wp_error( $clone_field_ids ) ) {
		return;
	}

	// get the old group id
	// since all clone fields have same group id, we can simply get the group id for the first one
	$old_group_id = $wpdb->get_var( $wpdb->prepare( "SELECT group_id FROM {$bp->profile->table_name_fields} WHERE id = %d", $clone_field_ids[0] ) );
	if ( empty( $old_group_id ) || is_wp_error( $old_group_id ) ) {
		return;// something's not right
	}

	$update_field_orders = false;

	if ( $old_group_id != $template_field_group_id ) {
		// tempalte field has been moved to a new field group
		$is_repeater_enabled = 'on' == bboss_xprofile_get_meta( $template_field_group_id, 'group', 'is_repeater_enabled' ) ? true : false;

		if ( $is_repeater_enabled ) {
			// update group id for all clone fields
			$clone_field_ids_in = implode( ',', array_map( 'absint', $clone_field_ids ) );
			$sql                = $wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name from $bp->profile->table_name_fields; IN() list is absint-mapped above.
				"UPDATE {$bp->profile->table_name_fields} SET group_id = %d WHERE id IN ( " . $clone_field_ids_in . ' )',
				$template_field_group_id
			);

			$wpdb->query( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is $wpdb->prepare()'d above.

			$update_field_orders = true;
		}
	} else {
		// tempalte field is still in same field group
		$update_field_orders = true;
	}

	if ( $update_field_orders ) {
		$max_cap = bboss_profile_field_set_max_cap();

		foreach ( $clone_field_ids as $clone_field_id ) {
			$clone_number = (int) bboss_xprofile_get_meta( $clone_field_id, 'field', '_clone_number', true );
			$field_order  = ( $clone_number * $max_cap ) + $new_position;
			$wpdb->update(
				$bp->profile->table_name_fields,
				array( 'field_order' => $field_order ),
				array( 'id' => $clone_field_id ),
				array( '%d' ),
				array( '%d' )
			);
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_update_clone_positions_on_template_position_update' ) && ! function_exists( 'xprofile_update_clone_positions_on_template_position_update' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_update_clone_positions_on_template_position_update()}.
	 *
	 * @deprecated Use bboss_xprofile_update_clone_positions_on_template_position_update() instead.
	 */
	function xprofile_update_clone_positions_on_template_position_update( $template_field_id, $new_position, $template_field_group_id ) {
		return bboss_xprofile_update_clone_positions_on_template_position_update( $template_field_id, $new_position, $template_field_group_id );
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_xprofile_field_get_children', 'bp_xprofile_repeater_field_get_children', 10, 3 );

/**
 * Return children of repeated field sets.
 *
 * @since BuddyBoss 1.0.0
 * @param array              $children
 * @param boolean            $for_editing
 * @param \BBoss_XProfile_Field $field
 */
function bboss_xprofile_repeater_field_get_children( $children, $for_editing, $field ) {
	global $wpdb;
	$bp = bboss();

	if ( ! bboss_xprofile_get_meta( $field->id, 'field', '_is_repeater_clone', true ) ) {
		return $children;
	}

	// If the current field is a clone,
	// we'll query template field for children/field-options
	$template_field_id = bboss_xprofile_get_meta( $field->id, 'field', '_cloned_from', true );
	if ( empty( $template_field_id ) ) {
		return $children;
	}

	$template_field = bboss_xprofile_get_field( $template_field_id );
	if ( $template_field == null ) {
		return $children;
	}

	if ( ! ( $template_children = wp_cache_get( $template_field_id, 'field_children_options' ) ) ) {
		// This is done here so we don't have problems with sql injection.
		if ( empty( $for_editing ) && ( 'asc' === $template_field->order_by ) ) {
			$sort_sql = 'ORDER BY name ASC';
		} elseif ( empty( $for_editing ) && ( 'desc' === $template_field->order_by ) ) {
			$sort_sql = 'ORDER BY name DESC';
		} else {
			$sort_sql = 'ORDER BY option_order ASC';
		}

		$parent_id = $template_field_id;

		$bp  = bboss();
		$sql = $wpdb->prepare( "SELECT * FROM {$bp->profile->table_name_fields} WHERE parent_id = %d AND group_id = %d {$sort_sql}", $parent_id, $template_field->group_id ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name from $bp->profile->table_name_fields; $sort_sql is a hardcoded ORDER BY whitelist; ids bound via %d.

		$template_children = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is $wpdb->prepare()'d above.

		wp_cache_set( $template_field_id, $template_children, 'field_children_options' );
	}

	if ( ! empty( $template_children ) ) {

		// Since some children will be shared in all clones of a kind,
		// there are duplicate radiobutton/checkbox ids and hence associated labels behave incorreclty.
		// we'll need to manipuate children ids
		$temp         = array();
		$clone_number = (int) bboss_xprofile_get_meta( $field->id, 'field', '_clone_number', true );
		foreach ( $template_children as $child ) {
			$child->id .= '_' . $clone_number;
			$temp[]     = $child;
		}

		$children = $temp;
	}

	return $children;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_repeater_field_get_children' ) && ! function_exists( 'bp_xprofile_repeater_field_get_children' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_repeater_field_get_children()}.
	 *
	 * @deprecated Use bboss_xprofile_repeater_field_get_children() instead.
	 */
	function bp_xprofile_repeater_field_get_children( $children, $for_editing, $field ) {
		return bboss_xprofile_repeater_field_get_children( $children, $for_editing, $field );
	}
}
// @bbwt-com-end compat-layer


/**
 * Return total number of field sets.
 *
 * @param type $field_group_id
 * @param type $user_id
 * @since BuddyBoss 1.0.0
 * @return type
 */
function bboss_get_profile_field_set_count( $field_group_id, $user_id ) {
	$count = get_user_meta( $user_id, 'field_set_count_' . $field_group_id, true );
	return $count > 0 ? $count : 1;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_get_profile_field_set_count' ) && ! function_exists( 'bp_get_profile_field_set_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_get_profile_field_set_count()}.
	 *
	 * @deprecated Use bboss_get_profile_field_set_count() instead.
	 */
	function bp_get_profile_field_set_count( $field_group_id, $user_id ) {
		return bboss_get_profile_field_set_count( $field_group_id, $user_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Set maximum field set allowed.
 *
 * @param type $field_group_id
 * @param type $user_id
 * @param type $count
 * @since BuddyBoss 1.0.0
 * @return type
 */
function bboss_set_profile_field_set_count( $field_group_id, $user_id, $count ) {
	$max   = bboss_profile_field_set_max_cap();
	$count = $count <= $max ? $count : $max;

	return update_user_meta( $user_id, 'field_set_count_' . $field_group_id, $count );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_set_profile_field_set_count' ) && ! function_exists( 'bp_set_profile_field_set_count' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_set_profile_field_set_count()}.
	 *
	 * @deprecated Use bboss_set_profile_field_set_count() instead.
	 */
	function bp_set_profile_field_set_count( $field_group_id, $user_id, $count ) {
		return bboss_set_profile_field_set_count( $field_group_id, $user_id, $count );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_after_profile_field_content', 'bp_print_add_repeater_set_button' );

/**
 * Output button to add repeater field set.
 *
 * @since BuddyBoss 1.0.0
 * @since BuddyBoss 2.6.00
 * Introduce new param $args as array.
 *
 * @param array $args Array of arguments.
 */
function bboss_print_add_repeater_set_button( $args = array() ) {
	if ( 'edit' !== bboss_current_action() && empty( $args ) ) {
		return false;
	}

	$args = bboss_parse_args(
		$args,
		array(
			'group_id' => bboss_get_current_profile_group_id(),
		),
		'add_repeater_button'
	);

	if ( empty( $args['group_id'] ) ) {
		return false;
	}

	$group_id = $args['group_id'];

	$is_repeater_enabled = 'on' === BBoss_XProfile_Group::get_group_meta( $group_id, 'is_repeater_enabled' ) ? true : false;
	if ( $is_repeater_enabled ) {
		if ( is_admin() ) {
			$nonce = wp_create_nonce( 'bb_admin_xprofile_add_repeater_set' );
		} else {
			$nonce = wp_create_nonce( 'bp_xprofile_add_repeater_set' );
		}
		echo "<button id='btn_add_repeater_set' class='button outline' data-nonce='" . esc_attr( $nonce ) . "' data-group='" . esc_attr( $group_id ) . "'>";
		echo '<i class="bb-icon-f bb-icon-plus"></i>';
		printf(
			/* translators: %s = profile field group name */
			esc_html__( 'Add Another', 'buddyboss' ),
			esc_html( bboss_get_the_profile_group_name() )
		);
		echo '</button>';
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_print_add_repeater_set_button' ) && ! function_exists( 'bp_print_add_repeater_set_button' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_print_add_repeater_set_button()}.
	 *
	 * @deprecated Use bboss_print_add_repeater_set_button() instead.
	 */
	function bp_print_add_repeater_set_button( $args = array() ) {
		return bboss_print_add_repeater_set_button( $args );
	}
}
// @bbwt-com-end compat-layer


add_action( bboss_ajax_action_hook( 'bp_xprofile_add_repeater_set' ), 'bp_xprofile_ajax_add_repeater_set' );

/**
 * Adds a repeater set.
 *
 * @since BuddyBoss 1.0.0
 */
function bboss_xprofile_ajax_add_repeater_set() {
	check_ajax_referer( 'bp_xprofile_add_repeater_set', '_wpnonce' );

	$user_id = bboss_displayed_user_id() ? bboss_displayed_user_id() : bboss_loggedin_user_id();
	if ( ! $user_id ) {
		die();
	}

	$field_group_id = isset( $_REQUEST['group'] ) ? absint( $_REQUEST['group'] ) : false;

	if ( ! $field_group_id ) {
		die();
	}

	$count = bboss_get_profile_field_set_count( $field_group_id, $user_id );
	$count++;
	bboss_set_profile_field_set_count( $field_group_id, $user_id, $count );
	die( 'ok' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_ajax_add_repeater_set' ) && ! function_exists( 'bp_xprofile_ajax_add_repeater_set' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_ajax_add_repeater_set()}.
	 *
	 * @deprecated Use bboss_xprofile_ajax_add_repeater_set() instead.
	 */
	function bp_xprofile_ajax_add_repeater_set() {
		return bboss_xprofile_ajax_add_repeater_set();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_before_profile_field_html', 'bp_profile_repeaters_print_group_html_start' );

/**
 * Open wrapper of repeater set - on edit profile screen
 *
 * @since BuddyBoss 1.0.0
 * @since BuddyBoss 2.6.00
 * Introduce new param $args as array.
 * @global type $first_xpfield_in_repeater
 *
 * @param array $args Array of arguments.
 */
function bboss_profile_repeaters_print_group_html_start( $args = array() ) {
	$args = bboss_parse_args(
		$args,
		array(
			'group_id' => bboss_get_current_profile_group_id(),
		),
		'repeaters_print_group_html'
	);

	if ( empty( $args['group_id'] ) ) {
		return false;
	}

	$group_id = $args['group_id'];

	$is_repeater_enabled = 'on' === BBoss_XProfile_Group::get_group_meta( $group_id, 'is_repeater_enabled' ) ? true : false;
	if ( $is_repeater_enabled ) {
		global $first_xpfield_in_repeater;
		$current_field_id   = bboss_get_the_profile_field_id();
		$current_set_number = bboss_xprofile_get_meta( $current_field_id, 'field', '_clone_number', true );
		$template_field_id  = bboss_xprofile_get_meta( $current_field_id, 'field', '_cloned_from', true );

		$is_required = bboss_xprofile_check_is_required_field( $current_field_id );

		$can_delete = ( '1' === $current_set_number && true === $is_required ) ? false : true;

		if ( empty( $first_xpfield_in_repeater ) ) {
			$first_xpfield_in_repeater = $template_field_id;
			// start of first set.
			?>
			<div class="repeater_sets_sortable">
			<div class="repeater_group_outer" data-set_no="<?php echo esc_attr( $current_set_number ); ?>">

				<div class="repeater_tools">
					<span class="repeater_set_title"></span>
					<a class="repeater_set_edit bp-tooltip" data-bp-tooltip-pos="up" data-bp-tooltip="<?php esc_attr_e( 'Edit', 'buddyboss' ); ?>">
						<i class="dashicons dashicons-edit"></i>
						<span class="bp-screen-reader-text"><?php esc_html_e( 'Edit', 'buddyboss' ); ?></span>
					</a>
					<?php
					if ( true === $can_delete ) {
						?>
						<a class="repeater_set_delete bp-tooltip" data-bp-tooltip-pos="up" data-bp-tooltip="<?php esc_attr_e( 'Delete', 'buddyboss' ); ?>">
							<i class="dashicons dashicons-trash"></i>
							<span class="bp-screen-reader-text"><?php esc_html_e( 'Delete', 'buddyboss' ); ?></span>
						</a>
						<?php
					}
					?>

				</div>
				<div class='repeater_group_inner'>

			<?php
		} else {
			if ( $first_xpfield_in_repeater === $template_field_id ) {
				// start of a new set.
				?>
				</div>
			</div><!-- .repeater_group_outer -->
			<div class="repeater_group_outer" data-set_no="<?php echo esc_attr( $current_set_number ); ?>">

				<div class="repeater_tools">
					<span class="repeater_set_title"></span>
					<a class="repeater_set_edit bp-tooltip" data-bp-tooltip-pos="up" data-bp-tooltip="<?php esc_attr_e( 'Edit', 'buddyboss' ); ?>">
						<i class="dashicons dashicons-edit"></i>
						<span class="bp-screen-reader-text"><?php esc_html_e( 'Edit', 'buddyboss' ); ?></span>
					</a>
				<?php
				if ( true === $can_delete ) {
					?>
					<a class="repeater_set_delete bp-tooltip" data-bp-tooltip-pos="up" data-bp-tooltip="<?php esc_attr_e( 'Delete', 'buddyboss' ); ?>">
						<i class="dashicons dashicons-trash"></i>
						<span class="bp-screen-reader-text"><?php esc_html_e( 'Delete', 'buddyboss' ); ?></span>
					</a>
					<?php
				}
				?>
				</div>
				<div class='repeater_group_inner'>

				<?php
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_repeaters_print_group_html_start' ) && ! function_exists( 'bp_profile_repeaters_print_group_html_start' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_repeaters_print_group_html_start()}.
	 *
	 * @deprecated Use bboss_profile_repeaters_print_group_html_start() instead.
	 */
	function bp_profile_repeaters_print_group_html_start( $args = array() ) {
		return bboss_profile_repeaters_print_group_html_start( $args );
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_after_profile_field_content', 'bp_profile_repeaters_print_group_html_end', 4 );

/**
 * Close wrapper of repeater set - on edit profile screen
 *
 * @since BuddyBoss 1.0.0
 * @global boolean $first_xpfield_in_repeater
 */
function bboss_profile_repeaters_print_group_html_end() {
	global $first_xpfield_in_repeater;
	if ( ! empty( $first_xpfield_in_repeater ) ) {
		echo '</div></div><!-- .repeater_group_outer -->';
		echo '</div><!-- repeater_sets_sortable -->';
		$first_xpfield_in_repeater = false;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_repeaters_print_group_html_end' ) && ! function_exists( 'bp_profile_repeaters_print_group_html_end' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_repeaters_print_group_html_end()}.
	 *
	 * @deprecated Use bboss_profile_repeaters_print_group_html_end() instead.
	 */
	function bp_profile_repeaters_print_group_html_end() {
		return bboss_profile_repeaters_print_group_html_end();
	}
}
// @bbwt-com-end compat-layer



add_action( 'bp_before_profile_field_item', 'bp_view_profile_repeaters_print_group_html_start' );

/**
 * Open wrapper of repeater set - on View profile screen
 *
 * @since BuddyBoss 1.0.0
 * @global type $first_xpfield_in_repeater
 */
function bboss_view_profile_repeaters_print_group_html_start() {
	$group_id            = bboss_get_the_profile_group_id();
	$is_repeater_enabled = 'on' == BBoss_XProfile_Group::get_group_meta( $group_id, 'is_repeater_enabled' ) ? true : false;
	if ( $is_repeater_enabled ) {
		global $repeater_set_being_displayed;

		$current_field_id   = bboss_get_the_profile_field_id();
		$current_set_number = bboss_xprofile_get_meta( $current_field_id, 'field', '_clone_number', true );

		if ( empty( $repeater_set_being_displayed ) ) {
			// start of first set
		} elseif ( $repeater_set_being_displayed != $current_set_number ) {
			// end of previous set
			echo "<tr class='repeater-separator'><td colspan='2'></td></tr>";
		}

		$repeater_set_being_displayed = $current_set_number;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_view_profile_repeaters_print_group_html_start' ) && ! function_exists( 'bp_view_profile_repeaters_print_group_html_start' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_view_profile_repeaters_print_group_html_start()}.
	 *
	 * @deprecated Use bboss_view_profile_repeaters_print_group_html_start() instead.
	 */
	function bp_view_profile_repeaters_print_group_html_start() {
		return bboss_view_profile_repeaters_print_group_html_start();
	}
}
// @bbwt-com-end compat-layer


add_action( 'bp_after_profile_field_items', 'bp_view_profile_repeaters_print_group_html_end', 4 );

/**
 * Close wrapper of repeater set - on edit profile screen
 *
 * @since BuddyBoss 1.0.0
 * @global boolean $first_xpfield_in_repeater
 */
function bboss_view_profile_repeaters_print_group_html_end() {
	global $repeater_set_being_displayed;
	if ( ! empty( $repeater_set_being_displayed ) ) {
		// end of previous set
		echo "<tr class='repeater-separator'><td colspan='2'></td></tr>";

		$repeater_set_being_displayed = false;
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_view_profile_repeaters_print_group_html_end' ) && ! function_exists( 'bp_view_profile_repeaters_print_group_html_end' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_view_profile_repeaters_print_group_html_end()}.
	 *
	 * @deprecated Use bboss_view_profile_repeaters_print_group_html_end() instead.
	 */
	function bp_view_profile_repeaters_print_group_html_end() {
		return bboss_view_profile_repeaters_print_group_html_end();
	}
}
// @bbwt-com-end compat-layer


add_filter( 'bp_ps_field_before_query', 'bp_profile_repeaters_search_change_filter' );

/**
 * If the field is a main/template field for a repeater set, search should have a like '%s keyword %s' query.
 *
 * @param object $f Passed by reference.
 */
function bboss_profile_repeaters_search_change_filter( $f ) {
	if ( ! isset( $f->id ) ) {
		return $f;
	}

	$field_id = (int) $f->id;

	global $wpdb;
	$bp = bboss();

	$field_group_id      = $wpdb->get_var( "SELECT group_id FROM {$bp->profile->table_name_fields} WHERE id = {$field_id} AND type != 'option' " );
	$is_repeater_enabled = 'on' == bboss_xprofile_get_meta( $field_group_id, 'group', 'is_repeater_enabled' ) ? true : false;

	if ( ! $is_repeater_enabled ) {
		return $f;
	}

	$cloned_from = bboss_xprofile_get_meta( $field_id, 'field', '_cloned_from', true );
	if ( ! empty( $cloned_from ) ) {
		// This is a clone field. We needn't do anything.
		return $f;
	}

	// this is a template field.
	$f->format = 'text';
	$f->filter = 'contains';
	return $f;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_profile_repeaters_search_change_filter' ) && ! function_exists( 'bp_profile_repeaters_search_change_filter' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_profile_repeaters_search_change_filter()}.
	 *
	 * @deprecated Use bboss_profile_repeaters_search_change_filter() instead.
	 */
	function bp_profile_repeaters_search_change_filter( $f ) {
		return bboss_profile_repeaters_search_change_filter( $f );
	}
}
// @bbwt-com-end compat-layer


/**
 * Find top most template function ids from clone field ids.
 *
 * @param int $field_id Field ID.
 *
 * @return mixed
 */
function bboss_xprofile_top_most_template_field_id( $field_id ) {
	$main_field = bboss_xprofile_get_meta( (int) $field_id, 'field', '_cloned_from' );
	if ( ! empty( $main_field ) ) {
		$main_field = bboss_xprofile_top_most_template_field_id( $main_field );
	}

	if ( empty( $main_field ) ) {
		return $field_id;
	}

	return $main_field;
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_top_most_template_field_id' ) && ! function_exists( 'bb_xprofile_top_most_template_field_id' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_top_most_template_field_id()}.
	 *
	 * @deprecated Use bboss_xprofile_top_most_template_field_id() instead.
	 */
	function bb_xprofile_top_most_template_field_id( $field_id ) {
		return bboss_xprofile_top_most_template_field_id( $field_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Adds a repeater set for admin screen.
 *
 * @since BuddyBoss 2.6.00
 */
function bboss_admin_xprofile_add_repeater_set() {
	check_ajax_referer( 'bb_admin_xprofile_add_repeater_set', '_wpnonce' );

	$user_id = bboss_filter_input_string( INPUT_POST, 'user_id' );

	if ( ! $user_id ) {
		die();
	}

	$field_group_id = isset( $_REQUEST['group'] ) ? absint( $_REQUEST['group'] ) : false;

	if ( ! $field_group_id ) {
		die();
	}

	// Check for repeater field.
	$is_repeater_enabled = 'on' === BBoss_XProfile_Group::get_group_meta( $field_group_id, 'is_repeater_enabled' );

	if ( ! $is_repeater_enabled ) {
		die();
	}

	$profile_field_class  = 'bp-profile-field';
	$profile_field_class .= ' editfield';

	$set_no             = bboss_filter_input_string( INPUT_POST, 'set_no' );
	$set_no_values      = ! empty( $set_no ) ? explode( ',', $set_no ) : array();
	$current_set_number = count( $set_no_values ) + 1;
	$set_no_values[]    = $current_set_number;

	bboss_set_profile_field_set_count( $field_group_id, $user_id, $current_set_number );

	$user_field_set_count     = bboss_get_profile_field_set_count( $field_group_id, $user_id );
	$clone_field_ids_has_data = bboss_get_repeater_clone_field_ids_subset( $field_group_id, $user_field_set_count );
	$existing_field_ids       = isset( $_POST['existing_field_ids'] ) ? sanitize_text_field( wp_unslash( $_POST['existing_field_ids'] ) ) : array();
	$existing_field_ids       = ( ! empty( $existing_field_ids ) && is_string( $existing_field_ids ) ) ? explode( ',', $existing_field_ids ) : $existing_field_ids;

	if ( ! empty( $existing_field_ids ) ) {
		$clone_field_ids_has_data = array_diff( $clone_field_ids_has_data, $existing_field_ids );
	}

	// First, clear the data for deleted fields, if any.
	if ( ! empty( $_POST['deleted_field_ids'] ) ) {
		$deleted_field_ids = wp_parse_id_list( sanitize_text_field( wp_unslash( $_POST['deleted_field_ids'] ) ) );
		if ( ! empty( $deleted_field_ids ) ) {
			foreach ( $deleted_field_ids as $deleted_field_id ) {
				bboss_xprofile_delete_field_data( $deleted_field_id, $user_id );
			}
		}
	}
	$sortable_fields = array();
	foreach ( $clone_field_ids_has_data as $key => $field_id ) {
		$field_data              = bboss_xprofile_get_field( $field_id, $user_id, false );
		$sortable_fields[ $key ] = $field_data;
	}
	// Sort field_id based on field_order.
	usort(
		$sortable_fields,
		function ( $a, $b ) {
			return $a->field_order - $b->field_order;
		}
	);
	ob_start();
	if ( ! empty( $sortable_fields ) ) {
		?>
		<div class="repeater_group_outer" data-set_no="<?php echo esc_attr( $current_set_number ); ?>">
			<div class="repeater_tools">
				<span class="repeater_set_title"></span>
				<a class="repeater_set_edit bp-tooltip" data-bp-tooltip-pos="up" data-bp-tooltip="<?php esc_attr_e( 'Edit', 'buddyboss' ); ?>">
					<i class="dashicons dashicons-edit"></i>
					<span class="bp-screen-reader-text"><?php esc_html_e( 'Edit', 'buddyboss' ); ?></span>
				</a>
				<a class="repeater_set_delete bp-tooltip" data-bp-tooltip-pos="up" data-bp-tooltip="<?php esc_attr_e( 'Delete', 'buddyboss' ); ?>">
					<i class="dashicons dashicons-trash"></i>
					<span class="bp-screen-reader-text"><?php esc_html_e( 'Delete', 'buddyboss' ); ?></span>
				</a>
			</div>
			<div class='repeater_group_inner'>
				<?php
				foreach ( $sortable_fields as $key => $field_object ) {
					global $field, $profile_template;
					$field                           = $field_object;
					$profile_template                = isset( $profile_template ) ? $profile_template : new stdClass();
					$profile_template->field         = $field_object;
					$profile_template->current_field = $key;
					$profile_template->in_the_loop   = false;
					?>
					<div<?php bboss_field_css_class( $profile_field_class ); ?>>
						<fieldset>
							<?php
							$field_type = bboss_xprofile_create_field_type( $field->type );
							$field_type->edit_field_html( array( 'user_id' => $user_id ) );
							do_action( 'bp_custom_profile_edit_fields_pre_visibility' );
							$can_change_visibility = bboss_current_user_can( 'bp_xprofile_change_field_visibility' );
							?>
							<p class="field-visibility-settings-<?php echo $can_change_visibility ? 'toggle' : 'notoggle'; ?>" id="field-visibility-settings-toggle-<?php bboss_the_profile_field_input_name(); ?>">
									<span id="<?php echo esc_attr( $field->id ); ?>-2">
									<?php
									printf(
										/* translators: %s: visibility level label (wrapped in <span>). */
										esc_html__( 'This field can be seen by: %s', 'buddyboss' ),
										'<span class="current-visibility-level">' . esc_html( bboss_get_the_profile_field_visibility_level_label() ) . '</span>'
									);
									?>
									</span>
								<?php if ( $can_change_visibility ) : ?>
									<button type="button" class="button visibility-toggle-link" aria-describedby="<?php bboss_the_profile_field_input_name(); ?>-2" aria-expanded="false"><?php esc_html_e( 'Change', 'buddyboss' ); ?></button>
								<?php endif; ?>
							</p>
							<?php if ( $can_change_visibility ) : ?>
								<div class="field-visibility-settings" id="field-visibility-settings-<?php bboss_the_profile_field_id(); ?>">
									<fieldset>
										<legend><?php esc_html_e( 'Who can see this field?', 'buddyboss' ); ?></legend>
										<?php bboss_profile_visibility_radio_buttons(); ?>
									</fieldset>
									<button type="button" class="button field-visibility-settings-close"><?php esc_html_e( 'Close', 'buddyboss' ); ?></button>
								</div>
							<?php endif;
							do_action( 'bp_custom_profile_edit_fields' );
							?>
						</fieldset>
					</div>
					<?php
				}
				?>
			</div>
		</div>
		<?php
	}
	$all_fields = array();
	if ( ! empty( $clone_field_ids_has_data ) ) {
		$all_fields = $clone_field_ids_has_data;
	}
	if ( ! empty( $existing_field_ids ) && ! empty( $all_fields ) ) {
		$all_fields = array_merge( $existing_field_ids, $all_fields );
	}

	$html = ob_get_clean();
	wp_send_json_success(
		array(
			'html'      => $html,
			'set_no'    => $set_no_values,
			'field_ids' => $all_fields,
		)
	);
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_xprofile_add_repeater_set' ) && ! function_exists( 'bb_admin_xprofile_add_repeater_set' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_xprofile_add_repeater_set()}.
	 *
	 * @deprecated Use bboss_admin_xprofile_add_repeater_set() instead.
	 */
	function bb_admin_xprofile_add_repeater_set() {
		return bboss_admin_xprofile_add_repeater_set();
	}
}
// @bbwt-com-end compat-layer

add_action( bboss_ajax_action_hook( 'bb_admin_xprofile_add_repeater_set' ), 'bb_admin_xprofile_add_repeater_set' );

/**
 * Function to save repeater data in the admin screen.
 *
 * @since BuddyBoss 2.6.00
 *
 * @param int   $user_id          ID for the user whose profile is being saved.
 * @param array $posted_field_ids Array of field IDs that were edited.
 * @param bool  $errors           Whether or not any errors occurred.
 * @param array $old_values       Array of original values before update.
 * @param array $new_values       Array of newly saved values after update.
 *
 * @return void
 */
function bboss_admin_profile_repeaters_update_field_data( $user_id, $posted_field_ids, $errors, $old_values, $new_values ) {

	if ( ! is_admin() ) {
		return;
	}

	global $wpdb;
	$bp = bboss();

	// Check for admin side repeater field.
	if ( isset( $_POST['group'] ) && is_array( $_POST['group'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in BP_XProfile_User_Admin::user_admin_load(), which fires xprofile_updated_profile.
		foreach ( wp_parse_id_list( wp_unslash( $_POST['group'] ) ) as $field_group_id ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in BP_XProfile_User_Admin::user_admin_load(), which fires xprofile_updated_profile.
			$is_repeater_enabled = 'on' === BBoss_XProfile_Group::get_group_meta( $field_group_id, 'is_repeater_enabled' ) ? true : false;
			if ( ! $is_repeater_enabled ) {
				return;
			}

			$repeater_field_ids = isset( $_POST['field_ids'][ $field_group_id ] ) ? wp_parse_id_list( wp_unslash( $_POST['field_ids'][ $field_group_id ] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in BP_XProfile_User_Admin::user_admin_load(), which fires xprofile_updated_profile.
			$posted_field_ids   = wp_parse_id_list( $repeater_field_ids );

			// First, clear the data for deleted fields, if any.
			if ( isset( $_POST['deleted_field_ids'][ $field_group_id ] ) && ! empty( $_POST['deleted_field_ids'][ $field_group_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in BP_XProfile_User_Admin::user_admin_load(), which fires xprofile_updated_profile.
				$deleted_field_ids = wp_parse_id_list( wp_unslash( $_POST['deleted_field_ids'][ $field_group_id ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in BP_XProfile_User_Admin::user_admin_load(), which fires xprofile_updated_profile.
				foreach ( $deleted_field_ids as $deleted_field_id ) {
					if ( ! in_array( $deleted_field_id, $posted_field_ids, true ) ) {
						bboss_xprofile_delete_field_data( $deleted_field_id, $user_id );
					}
				}
			}

			$field_set_sequence = isset( $_POST['repeater_set_sequence'][ $field_group_id ] ) ? wp_parse_id_list( wp_unslash( $_POST['repeater_set_sequence'][ $field_group_id ] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in BP_XProfile_User_Admin::user_admin_load(), which fires xprofile_updated_profile.

			// We'll take the data from all clone fields and dump it into the main/template field.
			// This is done to ensure that search etc, work smoothly.
			$main_field_data = array();

			// Posted field IDs go into an IN() list: integers only.
			$posted_field_ids_in = implode( ',', array_map( 'absint', (array) $posted_field_ids ) );

			$counter = 1;
			foreach ( (array) $field_set_sequence as $field_set_number ) {
				// Find all fields in this set, take their values and update the data for corresponding fields in set number $counter
				$fields_of_current_set = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT object_id FROM {$bp->profile->table_name_meta} WHERE meta_key = '_clone_number' AND meta_value = %d "
						// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- internal table name; $posted_field_ids_in is absint-mapped above.
						. ' AND object_id IN (' . $posted_field_ids_in . ") and object_type = 'field' ",
						absint( $field_set_number )
					)
				);

				if ( ! empty( $fields_of_current_set ) && ! is_wp_error( $fields_of_current_set ) ) {
					foreach ( $fields_of_current_set as $field_of_current_set ) {
						// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table name from $bp->profile->table_name_meta (internal); object_id bound via %d.
						$cloned_from = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM {$bp->profile->table_name_meta} WHERE object_id = %d AND meta_key = '_cloned_from' ", $field_of_current_set ) );

						$sql                    = $wpdb->prepare(
							// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Table name from $bp->profile->table_name_meta; values bound via %d below.
							"SELECT m1.object_id FROM {$bp->profile->table_name_meta} AS m1 JOIN {$bp->profile->table_name_meta} AS m2 ON m1.object_id = m2.object_id "
							. " WHERE m1.object_type = 'field' AND m1.meta_key = '_cloned_from' AND m1.meta_value = %d "
							. ' AND m2.meta_key = \'_clone_number\' AND m2.meta_value = %d ',
							absint( $cloned_from ),
							absint( $counter )
						);
						$corresponding_field_id = $wpdb->get_var( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $sql is $wpdb->prepare()'d above.
						if ( ! empty( $corresponding_field_id ) ) {
							$new_data             = isset( $new_values[ $field_of_current_set ]['value'] ) ? $new_values[ $field_of_current_set ]['value'] : '';
							$new_visibility_level = isset( $new_values[ $field_of_current_set ]['visibility'] ) ? $new_values[ $field_of_current_set ]['visibility'] : '';
							bboss_xprofile_set_field_visibility_level( $corresponding_field_id, $user_id, $new_visibility_level );

							$type = $wpdb->get_var( $wpdb->prepare( "SELECT `type` FROM {$bp->table_prefix}bp_xprofile_fields WHERE id = %d", $corresponding_field_id ) ); // phpcs:ignore PluginCheck.Security.DirectDB.UnescapedDBParameter -- $bp->table_prefix is the BuddyBoss table prefix; the id is bound (%d).

							if ( 'datebox' === $type && ! empty( $new_data ) ) {
								$new_data = gmdate( 'Y-m-d 00:00:00', strtotime( $new_data ) );
							}

							bboss_xprofile_set_field_data( $corresponding_field_id, $user_id, $new_data );

							if ( ! isset( $main_field_data[ $cloned_from ] ) ) {
								$main_field_data[ $cloned_from ] = array();
							}

							$main_field_data[ $cloned_from ][] = is_array( $new_values[ $field_of_current_set ]['value'] ) ? implode( ' ', $new_values[ $field_of_current_set ]['value'] ) : $new_values[ $field_of_current_set ]['value'];
						}
					}
				}

				$counter ++;
			}

			if ( ! empty( $main_field_data ) ) {
				foreach ( $main_field_data as $main_field_id => $values ) {
					if ( bboss_xprofile_skip_repeater_template_mirror( $main_field_id ) ) {
						continue;
					}

					$values_str = implode( ' ', $values );
					bboss_xprofile_set_field_data( $main_field_id, $user_id, $values_str );
				}
			}

			if ( isset( $_POST['repeater_set_sequence'][ $field_group_id ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce checked in BP_XProfile_User_Admin::user_admin_load(), which fires xprofile_updated_profile.
				bboss_set_profile_field_set_count( $field_group_id, $user_id, count( $field_set_sequence ) );
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_admin_profile_repeaters_update_field_data' ) && ! function_exists( 'bb_admin_profile_repeaters_update_field_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_admin_profile_repeaters_update_field_data()}.
	 *
	 * @deprecated Use bboss_admin_profile_repeaters_update_field_data() instead.
	 */
	function bb_admin_profile_repeaters_update_field_data( $user_id, $posted_field_ids, $errors, $old_values, $new_values ) {
		return bboss_admin_profile_repeaters_update_field_data( $user_id, $posted_field_ids, $errors, $old_values, $new_values );
	}
}
// @bbwt-com-end compat-layer

add_action( 'xprofile_updated_profile', 'bb_admin_profile_repeaters_update_field_data', 11, 5 );

/**
 * Check whether a profile field set repeats its fields.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param int $field_group_id Xprofile group ID.
 *
 * @return bool True when the repeater set is enabled for the group.
 */
function bboss_xprofile_is_repeater_group( $field_group_id ) {
	$field_group_id = (int) $field_group_id;

	if ( empty( $field_group_id ) ) {
		return false;
	}

	return 'on' === BBoss_XProfile_Group::get_group_meta( $field_group_id, 'is_repeater_enabled' );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_is_repeater_group' ) && ! function_exists( 'bb_xprofile_is_repeater_group' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_is_repeater_group()}.
	 *
	 * @deprecated Use bboss_xprofile_is_repeater_group() instead.
	 */
	function bb_xprofile_is_repeater_group( $field_group_id ) {
		return bboss_xprofile_is_repeater_group( $field_group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a profile field set contains a Bio field.
 *
 * Used to keep the repeater and the Bio field apart: the Bio field is shared
 * with the member's WordPress "Biographical Info", so a set that repeats its
 * fields cannot hold one.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param int $field_group_id Xprofile group ID.
 *
 * @return bool True when the group holds at least one `biography` field.
 */
function bboss_xprofile_group_has_bio_field( $field_group_id ) {
	global $wpdb;

	$field_group_id = (int) $field_group_id;

	if ( empty( $field_group_id ) ) {
		return false;
	}

	$bp = bboss();

	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only validation, runs once per save.
	$exists = $wpdb->get_var(
		$wpdb->prepare(
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table name is plugin-controlled.
			"SELECT id FROM {$bp->profile->table_name_fields} WHERE group_id = %d AND parent_id = 0 AND type = %s LIMIT 1",
			$field_group_id,
			'biography'
		)
	);

	return ! empty( $exists );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_group_has_bio_field' ) && ! function_exists( 'bb_xprofile_group_has_bio_field' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_group_has_bio_field()}.
	 *
	 * @deprecated Use bboss_xprofile_group_has_bio_field() instead.
	 */
	function bb_xprofile_group_has_bio_field( $field_group_id ) {
		return bboss_xprofile_group_has_bio_field( $field_group_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Check whether a repeater template field must not receive the mirrored value.
 *
 * A repeating field set writes the space-joined value of every set back onto the
 * template field, so that search has one row to match against. That mirror is
 * harmless for a field that lives only in xProfile, but the Bio field writes
 * through to the member's WordPress "Biographical Info" (`user_description`) —
 * so mirroring it replaces the member's real bio with the concatenation of every
 * repeat set, on the profile, in wp-admin, in the blog author box and in REST.
 *
 * Losing the mirror costs the Bio field nothing but profile search matching
 * across repeat sets, which it should never have had: `bboss_xprofile_bio_field_id()`
 * treats the Bio field as a singleton precisely because one WordPress user field
 * backs it.
 *
 * @since BuddyBoss 3.5.0
 *
 * @param int $template_field_id Template (non-clone) xprofile field ID.
 *
 * @return bool True when the mirror must be skipped for this field.
 */
function bboss_xprofile_skip_repeater_template_mirror( $template_field_id ) {
	$template_field_id = (int) $template_field_id;

	if ( empty( $template_field_id ) ) {
		return true;
	}

	return 'biography' === BBoss_XProfile_Field::get_type( $template_field_id );
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_skip_repeater_template_mirror' ) && ! function_exists( 'bb_xprofile_skip_repeater_template_mirror' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_skip_repeater_template_mirror()}.
	 *
	 * @deprecated Use bboss_xprofile_skip_repeater_template_mirror() instead.
	 */
	function bb_xprofile_skip_repeater_template_mirror( $template_field_id ) {
		return bboss_xprofile_skip_repeater_template_mirror( $template_field_id );
	}
}
// @bbwt-com-end compat-layer


/**
 * Prepare data to insert into repeater fields.
 *
 * Lives here, not in the admin-only bboss-xprofile-admin.php, because the background updater can run the
 * queued migration from WP-Cron, where admin files are not loaded.
 *
 * @since BuddyBoss 2.3.70
 * @since BuddyBoss 3.8.0 Moved from bboss-xprofile-admin.php so the cron healthcheck can run it.
 *
 * @param array $user_ids Array of user ID's.
 * @param int   $group_id Xprofile group ID.
 */
function bboss_xprofile_mapping_simple_to_repeater_fields_data( $user_ids, $group_id ) {
	if ( ! empty( $user_ids ) ) {
		foreach ( $user_ids as $user_id ) {
			$clone_fields = bboss_get_repeater_clone_field_ids_subset( $group_id, 1 );
			if ( ! empty( $clone_fields ) ) {
				foreach ( $clone_fields as $clone_field_id ) {
					$data              = bboss_xprofile_get_field_data( $clone_field_id, $user_id );
					$template_field_id = bboss_xprofile_get_meta( $clone_field_id, 'field', '_cloned_from', true );
					if ( empty( $data ) && ! empty( $template_field_id ) && null !== bboss_xprofile_get_field_type( $template_field_id ) ) {
						bboss_xprofile_set_field_data( $clone_field_id, $user_id, bboss_xprofile_get_field_data( $template_field_id, $user_id ) );
					}
				}
			}
		}
	}
}
// @bbwt-com-start compat-layer
// bbwt-rename:compat-aliases — the pre-rename name of the function above (decision 0013): declared right after it, guarded on it, so the old name exists exactly when the new one does.
if ( function_exists( 'bboss_xprofile_mapping_simple_to_repeater_fields_data' ) && ! function_exists( 'bb_xprofile_mapping_simple_to_repeater_fields_data' ) ) {
	/**
	 * Backward-compatible alias of {@see bboss_xprofile_mapping_simple_to_repeater_fields_data()}.
	 *
	 * @deprecated Use bboss_xprofile_mapping_simple_to_repeater_fields_data() instead.
	 */
	function bb_xprofile_mapping_simple_to_repeater_fields_data( $user_ids, $group_id ) {
		return bboss_xprofile_mapping_simple_to_repeater_fields_data( $user_ids, $group_id );
	}
}
// @bbwt-com-end compat-layer

