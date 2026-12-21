<?php
/**
 * Presence class.
 *
 * @package BuddyBoss\Core
 * @since BuddyBoss 2.3.1
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'BB_Presence' ) ) {

	/**
	 * BuddyBoss Presence object.
	 *
	 * @since BuddyBoss 2.3.1
	 */
	class BB_Presence {


		/**
		 * The single instance of the class.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @var self
		 */
		private static $instance = null;

		/**
		 * This will use for global $wpdb.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @var object
		 */
		public static $wpdb;

		/**
		 * This will use for last activity cache time.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @var int
		 */
		public static $cache_time;

		/**
		 * Activity table name to store last activity.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @var string
		 */
		public static $table_name;

		/**
		 * Whether the current request is an app "View As" (switched user) session.
		 *
		 * Set by bb_jwt_auth_support() when the access token carries an active switch.
		 * The presence endpoints run under SHORTINIT or with all plugins disabled, so
		 * the app plugin cannot hook bb_pre_update_user_last_activity there. This flag
		 * lets those paths make the same decision on their own.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var bool
		 */
		public static $is_switched_user = false;

		/**
		 * Whether the admin turned the online status off everywhere it can be configured.
		 *
		 * Worked out once per request by bb_is_online_status_hidden(). Null until then.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var bool|null
		 */
		private static $online_status_hidden = null;

		/**
		 * ID of the blog that holds the BuddyBoss settings, for the early presence endpoints.
		 *
		 * Worked out once per request by bb_get_root_blog_id(). Null until then.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var int|null
		 */
		private static $root_blog_id = null;

		/**
		 * Users found to have no last activity row during one presence lookup.
		 *
		 * Set by bb_start_presence_lookup() and cleared by bb_end_presence_lookup(), so a
		 * presence poll asks the database about a member without a row only once. Null
		 * outside a presence lookup.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var array|null
		 */
		private static $users_without_last_activity = null;

		/**
		 * Term taxonomy IDs of the profile types hidden from the members directory.
		 *
		 * Worked out once per request by bb_get_hidden_member_type_ids(). Null until then.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var int[]|null
		 */
		private static $hidden_member_type_ids = null;

		/**
		 * Whether a member has a profile type hidden from the members directory, by member ID.
		 *
		 * Filled by bb_get_hidden_member_type_user_ids() for the members it was asked about, so a
		 * member is looked up once per request.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var bool[]
		 */
		private static $hidden_member_type_users = array();

		/**
		 * Whether the early presence endpoint should leave the request to the full REST API.
		 *
		 * Set by bb_get_presence_user_id() when an app token is valid except for its issuer,
		 * which the app builds from `home_url` after normal plugins load. Only honoured while
		 * the request has not loaded pluggable.php (see $auth_dependencies_loaded).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var bool
		 */
		private $defer_to_rest_api = false;

		/**
		 * ID of the member who owns the app access token of this request.
		 *
		 * Set by bb_jwt_auth_support() once the token is verified, also when the request is
		 * answered as another member through app View As. 0 when there is no verified token.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var int
		 */
		private $app_token_owner_id = 0;

		/**
		 * Whether this request loaded pluggable.php and the cookie constants for the cookie check.
		 *
		 * A request that did must be answered on the early route: continuing it would let normal
		 * plugins load after the core pluggable functions are defined, so an unguarded pluggable
		 * function in a plugin would fatal and a guarded override would be skipped.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @var bool
		 */
		private $auth_dependencies_loaded = false;

		/**
		 * Download plugin text which appears on admin side.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @var string
		 */
		public static $download_plugin_text;

		/**
		 * Get the instance of this class.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @return Controller|BB_Presence|null
		 */
		public static function instance() {

			if ( null === self::$instance ) {
				$class_name     = __CLASS__;
				self::$instance = new $class_name();
			}

			return self::$instance;
		}

		/**
		 * Constructor method.
		 *
		 * @since BuddyBoss 2.3.1
		 */
		public function __construct() {
			global $wpdb;

			self::$wpdb       = $wpdb;
			self::$cache_time = (int) apply_filters( 'bb_presence_last_activity_cache_time', 300 );
			self::$table_name = $wpdb->base_prefix . 'bp_activity';
		}

		/**
		 * Function will update the user's last activity time in cache and DB.
		 *
		 * @param int    $user_id The ID of the user.
		 * @param string $time Time into the mysql format.
		 *
		 * @since BuddyBoss 2.3.1
		 * @since BuddyBoss [BBVERSION] Does nothing for a user that does not exist or is marked spam or deleted.
		 */
		public static function bb_update_last_activity( $user_id, $time = '' ) {
			if ( ! function_exists( 'get_user_by' ) ) {
				// Require files used for cookie-based user authentication.
				require_once ABSPATH . WPINC . '/pluggable.php';
			}

			// Never show a missing, spam or deleted account as active.
			if ( ! self::bb_is_active_user( $user_id ) ) {
				return;
			}

			// Fall back on current time.
			if ( empty( $time ) ) {
				$time = current_time( 'mysql', true );
			}

			$activity      = self::bb_get_users_last_activity( array( $user_id ) );
			$last_activity = isset( $activity[ $user_id ]['date_recorded'] ) ? strtotime( $activity[ $user_id ]['date_recorded'] ) : time();
			$cache         = wp_cache_get( $user_id, 'bp_last_activity' );

			$check_time = ! empty( $cache['db_recorded'] ) ? strtotime( $cache['db_recorded'] ) : $last_activity;

			if (
				false !== $cache &&
				! empty( $cache['cache_status'] ) &&
				time() - $check_time < self::$cache_time
			) {
				// Update the cache directly.
				$activity[ $user_id ]['date_recorded'] = $time;
				$activity[ $user_id ]['cache_status']  = true;
				wp_cache_set( $user_id, $activity[ $user_id ], 'bp_last_activity' );

				return;
			}

			// Update last activity in user meta also.
			// Put the warnings back only where they were hooked: the presence endpoints run before
			// Platform loads, and hooking a missing function there fatals the next user meta read.
			$has_update_warning = remove_filter( 'update_user_metadata', '_bp_update_user_meta_last_activity_warning', 10 );
			$has_get_warning    = remove_filter( 'get_user_metadata', '_bp_get_user_meta_last_activity_warning', 10 );
			update_user_meta( $user_id, 'last_activity', $time );
			if ( $has_update_warning ) {
				add_filter( 'update_user_metadata', '_bp_update_user_meta_last_activity_warning', 10, 4 );
			}
			if ( $has_get_warning ) {
				add_filter( 'get_user_metadata', '_bp_get_user_meta_last_activity_warning', 10, 4 );
			}

			if ( ! empty( $activity[ $user_id ]['activity_id'] ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				self::$wpdb->update(
					self::$table_name,
					array( 'date_recorded' => $time ),
					array( 'id' => $activity[ $user_id ]['activity_id'] ),
					array( '%s' ),
					array( '%d' )
				);

				// Add new date to existing activity entry for caching.
				$activity[ $user_id ]['date_recorded'] = $time;
				$activity[ $user_id ]['db_recorded']   = $time;
				$activity[ $user_id ]['cache_status']  = true;

			} else {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
				self::$wpdb->insert(
					self::$table_name,
					// Data.
					array(
						'user_id'       => $user_id,
						'component'     => 'members',
						'type'          => 'last_activity',
						'action'        => '',
						'content'       => '',
						'primary_link'  => '',
						'item_id'       => 0,
						'date_recorded' => $time,
					),
					// Data sanitization format.
					array(
						'%d',
						'%s',
						'%s',
						'%s',
						'%s',
						'%s',
						'%d',
						'%s',
					)
				);

				// Set up activity array for caching.
				// View the foreach loop in the get_last_activity() method for format.
				$activity             = array();
				$activity[ $user_id ] = array(
					'user_id'       => $user_id,
					'date_recorded' => $time,
					'db_recorded'   => $time,
					'cache_status'  => true,
					'activity_id'   => self::$wpdb->insert_id,
				);
			}

			// Set cache.
			wp_cache_set( $user_id, $activity[ $user_id ], 'bp_last_activity' );

			if ( is_array( self::$users_without_last_activity ) ) {
				unset( self::$users_without_last_activity[ (int) $user_id ] );
			}
		}

		/**
		 * Whether a user exists and is not marked as spam or deleted.
		 *
		 * Same rule as bp_is_user_inactive(), which is not loaded on the presence endpoints.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int $user_id User ID.
		 *
		 * @return bool
		 */
		public static function bb_is_active_user( $user_id ) {
			$user_id = (int) $user_id;
			if ( $user_id < 1 ) {
				return false;
			}

			// The cached users row only: no meta or capabilities are loaded for this check.
			$user = WP_User::get_data_by( 'id', $user_id );

			return self::bb_is_active_user_row( $user );
		}

		/**
		 * Whether a users table row belongs to an account that is not spam or deleted.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param object|false $user Row from the users table, or false when there is none.
		 *
		 * @return bool
		 */
		private static function bb_is_active_user_row( $user ) {
			if ( empty( $user ) || ! is_object( $user ) ) {
				return false;
			}

			// 1 = spam and 2 = deleted on a single site; multisite uses its own columns.
			if (
				in_array( (int) $user->user_status, array( 1, 2 ), true ) ||
				( is_multisite() && ( ! empty( $user->spam ) || ! empty( $user->deleted ) ) )
			) {
				return false;
			}

			return true;
		}

		/**
		 * Maximum number of members one presence request returns.
		 *
		 * The early presence endpoints answer before normal plugins and the theme load, so a
		 * `bb_presence_max_user_ids` filter added there would not run. They use the value
		 * bb_refresh_early_presence_settings() kept from a request with every plugin loaded, which
		 * already includes the filter, and fall back on the filter when nothing was kept yet.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int
		 */
		public static function bb_get_presence_max_user_ids() {
			if ( ! did_action( 'plugins_loaded' ) ) {
				$kept = self::bb_get_kept_presence_max_user_ids();
				if ( $kept ) {
					return $kept;
				}
			}

			/**
			 * Filters the maximum number of members one presence request returns.
			 *
			 * Extra IDs are dropped, not rejected: the members directory and the app send every
			 * member shown on the page, and an error would stop all presence dots from updating.
			 * The early presence endpoints see the value with this filter applied once it was kept
			 * by bb_refresh_early_presence_settings(), which runs on WP-Cron.
			 *
			 * @since BuddyBoss [BBVERSION]
			 *
			 * @param int $max Maximum number of member IDs. Default 100.
			 */
			return max( 1, (int) apply_filters( 'bb_presence_max_user_ids', 100 ) );
		}

		/**
		 * Maximum number of members kept for the early presence endpoints.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int The kept value, or 0 when none was kept yet.
		 */
		private static function bb_get_kept_presence_max_user_ids() {
			return max( 0, (int) get_option( 'bb_presence_max_user_ids_mu', 0 ) );
		}

		/**
		 * Number of members the browser may send in one presence poll.
		 *
		 * Never more than the early presence endpoints answer, so each batch the browser sends is
		 * answered in full and the batches rotate over every member on the page. The early
		 * endpoints answer the default 100 until a value was kept for them.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int
		 */
		public static function bb_get_presence_batch_size() {
			$kept = self::bb_get_kept_presence_max_user_ids();

			return min( self::bb_get_presence_max_user_ids(), $kept ? $kept : 100 );
		}

		/**
		 * Clean the member IDs of a presence request and keep the first ones up to the limit.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param array|string $user_ids Member IDs, as an array or a comma separated list.
		 *
		 * @return int[]
		 */
		public static function bb_prepare_presence_user_ids( $user_ids ) {
			if ( ! is_array( $user_ids ) && ! is_scalar( $user_ids ) ) {
				return array();
			}

			$max_user_ids = self::bb_get_presence_max_user_ids();
			$user_ids     = array_values( array_filter( wp_parse_id_list( self::bb_cap_presence_user_ids( $user_ids, $max_user_ids ) ) ) );

			return array_slice( $user_ids, 0, $max_user_ids );
		}

		/**
		 * Drop the items of a presence request past the ones that can be answered.
		 *
		 * Reads the list only until it holds `$max` different member IDs and returns the items up
		 * to there, so a request with a very long list costs no more than one with `$max` members.
		 * The items are returned unchanged: wp_parse_id_list() and the `ids` validation then see
		 * exactly the items whose members are answered, so the answer is the same as for the whole
		 * list. An invalid item after them is no longer reported, because it is not answered.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param array|string $user_ids Member IDs, as an array or a list separated by commas or spaces.
		 * @param int          $max      Number of different member IDs to keep.
		 *
		 * @return mixed The kept items as an array, or `$user_ids` unchanged when it is neither an
		 *               array nor a string, or already short enough.
		 */
		public static function bb_cap_presence_user_ids( $user_ids, $max ) {
			$max = max( 1, (int) $max );

			if ( is_array( $user_ids ) && count( $user_ids ) <= $max ) {
				return $user_ids;
			}

			if ( ! is_array( $user_ids ) && ! is_string( $user_ids ) ) {
				return $user_ids;
			}

			// Same separators as wp_parse_list(); a string is read one item at a time.
			$separators = " ,\t\n\r\f\v";
			$is_string  = is_string( $user_ids );
			$item       = $is_string ? strtok( $user_ids, $separators ) : reset( $user_ids );
			$key        = $is_string ? 0 : key( $user_ids );
			$items      = array();
			$seen       = array();

			while ( $is_string ? false !== $item : null !== $key ) {
				$items[ $key ] = $item;

				// Counted the way wp_parse_id_list() reads the list: scalar items only.
				if ( is_scalar( $item ) && absint( $item ) ) {
					$seen[ absint( $item ) ] = true;
					if ( count( $seen ) >= $max ) {
						break;
					}
				}

				if ( $is_string ) {
					$item = strtok( $separators );
					++$key;
				} else {
					$item = next( $user_ids );
					$key  = key( $user_ids );
				}
			}

			return $items;
		}

		/**
		 * Members whose presence must show as offline to the viewer.
		 *
		 * A member is shown offline, rather than left out, so the response keeps one entry per
		 * requested ID and does not reveal why. Hidden are: missing, spam and deleted accounts,
		 * suspended members, and members blocked by the viewer or who blocked the viewer.
		 * Written in SQL because the presence endpoints answer before the moderation
		 * functions load.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int[] $user_ids  Member IDs.
		 * @param int   $viewer_id ID of the member asking. 0 for a guest.
		 *
		 * @return int[] IDs from $user_ids to report as offline.
		 */
		public static function bb_get_presence_hidden_user_ids( $user_ids, $viewer_id = 0 ) {
			global $wpdb;

			$user_ids  = wp_parse_id_list( $user_ids );
			$viewer_id = (int) $viewer_id;
			if ( empty( $user_ids ) ) {
				return array();
			}

			// One query for the accounts that are not in the object cache yet; no user meta is loaded.
			$uncached = _get_non_cached_ids( $user_ids, 'users' );
			if ( ! empty( $uncached ) ) {
				// IDs are integers from wp_parse_id_list(), as in core's cache_users().
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$rows = $wpdb->get_results( "SELECT * FROM {$wpdb->users} WHERE ID IN (" . implode( ',', array_map( 'intval', $uncached ) ) . ')' );
				foreach ( (array) $rows as $row ) {
					update_user_caches( $row );
				}
			}

			$hidden = array();
			$rows   = wp_cache_get_multiple( $user_ids, 'users' );
			foreach ( $user_ids as $user_id ) {
				if ( ! self::bb_is_active_user_row( isset( $rows[ $user_id ] ) ? $rows[ $user_id ] : false ) ) {
					$hidden[] = $user_id;
				}
			}

			if ( self::bb_is_moderation_active() ) {
				$prefix       = function_exists( 'bp_core_get_table_prefix' ) ? bp_core_get_table_prefix() : $wpdb->base_prefix;
				$suspend      = $prefix . 'bp_suspend';
				$moderation   = $prefix . 'bp_moderation';
				$user_ids_sql = implode( ',', $user_ids );

				// Suspended members.
				$sql = $wpdb->prepare(
					"SELECT s.item_id FROM {$suspend} s WHERE s.item_type = %s AND s.user_suspended = 1 AND s.item_id IN ({$user_ids_sql})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					'user'
				);

				/** This filter is documented in bp-moderation/bp-moderation-functions.php */
				if ( $viewer_id && apply_filters( 'bp_is_moderation_member_blocking_enable', (bool) get_option( 'bpm_blocking_member_blocking', 0 ) ) ) {
					// Members the viewer blocked, and members who blocked the viewer.
					$sql .= $wpdb->prepare(
						" UNION SELECT s.item_id FROM {$suspend} s INNER JOIN {$moderation} m ON m.moderation_id = s.id WHERE s.item_type = %s AND s.reported != 0 AND m.user_report != 1 AND m.user_id = %d AND s.item_id IN ({$user_ids_sql})" . // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						" UNION SELECT m.user_id FROM {$suspend} s INNER JOIN {$moderation} m ON m.moderation_id = s.id WHERE s.item_type = %s AND s.reported != 0 AND m.user_report != 1 AND s.item_id = %d AND m.user_id IN ({$user_ids_sql})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
						'user',
						$viewer_id,
						'user',
						$viewer_id
					);
				}

				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$moderated = $wpdb->get_col( $sql );
				if ( ! empty( $moderated ) ) {
					$hidden = array_merge( $hidden, array_map( 'intval', $moderated ) );
				}
			}

			return array_values( array_intersect( $user_ids, array_unique( $hidden ) ) );
		}

		/**
		 * Members whose profile type is hidden from the members directory.
		 *
		 * The members directory and the member widgets leave out members of a profile type with
		 * "Hide from Members Directory" turned on (`_bp_member_type_enable_remove`, see
		 * bp_get_removed_member_types() and bp_has_members()), for every viewer, admins included.
		 * Presence follows the same rule, so it does not tell who is online among members the
		 * directory hides. The viewer is never left out: a member always sees their own status.
		 *
		 * One query for the members not looked up yet in this request, and none when no profile
		 * type is hidden. Works on the early presence endpoints too (see
		 * bb_get_hidden_member_type_ids()).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int[] $user_ids  Member IDs.
		 * @param int   $viewer_id ID of the member asking. 0 for a guest.
		 *
		 * @return int[] IDs from $user_ids to report as offline.
		 */
		public static function bb_get_hidden_member_type_user_ids( $user_ids, $viewer_id = 0 ) {
			global $wpdb;

			$viewer_id = (int) $viewer_id;
			$user_ids  = array_values( array_diff( wp_parse_id_list( $user_ids ), array( $viewer_id ) ) );
			if ( empty( $user_ids ) ) {
				return array();
			}

			$type_ids = self::bb_get_hidden_member_type_ids();
			if ( empty( $type_ids ) ) {
				return array();
			}

			$lookup = array_values( array_diff( $user_ids, array_keys( self::$hidden_member_type_users ) ) );
			if ( ! empty( $lookup ) ) {
				// Profile types are terms of the blog that holds the BuddyBoss settings, as bp_set_member_type() saves them.
				$table = $wpdb->get_blog_prefix( self::bb_get_settings_blog_id() ) . 'term_relationships';

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- Cached per request below; placeholders are built for each ID.
				$found = $wpdb->get_col(
					$wpdb->prepare(
						"SELECT DISTINCT object_id FROM {$table} WHERE term_taxonomy_id IN (" . implode( ',', array_fill( 0, count( $type_ids ), '%d' ) ) . ') AND object_id IN (' . implode( ',', array_fill( 0, count( $lookup ), '%d' ) ) . ')', // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
						array_merge( $type_ids, $lookup )
					)
				);
				$found = array_flip( array_map( 'intval', (array) $found ) );

				foreach ( $lookup as $user_id ) {
					self::$hidden_member_type_users[ $user_id ] = isset( $found[ $user_id ] );
				}
			}

			$hidden = array();
			foreach ( $user_ids as $user_id ) {
				if ( ! empty( self::$hidden_member_type_users[ $user_id ] ) ) {
					$hidden[] = $user_id;
				}
			}

			return $hidden;
		}

		/**
		 * Whether presence must show a member as offline because their profile type is hidden
		 * from the members directory.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int $user_id   Member ID.
		 * @param int $viewer_id ID of the member asking. 0 for a guest.
		 *
		 * @return bool
		 */
		public static function bb_is_hidden_member_type_user( $user_id, $viewer_id = 0 ) {
			return ! empty( self::bb_get_hidden_member_type_user_ids( array( $user_id ), $viewer_id ) );
		}

		/**
		 * Term taxonomy IDs of the profile types hidden from the members directory.
		 *
		 * On a full request they come from bp_get_removed_member_types(), the list the members
		 * directory uses, with its filters. The early presence endpoints run before Platform
		 * loads and read the list bb_refresh_early_presence_settings() kept for them
		 * (`bb_presence_hidden_member_types_mu`). Until a list is kept, after a profile type
		 * changed for example, they read the saved profile types with one query instead, so a
		 * hidden profile type is never answered as visible.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int[]
		 */
		public static function bb_get_hidden_member_type_ids() {
			if ( null !== self::$hidden_member_type_ids ) {
				return self::$hidden_member_type_ids;
			}

			if ( function_exists( 'bp_get_removed_member_types' ) && did_action( 'bp_init' ) ) {
				self::$hidden_member_type_ids = self::bb_get_cached_hidden_member_type_ids();
			} else {
				self::bb_load_early_hidden_member_type_ids();
			}

			return self::$hidden_member_type_ids;
		}

		/**
		 * Work out the hidden profile types on the early presence endpoints.
		 *
		 * Reads the list WP-Cron kept (`bb_presence_hidden_member_types_mu`), or the saved profile
		 * types with one query when none is kept. Does nothing when the list was already worked out
		 * in this request.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		public static function bb_load_early_hidden_member_type_ids() {
			if ( null !== self::$hidden_member_type_ids ) {
				return;
			}

			$kept     = self::bb_get_root_blog_option( 'bb_presence_hidden_member_types_mu', false );
			$type_ids = is_array( $kept ) ? $kept : self::bb_read_hidden_member_type_ids();

			self::$hidden_member_type_ids = array_values( array_filter( wp_parse_id_list( $type_ids ) ) );
		}

		/**
		 * Forget the hidden profile types and the members looked up for them in this request.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		public static function bb_reset_hidden_member_types() {
			self::$hidden_member_type_ids   = null;
			self::$hidden_member_type_users = array();
		}

		/**
		 * Term taxonomy IDs of the hidden profile types on a full request, from the object cache.
		 *
		 * Building the list (bb_build_hidden_member_type_ids()) reads a profile type query and
		 * each type's key and term. Its result, a short list of IDs, is kept in the object cache
		 * (`bb_presence_hidden_member_type_ids` in `bp_member_member_type`), so with a persistent
		 * object cache the next requests read it without a query. "No hidden type" is kept as
		 * well, as an empty list. bb_reset_presence_hidden_member_types() deletes the entry
		 * whenever a profile type's hide setting, key, status or term changes.
		 *
		 * The list is only kept on the blog that holds the BuddyBoss settings: the group is
		 * shared by the network, and the profile type query reads the current blog.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int[]
		 */
		private static function bb_get_cached_hidden_member_type_ids() {
			$use_cache = self::bb_is_settings_blog();

			if ( $use_cache ) {
				$cached = wp_cache_get( 'bb_presence_hidden_member_type_ids', 'bp_member_member_type' );
				if ( is_array( $cached ) ) {
					return array_values( array_filter( wp_parse_id_list( $cached ) ) );
				}
			}

			$type_ids = array_values( array_filter( wp_parse_id_list( self::bb_build_hidden_member_type_ids() ) ) );

			if ( $use_cache ) {
				wp_cache_set( 'bb_presence_hidden_member_type_ids', $type_ids, 'bp_member_member_type' );
			}

			return $type_ids;
		}

		/**
		 * Term taxonomy IDs of the hidden profile types, from the list the members directory uses.
		 *
		 * Needs Platform loaded. Reads the same profile type query as bp_get_removed_member_types(),
		 * from the same cache entry, and each type's key with bp_get_member_type_key(), then finds
		 * each type's term with bp_member_type_term_taxonomy_id() on the blog that holds the
		 * BuddyBoss settings. bp_get_removed_member_types() itself is not called: it walks its
		 * results with the_post() and wp_reset_query(), which would reset the global post of a
		 * loop that renders a presence dot.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int[]
		 */
		private static function bb_build_hidden_member_type_ids() {
			$query = wp_cache_get( 'bp_get_removed_member_types', 'bp_member_member_type' );

			if ( ! $query instanceof WP_Query ) {
				// The arguments of bp_get_removed_member_types(), which caches the query under the same key.
				$query = new WP_Query(
					array(
						'post_type'  => bp_get_member_type_post_type(),
						'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
							array(
								'key'     => '_bp_member_type_enable_remove',
								'value'   => 1,
								'compare' => '=',
							),
						),
						'nopaging'   => true,
					)
				);
				wp_cache_set( 'bp_get_removed_member_types', $query, 'bp_member_member_type' );
			}

			if ( empty( $query->posts ) ) {
				return array();
			}

			$names = array();
			foreach ( $query->posts as $post ) {
				$post_id = is_object( $post ) ? (int) $post->ID : (int) $post;
				$names[] = bp_get_member_type_key( $post_id );
			}

			$switched = is_multisite() && get_current_blog_id() !== self::bb_get_settings_blog_id();
			if ( $switched ) {
				switch_to_blog( self::bb_get_settings_blog_id() );
			}

			$type_ids = array();
			foreach ( array_filter( $names ) as $name ) {
				$type_ids[] = (int) bp_member_type_term_taxonomy_id( $name );
			}

			if ( $switched ) {
				restore_current_blog();
			}

			sort( $type_ids );

			return array_values( array_unique( array_filter( $type_ids ) ) );
		}

		/**
		 * Term taxonomy IDs of the hidden profile types, read from the database with one query.
		 *
		 * Used by the early presence endpoints until bb_refresh_early_presence_settings() kept the
		 * list for them. Reads the saved profile types as bp_get_removed_member_types() does,
		 * without its filters: published `bp-member-type` posts with "Hide from Members
		 * Directory" on, and the `bp_member_type` term of each type's key (or post slug).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int[]
		 */
		private static function bb_read_hidden_member_type_ids() {
			global $wpdb;

			$prefix = $wpdb->get_blog_prefix( self::bb_get_settings_blog_id() );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Read once per request, only until WP-Cron keeps the list.
			$type_ids = $wpdb->get_col(
				$wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table names from the blog prefix.
					"SELECT DISTINCT tt.term_taxonomy_id FROM {$prefix}posts p INNER JOIN {$prefix}postmeta r ON r.post_id = p.ID AND r.meta_key = %s AND r.meta_value = %s LEFT JOIN {$prefix}postmeta k ON k.post_id = p.ID AND k.meta_key = %s INNER JOIN {$prefix}terms t ON t.slug = COALESCE( NULLIF( k.meta_value, '' ), p.post_name ) INNER JOIN {$prefix}term_taxonomy tt ON tt.term_id = t.term_id AND tt.taxonomy = %s WHERE p.post_type = %s AND p.post_status = %s",
					'_bp_member_type_enable_remove',
					'1',
					'_bp_member_type_key',
					'bp_member_type',
					'bp-member-type',
					'publish'
				)
			);

			return array_map( 'intval', (array) $type_ids );
		}

		/**
		 * ID of the blog that holds the BuddyBoss settings, on any request.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int
		 */
		private static function bb_get_settings_blog_id() {
			return function_exists( 'bp_get_root_blog_id' ) ? (int) bp_get_root_blog_id() : self::bb_get_root_blog_id();
		}

		/**
		 * Whether the Moderation component is active.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool
		 */
		private static function bb_is_moderation_active() {
			if ( function_exists( 'bp_is_active' ) ) {
				return bp_is_active( 'moderation' );
			}

			$components = self::bb_get_root_blog_option( 'bp-active-components', array() );

			return is_array( $components ) && ! empty( $components['moderation'] );
		}

		/**
		 * ID of the blog that holds the BuddyBoss settings, worked out before Platform loads.
		 *
		 * Same rule as BuddyPress::setup_globals(): on a multisite network where Platform is
		 * network activated (and BP_ENABLE_MULTIBLOG is off) the settings live on the main site,
		 * otherwise on the current blog. The early presence endpoints call this before they turn
		 * the plugins off for the request, because that also hides the network active plugins.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int
		 */
		private static function bb_get_root_blog_id() {
			if ( defined( 'BP_ROOT_BLOG' ) ) {
				return (int) BP_ROOT_BLOG;
			}

			if ( null === self::$root_blog_id ) {
				self::$root_blog_id = (int) get_current_blog_id();

				if ( is_multisite() && ( ! defined( 'BP_ENABLE_MULTIBLOG' ) || ! constant( 'BP_ENABLE_MULTIBLOG' ) ) ) {
					$network_plugins = get_site_option( 'active_sitewide_plugins', array() );
					if ( is_array( $network_plugins ) && self::bb_has_plugin_basename( array_keys( $network_plugins ), '/bp-loader.php' ) ) {
						self::$root_blog_id = (int) get_main_site_id();
					}
				}
			}

			return self::$root_blog_id;
		}

		/**
		 * Read a BuddyBoss setting as bp_get_option() does: from the blog that holds the settings.
		 *
		 * The early presence endpoints run before bp_get_option() is loaded, and a presence request
		 * can reach any blog of a network.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param string $option        Option name.
		 * @param mixed  $default_value Value when the option was never saved.
		 *
		 * @return mixed
		 */
		private static function bb_get_root_blog_option( $option, $default_value ) {
			if ( function_exists( 'bp_get_option' ) ) {
				return bp_get_option( $option, $default_value );
			}

			$root_blog_id = self::bb_get_root_blog_id();
			if ( is_multisite() && function_exists( 'get_blog_option' ) && $root_blog_id && get_current_blog_id() !== $root_blog_id ) {
				return get_blog_option( $root_blog_id, $option, $default_value );
			}

			return get_option( $option, $default_value );
		}

		/**
		 * Whether presence must show every member as offline because the admin turned the
		 * online status off.
		 *
		 * The online status dot can be turned on or off in BuddyBoss Platform Pro, once for the
		 * member directory (`bb-pro-member-directory-elements`) and once for the profile header
		 * (`bb-pro-profile-headers-layout-elements`). Each option holds the list of enabled
		 * elements; `online-status` is the dot. When Pro is active and the dot is off in both
		 * places, no screen is meant to show who is online, so every presence answer and every
		 * dot rendered by the server reports `offline`, the viewer's own included. When the dot
		 * is on in either place, or the option was never saved (Pro's default list includes it),
		 * or Pro is not active, presence works as before.
		 *
		 * When Pro is loaded (the full REST API, Heartbeat, pages), each place is asked through
		 * Pro's own helpers, so Pro's filters `bb_pro_member_directory_element_online-status_enable`
		 * and `bb_pro_profile_headers_element_online-status_enable` apply. The early presence
		 * endpoints run before Pro loads and use bb_load_early_online_status_hidden() instead,
		 * which reads the answer bb_refresh_early_presence_settings() kept for them. That answer
		 * is worked out without a signed-in member, so it is the same for the whole site; a Pro
		 * filter that answers differently per viewer is followed only on full requests.
		 *
		 * This method never writes to the database, so a page load does not either.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool True when every member must be shown offline.
		 */
		public static function bb_is_online_status_hidden() {
			if ( null === self::$online_status_hidden ) {
				$hidden = false;

				if ( self::bb_is_platform_pro_active() ) {
					$hidden = self::bb_is_online_status_off_in_pro();
				}

				self::$online_status_hidden = self::bb_filter_online_status_hidden( $hidden );
			}

			return self::$online_status_hidden;
		}

		/**
		 * Work out the online status rule on the early presence endpoints.
		 *
		 * Pro and its element filters are not loaded there, so the answer kept by WP-Cron is used;
		 * it already includes Pro's filters. The saved element lists are read only when no answer
		 * was kept yet. Both are read from the blog that holds the BuddyBoss settings, so every
		 * site of a network sees the same answer as soon as the settings change. Called before the
		 * endpoint turns the plugins off for the request, because Pro is found through the active
		 * plugins. Does nothing when the rule was already worked out in this request.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		public static function bb_load_early_online_status_hidden() {
			if ( null !== self::$online_status_hidden ) {
				return;
			}

			$hidden = false;

			if ( self::bb_is_platform_pro_active() ) {
				$saved  = self::bb_get_root_blog_option( 'bb_presence_online_status_hidden_mu', false );
				$hidden = false !== $saved ? (bool) (int) $saved : self::bb_is_online_status_off_in_pro();
			}

			self::$online_status_hidden = self::bb_filter_online_status_hidden( $hidden );
		}

		/**
		 * Whether the online status is off in both Pro settings, without the final filter.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool
		 */
		private static function bb_is_online_status_off_in_pro() {
			return ! self::bb_is_online_status_element_enabled( 'bb-pro-member-directory-elements', array( 'online-status', 'profile-type', 'followers', 'last-active', 'joined-date' ), 'bb_platform_pro_enable_member_directory_element' ) &&
				! self::bb_is_online_status_element_enabled( 'bb-pro-profile-headers-layout-elements', array( 'online-status', 'profile-type', 'member-handle', 'joined-date', 'last-active', 'followers', 'following', 'social-networks' ), 'bb_platform_pro_profile_header_element_enable' );
		}

		/**
		 * Keep Pro's answer for the early presence endpoints when it changed.
		 *
		 * Stored in `bb_presence_online_status_hidden_mu` of the blog that holds the BuddyBoss
		 * settings (bp_update_option()), next to the two Pro settings it mirrors. On a network
		 * where Platform is network activated, every site therefore reads one copy, which
		 * bb_reset_presence_online_status_hidden() removes when the Pro settings or the active
		 * plugins change. Written only by bb_refresh_early_presence_settings() and only when the
		 * answer changes. The other kept values depend on each site's theme and plugins and stay
		 * on the current blog.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param bool $hidden Pro's answer.
		 */
		private static function bb_save_online_status_hidden( $hidden ) {
			$option = 'bb_presence_online_status_hidden_mu';
			$value  = $hidden ? '1' : '0';

			if ( self::bb_get_root_blog_option( $option, null ) === $value ) {
				return;
			}

			if ( function_exists( 'bp_update_option' ) ) {
				bp_update_option( $option, $value );
			} else {
				update_option( $option, $value );
			}
		}

		/**
		 * Keep the hidden profile types for the early presence endpoints when they changed.
		 *
		 * Stored in `bb_presence_hidden_member_types_mu` of the blog that holds the BuddyBoss
		 * settings (bp_update_option()), where the profile types live. An empty list is kept too,
		 * so the early endpoints know that no profile type is hidden and skip the lookup.
		 * bb_reset_presence_hidden_member_types() removes it when a profile type changes.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int[] $type_ids Term taxonomy IDs of the hidden profile types.
		 */
		private static function bb_save_hidden_member_types( $type_ids ) {
			$option   = 'bb_presence_hidden_member_types_mu';
			$type_ids = array_map( 'intval', (array) $type_ids );

			if ( self::bb_get_root_blog_option( $option, null ) === $type_ids ) {
				return;
			}

			if ( function_exists( 'bp_update_option' ) ) {
				bp_update_option( $option, $type_ids );
			} else {
				update_option( $option, $type_ids );
			}
		}

		/**
		 * Save a value kept for the early presence endpoints, only when it changed.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param string       $option Option name.
		 * @param string|array $value  Value: a string, or a list of strings.
		 */
		private static function bb_update_kept_option( $option, $value ) {
			if ( get_option( $option, null ) !== $value ) {
				update_option( $option, $value );
			}
		}

		/**
		 * Work out and keep what the early presence endpoints cannot work out themselves.
		 *
		 * The presence API mu-plugin route and the native presence file answer before normal
		 * plugins and the theme load, so they cannot run those plugins' filters. This keeps, from
		 * a request with every plugin loaded, each value that depends on such filters:
		 *
		 * - `bb_presence_online_status_hidden_mu`: whether the online status is off in Pro, with
		 *   Pro's element filters (see bb_is_online_status_hidden()).
		 * - `bb_presence_max_user_ids_mu`: the `bb_presence_max_user_ids` limit.
		 * - `bb_presence_app_token_issuers_mu`: the issuers BuddyBoss App tokens of this site carry,
		 *   with `bbapp_jwt_rest_issuer` and plugins that filter the home URL.
		 * - `bb_presence_hidden_member_types_mu`: the profile types hidden from the members
		 *   directory (see bb_get_hidden_member_type_ids()), kept on the blog that holds the
		 *   BuddyBoss settings.
		 *
		 * Runs on WP-Cron (`bb_presence_refresh_early_settings`). The values are the same for every
		 * visitor, so they are worked out as a guest even when WP-Cron runs inside a signed-in
		 * request (`ALTERNATE_WP_CRON`, or `wp cron event run --user=`): WordPress has already
		 * taken the event off the schedule by then, so skipping it would leave the values stale
		 * until the next daily run. A value is written only when it changed. Page loads never call
		 * it.
		 *
		 * On a multisite network the online status answer is kept once, on the blog that holds the
		 * BuddyBoss settings, so only that blog's WP-Cron writes it. Other sites would otherwise
		 * replace it with an answer worked out with their own theme and plugins.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		public static function bb_refresh_early_presence_settings() {
			$user_id = get_current_user_id();

			if ( 0 !== $user_id ) {
				wp_set_current_user( 0 );
			}

			try {
				// Only an answer from Pro's own helpers includes Pro's filters, so only that one is kept.
				if (
					self::bb_is_platform_pro_active() &&
					function_exists( 'bb_platform_pro_enable_member_directory_element' ) &&
					function_exists( 'bb_platform_pro_profile_header_element_enable' ) &&
					self::bb_is_settings_blog()
				) {
					self::bb_save_online_status_hidden( self::bb_is_online_status_off_in_pro() );
				}

				// Profile types are kept once, on the blog that holds them and the BuddyBoss settings.
				if ( function_exists( 'bp_get_removed_member_types' ) && self::bb_is_settings_blog() ) {
					self::bb_save_hidden_member_types( self::bb_build_hidden_member_type_ids() );
				}

				/** This filter is documented in bp-core/classes/class-bb-presence.php */
				$max_user_ids = max( 1, (int) apply_filters( 'bb_presence_max_user_ids', 100 ) );
				self::bb_update_kept_option( 'bb_presence_max_user_ids_mu', (string) $max_user_ids );

				if ( self::bb_is_app_active() ) {
					self::bb_update_kept_option( 'bb_presence_app_token_issuers_mu', self::instance()->bb_build_app_token_issuers() );
				}
			} finally {
				if ( 0 !== $user_id ) {
					wp_set_current_user( $user_id );
				}
			}
		}

		/**
		 * Whether the current blog is the one that holds the BuddyBoss settings.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool
		 */
		public static function bb_is_settings_blog() {
			if ( ! is_multisite() ) {
				return true;
			}

			$root_blog_id = function_exists( 'bp_get_root_blog_id' ) ? (int) bp_get_root_blog_id() : self::bb_get_root_blog_id();

			return get_current_blog_id() === $root_blog_id;
		}

		/**
		 * Apply `bb_presence_online_status_hidden` to the online status rule.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param bool $hidden True when the online status is off in both Pro settings.
		 *
		 * @return bool
		 */
		private static function bb_filter_online_status_hidden( $hidden ) {
			/**
			 * Filters whether every member is shown as offline because the online status is
			 * turned off.
			 *
			 * Callbacks run on full requests: pages, Heartbeat and the full REST API. The early
			 * presence endpoints answer before regular plugins and the theme load, and use the
			 * answer WP-Cron kept for them (see bb_refresh_early_presence_settings()). That kept
			 * answer is Pro's setting with Pro's element filters; it does not include this filter.
			 * The native presence file loads WordPress with `SHORTINIT`, so no callback runs there,
			 * not even one from a must-use plugin. On the presence API mu-plugin route only a
			 * must-use plugin loaded before it can change the answer.
			 *
			 * @since BuddyBoss [BBVERSION]
			 *
			 * @param bool $hidden True when the online status is off in both the member
			 *                     directory and the profile header of BuddyBoss Platform Pro.
			 */
			return (bool) apply_filters( 'bb_presence_online_status_hidden', $hidden );
		}

		/**
		 * Forget the decision of bb_is_online_status_hidden(), so the next call reads the
		 * settings again.
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		public static function bb_reset_online_status_hidden() {
			self::$online_status_hidden = null;
		}

		/**
		 * Whether BuddyBoss Platform Pro is active on this site or network.
		 *
		 * Before Pro loads, any active plugin whose main file is `buddyboss-platform-pro.php`
		 * counts, whatever its folder is called (for example a copy installed from a zip as
		 * `buddyboss-platform-pro-main/`).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool
		 */
		private static function bb_is_platform_pro_active() {
			if ( function_exists( 'bb_platform_pro' ) ) {
				return true;
			}

			return self::bb_is_plugin_file_active( '/buddyboss-platform-pro.php' );
		}

		/**
		 * Whether an active plugin of this site or network has the given main file, in any folder.
		 *
		 * Reads the active plugin lists directly, for the early presence endpoints. Call it
		 * before the endpoint turns the plugins off for the request.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param string $file Main file with a leading slash, such as `/sitepress.php`.
		 *
		 * @return bool
		 */
		private static function bb_is_plugin_file_active( $file ) {
			$plugins = get_option( 'active_plugins', array() );
			if ( is_array( $plugins ) && self::bb_has_plugin_basename( $plugins, $file ) ) {
				return true;
			}

			if ( is_multisite() ) {
				$network_plugins = get_site_option( 'active_sitewide_plugins', array() );

				return is_array( $network_plugins ) && self::bb_has_plugin_basename( array_keys( $network_plugins ), $file );
			}

			return false;
		}

		/**
		 * Whether a list of plugin basenames includes a plugin main file in any folder.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param array  $basenames Plugin basenames, such as `folder/file.php`.
		 * @param string $file      Main file with a leading slash, such as `/buddyboss-platform-pro.php`.
		 *
		 * @return bool
		 */
		private static function bb_has_plugin_basename( $basenames, $file ) {
			foreach ( $basenames as $basename ) {
				if ( is_string( $basename ) && substr( $basename, -strlen( $file ) ) === $file ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Whether a BuddyBoss Platform Pro element list includes the online status.
		 *
		 * When Pro is loaded its helper decides, so Pro's per-element filter applies. Otherwise
		 * the option is read as bp_get_option() does: from the blog that holds the BuddyBoss settings.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param string $option   Option name.
		 * @param array  $fallback Pro's default list, used when the option was never saved.
		 * @param string $helper   Pro function that checks one element of this list.
		 *
		 * @return bool
		 */
		private static function bb_is_online_status_element_enabled( $option, $fallback, $helper ) {
			if ( function_exists( $helper ) ) {
				return (bool) call_user_func( $helper, 'online-status' );
			}

			$elements = self::bb_get_root_blog_option( $option, $fallback );

			return in_array( 'online-status', (array) $elements, true );
		}

		/**
		 * Get the online or offline status of members for the viewer.
		 *
		 * Shared by the REST route, Heartbeat and the early presence endpoints. Cleans and limits
		 * the IDs, reads every last activity in one batch and reports hidden members as offline:
		 * those of bb_get_presence_hidden_user_ids() and members of a profile type hidden from
		 * the members directory (bb_get_hidden_member_type_user_ids()).
		 * Reports every member as offline, without reading anything, when the admin turned the
		 * online status off (see bb_is_online_status_hidden()).
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param array|string  $user_ids  Member IDs.
		 * @param int           $viewer_id ID of the member asking. 0 for a guest.
		 * @param callable|null $callback  Returns 'online' or 'offline' for one member ID. Default
		 *                                 BB_Presence::bb_get_user_presence().
		 *
		 * @return array List of array( 'id' => int, 'status' => string ).
		 */
		public static function bb_get_presence_for_viewer( $user_ids, $viewer_id = 0, $callback = null ) {
			$user_ids = self::bb_prepare_presence_user_ids( $user_ids );
			if ( empty( $user_ids ) ) {
				return array();
			}

			// The admin turned the online status off: nobody is shown online, so nothing is read.
			if ( self::bb_is_online_status_hidden() ) {
				$presence_data = array();
				foreach ( $user_ids as $user_id ) {
					$presence_data[] = array(
						'id'     => $user_id,
						'status' => 'offline',
					);
				}

				return $presence_data;
			}

			if ( ! is_callable( $callback ) ) {
				$callback = array( __CLASS__, 'bb_get_user_presence' );
			}

			$hidden = array_flip(
				array_merge(
					self::bb_get_presence_hidden_user_ids( $user_ids, $viewer_id ),
					self::bb_get_hidden_member_type_user_ids( $user_ids, $viewer_id )
				)
			);

			self::bb_start_presence_lookup( array_diff( $user_ids, array_keys( $hidden ) ) );

			$presence_data = array();
			foreach ( $user_ids as $user_id ) {
				$presence_data[] = array(
					'id'     => $user_id,
					'status' => isset( $hidden[ $user_id ] ) ? 'offline' : call_user_func( $callback, $user_id ),
				);
			}

			self::bb_end_presence_lookup();

			return $presence_data;
		}

		/**
		 * Read the last activity of many members at once before checking them one by one.
		 *
		 * Until bb_end_presence_lookup(), a member with no last activity row is not queried again.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int[] $user_ids Member IDs.
		 */
		public static function bb_start_presence_lookup( $user_ids ) {
			self::$users_without_last_activity = array();
			self::bb_get_users_last_activity( $user_ids );
		}

		/**
		 * End the lookup started by bb_start_presence_lookup().
		 *
		 * @since BuddyBoss [BBVERSION]
		 */
		public static function bb_end_presence_lookup() {
			self::$users_without_last_activity = null;
		}

		/**
		 * Function will fetch the users last activity time from the cache or DB.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @param array $user_ids Array of user IDs.
		 *
		 * @return array
		 */
		public static function bb_get_users_last_activity( $user_ids ) {
			// Sanitize and remove empty values.
			$user_ids = array_filter( wp_parse_id_list( $user_ids ) );

			if ( empty( $user_ids ) ) {
				return array();
			}

			$uncached_user_ids = array();
			$cached_data       = array();
			$caches            = wp_cache_get_multiple( $user_ids, 'bp_last_activity' );

			foreach ( $user_ids as $user_id ) {
				$user_id = (int) $user_id;
				$cache   = isset( $caches[ $user_id ] ) ? $caches[ $user_id ] : false;
				if ( false !== $cache ) {
					$cached_data[ $user_id ] = $cache;
				} elseif ( ! isset( self::$users_without_last_activity[ $user_id ] ) ) {
					// Not already known to have no row in this presence lookup.
					$uncached_user_ids[] = $user_id;
				}
			}

			if ( ! empty( $uncached_user_ids ) ) {
				$user_ids_sql = implode( ',', $uncached_user_ids );
				$table_name   = self::$table_name;

				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$query = self::$wpdb->prepare( "SELECT id, user_id, date_recorded FROM {$table_name} WHERE component = %s AND type = 'last_activity' AND user_id IN ({$user_ids_sql})", 'members' );

				// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Rows are cached below.
				$last_activities = self::$wpdb->get_results( $query, ARRAY_A );

				if ( ! empty( $last_activities ) ) {
					foreach ( $last_activities as $last_activity ) {
						$data = array(
							'user_id'       => $last_activity['user_id'],
							'date_recorded' => $last_activity['date_recorded'],
							'db_recorded'   => $last_activity['date_recorded'],
							'cache_status'  => false,
							'activity_id'   => $last_activity['id'],
						);

						wp_cache_set(
							$last_activity['user_id'],
							$data,
							'bp_last_activity'
						);

						$cached_data[ $last_activity['user_id'] ] = $data;
					}
				}

				// Remember members without a row for the rest of this presence lookup.
				if ( is_array( self::$users_without_last_activity ) ) {
					foreach ( $uncached_user_ids as $user_id ) {
						if ( ! isset( $cached_data[ $user_id ] ) ) {
							self::$users_without_last_activity[ $user_id ] = true;
						}
					}
				}
			}

			return $cached_data;
		}

		/**
		 * Load presence API mu plugin.
		 *
		 * @param bool $bypass Bypass transient.
		 *
		 * @since BuddyBoss 2.3.1
		 */
		public static function bb_load_presence_api_mu_plugin( $bypass = true ) {
			if ( ! function_exists( 'buddypress' ) ) {
				return;
			}

			if ( ! class_exists( '\WP_Filesystem_Direct' ) ) {
				require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
				require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
			}

			$wp_files_system        = new \WP_Filesystem_Direct( array() );
			$bp_mu_plugin_file_path = buddypress()->plugin_dir . 'bp-core/mu-plugins/buddyboss-performance-api.php';

			$purge_nonce = ( ! empty( $_GET['download_mu_bpa_file'] ) ) ? wp_unslash( $_GET['download_mu_bpa_file'] ) : ''; //phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

			if ( wp_verify_nonce( $purge_nonce, 'bb_presence_api_mu_download' ) && ! empty( $bp_mu_plugin_file_path ) ) {
				if ( file_exists( $bp_mu_plugin_file_path ) ) {
					header( 'Content-Type: application/force-download' );
					header( 'Content-Disposition: attachment; filename="' . basename( $bp_mu_plugin_file_path ) . '"' );
					header( 'Expires: 0' );
					header( 'Cache-Control: must-revalidate' );
					header( 'Pragma: public' );
					header( 'Content-Length: ' . filesize( $bp_mu_plugin_file_path ) );
					flush();
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					echo $wp_files_system->get_contents( $bp_mu_plugin_file_path );
					die();
				}
			}

			$bb_presence_api_mu_download = get_transient( 'bb_presence_api_mu_download' );
			if ( ! empty( $bb_presence_api_mu_download ) && ! $bypass ) {
				return;
			}

			// If mu-plugin directory not exists then create automatically.
			if ( ! is_dir( WPMU_PLUGIN_DIR ) ) {
				mkdir( WPMU_PLUGIN_DIR, 0755 );
			}

			$mu_plugins = get_mu_plugins();
			if ( ! file_exists( WPMU_PLUGIN_DIR . '/buddyboss-performance-api.php' ) ) {
				// Try to automatically install MU plugin.
				if ( wp_is_writable( WPMU_PLUGIN_DIR ) && ! empty( $bp_mu_plugin_file_path ) ) {
					// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
					@$wp_files_system->copy( $bp_mu_plugin_file_path, WPMU_PLUGIN_DIR . '/buddyboss-performance-api.php' );
				}
			} elseif (
				! empty( $mu_plugins ) &&
				array_key_exists( 'buddyboss-performance-api.php', $mu_plugins ) &&
				version_compare( $mu_plugins['buddyboss-performance-api.php']['Version'], '1.0.1', '<' )
			) {
				// Try to automatically install MU plugin.
				if ( wp_is_writable( WPMU_PLUGIN_DIR ) && ! empty( $bp_mu_plugin_file_path ) ) {
					// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
					@$wp_files_system->copy( $bp_mu_plugin_file_path, WPMU_PLUGIN_DIR . '/buddyboss-performance-api.php', true );
				}
			}

			set_transient( 'bb_presence_api_mu_download', 'true', WEEK_IN_SECONDS );

			if ( ! file_exists( WPMU_PLUGIN_DIR . '/buddyboss-performance-api.php' ) ) {
				self::$download_plugin_text = __( 'Download the plugin', 'buddyboss' );
				add_action( 'admin_notices', array( get_called_class(), 'bb_add_sitewide_notice_for_presence_api_mu_file' ) );
			} elseif (
				! empty( $mu_plugins ) &&
				array_key_exists( 'buddyboss-performance-api.php', $mu_plugins ) &&
				version_compare( $mu_plugins['buddyboss-performance-api.php']['Version'], '1.0.0', '<' )
			) {
				self::$download_plugin_text = __( 'Download v1.0.0', 'buddyboss' );
				add_action( 'admin_notices', array( get_called_class(), 'bb_add_sitewide_notice_for_presence_api_mu_file' ) );
			}
		}

		/**
		 * Function to add/update admin notice to download BuddyBoss Performance API mu plugin file if not exists.
		 *
		 * @since BuddyBoss 2.3.1
		 */
		public static function bb_add_sitewide_notice_for_presence_api_mu_file() {

			$bp_performance_download_nonce = wp_create_nonce( 'bb_presence_api_mu_download' );

			$download_path = admin_url( 'admin.php?page=bb-settings&download_mu_bpa_file=' . $bp_performance_download_nonce );
			$notice        = sprintf(
				'%1$s <a href="%2$s">%3$s</a>. <br /><strong><a href="%4$s">%5$s</a></strong> %6$s',
				__( 'BuddyBoss Performance API cannot be automatically installed on your server. To improve performance, you need to manually install the "BuddyBoss Performance API" plugin in your', 'buddyboss' ),
				'https://wordpress.org/support/article/must-use-plugins/',
				__( 'must-use plugins', 'buddyboss' ),
				$download_path,
				self::$download_plugin_text,
				__( 'and then upload it into the "/wp-content/mu-plugins/" directory on your server.', 'buddyboss' )
			);

			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo '<div class="notice notice-error">' . wpautop( $notice ) . '</div>';
		}

		/**
		 * Function to check native presence file load directly or not.
		 *
		 * @param bool $bypass Bypass transient.
		 *
		 * @since BuddyBoss 2.3.1
		 */
		public static function bb_check_native_presence_load_directly( $bypass = false ) {
			$bb_check_native_presence_load_directly = get_site_option( 'bb_check_native_presence_load_directly', 0 );
			if (
				0 !== $bb_check_native_presence_load_directly &&
				$bb_check_native_presence_load_directly + WEEK_IN_SECONDS > microtime( true ) &&
				! $bypass
			) {
				return;
			}

			$file_url = trailingslashit( plugin_dir_url( __DIR__ ) ) . 'bb-core-native-presence.php?direct_allow=true';
			$response = wp_remote_get( $file_url );

			if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
				$response_body = wp_remote_retrieve_body( $response );
				$result        = json_decode( $response_body, true );
				if (
					! empty( $result ) &&
					isset( $result['success'] ) &&
					isset( $result['data']['direct_allow'] ) &&
					true === $result['data']['direct_allow']
				) {
					update_option( 'bb_use_core_native_presence', true );
				} else {
					update_option( 'bb_use_core_native_presence', false );
				}
			} else {
				update_option( 'bb_use_core_native_presence', false );
			}

			update_site_option( 'bb_check_native_presence_load_directly', microtime( true ) );
		}

		/**
		 * Current user online activity time.
		 *
		 * @since BuddyPress 2.3.1
		 *
		 * @param int      $user_id User id.
		 * @param bool|int $expiry  Given time or whether to check degault timeframe.
		 *
		 * @return string
		 */
		public static function bb_is_online_user( $user_id, $expiry = false ) {

			$last_activity      = '';
			$last_activity_data = self::bb_get_users_last_activity( array( $user_id ) );
			if ( ! empty( $last_activity_data[ $user_id ]['date_recorded'] ) ) {
				$last_activity = strtotime( $last_activity_data[ $user_id ]['date_recorded'] );
			}

			if ( empty( $last_activity ) ) {
				return false;
			}

			$bb_presence_interval  = function_exists( 'bb_presence_interval' ) ? bb_presence_interval() : self::bb_presence_interval();
			$bb_presence_time_span = function_exists( 'bb_presence_time_span' ) ? bb_presence_time_span() : self::bb_presence_time_span();
			if ( is_int( $expiry ) && ! empty( $expiry ) ) {
				$timeframe = $expiry;
			} else {
				$timeframe = $bb_presence_interval + $bb_presence_time_span;
			}

			return time() - $last_activity <= $timeframe;
		}

		/**
		 * Function to return the presence interval time in seconds at mu level.
		 * It will get bb_presence_interval_mu from DB if its empty then it will get bb_presence_default_interval_mu from DB.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @return int
		 */
		public static function bb_presence_interval() {
			$bb_presence_interval_mu = (int) get_option( 'bb_presence_interval_mu' );
			if ( empty( $bb_presence_interval_mu ) ) {
				$bb_presence_interval_mu = (int) get_option( 'bb_presence_default_interval_mu', 60 );
			}

			return $bb_presence_interval_mu;
		}

		/**
		 * Function to return presence time span at mu level.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @return int
		 */
		public static function bb_presence_time_span() {
			$bb_presence_time_span = (int) get_option( 'bb_presence_time_span_mu', 20 );

			return $bb_presence_time_span;
		}

		/**
		 * Get the given user ID online/offline status.
		 *
		 * @since BuddyPress 2.3.1
		 *
		 * @param int      $user_id User id.
		 * @param bool|int $expiry  Given time or whether to check degault timeframe.
		 *
		 * @return string
		 */
		public static function bb_get_user_presence( $user_id, $expiry = false ) {
			if ( self::bb_is_online_user( $user_id, $expiry ) ) {
				return 'online';
			} else {
				return 'offline';
			}
		}

		/**
		 * Load the hooks for the mu level.
		 *
		 * @since BuddyBoss 2.3.1
		 * @since BuddyBoss [BBVERSION] No longer loads the translations on every request. They are loaded
		 *                              only when a presence request is answered with an error message.
		 *
		 * @return void
		 */
		public function bb_presence_mu_loader() {
			add_action( 'set_current_user', array( $this, 'bb_is_set_current_user' ), 1 );

			add_filter( 'bb_rest_cache_pre_current_user_id', array( $this, 'bb_cookie_support' ), 1 );
			add_filter( 'bb_rest_cache_pre_current_user_id', array( $this, 'bb_jwt_auth_support' ), 2 );

			if ( ! isset( $_GET['bypass'] ) ) { // phpcs:ignore
				$this->bb_prepare_presence_mu();
			}
		}

		/**
		 * Identify the current user is set by WordPress.
		 *
		 * @since BuddyBoss 2.3.1
		 */
		public function bb_is_set_current_user() {
			global $bb_is_current_user_available;
			$bb_is_current_user_available = true;
		}

		/**
		 * Tells if the current user information is available on WordPress.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @return bool
		 */
		public function bb_is_current_user_available() {
			global $bb_is_current_user_available;
			if ( isset( $bb_is_current_user_available ) ) {
				return $bb_is_current_user_available;
			}

			return false;
		}

		/**
		 * Check if user logged in or not.
		 *
		 * Before the current user is set, this runs the `bb_rest_cache_pre_current_user_id` filter,
		 * which validates the login cookie with bb_cookie_support(). That loads pluggable.php, so
		 * a caller at `muplugins_loaded` must end the request afterwards, as the presence
		 * endpoints do, or later plugins cannot declare pluggable functions.
		 *
		 * @since BuddyBoss 2.3.1
		 * @since BuddyBoss [BBVERSION] Validates the login cookie, which loads pluggable.php.
		 *
		 * @return bool|int
		 */
		public function bb_get_loggedin_user_id() {

			if ( $this->bb_is_current_user_available() ) {
				return ! empty( get_current_user_id() ) ? get_current_user_id() : $this->bb_get_guessed_user_id();
			} else {
				$guessed_user_id = $this->bb_get_guessed_user_id();
				if ( ! $guessed_user_id ) {
					return 0;
				}

				return $guessed_user_id;
			}
		}

		/**
		 * Guessed user ID.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @return int|boolean
		 */
		public function bb_get_guessed_user_id() {
			$guessed_user_id = apply_filters( 'bb_rest_cache_pre_current_user_id', 0 );

			return $guessed_user_id;
		}

		/**
		 * Get Pre User ID from WordPress Cookie.
		 *
		 * @since BuddyBoss 2.3.1
		 * @since BuddyBoss [BBVERSION] Validates the auth cookie (HMAC, expiry and session token)
		 *                              instead of trusting the username stored in it.
		 *
		 * @param int $user_id User ID.
		 *
		 * @return int
		 */
		public function bb_cookie_support( $user_id ) {
			$this->bb_load_auth_dependencies();

			$auth_cookies = array(
				'logged_in'   => LOGGED_IN_COOKIE,
				'secure_auth' => SECURE_AUTH_COOKIE,
				'auth'        => AUTH_COOKIE,
			);

			foreach ( $auth_cookies as $scheme => $cookie_name ) {
				if ( empty( $_COOKIE[ $cookie_name ] ) ) {
					continue;
				}

				// The same check WordPress runs on a normal request, so a forged cookie cannot pick a user.
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$valid_user_id = wp_validate_auth_cookie( wp_unslash( $_COOKIE[ $cookie_name ] ), $scheme );

				if ( $valid_user_id ) {
					return (int) $valid_user_id;
				}
			}

			return $user_id;
		}

		/**
		 * Load what is needed to validate auth cookies on the presence endpoints.
		 *
		 * The presence API MU plugin runs at muplugins_loaded, before WordPress loads
		 * pluggable.php and defines the cookie constants. The native presence file
		 * loads both itself, so this is a no-op there.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return void
		 */
		private function bb_load_auth_dependencies() {
			$this->auth_dependencies_loaded = true;

			if ( ! function_exists( 'wp_validate_auth_cookie' ) ) {
				require_once ABSPATH . WPINC . '/pluggable.php';
			}

			if ( ! defined( 'LOGGED_IN_COOKIE' ) || ! defined( 'COOKIEHASH' ) ) {
				wp_cookie_constants();
			}
		}

		/**
		 * Whether the request comes from an admin using the web "View As" (member switching).
		 *
		 * Web View As logs the browser in as the member and keeps the admin in the old user
		 * cookie. bp_current_member_switched() is not available on the presence endpoints,
		 * so validate that cookie here the same way BP_Core_Members_Switching::get_old_user() does.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int $user_id ID of the user the request is authenticated as.
		 *
		 * @return bool True when a valid old user cookie belongs to someone other than $user_id.
		 */
		public function bb_is_web_member_switched( $user_id ) {
			$this->bb_load_auth_dependencies();

			$cookie_name = defined( 'BP_MEMBER_SWITCHING_OLDUSER_COOKIE' ) ? BP_MEMBER_SWITCHING_OLDUSER_COOKIE : 'buddyboss_user_sw_olduser_' . COOKIEHASH;

			if ( empty( $_COOKIE[ $cookie_name ] ) ) {
				return false;
			}

			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$old_user_id = (int) wp_validate_auth_cookie( wp_unslash( $_COOKIE[ $cookie_name ] ), 'logged_in' );

			// A leftover cookie for the same account is not a switch; the user is browsing as themselves.
			return $old_user_id && $old_user_id !== (int) $user_id;
		}

		/**
		 * Function to get user login details from WordPress cookie.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @see wp-includes/pluggable.php
		 *
		 * @param string $cookie Cookie value.
		 * @param string $scheme Schema.
		 *
		 * @return array|bool
		 */
		public function bb_wp_parse_auth_cookie( $cookie = '', $scheme = '' ) {
			if ( empty( $cookie ) ) {

				// @see wp_cookie_constants()..
				$siteurl = get_site_option( 'siteurl' );
				if ( $siteurl ) {
					$cookie_hash = md5( $siteurl );
				} else {
					$cookie_hash = '';
				}

				// @see wp_cookie_constants()..
				if ( is_ssl() ) {
					$cookie_name = 'wordpress_sec_' . $cookie_hash;
					$scheme      = 'secure_auth';
				} else {
					$cookie_name = 'wordpress_' . $cookie_hash;
					$scheme      = 'auth';
				}

				if ( empty( $_COOKIE[ $cookie_name ] ) ) {
					return false;
				}

				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
				$cookie = $_COOKIE[ $cookie_name ];
			} elseif ( ! empty( $cookie ) ) {
				$cookie = explode( '=', $cookie );
				$cookie = urldecode( end( $cookie ) );
			}

			$cookie_elements = explode( '|', $cookie );
			if ( 4 !== (int) count( $cookie_elements ) ) {
				return false;
			}

			list( $username, $expiration, $token, $hmac ) = $cookie_elements;

			return compact( 'username', 'expiration', 'token', 'hmac', 'scheme' );
		}

		/**
		 * Function to get user if from JWT token.
		 *
		 * @since BuddyBoss 2.3.1
		 * @since BuddyBoss [BBVERSION] Verifies the token signature and jti, and flags app View As.
		 * @since BuddyBoss [BBVERSION] Refuses a refresh token, which only renews an access token.
		 * @since BuddyBoss [BBVERSION] Checks the issuer and the not-before and issued-at times as the app
		 *                              does, and uses the secret of the app's activation only.
		 * @since BuddyBoss [BBVERSION] Marks a token that is valid except for its issuer, so the early
		 *                              presence endpoint leaves it to the app on the full REST API.
		 * @since BuddyBoss [BBVERSION] Trusts a token only while BuddyBoss App is active, as the full REST API does.
		 * @since BuddyBoss [BBVERSION] Follows an app View As switch only while the token owner may switch
		 *                              users, as the app's SwitchUser::user_can_do_switch() checks, and
		 *                              remembers the token owner (see bb_get_app_token_owner_id()).
		 *
		 * @param int $user_id User ID.
		 *
		 * @return int|void
		 */
		public function bb_jwt_auth_support( $user_id ) {
			$this->app_token_owner_id = 0;

			$jwt_token = $this->bb_get_access_token();

			// Without the app no request is signed in with its token: the full REST API answers 401 too.
			if ( $jwt_token && ! self::bb_is_app_active() ) {
				return $user_id;
			}

			if ( $jwt_token ) {

				$token = explode( '.', $jwt_token );

				// Only trust a token signed with the app's secret, the same check the app runs.
				if ( ! $this->bb_verify_jwt_signature( $token ) ) {
					return $user_id;
				}

				$token_pre = (array) json_decode( (string) $this->bb_base64url_decode( $token[0] ) );

				if (
					array(
						'typ' => 'JWT',
						'alg' => 'HS256',
					) !== $token_pre
				) {
					return $user_id;
				}

				$token = (array) json_decode( (string) $this->bb_base64url_decode( $token[1] ) );

				if ( ! empty( $token ) ) {
					$now = time();

					// The same time checks as the app's JWT library: expired, or not valid yet.
					if (
						empty( $token['exp'] ) ||
						(int) $token['exp'] <= $now ||
						( isset( $token['nbf'] ) && (int) $token['nbf'] > $now ) ||
						( isset( $token['iat'] ) && (int) $token['iat'] > $now )
					) {
						return $user_id;
					}

					if ( ! isset( $token['iss'] ) || ! is_string( $token['iss'] ) ) {
						return $user_id;
					}

					// Issued by the app of this site, as the app's verify_token_iss() checks.
					$issuer_matches = in_array( $token['iss'], $this->bb_get_app_token_issuers(), true );
				}

				if (
					isset( $token['data'] ) &&
					isset( $token['data']->user ) &&
					isset( $token['data']->user->id )
				) {
					// A refresh token only gets a new access token from the app; it is not a login.
					if ( isset( $token['data']->refreshtoken ) && true === $token['data']->refreshtoken ) {
						return $user_id;
					}

					$jti           = ( isset( $token['jti'] ) ) ? $token['jti'] : false;
					$token_user_id = (int) $token['data']->user->id;

					// The token must not be revoked: its jti has to still be registered for the user.
					$jti_data = get_user_meta( $token_user_id, '_bbapp_jwt_jti', true );
					if ( ! $jti || ! is_array( $jti_data ) || ! isset( $jti_data[ $jti ] ) ) {
						return $user_id;
					}

					// A genuine token whose issuer differs from the one built here: a normal plugin may
					// change home_url(), and it is not loaded on the early endpoints. Let the app decide.
					if ( empty( $issuer_matches ) ) {
						$this->defer_to_rest_api = true;

						return $user_id;
					}

					$user_id                  = $token_user_id;
					$this->app_token_owner_id = $token_user_id;

					// Check if there is any switch user.
					$switch_data = get_user_meta( $user_id, '_bbapp_jwt_switch_user', true );
					$switch_data = ( ! is_array( $switch_data ) ) ? array() : $switch_data;

					// if switch user is found for current access token pass it. Like the app's
					// SwitchUser::do_switch_user(), only while the token owner may still switch users:
					// an admin demoted after an unfinished View As is answered as themselves.
					if (
						$jti &&
						isset( $switch_data[ $jti ] ) &&
						is_numeric( $switch_data[ $jti ] ) &&
						self::bb_can_app_switch_user( $user_id )
					) {
						// An admin is viewing the app as this member, so the request is not their own activity.
						self::$is_switched_user = true;

						return (int) $switch_data[ $jti ];
					}

					// End Switch user logic's.

					return $user_id;
				}
			}

			return $user_id;
		}

		/**
		 * ID of the member who owns the verified app access token of the last bb_jwt_auth_support() call.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return int 0 when no verified token was found.
		 */
		public function bb_get_app_token_owner_id() {
			return (int) $this->app_token_owner_id;
		}

		/**
		 * Whether a member may use app View As, the same rule as the app's SwitchUser::user_can_do_switch().
		 *
		 * The app allows it to super admins on a network and to members who can `edit_users`
		 * otherwise. Worked out without user_can() and is_super_admin(), which need get_userdata()
		 * from pluggable.php: the presence API mu-plugin route checks an app token before
		 * pluggable.php is loaded, so the request can still be left to the full REST API.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int $user_id Member ID.
		 *
		 * @return bool
		 */
		private static function bb_can_app_switch_user( $user_id ) {
			$user_id = (int) $user_id;
			if ( $user_id < 1 ) {
				return false;
			}

			if ( is_multisite() ) {
				$user         = WP_User::get_data_by( 'id', $user_id );
				$super_admins = get_super_admins();

				return ! empty( $user->user_login ) && is_array( $super_admins ) && in_array( $user->user_login, $super_admins, true );
			}

			$user = new WP_User( $user_id );

			return $user->exists() && $user->has_cap( 'edit_users' );
		}

		/**
		 * Get the app access token sent with the request.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return string Empty string when there is none.
		 */
		public function bb_get_access_token() {
			$headers = $this->bb_get_all_headers();

			if ( ! empty( $headers ) && is_array( $headers ) ) {
				foreach ( $headers as $name => $value ) {
					if ( 'accesstoken' === strtolower( $name ) ) {
						return is_string( $value ) ? trim( $value ) : '';
					}
				}
			}

			return '';
		}

		/**
		 * Verify the HS256 signature of an app access token.
		 *
		 * The presence endpoints answer before the BuddyBoss App plugin loads, so the
		 * token is checked here against the secret the app signs it with.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param array $token_parts Token split on '.' (header, payload, signature).
		 *
		 * @return bool
		 */
		private function bb_verify_jwt_signature( $token_parts ) {
			if ( 3 !== count( $token_parts ) || '' === $token_parts[2] ) {
				return false;
			}

			$signature = $this->bb_base64url_decode( $token_parts[2] );
			if ( empty( $signature ) ) {
				return false;
			}

			// The app signs with the network secret when it is network activated, and with the site's own otherwise.
			$secret = self::bb_is_app_network_activated() ? get_network_option( 1, 'bbapp_jwt_secret' ) : get_option( 'bbapp_jwt_secret' );

			if ( ! is_string( $secret ) || '' === $secret ) {
				return false;
			}

			$expected = hash_hmac( 'sha256', $token_parts[0] . '.' . $token_parts[1], $secret, true );

			return hash_equals( $expected, $signature );
		}

		/**
		 * Whether the BuddyBoss App is network activated, as the app's is_network_activated() checks.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool
		 */
		private static function bb_is_app_network_activated() {
			if ( ! is_multisite() ) {
				return false;
			}

			$network_plugins = get_site_option( 'active_sitewide_plugins', array() );

			return is_array( $network_plugins ) && isset( $network_plugins['buddyboss-app/buddyboss-app.php'] );
		}

		/**
		 * Whether BuddyBoss App is active on this site, on this blog of a network, or network wide.
		 *
		 * Reads the active plugin lists directly, for the early presence endpoints, so call it
		 * before the presence API mu-plugin route turns the plugins off for the request.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool
		 */
		private static function bb_is_app_active() {
			return self::bb_is_plugin_file_active( '/buddyboss-app.php' );
		}

		/**
		 * Issuers an app access token of this site can carry in its `iss` claim.
		 *
		 * The issuers built on this request (see bb_build_app_token_issuers()), plus the ones
		 * bb_refresh_early_presence_settings() kept from a request with every plugin loaded. The
		 * early presence endpoints answer before normal plugins and, on the native presence file,
		 * before must-use plugins load, so a plugin that filters the home URL or
		 * `bbapp_jwt_rest_issuer` only shows in the kept list. The token signature still has to
		 * match this site's app secret.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return string[]
		 */
		private function bb_get_app_token_issuers() {
			$issuers = $this->bb_build_app_token_issuers();
			$kept    = get_option( 'bb_presence_app_token_issuers_mu', array() );

			if ( is_array( $kept ) ) {
				foreach ( $kept as $issuer ) {
					if ( is_string( $issuer ) && '' !== $issuer ) {
						$issuers[] = $issuer;
					}
				}
			}

			return array_values( array_unique( $issuers ) );
		}

		/**
		 * Issuers an app access token of this site can carry, built on this request.
		 *
		 * Built like Jwt::plugins_loaded() in the BuddyBoss App: the network home URL when the app
		 * is network activated, otherwise the home URL, plus `:rest-api`. With WPML using a
		 * directory for the default language, the app's issuer carries that directory, so the
		 * home URL with the default language is accepted too. The app's `bbapp_jwt_rest_issuer`
		 * filter applies when it is loaded.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return string[]
		 */
		private function bb_build_app_token_issuers() {
			if ( ! function_exists( 'home_url' ) ) {
				// The native presence file loads WordPress with SHORTINIT, which leaves link-template.php out.
				require_once ABSPATH . WPINC . '/link-template.php';
			}

			if ( self::bb_is_app_network_activated() ) {
				$urls = array( network_home_url() );
			} else {
				$urls     = array( home_url() );
				$language = self::bb_get_wpml_default_language_directory();
				if ( '' !== $language ) {
					$urls[] = trailingslashit( home_url() ) . $language;
					$urls[] = trailingslashit( home_url() ) . $language . '/';
				}
			}

			$issuers = array();
			foreach ( $urls as $url ) {
				/**
				 * Filters the issuer of BuddyBoss App tokens.
				 *
				 * This is the BuddyBoss App's own filter, applied here so the early presence
				 * endpoints accept the issuer the app signs its tokens with.
				 *
				 * @since BuddyBoss [BBVERSION]
				 *
				 * @param string $issuer Token issuer.
				 */
				$issuers[] = (string) apply_filters( 'bbapp_jwt_rest_issuer', $url . ':rest-api' );
			}

			return array_values( array_unique( $issuers ) );
		}

		/**
		 * Directory of WPML's default language when WPML puts the default language in a directory.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return string Language code, or an empty string when WPML is not active or uses no such directory.
		 */
		private static function bb_get_wpml_default_language_directory() {
			if ( ! self::bb_is_plugin_file_active( '/sitepress.php' ) ) {
				return '';
			}

			$settings = get_option( 'icl_sitepress_settings', array() );
			if (
				! is_array( $settings ) ||
				empty( $settings['default_language'] ) ||
				! is_string( $settings['default_language'] ) ||
				empty( $settings['language_negotiation_type'] ) ||
				1 !== (int) $settings['language_negotiation_type'] ||
				empty( $settings['urls']['directory_for_default_language'] )
			) {
				return '';
			}

			return preg_replace( '/[^a-zA-Z0-9_-]/', '', $settings['default_language'] );
		}

		/**
		 * Decode a base64url string (RFC 4648 §5), as used by JWT.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param string $input Encoded string.
		 *
		 * @return string|false
		 */
		private function bb_base64url_decode( $input ) {
			$remainder = strlen( $input ) % 4;
			if ( $remainder ) {
				$input .= str_repeat( '=', 4 - $remainder );
			}

			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			return base64_decode( strtr( $input, '-_', '+/' ), true );
		}

		/**
		 * Get Headers.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @return array|false|string
		 */
		public function bb_get_all_headers() {

			if ( function_exists( 'getallheaders' ) ) {
				return getallheaders();
			}

			if ( ! is_array( $_SERVER ) ) {
				return array();
			}

			$headers = array();
			foreach ( $_SERVER as $name => $value ) {
				if ( 'HTTP_' === substr( $name, 0, 5 ) ) {
					$headers[ str_replace( ' ', '-', ucwords( strtolower( str_replace( '_', ' ', substr( $name, 5 ) ) ) ) ) ] = $value;
				}
			}

			return $headers;
		}

		/**
		 * Returns the current web location.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @return string
		 */
		public function bb_get_current_path() {
			return add_query_arg( null, null );
		}

		/**
		 * Get current endpoint.
		 *
		 * @since BuddyBoss 2.3.1
		 *
		 * @return string|bool
		 */
		public function bb_get_current_endpoint() {
			$current_path = $this->bb_get_current_path();
			if ( false !== strpos( $current_path, 'wp-json/' ) ) {

				$current_path = explode( 'wp-json/', $current_path );
				$current_path = $current_path[1];

				// remove query vars.
				if ( false !== strpos( $current_path, '?' ) ) {
					$current_path = explode( '?', $current_path );
					$current_path = $current_path[0];
				}

				return trim( $current_path );

			}

			return false;
		}

		/**
		 * Whether the request is a POST to the presence REST route.
		 *
		 * Compares the path only, so the route name in a query string or inside another
		 * path does not match, and any other method is left to the REST API.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool
		 */
		public function bb_is_presence_route_request() {
			if ( empty( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) ) {
				return false;
			}

			if ( empty( $_SERVER['REQUEST_URI'] ) ) {
				return false;
			}

			// parse_url(): wp_parse_url() is not loaded when the native presence file uses SHORTINIT.
			$path  = parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$route = 'wp-json/buddyboss/v1/members/presence';
			if ( empty( $path ) || ! is_string( $path ) || substr( untrailingslashit( $path ), -strlen( $route ) ) !== $route ) {
				return false;
			}

			if ( ! function_exists( 'home_url' ) ) {
				return false;
			}

			$home_path = parse_url( home_url( '/' ), PHP_URL_PATH ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
			$route     = trailingslashit( is_string( $home_path ) ? $home_path : '/' ) . $route;

			return untrailingslashit( $path ) === $route;
		}

		/**
		 * URL the browser polls for presence when it uses the REST route.
		 *
		 * The path is built from the saved home URL, which is what bb_is_presence_route_request()
		 * compares with on the early endpoint: language plugins such as WPML add a language
		 * directory to home_url() and rest_url() (`/de/wp-json/...`), which that exact match
		 * rejects, so every poll would load the whole site. The scheme and host still come from
		 * home_url(), so a language on its own domain keeps the domain the page is on and its
		 * login cookie.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return string
		 */
		public static function bb_get_presence_rest_url() {
			$home = wp_parse_url( home_url( '/' ) );
			$path = wp_parse_url( get_option( 'home' ), PHP_URL_PATH );
			$path = trailingslashit( is_string( $path ) ? $path : '/' ) . 'wp-json/buddyboss/v1/members/presence';

			if ( empty( $home['host'] ) ) {
				return home_url( 'wp-json/buddyboss/v1/members/presence' );
			}

			$scheme = ! empty( $home['scheme'] ) ? $home['scheme'] : ( is_ssl() ? 'https' : 'http' );
			$port   = ! empty( $home['port'] ) ? ':' . $home['port'] : '';

			return $scheme . '://' . $home['host'] . $port . $path;
		}

		/**
		 * Work out which member a presence request is made for.
		 *
		 * - An app access token is used when sent; it must pass bb_jwt_auth_support().
		 * - Otherwise a login cookie must pass wp_validate_auth_cookie() and come with a valid
		 *   `wp_rest` nonce (X-WP-Nonce header or _wpnonce), as on every cookie-authenticated
		 *   REST request.
		 *
		 * A missing, invalid, expired or forged cookie gives 0, so the endpoint answers 401 at once.
		 * So does a spam, deleted or suspended member: the full site signs them out on their next
		 * page load, and the early endpoints answer before that check runs. Under app View As the
		 * token owner must pass that check too, as the app refuses a suspended owner's token.
		 * Handing such a request to the full REST API would not help a plugin that replaces the
		 * cookie check: pluggable.php is already loaded here, so the REST API would run the same
		 * core check again, after loading the whole site.
		 *
		 * A valid cookie with a failing nonce gets a 403 WP_Error. The nonce may depend on a
		 * `nonce_life` filter of a normal plugin that is not loaded yet, so on the presence API
		 * mu-plugin route the error carries `bb_presence_full_route`: the browser then asks the
		 * full REST API once with `?bypass=1`, which the mu-plugin does not answer. The request
		 * itself is never continued, because the cookie check has loaded pluggable.php.
		 *
		 * An app token that is valid except for its issuer marks the request with
		 * bb_should_defer_to_rest_api(): the mu-plugin then leaves it to the full REST API, which
		 * the app answers with every plugin loaded. That path loads no pluggable function.
		 * Nothing is answered or written for such a request here. The native presence file has
		 * no full route behind it: it answers that token 401 with `bb_presence_full_route` (see
		 * bb_native_presence_render()). In the browser, a native 403 that a fresh nonce does not
		 * cure sends the poll to the full REST API with `?bypass=1`.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param bool $mu_route Whether the presence API mu-plugin route asks, which has the full
		 *                       REST API behind it. Default false (native presence file).
		 *
		 * @return int|WP_Error Member ID; 0 when there is no verified member; WP_Error for a bad nonce.
		 */
		public function bb_get_presence_user_id( $mu_route = false ) {
			$this->defer_to_rest_api = false;

			// App requests: the token is the credential, and the app sends no nonce.
			if ( '' !== $this->bb_get_access_token() ) {
				$user_id = (int) $this->bb_jwt_auth_support( 0 );
				if ( ! $user_id ) {
					return 0;
				}

				// The token owner too, under app View As: the app refuses a token of a suspended owner.
				$check_ids = array_unique( array_filter( array( $user_id, $this->bb_get_app_token_owner_id() ) ) );

				return self::bb_get_presence_hidden_user_ids( $check_ids ) ? 0 : $user_id;
			}

			// Cookie constants and pluggable.php; an app token needs neither, so its request can still
			// be left to the full REST API before any pluggable function is defined.
			$this->bb_load_auth_dependencies();

			$has_cookie = false;
			foreach ( array( LOGGED_IN_COOKIE, SECURE_AUTH_COOKIE, AUTH_COOKIE ) as $cookie_name ) {
				if ( ! empty( $_COOKIE[ $cookie_name ] ) ) {
					$has_cookie = true;
					break;
				}
			}

			if ( ! $has_cookie ) {
				return 0;
			}

			$user_id = (int) $this->bb_cookie_support( 0 );
			if ( ! $user_id ) {
				return 0;
			}

			// A spam, deleted or suspended member is signed out on the next full page load; answer as signed out here.
			if ( self::bb_get_presence_hidden_user_ids( array( $user_id ) ) ) {
				return 0;
			}

			$nonce = '';
			if ( ! empty( $_SERVER['HTTP_X_WP_NONCE'] ) ) {
				$nonce = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_WP_NONCE'] ) );
			} elseif ( ! empty( $_REQUEST['_wpnonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$nonce = sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}

			// Without a nonce the REST API treats a cookie request as signed out.
			if ( '' === $nonce ) {
				return 0;
			}

			wp_set_current_user( $user_id );

			if ( ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
				wp_set_current_user( 0 );

				$error_data = array( 'status' => 403 );

				// The cookie is genuine, but `nonce_life` may be changed by a normal plugin that is not
				// loaded here. Tell the browser to ask the full REST API, which checks the nonce with
				// every plugin loaded, instead of continuing this request after pluggable.php.
				if ( $mu_route ) {
					$error_data['bb_presence_full_route'] = true;
				}

				$this->bb_load_translations();

				return new WP_Error(
					'rest_cookie_invalid_nonce',
					__( 'Cookie check failed', 'buddyboss' ),
					$error_data
				);
			}

			return $user_id;
		}

		/**
		 * Whether the last bb_get_presence_user_id() call left the request to the full REST API.
		 *
		 * Never true once the request loaded pluggable.php for the cookie check.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return bool
		 */
		public function bb_should_defer_to_rest_api() {
			return $this->defer_to_rest_api && ! $this->auth_dependencies_loaded;
		}

		/**
		 * Function to load response from mu plugin.
		 *
		 * @since BuddyBoss 2.3.1
		 * @since BuddyBoss [BBVERSION] Answers only a POST to the exact presence route.
		 * @since BuddyBoss [BBVERSION] Leaves an app token valid except for its issuer to the full REST API,
		 *                              and answers a valid cookie with a failing nonce with 403 and the
		 *                              `bb_presence_full_route` marker.
		 */
		public function bb_prepare_presence_mu() {

			// Check if we are in WP API.
			if ( $this->bb_is_presence_route_request() ) {

				$user_id = $this->bb_get_presence_user_id( true );

				// Leave an app token whose issuer depends on normal plugins to the full REST API. Never set
				// once pluggable.php was loaded here, so a continued request has no pluggable function defined.
				if ( $this->bb_should_defer_to_rest_api() ) {
					return;
				}

				// Read what depends on the active plugins now: the filters below hide every plugin, Pro included.
				self::bb_get_root_blog_id();
				self::bb_load_early_online_status_hidden();

				/**
				 * Remove WordPress Extra Headaches.
				 */
				// Tell WordPress to Don't Load Theme.
				add_filter(
					'wp_using_themes',
					function ( $wp_use_themes ) {
						$wp_use_themes = false;

						return $wp_use_themes;
					}
				);
				add_filter(
					'option_stylesheet',
					function ( $stylesheet ) {
						return '';
					}
				);
				add_filter(
					'option_template',
					function ( $template ) {
						return '';
					}
				);

				// Disable all plugins for this request as we will fire cache on init hook.
				add_filter(
					'option_active_plugins',
					function ( $plugins ) {
						if ( ! empty( $plugins ) ) {
							foreach ( $plugins as $plugin_key => $plugin_val ) {
								unset( $plugins[ $plugin_key ] );
							}
						}

						return $plugins;
					}
				);

				// Disable all plugins for this request as we will fire cache on init hook. Network Mode.
				add_filter(
					'option_active_sitewide_plugins',
					function ( $plugins ) {
						if ( ! empty( $plugins ) ) {
							foreach ( $plugins as $plugin_key => $plugin_val ) {
								unset( $plugins[ $plugin_key ] );
							}
						}

						return $plugins;
					}
				);

				// Disable all plugins for this request as we will fire cache on init hook. Network Mode.
				add_filter(
					'site_option_active_sitewide_plugins',
					function ( $plugins ) {
						if ( ! empty( $plugins ) ) {
							foreach ( $plugins as $plugin_key => $plugin_val ) {
								unset( $plugins[ $plugin_key ] );
							}
						}

						return $plugins;
					}
				);

				// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
				$ids = (array) ( isset( $_POST['ids'] ) ? $_POST['ids'] : array() );

				$this->bb_endpoint_render( $user_id, $ids );

				exit;
			}

		}

		/**
		 * Answer a request to the native presence file.
		 *
		 * The native presence file loads WordPress with SHORTINIT and calls this. Same identity rules
		 * as the presence REST route: a verified app token, or a valid login cookie with a REST nonce.
		 *
		 * The native file has no full REST API behind it. So an app token that is valid except for its
		 * issuer (see bb_should_defer_to_rest_api()) gets the usual 401 with `bb_presence_full_route`
		 * in its data, which tells a client that knows the marker to ask the full REST API with
		 * `?bypass=1`. Only a token signed with this site's app secret gets that far, so the marker
		 * tells nothing about any other request.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @return void
		 */
		public function bb_native_presence_render() {
			$this->bb_presence_mu_loader();

			$user_id = $this->bb_get_presence_user_id();

			if ( $this->bb_should_defer_to_rest_api() ) {
				$this->bb_load_translations();

				$user_id = new WP_Error(
					'bp_rest_authorization_required',
					__( 'Sorry, you are not allowed to perform this action.', 'buddyboss' ),
					array(
						'status'                 => 401,
						'bb_presence_full_route' => true,
					)
				);
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash
			$ids = ( isset( $_POST['ids'] ) ? $_POST['ids'] : array() );

			$this->bb_endpoint_render( $user_id, $ids );
		}

		/**
		 * Function to cache rendered response in cache.
		 *
		 * @since BuddyBoss 2.3.1
		 * @since BuddyBoss [BBVERSION] Skips the last activity write under app or web View As.
		 * @since BuddyBoss [BBVERSION] Accepts a WP_Error for a failed nonce check, limits the number of
		 *                              IDs and reports hidden members as offline.
		 * @since BuddyBoss [BBVERSION] Follows the online status rule saved by the last full request.
		 * @since BuddyBoss [BBVERSION] Reports members of a profile type hidden from the members directory as offline.
		 * @since BuddyBoss [BBVERSION] Sends every answer through bb_send_presence_response(), and builds no
		 *                              translated string on a successful answer.
		 * @since BuddyBoss [BBVERSION] Reads a JSON body only after the member check, and validates only the
		 *                              IDs it answers.
		 *
		 * @param int|WP_Error $user_id User id, or the error to return.
		 * @param array        $ids     Post user ids.
		 *
		 * @return void
		 */
		public function bb_endpoint_render( $user_id, $ids ) {
			// Already done on the presence API mu-plugin route; the native presence file needs it here.
			self::bb_load_early_online_status_hidden();
			self::bb_load_early_hidden_member_type_ids();

			if ( is_wp_error( $user_id ) ) {
				$error_data = rest_convert_error_to_response( $user_id );

				$this->bb_send_presence_response( $error_data->get_status(), array( 'Content-Type' => 'application/json' ), $error_data->get_data() );

				return;
			}

			// Security Check.
			// When the cache generated to user is not matched with it's being delivered to output error.
			// Here we avoid passing another user cached instead of logged in.
			if ( empty( $user_id ) ) {
				$this->bb_load_translations();

				$retval = new WP_Error(
					'bp_rest_authorization_required',
					__( 'Sorry, you are not allowed to perform this action.', 'buddyboss' ),
					array(
						'status' => 401,
					)
				);

				$error_data = rest_convert_error_to_response( $retval );

				$this->bb_send_presence_response( 401, array( 'Content-Type' => 'application/json' ), $error_data->get_data() );

				return;
			}

			// Added support for row format in rest API. Read only for a known member.
			if ( empty( $ids ) ) {
				$json = file_get_contents( 'php://input' );
				if ( ! empty( $json ) ) {
					$json_data = json_decode( $json, true );
					if ( ! empty( $json_data ) && ! empty( $json_data['ids'] ) ) {
						$ids = $json_data['ids'];
					}
				}
			}

			if ( empty( $ids ) ) {
				$this->bb_load_translations();

				$retval = new WP_Error(
					'rest_missing_callback_param',
					/* translators: %s: List of required parameters. */
					sprintf( __( 'Missing parameter(s): %s', 'buddyboss' ), 'ids' ),
					array(
						'status' => 400,
						'params' => array( 'ids' ),
					)
				);

				$error_data = rest_convert_error_to_response( $retval );

				$this->bb_send_presence_response( $error_data->get_status(), array( 'Content-Type' => 'application/json' ), $error_data->get_data() );

				return;
			}

			// Not translated: the description is never output, and a successful answer must not load the
			// `buddyboss` translations just in time, which WordPress reports as too early on these endpoints.
			$arguments = array(
				'args' => array(
					'ids' => array(
						'description'       => 'A unique users IDs of the member.',
						'type'              => 'array',
						'required'          => true,
						'items'             => array( 'type' => 'integer' ),
						'sanitize_callback' => 'wp_parse_id_list',
						'validate_callback' => 'rest_validate_request_arg',
					),
				),
			);

			// Only the IDs that are answered are validated, so a very long list costs no more than a short one.
			$ids = self::bb_cap_presence_user_ids( $ids, self::bb_get_presence_max_user_ids() );

			$object = new WP_REST_Request();
			$object->set_param( 'ids', $ids );
			$object->set_attributes( $arguments );

			$valid_check    = call_user_func( 'rest_validate_request_arg', $ids, $object, 'ids' );
			$invalid_params = array();

			if ( true !== $valid_check ) {
				$this->bb_load_translations();
			}

			if ( false === $valid_check ) {
				$invalid_params['ids'] = __( 'Invalid parameter.', 'buddyboss' );
			}

			if ( is_wp_error( $valid_check ) ) {
				$invalid_params['ids']  = implode( ' ', $valid_check->get_error_messages() );
				$invalid_details['ids'] = rest_convert_error_to_response( $valid_check )->get_data();
			}

			if ( $invalid_params ) {
				$retval = new WP_Error(
					'rest_invalid_param',
					/* translators: %s: List of invalid parameters. */
					sprintf( __( 'Invalid parameter(s): %s', 'buddyboss' ), implode( ', ', array_keys( $invalid_params ) ) ),
					array(
						'status'  => 400,
						'params'  => $invalid_params,
						'details' => $invalid_details,
					)
				);

				$error_data = rest_convert_error_to_response( $retval );

				$this->bb_send_presence_response( $error_data->get_status(), array( 'Content-Type' => 'application/json' ), $error_data->get_data() );

				return;
			}

			$current_endpoint = $this->bb_get_current_endpoint();
			$header           = apply_filters( 'bb_rest_post_dispatch_header_cache', array(), $current_endpoint );

			// Update login users last activity, unless an admin is viewing the app or the web
			// as this member. See self::$is_switched_user and bb_is_web_member_switched().
			if ( ! self::$is_switched_user && ! $this->bb_is_web_member_switched( $user_id ) ) {
				self::bb_update_last_activity( $user_id );
			}

			$header['bb-presence-mu-api'] = 'hit';
			$header['Content-Type']       = 'application/json';

			// Same cap and visibility rules as bb_get_users_presence() on the REST route and Heartbeat.
			$presence_data = self::bb_get_presence_for_viewer( $ids, $user_id );

			$this->bb_send_presence_response( 200, $header, apply_filters( 'rest_post_dispatch_cache', $presence_data, $current_endpoint ) );
		}

		/**
		 * Send a presence answer and end the request.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param int   $status  HTTP status code.
		 * @param array $headers Header values by header name.
		 * @param mixed $body    Data to send as JSON.
		 *
		 * @return void
		 */
		protected function bb_send_presence_response( $status, $headers, $body ) {
			if ( 200 !== (int) $status ) {
				header( 'HTTP/1.0 ' . (int) $status . ' ' . get_status_header_desc( (int) $status ) );
			}

			foreach ( (array) $headers as $header_key => $header_value ) {
				header( $header_key . ':' . $header_value );
			}

			echo wp_json_encode( $body );
			exit;
		}

		/**
		 * Function to load translations at mu level.
		 *
		 * @since BuddyBoss 2.7.90
		 * @since BuddyBoss [BBVERSION] Called only before a presence error message is built, not on every request.
		 */
		public function bb_load_translations() {
			$domain = 'buddyboss';
			if ( function_exists( 'is_textdomain_loaded' ) && ! is_textdomain_loaded( $domain ) ) {
				$mofile_custom  = sprintf( '%s-%s.mo', $domain, get_locale() );
				$buddyboss_lang = WP_PLUGIN_DIR . '/buddyboss-platform/languages/';
				if ( ! is_dir( $buddyboss_lang ) ) {
					// File from the development version.
					$buddyboss_lang = WP_PLUGIN_DIR . '/buddyboss-platform/src/languages/';
				}
				if ( ! empty( $buddyboss_lang ) && function_exists( 'load_textdomain' ) ) {

					$locations = array(
						trailingslashit( WP_LANG_DIR . '/' . $domain ),
						trailingslashit( WP_LANG_DIR ),
						trailingslashit( WP_LANG_DIR . '/plugins' ),
						trailingslashit( $buddyboss_lang ),
					);
			
					// Try to load the translations from locations.
					foreach ( $locations as $location ) {
						if ( load_textdomain( $domain, $location . $mofile_custom ) ) {
							return true;
						}
					}
				}
			}
		}
	}

	BB_Presence::instance();
}
