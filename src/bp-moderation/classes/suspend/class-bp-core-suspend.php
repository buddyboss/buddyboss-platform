<?php
/**
 * BP_Core_Suspend base class
 *
 * This class calls all other classes associated with Suspend functionality.
 *
 * @package BuddyBoss\Suspend
 * @since   BuddyBoss 1.5.6
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Class BP_Core_Suspend
 */
class BP_Core_Suspend {

	/**
	 * Suspended state of content read from the database in this request.
	 *
	 * @since BuddyBoss 3.8.3
	 * @var array Item type => array( item ID => bool ).
	 */
	protected static $bb_request_suspended_content = array();

	/**
	 * Core function
	 */

	/**
	 * BP_Core_Suspend constructor.
	 *
	 * @since   BuddyBoss 1.5.6
	 */
	public function __construct() {
		$this->load_on_bp_dependency();
	}

	/**
	 * Function to load all the dependencies of Suspend classes.
	 *
	 * @since BuddyBoss 1.5.6
	 */
	public function load_on_bp_dependency() {
		global $moderation_suspend;

		$moderation_suspend['user']    = new BP_Suspend_Member();
		$moderation_suspend['comment'] = new BP_Suspend_Comment();

		if ( bp_is_active( 'activity' ) ) {
			$moderation_suspend['activity']         = new BP_Suspend_Activity();
			$moderation_suspend['activity_comment'] = new BP_Suspend_Activity_Comment();
		}

		if ( bp_is_active( 'groups' ) ) {
			$moderation_suspend['groups'] = new BP_Suspend_Group();
		}

		if ( bp_is_active( 'forums' ) ) {
			$moderation_suspend['forum']       = new BP_Suspend_Forum();
			$moderation_suspend['forum_topic'] = new BP_Suspend_Forum_Topic();
			$moderation_suspend['forum_reply'] = new BP_Suspend_Forum_Reply();
		}

		if ( bp_is_active( 'document' ) ) {
			$moderation_suspend['document_folder'] = new BP_Suspend_Folder();
			$moderation_suspend['document']        = new BP_Suspend_Document();
		}

		if ( bp_is_active( 'media' ) ) {
			$moderation_suspend['media_album'] = new BP_Suspend_Album();
			$moderation_suspend['media']       = new BP_Suspend_Media();
		}

		if ( bp_is_active( 'video' ) ) {
			$moderation_suspend['video'] = new BP_Suspend_Video();
		}

		if ( bp_is_active( 'messages' ) ) {
			$moderation_suspend['message_thread'] = new BP_Suspend_Message();
		}

		/**
		 * Handle notification.
		 *
		 * @since BuddyBoss 2.0.3
		 */
		if ( bp_is_active( 'notifications' ) ) {
			$moderation_suspend['notification'] = new BP_Suspend_Notification();
		}
	}

	/**
	 * Function to add suspend entry
	 *
	 * @param array $args suspend arguments.
	 *
	 * @since BuddyBoss 1.5.6
	 * @since BuddyBoss [BBVERSION] Deletes the item's moderation cache keys after the write.
	 * @since BuddyBoss [BBVERSION] Every details row gets the item's suspend row ID, and that ID is returned.
	 *
	 * @return bool|int
	 */
	public static function add_suspend( $args ) {
		global $wpdb;
		$bp = buddypress();

		$table_name = "{$bp->table_prefix}bp_suspend";

		$args['blog_id'] = get_current_blog_id();

		$action_suspend = false;
		if ( isset( $args['action_suspend'] ) ) {
			$action_suspend = $args['action_suspend'];
			unset( $args['action_suspend'] );
		}

		$members = false;

		if ( isset( $args['blocked_user'] ) ) {
			$members = $args['blocked_user'];
			unset( $args['blocked_user'] );
		}

		if ( isset( $args['parent_id'] ) ) {
			unset( $args['parent_id'] );
		}

		/**
		 * Hook fire before item suspended
		 *
		 * @since BuddyBoss 1.6.2
		 *
		 * @param array $args Item data.
		 */
		do_action( 'bb_suspend_before_add_suspend', $args );

		$recode = self::get_recode( $args['item_id'], $args['item_type'] );

		// Intersect the original array with the keys to keep.
		$args = array_intersect_key( $args, array_flip( self::db_columns() ) );

		if ( ! empty( $recode ) ) {
			$where = array(
				'item_id'   => $args['item_id'],
				'item_type' => $args['item_type'],
			);

			if ( empty( $args['user_report'] ) ) {
				unset( $args['user_report'] );
			}

			if ( empty( $args['report'] ) ) {
				unset( $args['report'] );
			}

			$wpdb->update( $table_name, $args, $where ); // phpcs:ignore
		} else {
			$wpdb->insert( $table_name, $args ); // phpcs:ignore
		}

		// Read the ID once: the details inserts below and the hooks change $wpdb->insert_id.
		$suspend_id = ! empty( $recode ) ? (int) $recode->id : (int) $wpdb->insert_id;

		if ( ! empty( $members ) && empty( $action_suspend ) ) {
			$members = (array) $members;
			foreach ( $members as $member ) {
				self::add_suspend_details(
					array(
						'suspend_id' => $suspend_id,
						'user_id'    => $member,
					)
				);
			}
		}

		self::bb_reset_request_suspended_content();

		// The item's cached suspend data was read before the write above. The Moderation component
		// defines the function, and this class also runs without it (Extended Profile suspend).
		if ( function_exists( 'bb_moderation_clear_item_cache' ) ) {
			bb_moderation_clear_item_cache( $args['item_type'], $args['item_id'], $members, $suspend_id );
		}

		/**
		 * Hook fire when item suspended
		 *
		 * @since BuddyBoss 1.5.6
		 *
		 * @param int $item_id item id.
		 */
		do_action( "bp_suspend_{$args['item_type']}_suspended", $args['item_id'] );

		return $suspend_id;
	}

	/**
	 * Function to get suspend entry
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @param int    $item_id   item id.
	 * @param string $item_type item type.
	 *
	 * @return array|false|object|void
	 */
	public static function get_recode( $item_id, $item_type ) {
		global $wpdb;
		$bp = buddypress();

		$cache_key = 'bb_get_recode_' . $item_type . '_' . $item_id;
		$result    = wp_cache_get( $cache_key, 'bp_moderation' );

		if ( false === $result ) {
			$result = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$bp->table_prefix}bp_suspend s WHERE s.item_id = %d AND s.item_type = %s limit 1", $item_id, $item_type ) ); // phpcs:ignore
			wp_cache_set( $cache_key, $result, 'bp_moderation' );
		}

		return ! empty( $result ) ? $result : false;
	}

	/**
	 * Get Suspend details entry
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @param int $suspend_id suspend id.
	 *
	 * @return array
	 */
	public static function get_suspend_detail( $suspend_id ) {
		global $wpdb;
		$bp = buddypress();

		$table_name = "{$bp->table_prefix}bp_suspend_details";
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$sql = $wpdb->prepare( "SELECT user_id FROM  {$table_name} WHERE suspend_id = %d", $suspend_id );
		return $wpdb->get_col( $sql ); //phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Function to add suspend details entry.
	 *
	 * @param array $args suspend arguments.
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @return bool|int
	 */
	public static function add_suspend_details( $args ) {
		global $wpdb;
		$bp = buddypress();

		$table_name = "{$bp->table_prefix}bp_suspend_details";

		if ( ! empty( $args['suspend_id'] ) || ! empty( $args['user_id'] ) ) {
			if ( ! self::get_recode_details( $args['suspend_id'], $args['user_id'] ) ) {
				return $wpdb->insert( $table_name, $args ); // phpcs:ignore
			}
		}
	}

	/**
	 * Suspend Details Funcations
	 */

	/**
	 * Function to get suspend entry
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @param int $suspend_id Suspend id.
	 * @param int $user_id    User id.
	 *
	 * @return array|false|object|void
	 */
	public static function get_recode_details( $suspend_id, $user_id ) {
		global $wpdb;
		static $cache = array();
		$bp           = buddypress();

		if ( ! isset( $cache[ $suspend_id . '_' . $user_id ] ) ) {
			$result = $wpdb->get_var( $wpdb->prepare( "SELECT sd.id FROM {$bp->table_prefix}bp_suspend_details sd WHERE sd.suspend_id = %d AND sd.user_id = %d limit 1", (int) $suspend_id, (int) $user_id ) ); // phpcs:ignore

			$cache[ $suspend_id . '_' . $user_id ] = $result;
		} else {
			$result = $cache[ $suspend_id . '_' . $user_id ];
		}

		return ! empty( $result );
	}

	/**
	 * Remove Suspend user/content entry.
	 *
	 * @since BuddyBoss 1.5.6
	 * @since BuddyBoss [BBVERSION] Deletes the item's moderation cache keys after the write.
	 *
	 * @param array $args suspend arguments.
	 *
	 * @return bool|int
	 */
	public static function remove_suspend( $args ) {
		global $wpdb;
		$bp = buddypress();

		$table_name = "{$bp->table_prefix}bp_suspend";

		$action_suspend = false;
		if ( isset( $args['action_suspend'] ) ) {
			$action_suspend = $args['action_suspend'];
			unset( $args['action_suspend'] );
		}

		$member = false;
		if ( ! empty( $args['blocked_user'] ) ) {
			$member = $args['blocked_user'];
			unset( $args['blocked_user'] );
		}

		if ( isset( $args['parent_id'] ) ) {
			unset( $args['parent_id'] );
		}

		/**
		 * Hook fire before item unsuspended
		 *
		 * @since BuddyBoss 1.6.2
		 *
		 * @param array $args item id.
		 */
		do_action( 'bb_suspend_before_remove_suspend', $args );

		$recode = self::get_recode( $args['item_id'], $args['item_type'] );

		// Intersect the original array with the keys to keep.
		$args = array_intersect_key( $args, array_flip( self::db_columns() ) );

		if ( ! empty( $recode ) ) {

			$where = array(
				'item_id'   => $args['item_id'],
				'item_type' => $args['item_type'],
			);

			if ( ! empty( $member ) && empty( $action_suspend ) ) {
				self::remove_suspend_details(
					array(
						'suspend_id' => $recode->id,
						'user_id'    => $member,
					)
				);
			}

			$flag = $wpdb->update( $table_name, $args, $where ); // phpcs:ignore

			self::bb_reset_request_suspended_content();

			// Remove suspend record if item is not hidden.
			// self::maybe_delete( $where['item_id'], $where['item_type'] );

			// The item's cached suspend data was read before the write above.
			if ( function_exists( 'bb_moderation_clear_item_cache' ) ) {
				bb_moderation_clear_item_cache( $args['item_type'], $args['item_id'], $member, $recode->id );
			}

			/**
			 * Hook fire when item unsuspended
			 *
			 * @since BuddyBoss 1.5.6
			 *
			 * @param int $item_id item id.
			 */
			do_action( "bp_suspend_{$args['item_type']}_unsuspended", $args['item_id'] );

			return $flag;
		}

		return 1;
	}

	/**
	 * Remove Suspend details entry
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @param array $where arguments.
	 *
	 * @return bool|int
	 */
	public static function remove_suspend_details( $where ) {
		global $wpdb;
		$bp = buddypress();

		$table_name = "{$bp->table_prefix}bp_suspend_details";

		return $wpdb->delete( $table_name, $where ); // phpcs:ignore
	}

	/**
	 * Function to delete suspend recode if entry is empty.
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @param int    $item_id   item id.
	 * @param string $item_type item type.
	 *
	 * @return bool
	 */
	public static function maybe_delete( $item_id, $item_type ) {
		$recode = self::get_recode( $item_id, $item_type );

		if ( ! empty( $recode ) ) {
			$hide_sitewide  = (int) $recode->hide_sitewide;
			$hide_parent    = (int) $recode->hide_parent;
			$user_suspended = (int) $recode->user_suspended;
			$reported       = (int) $recode->reported;

			if ( empty( $hide_sitewide ) && empty( $hide_parent ) && empty( $user_suspended ) && empty( $reported ) ) {
				$exist = self::check_suspend_details_exist( $recode->id );
				if ( empty( $exist ) ) {
					self::delete_suspend( $item_id, $item_type );
				}
			}
		}
	}

	/**
	 * Check whether suspend details exist or not.
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @param int $suspend_id suspend id.
	 *
	 * @return bool
	 */
	public static function check_suspend_details_exist( $suspend_id ) {
		global $wpdb;
		$bp = buddypress();

		return $wpdb->get_var( $wpdb->prepare( "SELECT sd.id FROM {$bp->table_prefix}bp_suspend_details sd WHERE sd.suspend_id=%d limit 1", (int) $suspend_id ) ); // phpcs:ignore
	}

	/**
	 * Conditional function
	 */

	/**
	 * Function to check whether content is hide or not.
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @since BuddyBoss 3.8.3 An activity comment that is not cached is read together with
	 *                              the comments loaded with it, see bb_prime_hidden_content().
	 *
	 * @param int    $item_id   item id.
	 * @param string $item_type item type.
	 *
	 * @return bool
	 */
	public static function check_hidden_content( $item_id, $item_type, $force = false ) {
		global $wpdb;
		$bp        = buddypress();
		$cache_key = 'bb_check_hidden_content_' . $item_type . '_' . $item_id;
		$result    = wp_cache_get( $cache_key, 'bp_moderation' );

		// Not cached: read the comments loaded with this one in the same query, into the same cache.
		if ( false === $result && true !== $force && self::bb_prime_loaded_hidden_content( $item_id, $item_type ) ) {
			$result = wp_cache_get( $cache_key, 'bp_moderation' );
		}

		if ( false === $result || true === $force ) {
			$result = $wpdb->get_var( $wpdb->prepare( "SELECT DISTINCT id FROM {$bp->moderation->table_name} WHERE item_id = %d AND item_type = %s AND ( hide_sitewide = 1 OR hide_parent = 1 )", $item_id, $item_type ) ); // phpcs:ignore
			wp_cache_set( $cache_key, $result, 'bp_moderation' );
		}

		return ! empty( $result );
	}

	/**
	 * Read the hidden state of the activity comments loaded with a comment, in one query.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int    $item_id   Item ID.
	 * @param string $item_type Item type.
	 *
	 * @return bool True when the item was read with others.
	 */
	protected static function bb_prime_loaded_hidden_content( $item_id, $item_type ) {
		if (
			BP_Suspend_Activity_Comment::$type !== $item_type ||
			! class_exists( 'BP_Activity_Activity' ) ||
			! method_exists( 'BP_Activity_Activity', 'bb_get_loaded_comment_ids' )
		) {
			return false;
		}

		$item_ids = BP_Activity_Activity::bb_get_loaded_comment_ids( $item_id );
		if ( count( $item_ids ) < 2 ) {
			return false;
		}

		self::bb_prime_hidden_content( $item_ids, $item_type );

		return true;
	}

	/**
	 * Read whether items are hidden for many items in one query, into the object cache.
	 *
	 * The check_hidden_content() method reads the hidden state of one item from the object
	 * cache, or from the database when it is not cached, and caches it. This does the same for many
	 * items at once: the items not in the object cache are read in one query and stored in
	 * the same cache entries, with the same values, so the check_hidden_content() calls that
	 * follow read them from the cache. When an item's suspend record is added, changed or
	 * deleted, bb_moderation_clear_item_cache() deletes its entry, as for the per-item entries.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int[]  $item_ids  Item IDs.
	 * @param string $item_type Item type.
	 */
	public static function bb_prime_hidden_content( $item_ids, $item_type ) {
		global $wpdb;

		$item_ids = array_unique( array_filter( wp_parse_id_list( $item_ids ) ) );
		if ( empty( $item_ids ) || empty( $item_type ) ) {
			return;
		}

		$cache_keys = array();
		foreach ( $item_ids as $item_id ) {
			$cache_keys[ $item_id ] = 'bb_check_hidden_content_' . $item_type . '_' . $item_id;
		}

		// A cached "not hidden" is null, which is not a miss.
		$cached  = wp_cache_get_multiple( array_values( $cache_keys ), 'bp_moderation' );
		$missing = array();
		foreach ( $cache_keys as $item_id => $cache_key ) {
			if ( ! array_key_exists( $cache_key, $cached ) || false === $cached[ $cache_key ] ) {
				$missing[] = $item_id;
			}
		}

		if ( empty( $missing ) ) {
			return;
		}

		$bp           = buddypress();
		$item_ids_sql = implode( ',', array_map( 'intval', $missing ) );

		// The lowest ID per item, the row the per-item query reads first through the item index.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT item_id, MIN( id ) AS id FROM {$bp->moderation->table_name} WHERE item_type = %s AND ( hide_sitewide = 1 OR hide_parent = 1 ) AND item_id IN ({$item_ids_sql}) GROUP BY item_id", $item_type ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$found = array();
		foreach ( (array) $rows as $row ) {
			$found[ (int) $row->item_id ] = $row->id;
		}

		foreach ( $missing as $item_id ) {
			wp_cache_set( $cache_keys[ $item_id ], isset( $found[ $item_id ] ) ? $found[ $item_id ] : null, 'bp_moderation' );
		}
	}

	/**
	 * Function to check whether content is related to blocked member.
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @param int    $item_id   item id.
	 * @param string $item_type item type.
	 *
	 * @return bool
	 */
	public static function check_blocked_content( $item_id, $item_type ) {
		global $wpdb;
		$bp = buddypress();

		$hidden_users_ids = bp_moderation_get_hidden_user_ids();
		if ( ! empty( $hidden_users_ids ) ) {

			$blocked_content_sql = $wpdb->prepare( "SELECT s.id FROM {$bp->moderation->table_name} as s, {$bp->table_prefix}bp_suspend_details as sd WHERE s.id = sd.suspend_id AND s.item_id = %d AND s.item_type = %s and `user_id` IN (" . implode( ',', $hidden_users_ids ) . ') limit 1', (int) $item_id, $item_type );

			$cached = bp_core_get_incremented_cache( $blocked_content_sql, 'bp_moderation' );
			if ( false === $cached ) {
				$result = $wpdb->get_var( $blocked_content_sql );
				bp_core_set_incremented_cache( $blocked_content_sql, 'bp_moderation', $result );
			} else {
				$result = $cached;
			}

			return ! empty( $result );
		}

		return false;
	}

	/**
	 * Function to check whether content is added for moderation or not.
	 *
	 * @since BuddyBoss 1.8.1
	 *
	 * @param int    $item_id   Item id.
	 * @param string $item_type Item type.
	 * @param int    $user_id   User ID.
	 * @param bool   $force     Force cache.
	 *
	 * @return bool
	 */
	public static function check_blocked_user_content( $item_id, $item_type, $user_id, $force = false ) {
		global $wpdb;
		$bp        = buddypress();
		$cache_key = 'bb_check_blocked_user_content_' . $user_id . '_' . $item_type . '_' . $item_id;
		$result    = wp_cache_get( $cache_key, 'bp_moderation' );

		if ( false === $result || true === $force ) {
			$result = $wpdb->get_var( $wpdb->prepare( "SELECT s.id FROM {$bp->table_prefix}bp_suspend s INNER JOIN {$bp->table_prefix}bp_suspend_details sd ON ( s.id = sd.suspend_id AND s.item_id = %d AND s.item_type = %s  ) WHERE `user_id` = %d limit 1", (int) $item_id, $item_type, $user_id ) ); // phpcs:ignore
			wp_cache_set( $cache_key, $result, 'bp_moderation' );
		}

		return ! empty( $result );
	}

	/**
	 * Function to check whether content is hide as suspend user's content or not.
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @param int    $item_id   item id.
	 * @param string $item_type item type.
	 * @param bool   $force     bypass caching or not.
	 *
	 * @return bool
	 */
	public static function check_suspended_content( $item_id, $item_type, $force = false ) {
		global $wpdb;
		$bp        = buddypress();
		$cache_key = 'bb_check_suspended_content_' . $item_type . '_' . $item_id;
		$result    = wp_cache_get( $cache_key, 'bp_moderation' );

		if ( false === $result || true === $force ) {
			$result = $wpdb->get_var( $wpdb->prepare( "SELECT DISTINCT id FROM {$bp->moderation->table_name} WHERE item_id = %d AND item_type = %s AND user_suspended = 1", $item_id, $item_type ) ); // phpcs:ignore
			wp_cache_set( $cache_key, $result, 'bp_moderation' );
		}

		return ! empty( $result );
	}

	/**
	 * Check whether content is suspended, reading many items in one query per request.
	 *
	 * Same answer as check_suspended_content( $item_id, $item_type, true ): the state is read
	 * from the database and never from the persistent object cache, which can hold a stale
	 * value. The items in `$prime_ids` are read in the same query and kept for this request,
	 * so a template that checks every rendered item runs one query instead of one per item.
	 * Adding, removing or deleting a suspension clears what was read.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int    $item_id   Item ID.
	 * @param string $item_type Item type.
	 * @param int[]  $prime_ids Optional. Other items of the same type to read in the same query.
	 *
	 * @return bool
	 */
	public static function bb_check_suspended_content_in_request( $item_id, $item_type, $prime_ids = array() ) {
		global $wpdb;

		$item_id = (int) $item_id;
		if ( empty( $item_id ) || empty( $item_type ) ) {
			return false;
		}

		if ( ! isset( self::$bb_request_suspended_content[ $item_type ][ $item_id ] ) ) {
			$item_ids = array( $item_id );
			foreach ( wp_parse_id_list( $prime_ids ) as $prime_id ) {
				if ( ! empty( $prime_id ) && ! isset( self::$bb_request_suspended_content[ $item_type ][ $prime_id ] ) ) {
					$item_ids[] = $prime_id;
				}
			}
			$item_ids = array_unique( $item_ids );

			$bp           = buddypress();
			$item_ids_sql = implode( ',', array_map( 'intval', $item_ids ) );
			$suspended    = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT item_id FROM {$bp->moderation->table_name} WHERE item_type = %s AND user_suspended = 1 AND item_id IN ({$item_ids_sql})", $item_type ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$suspended    = array_flip( array_map( 'intval', (array) $suspended ) );

			foreach ( $item_ids as $id ) {
				self::$bb_request_suspended_content[ $item_type ][ $id ] = isset( $suspended[ $id ] );
			}
		}

		return self::$bb_request_suspended_content[ $item_type ][ $item_id ];
	}

	/**
	 * Whether the suspended state of an item was already read in this request.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int    $item_id   Item ID.
	 * @param string $item_type Item type.
	 *
	 * @return bool
	 */
	public static function bb_has_request_suspended_content( $item_id, $item_type ) {
		return isset( self::$bb_request_suspended_content[ $item_type ][ (int) $item_id ] );
	}

	/**
	 * Forget the suspended and reported states read in this request.
	 *
	 * It runs whenever a suspend record is added, changed or deleted.
	 *
	 * @since BuddyBoss 3.8.3
	 */
	public static function bb_reset_request_suspended_content() {
		self::$bb_request_suspended_content = array();

		if ( class_exists( 'BP_Moderation' ) && method_exists( 'BP_Moderation', 'bb_reset_reported_in_request' ) ) {
			BP_Moderation::bb_reset_reported_in_request();
		}

		if ( class_exists( 'BP_Activity_Activity' ) && method_exists( 'BP_Activity_Activity', 'bb_reset_viewer_children_counts' ) ) {
			BP_Activity_Activity::bb_reset_viewer_children_counts();
		}
	}

	/**
	 * Function to check whether user is suspend or not.
	 *
	 * @since BuddyBoss 1.5.6
	 *
	 * @param int|array $user_id user id.
	 *
	 * @return bool
	 */
	public static function check_user_suspend( $user_id ) {
		global $wpdb;
		$bp = buddypress();
		if ( ! is_array( $user_id ) ) {
			$user_id = array( $user_id );
		}

		$user_id = wp_parse_id_list( $user_id );
		if ( empty( $user_id ) ) {
			return false;
		}

		$cache_key = 'bb_check_user_suspend_user_' . BP_Suspend_Member::$type . '_' . md5( maybe_serialize( $user_id ) );
		$result    = wp_cache_get( $cache_key, 'bp_moderation' );

		if ( false === $result ) {
			$user_ids = sprintf( 'item_id IN(\'%s\')', implode( "','", $user_id ) );
			$result   = $wpdb->get_var( $wpdb->prepare( "SELECT DISTINCT id FROM {$bp->moderation->table_name} WHERE {$user_ids} AND item_type = %s AND user_suspended = 1", BP_Suspend_Member::$type ) ); // phpcs:ignore
			wp_cache_set( $cache_key, $result, 'bp_moderation' );
		}

		return ! empty( $result );
	}

	/**
	 * Delete Suspend user/content entry.
	 *
	 * @since BuddyBoss 1.5.6
	 * @since BuddyBoss [BBVERSION] Deletes the item's moderation cache keys after the delete.
	 *
	 * @param int    $item_id   item id.
	 * @param string $item_type item type.
	 */
	public static function delete_suspend( $item_id, $item_type ) {
		global $wpdb;
		$bp = buddypress();

		$table_name = "{$bp->table_prefix}bp_suspend";

		$recode = self::get_recode( $item_id, $item_type );

		if ( ! empty( $recode ) ) {

			self::remove_suspend_details(
				array(
					'suspend_id' => $recode->id,
				)
			);

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			$wpdb->delete(
				$table_name,
				array(
					'item_id'   => $item_id,
					'item_type' => $item_type,
				)
			);

			self::bb_reset_request_suspended_content();

			if ( function_exists( 'bb_moderation_clear_item_cache' ) ) {
				bb_moderation_clear_item_cache( $item_type, $item_id, array(), $recode->id );
			}

			/**
			 * Hook to fire after the suspend record delete.
			 *
			 * @since BuddyBoss 1.5.6
			 *
			 * @param object $recode Suspended record object.
			 */
			do_action( 'suspend_after_delete', $recode );
		}
	}

	/**
	 * Return list of the DB columns.
	 *
	 * @since BuddyBoss 2.7.30
	 *
	 * @return string[]
	 */
	protected static function db_columns() {
		return array(
			'item_id',
			'item_type',
			'hide_sitewide',
			'hide_parent',
			'user_suspended',
			'reported',
			'blog_id',
			'user_report',
			'last_updated',
		);
	}

	/**
	 * Fetch suspend ID by item ID and item type.
	 *
	 * @since BuddyBoss 2.7.30
	 *
	 * @param int    $item_id   item id.
	 * @param string $item_type item type.
	 *
	 * @return string|null
	 */
	public static function get_suspend_id( $item_id, $item_type ) {
		global $wpdb;
		$bp = buddypress();

		return $wpdb->get_var( $wpdb->prepare( "SELECT DISTINCT id FROM {$bp->moderation->table_name} WHERE item_id = %d AND item_type = %s", $item_id, $item_type ) );
	}
}
