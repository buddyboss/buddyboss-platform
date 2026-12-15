<?php
/**
 * BuddyBoss Activity Classes
 *
 * @package BuddyBoss\Activity
 * @since BuddyPress 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

/**
 * Database interaction class for the BuddyBoss activity component.
 * Instance methods are available for creating/editing an activity,
 * static methods for querying activities.
 *
 * @since BuddyPress 1.0.0
 */
#[\AllowDynamicProperties]
class BBoss_Activity_Activity {

	/**
	 * Default ORDER BY clause of the activity comment query.
	 *
	 * The id tie-breaker keeps comments recorded in the same second in a stable order.
	 * The whole clause is passed to the `bp_activity_comments_get_misc_sql` filter, which
	 * can replace it.
	 *
	 * @since BuddyBoss 3.8.3
	 */
	const COMMENTS_ORDER_SQL = 'ORDER BY a.date_recorded ASC, a.id ASC';

	/**
	 * Version of the comment tree stored in the `bp_activity_comments` cache group.
	 *
	 * Bump it whenever the shape of the cached tree changes, so trees cached by an older
	 * builder are rebuilt instead of served.
	 *
	 * The cached value is `array( 'tree_version' => N, 'stamp' => thread stamp, 'trees' =>
	 * array( variant => array( 'tree' => tree, 'order' => comment IDs in fetch order,
	 * 'counts_shared' => bool ) ) )`, one tree per variant, see
	 * bb_get_comment_tree_cache_variant(). The tree holds the comments every viewer may see,
	 * see bb_filter_comment_tree_for_viewer(). A tree cached under a comment ID (the replies of
	 * one comment) also has the `root_stamp` of its thread, see bb_get_comment_thread_stamp().
	 *
	 * @since BuddyBoss 3.8.3
	 */
	const COMMENT_TREE_CACHE_VERSION = 5;

	/**
	 * Most comments kept in the loaded-comments list of a request, see bb_get_loaded_comment_ids().
	 *
	 * @since BuddyBoss 3.8.3
	 */
	const LOADED_COMMENTS_LIMIT = 10000;

	/**
	 * Comments loaded by get_activity_comments() in this request, grouped by root activity.
	 *
	 * Per-comment lookups made while the comments are rendered (child counts, reactions,
	 * suspended content) use it to load the data of every loaded comment in one query.
	 *
	 * @since BuddyBoss 3.8.3
	 * @var array Root activity ID => array( comment ID => comment object ).
	 */
	protected static $bb_loaded_comments = array();

	/**
	 * Root activity ID of each comment in self::$bb_loaded_comments.
	 *
	 * @since BuddyBoss 3.8.3
	 * @var int[] Comment ID => root activity ID.
	 */
	protected static $bb_loaded_comment_roots = array();

	/**
	 * Comments whose child counts were already looked up in bulk in this request.
	 *
	 * @since BuddyBoss 3.8.3
	 * @var bool[] Comment ID => true.
	 */
	protected static $bb_children_count_primed = array();

	/**
	 * Whether the comment query being filtered builds a tree cached for every viewer.
	 *
	 * @since BuddyBoss 3.8.3
	 * @var bool
	 */
	protected static $bb_building_shared_tree = false;

	/**
	 * Child counts of comments counted for the current viewer in this request, when counts
	 * are not the same for every viewer (see bb_comment_counts_are_shared()).
	 *
	 * @since BuddyBoss 3.8.3
	 * @var array User ID => array( comment ID => counts ).
	 */
	protected static $bb_viewer_children_counts = array();

	/**
	 * Comments whose child counts were already looked up in bulk for a viewer in this request.
	 *
	 * @since BuddyBoss 3.8.3
	 * @var array User ID => array( comment ID => true ).
	 */
	protected static $bb_viewer_children_count_primed = array();

	/** Properties ************************************************************/

	/**
	 * ID of the activity item.
	 *
	 * @since BuddyPress 1.0.0
	 * @var int
	 */
	var $id;

	/**
	 * ID of the associated item.
	 *
	 * @since BuddyPress 1.0.0
	 * @var int
	 */
	var $item_id;

	/**
	 * ID of the associated secondary item.
	 *
	 * @since BuddyPress 1.0.0
	 * @var int
	 */
	var $secondary_item_id;

	/**
	 * ID of user associated with the activity item.
	 *
	 * @since BuddyPress 1.0.0
	 * @var int
	 */
	var $user_id;

	/**
	 * The primary URL for the activity in RSS feeds.
	 *
	 * @since BuddyPress 1.0.0
	 * @var string
	 */
	var $primary_link;

	/**
	 * BuddyPress component the activity item relates to.
	 *
	 * @since BuddyPress 1.2.0
	 * @var string
	 */
	var $component;

	/**
	 * Activity type, eg 'new_blog_post'.
	 *
	 * @since BuddyPress 1.2.0
	 * @var string
	 */
	var $type;

	/**
	 * Description of the activity, eg 'Alex updated his profile.'.
	 *
	 * @since BuddyPress 1.2.0
	 * @var string
	 */
	var $action;

	/**
	 * The post title of the activity item.
	 *
	 * @since BuddyBoss 2.13.0
	 * @var string
	 */
	var $post_title;

	/**
	 * The content of the activity item.
	 *
	 * @since BuddyPress 1.2.0
	 * @var string
	 */
	var $content;

	/**
	 * The date the activity item was recorded, in 'Y-m-d h:i:s' format.
	 *
	 * @since BuddyPress 1.0.0
	 * @var string
	 */
	var $date_recorded;

	/**
	 * The date the activity item was recorded, in 'Y-m-d h:i:s' format.
	 *
	 * @since BuddyBoss 2.8.20
	 * @var string
	 */
	var $date_updated;

	/**
	 * Whether the item should be hidden in sitewide streams.
	 *
	 * @since BuddyPress 1.1.0
	 * @var int
	 */
	var $hide_sitewide = 0;

	/**
	 * Node boundary start for activity or activity comment.
	 *
	 * @since BuddyPress 1.5.0
	 * @var int
	 */
	var $mptt_left;

	/**
	 * Node boundary end for activity or activity comment.
	 *
	 * @since BuddyPress 1.5.0
	 * @var int
	 */
	var $mptt_right;

	/**
	 * Whether this item is marked as spam.
	 *
	 * @since BuddyPress 1.6.0
	 * @var int
	 */
	var $is_spam;

	/**
	 * Privacy of the activity, eg 'public'.
	 *
	 * @since BuddyBoss 1.0.0
	 * @var string
	 */
	var $privacy;

	/**
	 * Error holder.
	 *
	 * @since BuddyPress 2.6.0
	 *
	 * @var WP_Error
	 */
	public $errors;

	/**
	 * Error type to return. Either 'bool' or 'wp_error'.
	 *
	 * @since BuddyPress 2.6.0
	 *
	 * @var string
	 */
	public $error_type = 'bool';

	/**
	 * Status of the current item.
	 *
	 * @since BuddyBoss 2.6.10
	 *
	 * @var string
	 */
	public $status;

	/**
	 * Constructor method.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param int|bool $id Optional. The ID of a specific activity item.
	 */
	public function __construct( $id = false ) {
		// Instantiate errors object.
		$this->errors = new WP_Error();

		if ( ! empty( $id ) ) {
			$this->id = (int) $id;
			$this->populate();
		}
	}

	/**
	 * Populate the object with data about the specific activity item.
	 *
	 * @since BuddyPress 1.0.0
	 */
	public function populate() {
		global $wpdb;

		$row = wp_cache_get( $this->id, 'bp_activity' );

		if ( false === $row ) {
			$bp  = bboss();
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$bp->activity->table_name} WHERE id = %d", $this->id ) );

			wp_cache_set( $this->id, $row, 'bp_activity' );
		}

		if ( empty( $row ) ) {
			$this->id = 0;
			return;
		}

		/**
		 * Pre validate the activity before fetch.
		 *
		 * @since BuddyBoss 1.5.6
		 *
		 * @param boolean $validate Whether to check the activity is valid or not.
		 * @param object  $row      Activity object.
		 */
		$validate = apply_filters( 'bp_activity_activity_pre_validate', true, $row );

		if ( empty( $validate ) ) {
			$this->id = 0;
			return;
		}

		$this->id                = (int) $row->id;
		$this->item_id           = (int) $row->item_id;
		$this->secondary_item_id = (int) $row->secondary_item_id;
		$this->user_id           = (int) $row->user_id;
		$this->primary_link      = $row->primary_link;
		$this->component         = $row->component;
		$this->type              = $row->type;
		$this->action            = $row->action;
		$this->post_title        = ! empty( $row->post_title ) ? $row->post_title : '';
		$this->content           = $row->content;
		$this->date_recorded     = $row->date_recorded;
		$this->date_updated      = $row->date_updated;
		$this->hide_sitewide     = (int) $row->hide_sitewide;
		$this->mptt_left         = (int) $row->mptt_left;
		$this->mptt_right        = (int) $row->mptt_right;
		$this->is_spam           = (int) $row->is_spam;
		$this->privacy           = $row->privacy;
		$this->status            = $row->status;

		// Generate dynamic 'action' when possible.
		if ( ! empty( $row->action ) ) {
			$this->action = $row->action;

			// Provide a fallback to avoid PHP notices.
		} else {
			$this->action = '';
		}
	}

	/**
	 * Save the activity item to the database.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @return WP_Error|bool True on success.
	 */
	public function save() {
		global $wpdb;

		$bp = bboss();

		$this->id                = apply_filters_ref_array( 'bp_activity_id_before_save', array( $this->id, &$this ) );
		$this->item_id           = apply_filters_ref_array( 'bp_activity_item_id_before_save', array( $this->item_id, &$this ) );
		$this->secondary_item_id = apply_filters_ref_array( 'bp_activity_secondary_item_id_before_save', array( $this->secondary_item_id, &$this ) );
		$this->user_id           = apply_filters_ref_array( 'bp_activity_user_id_before_save', array( $this->user_id, &$this ) );
		$this->primary_link      = ! empty( $this->primary_link ) ? apply_filters_ref_array( 'bp_activity_primary_link_before_save', array( $this->primary_link, &$this ) ) : '';
		$this->component         = apply_filters_ref_array( 'bp_activity_component_before_save', array( $this->component, &$this ) );
		$this->type              = apply_filters_ref_array( 'bp_activity_type_before_save', array( $this->type, &$this ) );
		$this->action            = ! empty( $this->action ) ? apply_filters_ref_array( 'bp_activity_action_before_save', array( $this->action, &$this ) ) : '';
		$this->post_title        = ! empty( $this->post_title ) ? apply_filters_ref_array( 'bb_activity_post_title_before_save', array( $this->post_title, &$this ) ) : '';
		$this->content           = ! empty( $this->content ) ? apply_filters_ref_array( 'bp_activity_content_before_save', array( $this->content, &$this ) ) : '';
		$this->date_recorded     = apply_filters_ref_array( 'bp_activity_date_recorded_before_save', array( $this->date_recorded, &$this ) );
		$this->date_updated      = apply_filters_ref_array( 'bp_activity_date_updated_before_save', array( $this->date_updated, &$this ) );
		$this->hide_sitewide     = apply_filters_ref_array( 'bp_activity_hide_sitewide_before_save', array( $this->hide_sitewide, &$this ) );
		$this->mptt_left         = apply_filters_ref_array( 'bp_activity_mptt_left_before_save', array( $this->mptt_left, &$this ) );
		$this->mptt_right        = apply_filters_ref_array( 'bp_activity_mptt_right_before_save', array( $this->mptt_right, &$this ) );
		$this->is_spam           = apply_filters_ref_array( 'bp_activity_is_spam_before_save', array( $this->is_spam, &$this ) );
		$this->privacy           = apply_filters_ref_array( 'bp_activity_privacy_before_save', array( $this->privacy, &$this ) );
		$this->status            = apply_filters_ref_array( 'bb_activity_status_before_save', array( $this->status, &$this ) );
		$this->title_required    = isset( $this->title_required ) ? apply_filters_ref_array( 'bb_activity_title_required_before_save', array( $this->title_required, &$this ) ) : bboss_is_activity_post_title_enabled();

		/**
		 * Fires before the current activity item gets saved.
		 *
		 * Please use this hook to filter the properties above. Each part will be passed in.
		 *
		 * @since BuddyPress 1.0.0
		 *
		 * @param BBoss_Activity_Activity $this Current instance of the activity item being saved. Passed by reference.
		 */
		do_action_ref_array( 'bp_activity_before_save', array( &$this ) );

		if ( 'wp_error' === $this->error_type && $this->errors->get_error_code() ) {
			return $this->errors;
		}

		if ( empty( $this->component ) || empty( $this->type ) ) {
			if ( 'bool' === $this->error_type ) {
				return false;
			} else {
				if ( empty( $this->component ) ) {
					$this->errors->add( 'bp_activity_missing_component' );
				} else {
					$this->errors->add( 'bp_activity_missing_type' );
				}

				return $this->errors;
			}
		}

		if ( $this->title_required ) {
			$validate_post_title = bboss_validate_activity_post_title( $this->post_title, $this );
			if ( ! $validate_post_title['valid'] ) {
				$this->errors->add( 'bb_activity_invalid_post_title', $validate_post_title['message'] );
				return $this->errors;
			}
			$this->post_title = bboss_activity_strip_post_title( $this->post_title );
		}

		$prev_activity_status = '';
		// If we have an existing ID, update the activity item, otherwise insert it.
		if ( ! empty( $this->id ) ) {
			$prev_activity_status = self::bb_get_activity_status( $this->id );

			$q = $wpdb->prepare( "UPDATE {$bp->activity->table_name} SET user_id = %d, component = %s, type = %s, action = %s, post_title = %s, content = %s, primary_link = %s, date_recorded = %s, date_updated = %s, item_id = %d, secondary_item_id = %d, hide_sitewide = %d, is_spam = %d, privacy = %s, status = %s WHERE id = %d", $this->user_id, $this->component, $this->type, $this->action, $this->post_title, $this->content, $this->primary_link, $this->date_recorded, $this->date_updated, $this->item_id, $this->secondary_item_id, $this->hide_sitewide, $this->is_spam, $this->privacy, $this->status, $this->id );
		} else {
			$q = $wpdb->prepare( "INSERT INTO {$bp->activity->table_name} ( user_id, component, type, action, post_title, content, primary_link, date_recorded, date_updated, item_id, secondary_item_id, hide_sitewide, is_spam, privacy, status ) VALUES ( %d, %s, %s, %s, %s, %s, %s, %s, %s, %d, %d, %d, %d, %s, %s )", $this->user_id, $this->component, $this->type, $this->action, $this->post_title, $this->content, $this->primary_link, $this->date_recorded, $this->date_updated, $this->item_id, $this->secondary_item_id, $this->hide_sitewide, $this->is_spam, $this->privacy, $this->status );
		}

		if ( false === $wpdb->query( $q ) ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- $q is the return of $wpdb->prepare() in either branch above (activity table name from buddypress()->activity, every value bound as %d/%s).
			return false;
		}

		// If this is a new activity item, set the $id property.
		if ( empty( $this->id ) ) {
			$this->id = $wpdb->insert_id;

			// If an existing activity item, prevent any changes to the content generating new @mention notifications.
		// @bbwt-com-start paid-activity-features
		} elseif (
			bboss_get_activity_scheduled_status() === $prev_activity_status &&
			bboss_get_activity_published_status() === $this->status
		) {
			add_filter( 'bp_activity_at_name_do_notifications', '__return_true' );
		// @bbwt-com-end paid-activity-features
		} elseif ( ! in_array(
			$this->privacy,
			array(
				'media',
				// @bbwt-com-start addons-media
				'video',
				'document',
				// @bbwt-com-end addons-media
			),
			true
		) ) {
			add_filter( 'bp_activity_at_name_do_notifications', '__return_false' );
		}

		bboss_activity_update_date_updated_and_clear_cache( $this, $this->date_updated );

		/**
		 * Fires after an activity item has been saved to the database.
		 *
		 * @since BuddyPress 1.0.0
		 *
		 * @param BBoss_Activity_Activity $this Current instance of activity item being saved. Passed by reference.
		 */
		do_action_ref_array( 'bp_activity_after_save', array( &$this ) );

		return true;
	}

	/** Static Methods ***************************************************/

	/**
	 * Get activity items, as specified by parameters.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyPress 2.4.0 Introduced the `$fields` parameter.
	 * @since BuddyPress 2.9.0 Introduced the `$order_by` parameter.
	 * @since BuddyBoss 3.7.1 Site-wide visibility of a listed comment also requires the item it belongs to be visible.
	 *
	 * @see BBoss_Activity_Activity::get_filter_sql() for a description of the
	 *      'filter' parameter.
	 * @see WP_Meta_Query::queries for a description of the 'meta_query'
	 *      parameter format.
	 *
	 * @param array $args {
	 *     An array of arguments. All items are optional.
	 *     @type int          $page              Which page of results to fetch. Using page=1 without per_page will result
	 *                                           in no pagination. Default: 1.
	 *     @type int|bool     $per_page          Number of results per page. Default: 25.
	 *     @type int|bool     $max               Maximum number of results to return. Default: false (unlimited).
	 *     @type string       $fields            Activity fields to return. Pass 'ids' to get only the activity IDs.
	 *                                           'all' returns full activity objects.
	 *     @type string       $sort              ASC or DESC. Default: 'DESC'.
	 *     @type string       $order_by          Column to order results by.
	 *     @type array        $exclude           Array of activity IDs to exclude. Default: false.
	 *     @type array        $in                Array of ids to limit query by (IN). Default: false.
	 *     @type array        $meta_query        Array of meta_query conditions. See WP_Meta_Query::queries.
	 *     @type array        $date_query        Array of date_query conditions. See first parameter of
	 *                                           WP_Date_Query::__construct().
	 *     @type array        $filter_query      Array of advanced query conditions. See BBoss_Activity_Query::__construct().
	 *     @type string|array $scope             Pre-determined set of activity arguments.
	 *     @type array        $filter            See BBoss_Activity_Activity::get_filter_sql().
	 *     @type string       $search_terms      Limit results by a search term. Default: false.
	 *     @type string       $privacy           Limit results by a privacy. Default: public.
	 *     @type bool         $display_comments  Whether to include activity comments. Default: false.
	 *     @type bool         $show_hidden       Whether to show items marked hide_sitewide. Default: false.
	 *     @type string       $spam              Spam status. Default: 'ham_only'.
	 *     @type bool         $update_meta_cache Whether to pre-fetch metadata for queried activity items. Default: true.
	 *     @type string|bool  $count_total       If true, an additional DB query is run to count the total activity items
	 *                                           for the query. Default: false.
	 * }
	 * @return array The array returned has two keys:
	 *               - 'total' is the count of located activities
	 *               - 'activities' is an array of the located activities
	 */
	public static function get( $args = array() ) {
		global $wpdb;

		$function_args = func_get_args();

		// Backward compatibility with old method of passing arguments.
		if ( ! is_array( $args ) || count( $function_args ) > 1 ) {
			/* translators: 1: method name, 2: file path. */
			_deprecated_argument( __METHOD__, '1.6', sprintf( esc_html__( 'Arguments passed to %1$s should be in an associative array. See the inline documentation at %2$s for more details.', 'buddyboss' ), __METHOD__, __FILE__ ) );

			$old_args_keys = array(
				0  => 'max',
				1  => 'page',
				2  => 'per_page',
				3  => 'sort',
				4  => 'search_terms',
				5  => 'filter',
				6  => 'display_comments',
				7  => 'show_hidden',
				8  => 'exclude',
				9  => 'in',
				10 => 'spam',
			);

			$args = bboss_core_parse_args_array( $old_args_keys, $function_args );
		}

		$bp = bboss();
		$r  = bboss_parse_args(
			$args,
			array(
				'page'              => 1,               // The current page.
				'per_page'          => 25,              // Activity items per page.
				'max'               => false,           // Max number of items to return.
				'fields'            => 'all',           // Fields to include.
				'sort'              => 'DESC',          // ASC or DESC.
				'order_by'          => 'date_recorded', // Column to order by.
				'exclude'           => false,           // Array of ids to exclude.
				'in'                => false,           // Array of ids to limit query by (IN).
				'meta_query'        => false,           // Filter by activitymeta.
				'date_query'        => false,           // Filter by date.
				'filter_query'      => false,           // Advanced filtering - see BP_Activity_Query.
				'filter'            => false,           // See self::get_filter_sql().
				'scope'             => false,           // Preset activity arguments.
				'search_terms'      => false,           // Terms to search by.
				'privacy'           => false,           // public, loggedin, onlyme, friends, media.
				'display_comments'  => false,           // Whether to include activity comments.
				'show_hidden'       => false,           // Show items marked hide_sitewide.
				'spam'              => 'ham_only',      // Spam status.
				'update_meta_cache' => true,            // Whether or not to update meta cache.
				'count_total'       => false,           // Whether or not to use count_total.
				'status'            => false,           // Filter by status.
			),
			'bb_get_activities'
		);

		// Select conditions.
		$select_sql = 'SELECT DISTINCT a.id';

		$from_sql = " FROM {$bp->activity->table_name} a";

		$join_sql = '';

		// Where conditions.
		$where_conditions = array();

		// Excluded types.
		$excluded_types = array();

		if (
			! empty( $r['scope'] ) &&
			'unanswered' === $r['scope']
		) {
			if ( bboss_is_rest() ) {
				global $bb_rest_request;
				$r['scope'] = BBoss_REST_Activity_Endpoint::bp_rest_activity_default_scope(
					'all',
					( $bb_rest_request['user_id'] ? $bb_rest_request['user_id'] : 0 ),
					( $bb_rest_request['group_id'] ? $bb_rest_request['group_id'] : 0 ),
					isset( $bb_rest_request['component'] ) ? $bb_rest_request['component'] : '',
					( $bb_rest_request['primary_id'] ? $bb_rest_request['primary_id'] : 0 )
				);
			} else {
				$r['scope'] = bboss_activity_default_scope();
			}

			// Ensure filter array is initialized.
			if ( ! isset( $r['filter'] ) || ! is_array( $r['filter'] ) ) {
				$r['filter'] = array();
			}

			// Set the flag for unanswered activities.
			$r['filter']['unanswered_only'] = true;
		}

		// Scope takes precedence.
		if ( ! empty( $r['scope'] ) ) {
			$scope_query = self::get_scope_query_sql( $r['scope'], $r );

			// Add our SQL conditions if matches were found.
			if ( ! empty( $scope_query['sql'] ) ) {
				$where_conditions['scope_query_sql'] = $scope_query['sql'];
			}

			// Override some arguments if needed.
			if ( ! empty( $scope_query['override'] ) ) {
				$r = array_replace_recursive( $r, $scope_query['override'] );
			}

			// Advanced filtering.
		} elseif ( ! empty( $r['filter_query'] ) ) {
			$filter_query = new BBoss_Activity_Query( $r['filter_query'] );
			$sql          = $filter_query->get_sql();
			if ( ! empty( $sql ) ) {
				$where_conditions['filter_query_sql'] = $sql;
			}
		}

		if ( isset( $r['filter'] ) && is_array( $r['filter'] ) && ! empty( $r['order_by'] ) ) {
			$r['filter']['since_date_column'] = $r['order_by'];
		}

		// Regular filtering.
		if ( $r['filter'] && $filter_sql = self::get_filter_sql( $r['filter'] ) ) {
			$where_conditions['filter_sql'] = $filter_sql;
		}

		// Spam.
		if ( 'ham_only' == $r['spam'] ) {
			$where_conditions['spam_sql'] = 'a.is_spam = 0';
		} elseif ( 'spam_only' == $r['spam'] ) {
			$where_conditions['spam_sql'] = 'a.is_spam = 1';
		}

		// Searching.
		if ( $r['search_terms'] ) {
			$search_terms_like              = '%' . bboss_esc_like( $r['search_terms'] ) . '%';
			$where_conditions['search_sql'] = $wpdb->prepare( 'ExtractValue( a.content, "//text()" ) LIKE %s OR a.post_title LIKE %s', $search_terms_like, $search_terms_like );

			// Forum topic and reply activity is stored slashed (bbPress adds slashes to its excerpts so that the
			// stripslashes_deep() on display gives the text back), while other activity is stored as typed.
			// When the term has a quote or a backslash, match the slashed form too.
			$search_terms_slashed = wp_slash( $r['search_terms'] );
			if ( $search_terms_slashed !== $r['search_terms'] ) {
				$where_conditions['search_sql'] .= $wpdb->prepare( ' OR ExtractValue( a.content, "//text()" ) LIKE %s', '%' . bboss_esc_like( $search_terms_slashed ) . '%' );
			}

			// Allow search CPT's post title in the activity feed.
			$join_sql                       .= "LEFT JOIN {$bp->activity->table_name_meta} m ON ( m.activity_id = a.id )";
			$where_conditions['search_sql'] .= $wpdb->prepare( ' OR ( m.meta_key = %s AND m.meta_value LIKE %s ) ', 'post_title', $search_terms_like );

			/**
			 * Filters whether or not to include users for search parameters.
			 *
			 * @since BuddyPress 3.0.0
			 *
			 * @param bool $value Whether or not to include user search. Default false.
			 */
			if ( apply_filters( 'bp_activity_get_include_user_search', false ) ) {
				$user_search = get_user_by( 'slug', $r['search_terms'] );
				if ( false !== $user_search ) {
					$user_id                         = $user_search->ID;
					$where_conditions['search_sql'] .= $wpdb->prepare( ' OR a.user_id = %d', $user_id );
				}
			}

			$where_conditions['search_sql'] = ' ( ' . $where_conditions['search_sql'] . ' ) ';
		}

		// Sorting.
		$sort = $r['sort'];
		if ( $sort != 'ASC' && $sort != 'DESC' ) {
			$sort = 'DESC';
		}

		switch ( $r['order_by'] ) {
			case 'id':
			case 'user_id':
			case 'component':
			case 'type':
			case 'action':
			case 'content':
			case 'primary_link':
			case 'item_id':
			case 'secondary_item_id':
			case 'date_recorded':
			case 'date_updated':
			case 'hide_sitewide':
			case 'mptt_left':
			case 'mptt_right':
			case 'is_spam':
				break;

			case 'in':
				$r['order_by'] = 'in';
				break;

			default:
				$r['order_by'] = 'date_recorded';
				break;
		}
		$order_by = 'a.' . $r['order_by'];

		// Support order by fields for generally.
		if ( ! empty( $r['in'] ) && 'in' === $r['order_by'] ) {
			$order_by = 'FIELD(a.id, ' . implode( ',', wp_parse_id_list( $r['in'] ) ) . ')';
			$sort     = '';
		}

		// @bbwt-com-start paid-activity-features
		/**
		 * Filters the pinned activity id for this query.
		 *
		 * The returned id (0 = none) is floated to the top of the results via a
		 * CASE-based ORDER BY and OR'd into the filter WHERE so it survives
		 * filtering. The Pinned Posts add-on supplies this from the feed's
		 * `pin_type`; with no provider the default 0 leaves ordering unchanged.
		 *
		 * @since BuddyBoss 3.4.0
		 *
		 * @param int   $pinned_id Pinned activity id. Default 0.
		 * @param array $r         Parsed query arguments.
		 */
		$pinned_id = (int) apply_filters( 'bb_activity_get_pinned_id', 0, $r );

		if ( ! empty( $pinned_id ) ) {
			$order_by = $wpdb->prepare( 'CASE WHEN a.id = %d THEN 1 ELSE 0 END DESC, ', $pinned_id ) . $order_by;
			if ( ! empty( $where_conditions['filter_sql'] ) ) {
				$where_conditions['filter_sql'] = '(' . $where_conditions['filter_sql'] . ' OR ' . $wpdb->prepare( 'a.id = %d', $pinned_id ) . ')';
			}
		}
		$r['pinned_id'] = $pinned_id;
		// @bbwt-com-end paid-activity-features

		// Hide Hidden Items?
		if ( ! $r['show_hidden'] ) {
			// Comments are only listed on their own outside threaded mode; check their item there (PROD-10649).
			if ( false !== $r['display_comments'] && 'threaded' !== $r['display_comments'] ) {
				$where_conditions['hidden_sql'] = self::get_visible_sitewide_sql( 'a' );
			} else {
				$where_conditions['hidden_sql'] = 'a.hide_sitewide = 0';
			}
		}

		// Exclude specified items.
		if ( ! empty( $r['exclude'] ) ) {
			$exclude                     = implode( ',', wp_parse_id_list( $r['exclude'] ) );
			$where_conditions['exclude'] = "a.id NOT IN ({$exclude})";
		}

		// The specific ids to which you want to limit the query.
		if ( ! empty( $r['in'] ) ) {
			$in                     = implode( ',', wp_parse_id_list( $r['in'] ) );
			$where_conditions['in'] = "a.id IN ({$in})";
		}

		// The filter activities by their privacy.
		if ( ! empty( $r['privacy'] ) ) {
			$privacy_values              = (array) $r['privacy'];
			$privacy_placeholders        = implode( ', ', array_fill( 0, count( $privacy_values ), '%s' ) );
			// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $privacy_placeholders is a list of %s tokens; values are passed as prepare() args.
			$where_conditions['privacy'] = $wpdb->prepare( "a.privacy IN ({$privacy_placeholders})", $privacy_values );
		}

		// Check the status of items.
		if ( ! empty( $r['status'] ) ) {
			if ( is_array( $r['status'] ) ) {
				$status_values              = $r['status'];
				$status_placeholders        = implode( ', ', array_fill( 0, count( $status_values ), '%s' ) );
				// phpcs:ignore WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- $status_placeholders is a list of %s tokens; values are passed as prepare() args.
				$where_conditions['status'] = $wpdb->prepare( "a.status IN ({$status_placeholders})", $status_values );
			} else {
				$where_conditions['status'] = $wpdb->prepare( 'a.status = %s', $r['status'] );
			}
		}

		// Process meta_query into SQL.
		$meta_query_sql = self::get_meta_query_sql( $r['meta_query'] );

		if ( ! empty( $meta_query_sql['join'] ) ) {
			$join_sql .= $meta_query_sql['join'];
		}

		if ( ! empty( $meta_query_sql['where'] ) ) {
			$where_conditions[] = $meta_query_sql['where'];
		}

		// Process date_query into SQL.
		$date_query_sql = self::get_date_query_sql( $r['date_query'] );

		if ( ! empty( $date_query_sql ) ) {
			$where_conditions['date'] = $date_query_sql;
		}

		// Alter the query based on whether we want to show activity item
		// comments in the stream like normal comments or threaded below
		// the activity.
		if ( false === $r['display_comments'] || 'threaded' === $r['display_comments'] ) {
			$excluded_types[] = 'activity_comment';
		}

		// Exclude 'last_activity' items unless the 'action' filter has
		// been explicitly set.
		if ( empty( $r['filter']['object'] ) ) {
			$excluded_types[] = 'last_activity';
		}

		// Build the excluded type sql part.
		if ( ! empty( $excluded_types ) ) {
			$not_in                             = "'" . implode( "', '", esc_sql( $excluded_types ) ) . "'";
			$where_conditions['excluded_types'] = "a.type NOT IN ({$not_in})";
		}

		// Remove forums activity while component is disabled.
		if ( ! function_exists( 'bboss_forums' ) || ! bboss_is_active( 'forums' ) ) {
			$not_in_type                                = "'" . implode( "', '", esc_sql( array( 'bbp_topic_create', 'bbp_reply_create' ) ) ) . "'";
			$where_conditions['exclude_forum_activity'] = "a.type NOT IN ({$not_in_type})";
		}

		// Remove groups activity while component is disabled.
		if ( ! bboss_is_active( 'groups' ) ) {
			$not_in_type                                 = "'" . implode( "', '", esc_sql( array( 'groups' ) ) ) . "'";
			$where_conditions['exclude_groups_activity'] = "a.component NOT IN ({$not_in_type})";
		}

		/**
		 * Filters the MySQL WHERE conditions for the Activity items get method.
		 *
		 * @since BuddyPress 1.9.0
		 *
		 * @param array  $where_conditions Current conditions for MySQL WHERE statement.
		 * @param array  $r                Parsed arguments passed into method.
		 * @param string $select_sql       Current SELECT MySQL statement at point of execution.
		 * @param string $from_sql         Current FROM MySQL statement at point of execution.
		 * @param string $join_sql         Current INNER JOIN MySQL statement at point of execution.
		 */
		$where_conditions = apply_filters( 'bp_activity_get_where_conditions', $where_conditions, $r, $select_sql, $from_sql, $join_sql );

		// Join the where conditions together.
		$where_sql = 'WHERE ' . join( ' AND ', $where_conditions );

		/**
		 * Filter the MySQL JOIN clause for the main activity query.
		 *
		 * @since BuddyPress 2.5.0
		 *
		 * @param string $join_sql   JOIN clause.
		 * @param array  $r          Method parameters.
		 * @param string $select_sql Current SELECT MySQL statement.
		 * @param string $from_sql   Current FROM MySQL statement.
		 * @param string $where_sql  Current WHERE MySQL statement.
		 */
		$join_sql = apply_filters( 'bp_activity_get_join_sql', $join_sql, $r, $select_sql, $from_sql, $where_sql );

		// Sanitize page and per_page parameters.
		$page     = absint( $r['page'] );
		$per_page = absint( $r['per_page'] );

		$retval = array(
			'activities'     => null,
			'total'          => null,
			'has_more_items' => null,
		);

		/**
		 * Filters if BuddyPress should use legacy query structure over current structure for version 2.0+.
		 *
		 * It is not recommended to use the legacy structure, but allowed to if needed.
		 *
		 * @since BuddyPress 2.0.0
		 *
		 * @param bool                 $value Whether to use legacy structure or not.
		 * @param BBoss_Activity_Activity $value Current method being called.
		 * @param array                $r     Parsed arguments passed into method.
		 */
		if ( apply_filters( 'bp_use_legacy_activity_query', false, __METHOD__, $r ) ) {

			// Legacy queries joined against the user table.
			$select_sql = 'SELECT DISTINCT a.*, u.user_email, u.user_nicename, u.user_login, u.display_name';
			$from_sql   = " FROM {$bp->activity->table_name} a LEFT JOIN {$wpdb->users} u ON a.user_id = u.ID";
			if ( ! empty( $page ) && ! empty( $per_page ) ) {
				$pag_sql = $wpdb->prepare( 'LIMIT %d, %d', absint( ( $page - 1 ) * $per_page ), $per_page );

				/** This filter is documented in bboss-activity/bp-activity-classes.php */
				$activity_sql = apply_filters( 'bp_activity_get_user_join_filter', "{$select_sql} {$from_sql} {$join_sql} {$where_sql} ORDER BY a.date_recorded {$sort}, a.id {$sort} {$pag_sql}", $select_sql, $from_sql, $where_sql, $sort, $pag_sql );
			} else {
				$pag_sql = '';

				/**
				 * Filters the legacy MySQL query statement so plugins can alter before results are fetched.
				 *
				 * @since BuddyPress 1.5.0
				 *
				 * @param string $value      Concatenated MySQL statement pieces to be query results with for legacy query.
				 * @param string $select_sql Final SELECT MySQL statement portion for legacy query.
				 * @param string $from_sql   Final FROM MySQL statement portion for legacy query.
				 * @param string $where_sql  Final WHERE MySQL statement portion for legacy query.
				 * @param string $sort       Final sort direction for legacy query.
				 */
				$activity_sql = apply_filters( 'bp_activity_get_user_join_filter', "{$select_sql} {$from_sql} {$join_sql} {$where_sql} ORDER BY a.date_recorded {$sort}, a.id {$sort}", $select_sql, $from_sql, $where_sql, $sort, $pag_sql );
			}

			/*
			 * Queries that include 'last_activity' are cached separately,
			 * since they are generally much less long-lived.
			 */
			if ( preg_match( '/a\.type NOT IN \([^\)]*\'last_activity\'[^\)]*\)/', $activity_sql ) ) {
				$cache_group = 'bp_activity';
			} else {
				$cache_group = 'bp_activity_with_last_activity';
			}

			$activities = $wpdb->get_results( $activity_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- documented filters bp_activity_get_user_join_filter / bp_activity_get_where_conditions / bp_activity_get_join_sql; as built in get(): table names from buddypress()->activity / $wpdb->users, scope/filter clauses from get_scope_query_sql()/get_filter_sql() (ids via wp_parse_id_list(), strings via prepare %s in get_in_operator_sql()), search LIKE %s-prepared via bp_esc_like(), exclude/in ids via wp_parse_id_list(), privacy/status %s lists prepared, excluded types esc_sql()'d, meta/date query from WP_Meta_Query/BP_Date_Query, sort ASC/DESC only, LIMIT %d-prepared.

			// Integer casting for legacy activity query.
			foreach ( (array) $activities as $i => $ac ) {
				$activities[ $i ]->id                = (int) $ac->id;
				$activities[ $i ]->item_id           = (int) $ac->item_id;
				$activities[ $i ]->secondary_item_id = (int) $ac->secondary_item_id;
				$activities[ $i ]->user_id           = (int) $ac->user_id;
				$activities[ $i ]->hide_sitewide     = (int) $ac->hide_sitewide;
				$activities[ $i ]->mptt_left         = (int) $ac->mptt_left;
				$activities[ $i ]->mptt_right        = (int) $ac->mptt_right;
				$activities[ $i ]->is_spam           = (int) $ac->is_spam;
			}
		} else {
			// Query first for activity IDs.
			$activity_ids_sql = "{$select_sql} {$from_sql} {$join_sql} {$where_sql} ORDER BY {$order_by} {$sort}, a.id {$sort}";

			if ( ! empty( $per_page ) && ! empty( $page ) ) {
				// We query for $per_page + 1 items in order to
				// populate the has_more_items flag.
				$activity_ids_sql .= $wpdb->prepare( ' LIMIT %d, %d', absint( ( $page - 1 ) * $per_page ), $per_page + 1 );
			}

			/**
			 * Filters the paged activities MySQL statement.
			 *
			 * @since BuddyPress 2.0.0
			 *
			 * @param string $activity_ids_sql MySQL statement used to query for Activity IDs.
			 * @param array  $r                Array of arguments passed into method.
			 */
			$activity_ids_sql = apply_filters( 'bp_activity_paged_activities_sql', $activity_ids_sql, $r );

			/*
			 * Queries that include 'last_activity' are cached separately,
			 * since they are generally much less long-lived.
			 */
			if ( preg_match( '/a\.type NOT IN \([^\)]*\'last_activity\'[^\)]*\)/', $activity_ids_sql ) ) {
				$cache_group = 'bp_activity';
			} else {
				$cache_group = 'bp_activity_with_last_activity';
			}

			$cached = bboss_core_get_incremented_cache( $activity_ids_sql, $cache_group );
			if ( false === $cached ) {
				$activity_ids = $wpdb->get_col( $activity_ids_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- documented filters bp_activity_paged_activities_sql / bp_activity_get_where_conditions / bp_activity_get_join_sql; as built in get(): table names from buddypress()->activity / $wpdb->users, scope/filter clauses from get_scope_query_sql()/get_filter_sql() (ids via wp_parse_id_list(), strings via prepare %s in get_in_operator_sql()), search LIKE %s-prepared via bp_esc_like(), exclude/in ids via wp_parse_id_list(), privacy/status %s lists prepared, excluded types esc_sql()'d, meta/date query from WP_Meta_Query/BP_Date_Query, ORDER BY column whitelisted (FIELD() ids via wp_parse_id_list(), any single id %d-prepared), sort ASC/DESC only, LIMIT %d-prepared.
				bboss_core_set_incremented_cache( $activity_ids_sql, $cache_group, $activity_ids );
			} else {
				$activity_ids = $cached;
			}

			$retval['has_more_items'] = ! empty( $per_page ) && count( $activity_ids ) > $per_page;

			// If we've fetched more than the $per_page value, we
			// can discard the extra now.
			if ( ! empty( $per_page ) && count( $activity_ids ) === $per_page + 1 ) {
				array_pop( $activity_ids );
			}

			if ( 'ids' === $r['fields'] ) {
				$activities = array_map( 'intval', $activity_ids );
			} else {
				$activities = self::get_activity_data( $activity_ids );
			}
		}

		if ( 'ids' !== $r['fields'] ) {
			// Get the fullnames of users so we don't have to query in the loop.
			$activities = self::append_user_fullnames( $activities );

			// Get activity meta.
			$activity_ids = array();
			foreach ( (array) $activities as $activity ) {
				$activity_ids[] = $activity->id;
			}

			if ( ! empty( $activity_ids ) && $r['update_meta_cache'] ) {
				bboss_activity_update_meta_cache( $activity_ids );
			}

			if ( $activities && $r['display_comments'] ) {
				$activities = self::append_comments( $activities, self::bb_get_comments_spam_status( $r ), true );
			}

			// Pre-fetch data associated with activity users and other objects.
			self::prefetch_object_data( $activities );

			// Generate action strings.
			$activities = self::generate_action_strings( $activities );
		}

		$retval['activities'] = $activities;

		// If $max is set, only return up to the max results.
		if ( ! empty( $r['count_total'] ) ) {

			/**
			 * Filters the total activities MySQL statement.
			 *
			 * @since BuddyPress 1.5.0
			 *
			 * @param string $value     MySQL statement used to query for total activities.
			 * @param string $where_sql MySQL WHERE statement portion.
			 * @param string $sort      Sort direction for query.
			 */
			$total_activities_sql = apply_filters( 'bp_activity_total_activities_sql', "SELECT count(DISTINCT a.id) FROM {$bp->activity->table_name} a {$join_sql} {$where_sql}", $where_sql, $sort );
			$cached               = bboss_core_get_incremented_cache( $total_activities_sql, $cache_group );
			if ( false === $cached ) {
				$total_activities = $wpdb->get_var( $total_activities_sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- documented filter bp_activity_total_activities_sql (plus the where/join filters above); as built here: literal COUNT select, activity table name from buddypress()->activity and the same $join_sql/$where_sql as the ids query above (see the reason there).
				bboss_core_set_incremented_cache( $total_activities_sql, $cache_group, $total_activities );
			} else {
				$total_activities = $cached;
			}

			if ( ! empty( $r['max'] ) ) {
				if ( (int) $total_activities > (int) $r['max'] ) {
					$total_activities = $r['max'];
				}
			}

			$retval['total'] = $total_activities;
		}

		return $retval;
	}

	/**
	 * Get the spam status used for the comments of the activities a query returns.
	 *
	 * The spam status of a query applies to the activities it returns. Their comments are
	 * listed without spam, as the feed and "View more comments" list them, unless the query
	 * asks for spam only (the admin Spam view). For example bboss_has_activities() asks for
	 * every status when it fetches specific activities (`include`, as the single activity
	 * page does), so a spammed activity can still be shown to who may read it, but spam
	 * comments under it must not be listed.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param array $r Arguments of the activity query.
	 *
	 * @return string 'ham_only' or 'spam_only'.
	 */
	protected static function bb_get_comments_spam_status( $r ) {
		$spam = ( isset( $r['spam'] ) && 'spam_only' === $r['spam'] ) ? 'spam_only' : 'ham_only';

		/**
		 * Filters the spam status used for the comments of queried activities.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param string $spam Spam status of the comments: 'ham_only', 'spam_only' or 'all'.
		 * @param array  $r    Arguments of the activity query.
		 */
		return apply_filters( 'bb_activity_get_comments_spam_status', $spam, $r );
	}

	/**
	 * Load activity items that are not in the object cache yet, in one query.
	 *
	 * Each raw table row is stored in the `bp_activity` cache group, the same value that
	 * populate() and get_activity_data() store, so a later `new BBoss_Activity_Activity( $id )`
	 * reads it from the cache instead of running its own query.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int[] $activity_ids Activity IDs.
	 */
	public static function bb_prime_activity_cache( $activity_ids ) {
		global $wpdb;

		$activity_ids = array_filter( wp_parse_id_list( $activity_ids ) );
		if ( empty( $activity_ids ) ) {
			return;
		}

		$uncached_ids = bboss_get_non_cached_ids( $activity_ids, 'bp_activity' );
		if ( empty( $uncached_ids ) ) {
			return;
		}

		$bp               = bboss();
		$uncached_ids_sql = implode( ',', wp_parse_id_list( $uncached_ids ) );
		$queried_adata    = $wpdb->get_results( "SELECT * FROM {$bp->activity->table_name} WHERE id IN ({$uncached_ids_sql})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		foreach ( (array) $queried_adata as $adata ) {
			wp_cache_set( $adata->id, $adata, 'bp_activity' );
		}
	}

	/**
	 * Convert activity IDs to activity objects, as expected in template loop.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param array $activity_ids Array of activity IDs.
	 * @return array
	 */
	protected static function get_activity_data( $activity_ids = array() ) {
		static $user_query_cache = array();

		// Bail if no activity ID's passed.
		if ( empty( $activity_ids ) ) {
			return array();
		}

		$activities = array();

		// Prime caches as necessary.
		self::bb_prime_activity_cache( $activity_ids );

		// Now fetch data from the cache.
		foreach ( $activity_ids as $activity_id ) {
			// Integer casting.
			$activity = wp_cache_get( $activity_id, 'bp_activity' );
			if ( ! empty( $activity ) ) {
				$activity->id                = (int) $activity->id;
				$activity->user_id           = (int) $activity->user_id;
				$activity->item_id           = (int) $activity->item_id;
				$activity->secondary_item_id = (int) $activity->secondary_item_id;
				$activity->hide_sitewide     = (int) $activity->hide_sitewide;
				$activity->mptt_left         = (int) $activity->mptt_left;
				$activity->mptt_right        = (int) $activity->mptt_right;
				$activity->is_spam           = (int) $activity->is_spam;

				if ( empty( $activity->action ) ) {
					$activity->action = bboss_activity_generate_action_string( $activity );
				}
			}

			if ( ! empty( $activity ) ) {
				$activities[] = $activity;
			}
		}

		$user_ids  = wp_list_pluck( $activities, 'user_id' );
		$cache_key = 'bp_user_' . md5( maybe_serialize( $user_ids ) );

		// Then fetch user data.
		if ( isset( $user_query_cache[ $cache_key ] ) ) {
			$user_query = $user_query_cache[ $cache_key ];
		} else {
			$user_query = new BBoss_User_Query(
				array(
					'user_ids'        => $user_ids,
					'populate_extras' => false,
				)
			);

			$user_query_cache[ $cache_key ] = $user_query;
		}

		// Associated located user data with activity items.
		foreach ( $activities as $a_index => $a_item ) {
			$a_user_id = intval( $a_item->user_id );
			$a_user    = isset( $user_query->results[ $a_user_id ] ) ? $user_query->results[ $a_user_id ] : '';

			if ( ! empty( $a_user ) ) {
				$activities[ $a_index ]->user_email    = $a_user->user_email;
				$activities[ $a_index ]->user_nicename = $a_user->user_nicename;
				$activities[ $a_index ]->user_login    = $a_user->user_login;
				$activities[ $a_index ]->display_name  = $a_user->display_name;
			}
		}

		return $activities;
	}

	/**
	 * Append xProfile fullnames to an activity array.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param array $activities Activities array.
	 * @return array
	 */
	protected static function append_user_fullnames( $activities ) {

		if ( bboss_is_active( 'xprofile' ) && ! empty( $activities ) ) {
			$activity_user_ids = wp_list_pluck( $activities, 'user_id' );

			if ( ! empty( $activity_user_ids ) ) {
				$fullnames = bboss_core_get_user_displaynames( $activity_user_ids );
				if ( ! empty( $fullnames ) ) {
					foreach ( (array) $activities as $i => $activity ) {
						if ( ! empty( $fullnames[ $activity->user_id ] ) ) {
							$activities[ $i ]->user_fullname = $fullnames[ $activity->user_id ];
						}
					}
				}
			}
		}

		return $activities;
	}

	/**
	 * Pre-fetch data for objects associated with activity items.
	 *
	 * Activity items are associated with users, and often with other
	 * BuddyPress data objects. Here, we pre-fetch data about these
	 * associated objects, so that inline lookups - done primarily when
	 * building action strings - do not result in excess database queries.
	 *
	 * The only object data required for activity component activity types
	 * (activity_update and activity_comment) is related to users, and that
	 * info is fetched separately in BBoss_Activity_Activity::get_activity_data().
	 * So this method contains nothing but a filter that allows other
	 * components, such as bp-friends and bp-groups, to hook in and prime
	 * their own caches at the beginning of an activity loop.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param array $activities Array of activities.
	 * @return array $activities Array of activities.
	 */
	protected static function prefetch_object_data( $activities ) {

		/**
		 * Filters inside prefetch_object_data method to aid in pre-fetching object data associated with activity item.
		 *
		 * @since BuddyPress 2.0.0
		 *
		 * @param array $activities Array of activities.
		 */
		return apply_filters( 'bp_activity_prefetch_object_data', $activities );
	}

	/**
	 * Generate action strings for the activities located in BBoss_Activity_Activity::get().
	 *
	 * If no string can be dynamically generated for a given item
	 * (typically because the activity type has not been properly
	 * registered), the static 'action' value pulled from the database will
	 * be left in place.
	 *
	 * @since BuddyPress 2.0.0
	 *
	 * @param array $activities Array of activities.
	 * @return array
	 */
	protected static function generate_action_strings( $activities ) {
		foreach ( $activities as $key => $activity ) {
			$generated_action = bboss_activity_generate_action_string( $activity );
			if ( false !== $generated_action ) {
				$activity->action = $generated_action;
			}

			$activities[ $key ] = $activity;
		}

		return $activities;
	}

	/**
	 * Get the SQL for the 'meta_query' param in BBoss_Activity_Activity::get().
	 *
	 * We use WP_Meta_Query to do the heavy lifting of parsing the
	 * meta_query array and creating the necessary SQL clauses. However,
	 * since BBoss_Activity_Activity::get() builds its SQL differently than
	 * WP_Query, we have to alter the return value (stripping the leading
	 * AND keyword from the 'where' clause).
	 *
	 * @since BuddyPress 1.8.0
	 *
	 * @param array $meta_query An array of meta_query filters. See the
	 *                          documentation for WP_Meta_Query for details.
	 * @return array $sql_array 'join' and 'where' clauses.
	 */
	public static function get_meta_query_sql( $meta_query = array() ) {
		global $wpdb;

		$sql_array = array(
			'join'  => '',
			'where' => '',
		);

		if ( ! empty( $meta_query ) ) {
			$activity_meta_query = new WP_Meta_Query( $meta_query );

			// WP_Meta_Query expects the table name at
			// $wpdb->activitymeta.
			$wpdb->activitymeta = bboss()->activity->table_name_meta;

			$meta_sql = $activity_meta_query->get_sql( 'activity', 'a', 'id' );

			// Strip the leading AND - BP handles it in get().
			$sql_array['where'] = preg_replace( '/^\sAND/', '', $meta_sql['where'] );
			$sql_array['join']  = $meta_sql['join'];
		}

		return $sql_array;
	}

	/**
	 * Get the SQL for the 'date_query' param in BBoss_Activity_Activity::get().
	 *
	 * We use BBoss_Date_Query, which extends WP_Date_Query, to do the heavy lifting
	 * of parsing the date_query array and creating the necessary SQL clauses.
	 *
	 * @since BuddyPress 2.1.0
	 *
	 * @param array $date_query An array of date_query parameters. See the
	 *                          documentation for the first parameter of WP_Date_Query.
	 * @return string
	 */
	public static function get_date_query_sql( $date_query = array() ) {
		return BBoss_Date_Query::get_where_sql( $date_query, 'a.date_recorded' );
	}

	/**
	 * Get the SQL for the 'scope' param in BBoss_Activity_Activity::get().
	 *
	 * A scope is a predetermined set of activity arguments.  This method is used
	 * to grab these activity arguments and override any existing args if needed.
	 *
	 * Can handle multiple scopes.
	 *
	 * @since BuddyPress 2.2.0
	 *
	 * @param  mixed $scope  The activity scope. Accepts string or array of scopes.
	 * @param  array $r      Current activity arguments. Same as those of BBoss_Activity_Activity::get(),
	 *                       but merged with defaults.
	 * @return false|array 'sql' WHERE SQL string and 'override' activity args.
	 */
	public static function get_scope_query_sql( $scope = false, $r = array() ) {

		// Define arrays for future use.
		$query_args = array();
		$override   = array();
		$retval     = array();

		// Check for array of scopes.
		if ( is_array( $scope ) ) {
			$scopes = $scope;

			// Explode a comma separated string of scopes.
		} elseif ( is_string( $scope ) ) {
			$scopes = explode( ',', $scope );
		}

		// Bail if no scope passed.
		if ( empty( $scopes ) ) {
			return false;
		}

		// Helper to easily grab the 'user_id'.
		if ( ! empty( $r['filter']['user_id'] ) ) {
			$r['user_id'] = $r['filter']['user_id'];
		}

		// Parse each scope; yes! we handle multiples!
		foreach ( $scopes as $scope ) {
			$scope_args = array();

			/**
			 * Plugins can hook here to set their activity arguments for custom scopes.
			 *
			 * This is a dynamic filter based on the activity scope. eg:
			 *   - 'bp_activity_set_groups_scope_args'
			 *   - 'bp_activity_set_friends_scope_args'
			 *
			 * To see how this filter is used, plugin devs should check out:
			 *   - bboss_groups_filter_activity_scope() - used for 'groups' scope
			 *   - bboss_friends_filter_activity_scope() - used for 'friends' scope
			 *
			 * @since BuddyPress 2.2.0
			 *
			 * @param array {
			 *     Activity query clauses.
			 *     @type array {
			 *         Activity arguments for your custom scope.
			 *         See {@link BBoss_Activity_Query::_construct()} for more details.
			 *     }
			 *     @type array  $override Optional. Override existing activity arguments passed by $r.
			 *     }
			 * }
			 * @param array $r Current activity arguments passed in BBoss_Activity_Activity::get().
			 */
			$scope_args = apply_filters( "bp_activity_set_{$scope}_scope_args", array(), $r );

			if ( ! empty( $scope_args ) ) {
				// Merge override properties from other scopes
				// this might be a problem...
				if ( ! empty( $scope_args['override'] ) ) {
					$override = array_merge( $override, $scope_args['override'] );
					unset( $scope_args['override'] );
				}

				// Save scope args.
				if ( ! empty( $scope_args ) ) {
					$query_args[] = $scope_args;
				}
			}
		}

		if ( ! empty( $query_args ) ) {
			// Set relation to OR.
			$query_args['relation'] = 'OR';

			$query = new BBoss_Activity_Query( $query_args );
			$sql   = $query->get_sql();
			if ( ! empty( $sql ) ) {
				$retval['sql'] = $sql;
			}
		}

		if ( ! empty( $override ) ) {
			$retval['override'] = $override;
		}

		return $retval;
	}

	/**
	 * In BuddyPress 1.2.x, this was used to retrieve specific activity feed items (for example, on an activity's permalink page).
	 *
	 * As of 1.5.x, use BBoss_Activity_Activity::get() with an 'in' parameter instead.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @deprecated 1.5
	 * @deprecated Use BBoss_Activity_Activity::get() with an 'in' parameter instead.
	 *
	 * @param mixed    $activity_ids     Array or comma-separated string of activity IDs to retrieve.
	 * @param int|bool $max              Maximum number of results to return. (Optional; default is no maximum).
	 * @param int      $page             The set of results that the user is viewing. Used in pagination. (Optional; default is 1).
	 * @param int      $per_page         Specifies how many results per page. Used in pagination. (Optional; default is 25).
	 * @param string   $sort             MySQL column sort; ASC or DESC. (Optional; default is DESC).
	 * @param bool     $display_comments Retrieve an activity item's associated comments or not. (Optional; default is false).
	 * @return array
	 */
	public static function get_specific( $activity_ids, $max = false, $page = 1, $per_page = 25, $sort = 'DESC', $display_comments = false ) {
		_deprecated_function( __FUNCTION__, '1.5', 'Use BP_Activity_Activity::get() with the "in" parameter instead.' );
		return self::get( $max, $page, $per_page, $sort, false, false, $display_comments, false, false, $activity_ids );
	}

	/**
	 * Get the first activity ID that matches a set of criteria.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @todo Should parameters be optional?
	 *
	 * @param int    $user_id           User ID to filter by.
	 * @param string $component         Component to filter by.
	 * @param string $type              Activity type to filter by.
	 * @param int    $item_id           Associated item to filter by.
	 * @param int    $secondary_item_id Secondary associated item to filter by.
	 * @param string $action            Action to filter by.
	 * @param string $content           Content to filter by.
	 * @param string $date_recorded     Date to filter by.
	 * @param string $date_updated      Date to filter by.
	 * @return int|false Activity ID on success, false if none is found.
	 */
	public static function get_id( $user_id, $component, $type, $item_id, $secondary_item_id, $action, $content, $date_recorded, $date_updated ) {
		global $wpdb;

		$bp = bboss();

		$where_args = array();

		if ( ! empty( $user_id ) ) {
			$where_args[] = $wpdb->prepare( 'user_id = %d', $user_id );
		}

		if ( ! empty( $component ) ) {
			$where_args[] = $wpdb->prepare( 'component = %s', $component );
		}

		if ( ! empty( $type ) ) {
			$where_args[] = $wpdb->prepare( 'type = %s', $type );
		}

		if ( ! empty( $item_id ) ) {
			$where_args[] = $wpdb->prepare( 'item_id = %d', $item_id );
		}

		if ( ! empty( $secondary_item_id ) ) {
			$where_args[] = $wpdb->prepare( 'secondary_item_id = %d', $secondary_item_id );
		}

		if ( ! empty( $action ) ) {
			$where_args[] = $wpdb->prepare( 'action = %s', $action );
		}

		if ( ! empty( $content ) ) {
			$where_args[] = $wpdb->prepare( 'content = %s', $content );
		}

		if ( ! empty( $date_recorded ) ) {
			$where_args[] = $wpdb->prepare( 'date_recorded = %s', $date_recorded );
		}

		if ( ! empty( $date_updated ) ) {
			$where_args[] = $wpdb->prepare( 'date_updated = %s', $date_updated );
		}

		if ( ! empty( $where_args ) ) {
			$where_sql = 'WHERE ' . join( ' AND ', $where_args );
			$result    = $wpdb->get_var( "SELECT id FROM {$bp->activity->table_name} {$where_sql}" );

			return is_numeric( $result ) ? (int) $result : false;
		}

		return false;
	}

	/**
	 * Delete activity items from the database.
	 *
	 * To delete a specific activity item, pass an 'id' parameter.
	 * Otherwise use the filters.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param array $args {
	 *     @int    $id                Optional. The ID of a specific item to delete.
	 *     @string $action            Optional. The action to filter by.
	 *     @string $content           Optional. The content to filter by.
	 *     @string $component         Optional. The component name to filter by.
	 *     @string $type              Optional. The activity type to filter by.
	 *     @string $primary_link      Optional. The primary URL to filter by.
	 *     @int    $user_id           Optional. The user ID to filter by.
	 *     @int    $item_id           Optional. The associated item ID to filter by.
	 *     @int    $secondary_item_id Optional. The secondary associated item ID to filter by.
	 *     @string $date_recorded     Optional. The date to filter by.
	 *     @int    $hide_sitewide     Optional. Default: false.
	 * }
	 * @return array|bool An array of deleted activity IDs on success, false on failure.
	 */
	public static function delete( $args = array() ) {
		global $wpdb;

		$bp = bboss();
		$r  = bboss_parse_args(
			$args,
			array(
				'id'                => false,
				'action'            => false,
				'content'           => false,
				'component'         => false,
				'type'              => false,
				'primary_link'      => false,
				'user_id'           => false,
				'item_id'           => false,
				'secondary_item_id' => false,
				'date_recorded'     => false,
				'date_updated'      => false,
				'hide_sitewide'     => false,
				'status'            => false,
			)
		);

		// Setup empty array from where query arguments.
		$where_args = array();

		// ID.
		if ( ! empty( $r['id'] ) ) {
			$where_args[] = $wpdb->prepare( 'id = %d', $r['id'] );
		}

		// User ID.
		if ( ! empty( $r['user_id'] ) ) {
			$where_args[] = $wpdb->prepare( 'user_id = %d', $r['user_id'] );
		}

		// Action.
		if ( ! empty( $r['action'] ) ) {
			$where_args[] = $wpdb->prepare( 'action = %s', $r['action'] );
		}

		// Content.
		if ( ! empty( $r['content'] ) ) {
			$where_args[] = $wpdb->prepare( 'content = %s', $r['content'] );
		}

		// Component.
		if ( ! empty( $r['component'] ) ) {
			$where_args[] = $wpdb->prepare( 'component = %s', $r['component'] );
		}

		// Type.
		if ( ! empty( $r['type'] ) ) {
			$where_args[] = $wpdb->prepare( 'type = %s', $r['type'] );
		}

		// Primary Link.
		if ( ! empty( $r['primary_link'] ) ) {
			$where_args[] = $wpdb->prepare( 'primary_link = %s', $r['primary_link'] );
		}

		// Item ID.
		if ( ! empty( $r['item_id'] ) ) {
			$where_args[] = $wpdb->prepare( 'item_id = %d', $r['item_id'] );
		}

		// Secondary item ID.
		if ( ! empty( $r['secondary_item_id'] ) ) {
			$where_args[] = $wpdb->prepare( 'secondary_item_id = %d', $r['secondary_item_id'] );
		}

		// Date Recorded.
		if ( ! empty( $r['date_recorded'] ) ) {
			$where_args[] = $wpdb->prepare( 'date_recorded = %s', $r['date_recorded'] );
		}

		// Date Updated.
		if ( ! empty( $r['date_updated'] ) ) {
			$where_args[] = $wpdb->prepare( 'date_updated = %s', $r['date_updated'] );
		}

		// Hidden sitewide.
		if ( ! empty( $r['hide_sitewide'] ) ) {
			$where_args[] = $wpdb->prepare( 'hide_sitewide = %d', $r['hide_sitewide'] );
		}

		// Status.
		if ( ! empty( $r['status'] ) ) {
			$where_args[] = $wpdb->prepare( 'status = %s', $r['status'] );
		}

		// Bail if no where arguments.
		if ( empty( $where_args ) ) {
			return false;
		}

		// Join the where arguments for querying.
		$where_sql = 'WHERE ' . join( ' AND ', $where_args );

		// Fetch all activities being deleted so we can perform more actions.
		$activities = $wpdb->get_results( "SELECT * FROM {$bp->activity->table_name} {$where_sql}" );

		/**
		 * Action to allow intercepting activity items to be deleted.
		 *
		 * @since BuddyPress 2.3.0
		 *
		 * @param array $activities Array of activities.
		 * @param array $r          Array of parsed arguments.
		 */
		do_action_ref_array( 'bp_activity_before_delete', array( $activities, $r ) );

		// Attempt to delete activities from the database.
		$deleted = $wpdb->query( "DELETE FROM {$bp->activity->table_name} {$where_sql}" );

		// Bail if nothing was deleted.
		if ( empty( $deleted ) ) {
			return false;
		}

		/**
		 * Action to allow intercepting activity items just deleted.
		 *
		 * @since BuddyPress 2.3.0
		 *
		 * @param array $activities Array of activities.
		 * @param array $r          Array of parsed arguments.
		 */
		do_action_ref_array( 'bp_activity_after_delete', array( $activities, $r ) );

		// Pluck the activity IDs out of the $activities array.
		$activity_ids = wp_parse_id_list( wp_list_pluck( $activities, 'id' ) );

		// Handle accompanying activity comments and meta deletion.
		if ( ! empty( $activity_ids ) ) {

			// Delete all activity meta entries for activity items.
			self::delete_activity_meta_entries( $activity_ids );

			// Setup empty array for comments.
			$comment_ids = array();

			// Loop through activity ids and attempt to delete comments.
			foreach ( $activity_ids as $activity_id ) {

				// Attempt to delete comments.
				$comments = self::delete(
					array(
						'type'    => 'activity_comment',
						'item_id' => $activity_id,
					)
				);

				// Merge IDs together.
				if ( ! empty( $comments ) ) {
					$comment_ids = array_merge( $comment_ids, $comments );
				}
			}

			// Merge activity IDs with any deleted comment IDs.
			if ( ! empty( $comment_ids ) ) {
				$activity_ids = array_unique( array_merge( $activity_ids, $comment_ids ) );
			}
		}

		return $activity_ids;
	}

	/**
	 * Delete the comments associated with a set of activity items.
	 *
	 * This method is no longer used by BuddyPress, and it is recommended not to
	 * use it going forward, and use BBoss_Activity_Activity::delete() instead.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @deprecated 2.3.0
	 *
	 * @param array $activity_ids Activity IDs whose comments should be deleted.
	 * @param bool  $delete_meta  Should we delete the activity meta items for these comments.
	 * @return bool True on success.
	 */
	public static function delete_activity_item_comments( $activity_ids = array(), $delete_meta = true ) {
		global $wpdb;

		$bp = bboss();

		$delete_meta  = (bool) $delete_meta;
		$activity_ids = implode( ',', wp_parse_id_list( $activity_ids ) );

		if ( $delete_meta ) {
			// Fetch the activity comment IDs for our deleted activity items.
			$activity_comment_ids = $wpdb->get_col( "SELECT id FROM {$bp->activity->table_name} WHERE type = 'activity_comment' AND item_id IN ({$activity_ids})" );

			if ( ! empty( $activity_comment_ids ) ) {
				self::delete_activity_meta_entries( $activity_comment_ids );
			}
		}

		return $wpdb->query( "DELETE FROM {$bp->activity->table_name} WHERE type = 'activity_comment' AND item_id IN ({$activity_ids})" );
	}

	/**
	 * Delete the meta entries associated with a set of activity items.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param array $activity_ids Activity IDs whose meta should be deleted.
	 * @return bool True on success.
	 */
	public static function delete_activity_meta_entries( $activity_ids = array() ) {
		$activity_ids = wp_parse_id_list( $activity_ids );

		foreach ( $activity_ids as $activity_id ) {
			bboss_activity_delete_meta( $activity_id );
		}

		return true;
	}

	/**
	 * Append activity comments to their associated activity items.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @global wpdb $wpdb WordPress database abstraction object.
	 *
	 * @param array  $activities Activities to fetch comments for.
	 * @param string $spam       Optional. 'ham_only' (default), 'spam_only' or 'all'.
	 * @return array The updated activities with nested comments.
	 */
	public static function append_comments( $activities, $spam = 'ham_only', $exclude_childrens = false, $args = array() ) {
		$activity_comments = array();

		// Now fetch the activity comments and parse them into the correct position in the activities array.
		foreach ( (array) $activities as $activity ) {
			$top_level_parent_id                = 'activity_comment' == $activity->type ? $activity->item_id : 0;
			$activity_comments[ $activity->id ] = self::get_activity_comments( $activity->id, $activity->mptt_left, $activity->mptt_right, $spam, $top_level_parent_id, $exclude_childrens, $args );
		}

		// Merge the comments with the activity items.
		foreach ( (array) $activities as $key => $activity ) {
			if ( ! empty( $activity ) && isset( $activity_comments[ $activity->id ] ) ) {

				$activities[ $key ]->children        = $activity_comments[ $activity->id ];
				$comments_count                      = self::bb_get_all_activity_comment_children_count(
					array(
						'spam'     => $spam,
						'activity' => $activity,
					)
				);
				$activities[ $key ]->all_child_count = $comments_count['all_child_count'] ?? 0;
				$activities[ $key ]->top_level_count = $comments_count['top_level_count'] ?? 0;
			}
		}

		return $activities;
	}

	/**
	 * Get activity comments that are associated with a specific activity ID.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @global wpdb $wpdb WordPress database abstraction object.
	 *
	 * @param int    $activity_id         Activity ID to fetch comments for.
	 * @param int    $left                Left-most node boundary.
	 * @param int    $right               Right-most node boundary.
	 * @param string $spam                Optional. 'ham_only' (default), 'spam_only' or 'all'.
	 * @param int    $top_level_parent_id Optional. The id of the root-level parent activity item.
	 * @return array The updated activities with nested comments.
	 */
	public static function get_activity_comments( $activity_id, $left, $right, $spam = 'ham_only', $top_level_parent_id = 0, $exclude_childrens = false, $args = array() ) {
		global $wpdb;
		$function_args = func_get_args();

		// The single activity page and a REST request without `apply_limit` load the whole
		// tree: every comment, nested, with no limit or cursor. Only such a tree can be cached.
		$is_full_tree = (
			bboss_is_single_activity() ||
			(
				bboss_is_rest() &&
				! isset( $_GET['apply_limit'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only limits the comments that are loaded.
			)
		);

		if ( $is_full_tree ) {
			$exclude_childrens = false;
		}

		// A full tree is cached for every viewer. The comments a viewer must not see (with the
		// Moderation component, the members they blocked or are blocked by) are left in the
		// cached tree and taken out for each request, see bb_filter_comment_tree_for_viewer().
		$use_tree_cache = $is_full_tree;

		if ( empty( $top_level_parent_id ) ) {
			$top_level_parent_id = $activity_id;
		}

		if (
			bboss_is_rest() &&
			isset( $_GET['apply_limit'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only limits the comments that are loaded.
			! empty( (bool) $_GET['apply_limit'] ) && // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only limits the comments that are loaded.
			! empty( $_GET['last_comment_id'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only limits the comments that are loaded.
		) {
			// The cursor is the last comment of the previous page. Its date is looked up on the
			// server, the timestamp the client sends is only used when that comment is gone.
			$args['last_comment_id']        = intval( $_GET['last_comment_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only limits the comments that are loaded.
			$args['last_comment_timestamp'] = ! empty( $_GET['last_comment_timestamp'] ) ? sanitize_text_field( wp_unslash( $_GET['last_comment_timestamp'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only limits the comments that are loaded.
			/** This filter is documented in bboss-activity/bboss-activity-template.php */
			$args['comment_order_by'] = apply_filters( 'bb_activity_recurse_comments_order_by', bboss_get_activity_comments_order() );
		}

		/**
		 * Filters if BuddyPress should use the legacy activity query.
		 *
		 * It is read before the cache lookup, because the comment tree is cached per query.
		 *
		 * @since BuddyPress 2.0.0
		 *
		 * @param bool                 $value     Whether or not to use the legacy query.
		 * @param BBoss_Activity_Activity $value     Magic method referring to currently called method.
		 * @param array                $func_args Array of the method's argument list.
		 */
		$use_legacy_query = apply_filters( 'bp_use_legacy_activity_query', false, __METHOD__, $function_args );

		if ( $use_legacy_query ) {
			$order_sql = self::COMMENTS_ORDER_SQL;
		} else {
			/**
			 * Filters the MySQL From query for order by activity comment.
			 *
			 * The sort direction of the first ORDER BY column also sets the direction of the
			 * "View more comments" paging, see bboss_get_activity_comments_order(). A clause that
			 * does not sort by an `id` column gets an `a.id` tie-breaker appended in the paging
			 * direction, so comments recorded in the same second page correctly.
			 *
			 * @since BuddyBoss 2.4.20
			 * @since BuddyBoss 3.8.3 The default clause has an `a.id` tie-breaker, and one is
			 *                              appended to a filtered clause that has none.
			 *
			 * @param string $misc Activity Comment from query
			 */
			$order_sql = apply_filters( 'bp_activity_comments_get_misc_sql', self::COMMENTS_ORDER_SQL );
			$order_sql = self::bb_add_comments_order_tiebreaker(
				$order_sql,
				! empty( $args['comment_order_by'] ) ? $args['comment_order_by'] : ''
			);
		}

		// Child counts are added to every comment of a REST full tree and of a top-level page.
		$with_child_counts = (
			true === $exclude_childrens ||
			(
				bboss_is_rest() && ! isset( $_GET['apply_limit'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only limits the comments that are loaded.
			)
		);

		$tree_order = array();

		if ( $use_tree_cache ) {
			$tree_variant = self::bb_get_comment_tree_cache_variant( $spam, $order_sql, $with_child_counts, $use_legacy_query, $activity_id );
			$cached       = wp_cache_get( $activity_id, 'bp_activity_comments' );

			// Only use a tree written by the current builder for the same variant. Anything
			// else, such as a tree cached before an update or for another spam status or
			// order, counts as a miss and is rebuilt below.
			$cached_tree = (
				is_array( $cached ) &&
				isset( $cached['tree_version'] ) &&
				self::COMMENT_TREE_CACHE_VERSION === $cached['tree_version'] &&
				isset( $cached['trees'] ) &&
				is_array( $cached['trees'] ) &&
				isset( $cached['trees'][ $tree_variant ]['tree'], $cached['trees'][ $tree_variant ]['order'] ) &&
				is_array( $cached['trees'][ $tree_variant ]['order'] ) &&
				self::bb_is_comment_tree_entry_current( $cached, $activity_id, $top_level_parent_id )
			) ? $cached['trees'][ $tree_variant ] : array();

			$comments   = ! empty( $cached_tree ) ? $cached_tree['tree'] : array();
			$tree_order = ! empty( $cached_tree ) ? $cached_tree['order'] : array();
		} else {
			// No caching for paginated comments.
			$comments = array();
		}

		// We store the string 'none' to cache the fact that the
		// activity item has no comments.
		if ( 'none' === $comments ) {
			$comments = array();

			// A true cache miss.
		} elseif ( empty( $comments ) ) {
			$comments = array();
			$bp       = bboss();

			// The stamp of the thread when the build starts. A change in the thread while the
			// tree is built clears it, and the tree, which may miss that change, is then not
			// cached, see the write below.
			$build_stamp = $use_tree_cache ? self::bb_get_comment_thread_stamp( $top_level_parent_id, true ) : '';

			// Select the user's fullname with the query.
			if ( bboss_is_active( 'xprofile' ) ) {
				$fullname_select = ', pd.value as user_fullname';
				$fullname_from   = " INNER JOIN {$bp->profile->table_name_data} pd ON pd.user_id = a.user_id AND pd.field_id = 1";

				// Prevent debug errors.
			} else {
				$fullname_select = '';
				$fullname_from   = '';
			}

			// Don't retrieve activity comments marked as spam.
			$spam_sql = self::bb_get_comment_spam_sql( $spam );

			// Legacy query - not recommended. See the `bp_use_legacy_activity_query` filter above.
			if ( $use_legacy_query ) {

				// The users and xprofile tables are joined explicitly, so a join added by the
				// `bp_activity_comments_get_join_sql` filter (moderation adds one on `a.id`)
				// attaches to the activity table. The WHERE clause only uses the activity
				// table and is prepared here, so filters can split it and reuse its conditions
				// in their own queries.
				$sql['select'] = "SELECT a.*, u.user_email, u.user_nicename, u.user_login, u.display_name{$fullname_select} ";
				$sql['from']   = "FROM {$bp->activity->table_name} a INNER JOIN {$wpdb->users} u ON u.ID = a.user_id{$fullname_from} ";
				$sql['where']  = self::bb_get_comment_tree_where_sql( $spam, $top_level_parent_id, $left, $right, true );
				$sql['misc']   = $order_sql;

				/**
				 * Filters the MySQL From query for legacy activity comment.
				 *
				 * @since BuddyPress 2.0.0
				 *
				 * @param string $from Activity Comment from query
				 */
				$sql['from'] = apply_filters( 'bp_activity_comments_get_join_sql', $sql['from'] );

				// A tree that is cached for every viewer is queried without the conditions that
				// depend on the viewer, see bb_is_building_shared_comment_tree().
				self::$bb_building_shared_tree = $use_tree_cache;

				/**
				 * Filters the MySQL Where query for legacy activity comment.
				 *
				 * @since BuddyPress 2.0.0
				 * @since BuddyBoss 3.8.3 While bb_is_building_shared_comment_tree() is true,
				 *                              conditions that depend on the viewer must be left out.
				 *
				 * @param string $where Activity Comment from query
				 */
				$sql['where'] = apply_filters( 'bp_activity_comments_get_where_conditions', $sql['where'] );

				self::$bb_building_shared_tree = false;

				if ( is_array( $sql['where'] ) ) {
					$sql['where'] = 'WHERE ' . join( ' AND ', $sql['where'] );
				}

				$sql = "{$sql['select']} {$sql['from']} {$sql['where']} {$sql['misc']}";

				/**
				 * Filters the MySQL prepared statement for the legacy activity query.
				 *
				 * @since BuddyPress 1.5.0
				 *
				 * @param string $value       Prepared statement for the activity query.
				 * @param int    $activity_id Activity ID to fetch comments for.
				 * @param int    $left        Left-most node boundary.
				 * @param int    $right       Right-most node boundary.
				 * @param string $spam_sql    SQL Statement portion to differentiate between ham or spam.
				 */
				$sql = apply_filters( 'bp_activity_comments_user_join_filter', $sql, $activity_id, $left, $right, $spam_sql );

				$descendants = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- documented filter bp_activity_comments_user_join_filter over the legacy query built above (table name from $bp->activity, integer IDs and tree boundaries, spam clause from a fixed list).

				// The legacy SELECT joins the raw xprofile name; resolve it for the current viewer.
				$descendants = self::append_user_fullnames( $descendants );

				// We use the mptt BETWEEN clause to limit returned
				// descendants to the correct part of the tree.
			} else {

				$sql['select'] = 'SELECT a.id';
				$sql['from']   = "FROM {$bp->activity->table_name} a";
				if ( true === $exclude_childrens ) {
					// When filtering spam (ham_only), also includes orphaned comments.
					// Orphaned comments are replies to spam comments - they should appear at root level.
					if ( 'ham_only' === $spam ) {
						// Get spam comment IDs for this activity to find orphaned comments.
						$spam_comment_ids = self::get_spam_comment_ids( $activity_id );

						if ( ! empty( $spam_comment_ids ) ) {
							$spam_ids_list = implode( ',', array_map( 'intval', $spam_comment_ids ) );
							// Include direct replies OR orphaned comments (replies to spam).
							$sql['where'] = "WHERE a.type = 'activity_comment' " . $spam_sql . $wpdb->prepare( ' AND a.item_id = %d AND (a.secondary_item_id = %d', $activity_id, $activity_id ) . " OR a.secondary_item_id IN ({$spam_ids_list}))";
						} else {
							$sql['where'] = "WHERE a.type = 'activity_comment' " . $spam_sql . $wpdb->prepare( ' AND a.secondary_item_id = %d', $activity_id );
						}
					} else {
						$sql['where'] = "WHERE a.type = 'activity_comment' " . $spam_sql . $wpdb->prepare( ' AND a.secondary_item_id = %d', $activity_id );
					}
				} else {
					$sql['where'] = self::bb_get_comment_tree_where_sql( $spam, $top_level_parent_id, $left, $right, false );
				}
				$sql['misc'] = $order_sql;

				/**
				 * Filters the MySQL From query for legacy activity comment.
				 *
				 * @since BuddyBoss 1.5.6
				 *
				 * @param string $from Activity Comment from query
				 */
				$sql['from'] = apply_filters( 'bp_activity_comments_get_join_sql', $sql['from'] );

				// A tree that is cached for every viewer is queried without the conditions that
				// depend on the viewer, see bb_is_building_shared_comment_tree().
				self::$bb_building_shared_tree = $use_tree_cache;

				/**
				 * Filters the MySQL Where query for legacy activity comment.
				 *
				 * @since BuddyBoss 1.5.6
				 * @since BuddyBoss 3.8.3 While bb_is_building_shared_comment_tree() is true,
				 *                              conditions that depend on the viewer must be left out.
				 *
				 * @param string $where Activity Comment from query
				 */
				$sql['where'] = apply_filters( 'bp_activity_comments_get_where_conditions', $sql['where'] );

				self::$bb_building_shared_tree = false;

				if ( is_array( $sql['where'] ) ) {
					$sql['where'] = 'WHERE ' . join( ' AND ', $sql['where'] );
				}
				$sql['limit'] = '';
				if (
					! bboss_is_single_activity() ||
					(
						bboss_is_rest() &&
						! empty( (bool) $_GET['apply_limit'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only limits the comments that are loaded.
					)
				) {
					if (
						! empty( $args['last_comment_id'] ) &&
						! empty( $args['comment_order_by'] )
					) {
						$sql['where'] .= self::bb_get_comments_cursor_sql(
							$args['last_comment_id'],
							! empty( $args['last_comment_timestamp'] ) ? $args['last_comment_timestamp'] : '',
							$args['comment_order_by'],
							$order_sql,
							$top_level_parent_id
						);
					}

					if ( bboss_is_rest() ) {
						$limit = bboss_get_activity_comment_loading();
					} else {
						$limit = ! empty( $args['limit'] ) ? $args['limit'] : bboss_get_activity_comment_visibility();
						$limit++;
					}

					if ( bboss_is_rest() && ! isset( $_GET['apply_limit'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only request; only limits the comments that are loaded.
						$sql['limit'] = '';
					} else {
						$sql['limit'] = $wpdb->prepare( 'limit %d', $limit );
					}

					/**
					 * Filters the MySQL From query for limit activity comment.
					 *
					 * @since BuddyBoss 2.5.80
					 *
					 * @param string $limit Activity Comment from query
					 */
					$sql['limit'] = apply_filters( 'bb_activity_comments_get_limit_conditions', $sql['limit'] );
				}

				$sql = "{$sql['select']} {$sql['from']} {$sql['where']} {$sql['misc']} {$sql['limit']}";

				$descendant_ids = $wpdb->get_col( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- documented filters bp_activity_comments_get_join_sql / bp_activity_comments_get_where_conditions / bp_activity_comments_get_misc_sql / bb_activity_comments_get_limit_conditions; as built here: activity table name from buddypress()->activity, literal spam fragment, activity/parent ids and mptt bounds %d-prepared, spam ids intval()'d, cursor id/date prepared (%d/%s, operators from a two-value ternary), LIMIT %d-prepared.
				$descendants    = self::get_activity_data( $descendant_ids );
				$descendants    = self::append_user_fullnames( $descendants );
			}

			// Load the meta of every comment in one query, so rendering (edit data, media,
			// reactions) does not read it one comment at a time.
			if ( ! empty( $descendants ) ) {
				bboss_activity_update_meta_cache( wp_list_pluck( $descendants, 'id' ) );
			}

			$comments = self::bb_build_comment_tree( $descendants, $top_level_parent_id, $spam, $with_child_counts );

			// The fetch order of the comments, kept with a cached tree so the tree can be built
			// again without the comments a viewer must not see, see bb_filter_comment_tree_for_viewer().
			$tree_order = array_map( 'intval', wp_list_pluck( (array) $descendants, 'id' ) );

			// If we cache a value of false, it'll count as a cache
			// miss the next time the activity comments are fetched.
			// Storing the string 'none' is a hack workaround to
			// avoid unnecessary queries.
			if ( false === $comments || empty( $comments ) ) {
				$cache_value = 'none';
			} else {
				$cache_value = $comments;
			}

			// The thread changed while the tree was built (its stamp was cleared): the tree may
			// miss that change, so it is not cached and the next request builds it again.
			if ( $use_tree_cache && ( '' === $build_stamp || self::bb_get_comment_thread_stamp( $top_level_parent_id, false ) !== $build_stamp ) ) {
				$use_tree_cache = false;

				$comments = self::bb_filter_comment_tree_for_viewer( $comments, $tree_order, $spam, $top_level_parent_id, $left, $right, $use_legacy_query, $activity_id );
			}

			if ( $use_tree_cache ) {
				// Keep the trees of the other variants: they share the activity's cache key, so
				// every existing `wp_cache_delete( $activity_id, 'bp_activity_comments' )`
				// clears them all.
				// A tree under a comment ID is tied to the stamp its thread had when the build
				// started, so a change anywhere in the thread (which clears the thread's entry),
				// even one made right before this write, retires it.
				$root_stamp = (int) $activity_id !== (int) $top_level_parent_id ? $build_stamp : '';

				$cached  = wp_cache_get( $activity_id, 'bp_activity_comments' );
				$current = (
					is_array( $cached ) &&
					isset( $cached['tree_version'] ) &&
					self::COMMENT_TREE_CACHE_VERSION === $cached['tree_version'] &&
					isset( $cached['trees'] ) &&
					is_array( $cached['trees'] ) &&
					self::bb_is_comment_tree_entry_current( $cached, $activity_id, $top_level_parent_id )
				);
				$entry   = $current ? $cached : array( 'trees' => array() );

				$entry['tree_version'] = self::COMMENT_TREE_CACHE_VERSION;
				if ( empty( $entry['stamp'] ) ) {
					$entry['stamp'] = self::bb_new_comment_thread_stamp();
				}
				if ( '' !== $root_stamp ) {
					$entry['root_stamp'] = $root_stamp;
				}

				// Child counts in the tree are the builder's: only the same for every viewer
				// when the counts are.
				$entry['trees'][ $tree_variant ] = array(
					'tree'          => $cache_value,
					'order'         => $tree_order,
					'counts_shared' => ! $with_child_counts || self::bb_comment_counts_are_shared( $top_level_parent_id ),
				);

				wp_cache_set( $activity_id, $entry, 'bp_activity_comments' );

				// The tree is built and cached with the comments every viewer may see. Take out
				// the ones this viewer must not see, as the query does for an uncached tree.
				$comments = self::bb_filter_comment_tree_for_viewer( $comments, $tree_order, $spam, $top_level_parent_id, $left, $right, $use_legacy_query, $activity_id );
			}
		} else {
			// Cache hit. The cached tree holds the comments every viewer may see. Take out the
			// ones this viewer must not see, as for a tree built in this request.
			$comments = self::bb_filter_comment_tree_for_viewer( $comments, $tree_order, $spam, $top_level_parent_id, $left, $right, $use_legacy_query, $activity_id );

			// The cached tree carries every name-bearing value resolved for the viewer who
			// populated the cache, but those values depend on the current viewer (last-name
			// visibility), so re-resolve them for this request instead of serving another
			// viewer's names.
			$comments = self::bb_refresh_comment_tree_viewer_fields( $comments );

			self::bb_register_loaded_comments( $comments, $top_level_parent_id );

			// Child counts read for this viewer when they are not the ones in the cached tree.
			if (
				$with_child_counts &&
				(
					empty( $cached_tree['counts_shared'] ) ||
					! self::bb_comment_counts_are_shared( $top_level_parent_id )
				)
			) {
				$comments = self::bb_refresh_comment_tree_child_counts( $comments, $spam, $top_level_parent_id );
			}
		}

		return $comments;
	}

	/**
	 * Count the children of every comment of a tree again, for the current viewer.
	 *
	 * The comments are copied, so the cached tree is not changed.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param array  $comments            Comment tree.
	 * @param string $spam                Spam status of the request.
	 * @param int    $top_level_parent_id ID of the root activity of the comments.
	 *
	 * @return array
	 */
	protected static function bb_refresh_comment_tree_child_counts( $comments, $spam, $top_level_parent_id ) {
		$copy = self::bb_copy_comment_tree( $comments );
		if ( empty( $copy ) ) {
			return $comments;
		}

		self::bb_register_loaded_comments( $copy, $top_level_parent_id );

		$nodes = array();
		self::bb_flatten_comment_tree( $copy, $nodes );
		foreach ( $nodes as $node ) {
			$comments_count = self::bb_get_all_activity_comment_children_count(
				array(
					'spam'     => $spam,
					'activity' => $node,
				)
			);
			if ( ! empty( $comments_count ) ) {
				$node->all_child_count = $comments_count['all_child_count'];
				$node->top_level_count = $comments_count['top_level_count'];
			}
		}

		return $copy;
	}

	/**
	 * Copy a comment tree, node by node.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param array $comments Comment tree.
	 *
	 * @return array
	 */
	protected static function bb_copy_comment_tree( $comments ) {
		$copy = array();
		foreach ( (array) $comments as $key => $comment ) {
			if ( ! is_object( $comment ) ) {
				continue;
			}

			$node           = clone $comment;
			$node->children = ! empty( $comment->children ) ? self::bb_copy_comment_tree( $comment->children ) : array();
			$copy[ $key ]   = $node;
		}

		return $copy;
	}

	/**
	 * Whether a cached tree entry may still be served.
	 *
	 * A tree cached under the root activity is cleared with it whenever a comment of the
	 * thread changes. A tree cached under a comment (the replies of that comment, which the
	 * REST API reads for each comment) is not: it is only served while its `root_stamp` is
	 * the stamp of the root activity's entry, which every change of the thread clears.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param array $entry               Cached entry.
	 * @param int   $activity_id         Activity or comment ID the entry is cached under.
	 * @param int   $top_level_parent_id ID of the root activity.
	 *
	 * @return bool
	 */
	protected static function bb_is_comment_tree_entry_current( $entry, $activity_id, $top_level_parent_id ) {
		if ( (int) $activity_id === (int) $top_level_parent_id || empty( $top_level_parent_id ) ) {
			return true;
		}

		$stamp = self::bb_get_comment_thread_stamp( $top_level_parent_id, false );

		return '' !== $stamp && isset( $entry['root_stamp'] ) && $stamp === $entry['root_stamp'];
	}

	/**
	 * Get the stamp of a thread: a value kept in the root activity's tree entry.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int  $root_id ID of the root activity.
	 * @param bool $create  Whether to write a new entry with a stamp when there is none.
	 *
	 * @return string Stamp, or an empty string.
	 */
	protected static function bb_get_comment_thread_stamp( $root_id, $create ) {
		$entry = wp_cache_get( (int) $root_id, 'bp_activity_comments' );

		if (
			is_array( $entry ) &&
			isset( $entry['tree_version'], $entry['stamp'] ) &&
			self::COMMENT_TREE_CACHE_VERSION === $entry['tree_version'] &&
			'' !== (string) $entry['stamp']
		) {
			return (string) $entry['stamp'];
		}

		if ( ! $create ) {
			return '';
		}

		$stamp = self::bb_new_comment_thread_stamp();
		wp_cache_set(
			(int) $root_id,
			array(
				'tree_version' => self::COMMENT_TREE_CACHE_VERSION,
				'stamp'        => $stamp,
				'trees'        => array(),
			),
			'bp_activity_comments'
		);

		return $stamp;
	}

	/**
	 * Get a new thread stamp.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @return string
	 */
	protected static function bb_new_comment_thread_stamp() {
		return md5( uniqid( '', true ) . wp_rand() );
	}

	/**
	 * Whether the comment query being filtered builds a comment tree cached for every viewer.
	 *
	 * The full comment tree of an activity (single activity page, REST request without
	 * `apply_limit`) is cached once for every viewer. While its query runs the
	 * `bp_activity_comments_get_where_conditions` filter, this returns true: a callback must
	 * then leave out any condition that depends on the current viewer, and return the comments
	 * that condition removes from the `bb_activity_comment_tree_hidden_ids` filter instead.
	 * They are taken out of the tree for each request, see bb_filter_comment_tree_for_viewer().
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @return bool
	 */
	public static function bb_is_building_shared_comment_tree() {
		return self::$bb_building_shared_tree;
	}

	/**
	 * Get the SQL condition on the spam status of comments.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param string $spam Spam status: 'ham_only', 'spam_only' or 'all'.
	 *
	 * @return string
	 */
	protected static function bb_get_comment_spam_sql( $spam ) {
		// Loose comparisons, as before this was moved here.
		if ( 'ham_only' == $spam ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
			return 'AND a.is_spam = 0';
		} elseif ( 'spam_only' == $spam ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
			return 'AND a.is_spam = 1';
		}

		return '';
	}

	/**
	 * Get the WHERE clause of the query of a full comment tree, before it is filtered.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param string $spam                Spam status: 'ham_only', 'spam_only' or 'all'.
	 * @param int    $top_level_parent_id ID of the root activity of the comments.
	 * @param int    $left                Left-most node boundary.
	 * @param int    $right               Right-most node boundary.
	 * @param bool   $use_legacy_query    Whether the legacy query is used.
	 *
	 * @return string
	 */
	protected static function bb_get_comment_tree_where_sql( $spam, $top_level_parent_id, $left, $right, $use_legacy_query ) {
		global $wpdb;

		$spam_sql = self::bb_get_comment_spam_sql( $spam );

		if ( $use_legacy_query ) {
			return $wpdb->prepare( "WHERE a.type = 'activity_comment' {$spam_sql} AND a.item_id = %d AND a.mptt_left > %d AND a.mptt_left < %d", $top_level_parent_id, $left, $right ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}

		return "WHERE a.type = 'activity_comment' {$spam_sql} AND a.item_id = $top_level_parent_id and a.mptt_left > $left AND a.mptt_left < $right";
	}

	/**
	 * Take the comments the current viewer must not see out of a full comment tree.
	 *
	 * A full comment tree is cached once for every viewer, so it is built without the
	 * conditions that depend on the viewer (see bb_is_building_shared_comment_tree()). The
	 * comments those conditions remove for the current viewer come from the
	 * `bb_activity_comment_tree_hidden_ids` filter. They are taken out and the tree is built
	 * again from the other comments, in the order the query returned them, with the same
	 * builder the query result goes through. The result is the tree the query gives when it
	 * applies those conditions itself: a comment whose parent is taken out is listed at the
	 * root, and every depth is computed again.
	 *
	 * The cached tree is not changed: the comments are copied before they are built again.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param array  $comments            Full comment tree.
	 * @param int[]  $order               IDs of its comments in the order the query returned them.
	 * @param string $spam                Spam status of the request.
	 * @param int    $top_level_parent_id ID of the root activity of the comments.
	 * @param int    $left                Left-most node boundary.
	 * @param int    $right               Right-most node boundary.
	 * @param bool   $use_legacy_query    Whether the legacy query built the tree.
	 * @param int    $activity_id         Activity ID the tree belongs to.
	 *
	 * @return array The comment tree for the current viewer.
	 */
	protected static function bb_filter_comment_tree_for_viewer( $comments, $order, $spam, $top_level_parent_id, $left, $right, $use_legacy_query, $activity_id ) {
		if ( empty( $comments ) || ! is_array( $comments ) ) {
			return $comments;
		}

		$where_sql = self::bb_get_comment_tree_where_sql( $spam, $top_level_parent_id, $left, $right, $use_legacy_query );

		/**
		 * Filters the comments of a full comment tree that the current viewer must not see.
		 *
		 * A full comment tree is built once for every viewer and cached: its query is filtered
		 * while BBoss_Activity_Activity::bb_is_building_shared_comment_tree() is true, and a
		 * `bp_activity_comments_get_where_conditions` callback must then leave out the
		 * conditions that depend on the viewer. Return the IDs of the comments those conditions
		 * remove for the current viewer here instead, on every request.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param int[]  $hidden_ids          IDs of the comments to take out.
		 * @param string $where_sql           WHERE clause of the tree query, before it is filtered.
		 * @param int    $activity_id         Activity ID the tree belongs to.
		 * @param int    $top_level_parent_id ID of the root activity of the comments.
		 */
		$hidden_ids = apply_filters( 'bb_activity_comment_tree_hidden_ids', array(), $where_sql, $activity_id, $top_level_parent_id );
		$hidden_ids = array_flip( wp_parse_id_list( $hidden_ids ) );
		unset( $hidden_ids[0] );

		if ( empty( $hidden_ids ) ) {
			return $comments;
		}

		$nodes = array();
		self::bb_flatten_comment_tree( $comments, $nodes );

		$by_id    = array();
		$has_hide = false;
		foreach ( $nodes as $node ) {
			$node_id           = (int) $node->id;
			$by_id[ $node_id ] = $node;
			if ( isset( $hidden_ids[ $node_id ] ) ) {
				$has_hide = true;
			}
		}

		if ( ! $has_hide ) {
			return $comments;
		}

		// The other comments, in the order of the query, as copies.
		$rows = array();
		foreach ( (array) $order as $comment_id ) {
			$comment_id = (int) $comment_id;
			if ( ! isset( $by_id[ $comment_id ] ) || isset( $hidden_ids[ $comment_id ] ) ) {
				continue;
			}

			$row           = clone $by_id[ $comment_id ];
			$row->children = array();
			$rows[]        = $row;

			unset( $by_id[ $comment_id ] );
		}

		// The comments taken out are no longer loaded in this request.
		self::bb_forget_loaded_comments_of( $top_level_parent_id );

		// Child counts are kept on the copies, so they are not counted again.
		return self::bb_build_comment_tree( $rows, $top_level_parent_id, $spam, false );
	}

	/**
	 * Forget the comments of a root activity loaded in this request.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int $root_id ID of the root activity.
	 */
	protected static function bb_forget_loaded_comments_of( $root_id ) {
		$root_id = (int) $root_id;
		if ( empty( self::$bb_loaded_comments[ $root_id ] ) ) {
			return;
		}

		foreach ( array_keys( self::$bb_loaded_comments[ $root_id ] ) as $comment_id ) {
			unset( self::$bb_loaded_comment_roots[ $comment_id ] );
		}

		unset( self::$bb_loaded_comments[ $root_id ] );
	}

	/**
	 * Build a nested comment tree from comment rows.
	 *
	 * The rows are nested in their fetch order: a comment goes under its parent when the
	 * parent is one of the rows, and at the root otherwise (a direct reply, a comment whose
	 * parent is spam, hidden or outside the page, or a comment in a parent loop). Every
	 * comment gets its depth in the whole thread, and its child counts when asked.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param array  $descendants         Comment rows in fetch order.
	 * @param int    $top_level_parent_id ID of the root activity of the comments.
	 * @param string $spam                Spam status of the request.
	 * @param bool   $with_child_counts   Whether child counts are added to every comment.
	 *
	 * @return array Nested comment tree, keyed by comment ID.
	 */
	protected static function bb_build_comment_tree( $descendants, $top_level_parent_id, $spam, $with_child_counts ) {
		$comments = array();

		$ref = array();

		// Build the tree in two passes so its shape does not depend on the fetch order
		// (`bp_activity_comments_get_misc_sql` can change it): first register every
		// comment, then attach each one under its parent.
		foreach ( (array) $descendants as $d ) {
			$d->children   = array();
			$ref[ $d->id ] = $d;
		}

		// Comments whose parent chain loops back to themselves (corrupt
		// secondary_item_id) cannot be nested; they are shown at the root.
		$cyclic_ids = self::get_cyclic_comment_ids( $ref );

		// The root keeps direct replies, comments whose parent is not in this result
		// (spam, moderated or outside the page) and the cyclic comments. Both loops keep
		// the fetch order, so siblings are listed in the order of the query.
		foreach ( $ref as $d ) {
			if ( isset( $ref[ $d->secondary_item_id ] ) && ! isset( $cyclic_ids[ (int) $d->id ] ) ) {
				$ref[ $d->secondary_item_id ]->children[ $d->id ] = $d;
			} else {
				$comments[ $d->id ] = $d;
			}
		}

		// Remember the loaded comments, so the child counts below and the per-comment
		// lookups made while rendering them are loaded for all of them at once.
		self::bb_register_loaded_comments( $comments, $top_level_parent_id );

		// Child counts come from SQL and do not depend on the tree.
		if ( $with_child_counts ) {
			foreach ( (array) $descendants as $d ) {
				$comments_count = self::bb_get_all_activity_comment_children_count(
					array(
						'spam'     => $spam,
						'activity' => $d,
					)
				);
				if ( ! empty( $comments_count ) ) {
					$ref[ $d->id ]->all_child_count = $comments_count['all_child_count'];
					$ref[ $d->id ]->top_level_count = $comments_count['top_level_count'];
				}
			}
		}

		// Calculate depth for each item.
		foreach ( $ref as &$r ) {
			$depth     = 1;
			$parent_id = $r->secondary_item_id;
			$visited   = array( (int) $r->id => true );

			// A cyclic comment sits at the root.
			if ( isset( $cyclic_ids[ (int) $r->id ] ) ) {
				$parent_id = $r->item_id;
			}

			while ( $parent_id !== $r->item_id ) {
				++$depth;

				// Stop at a cyclic comment (it sits at the root, depth 1) and at any other
				// loop in the parent chain, for example one through parents fetched below.
				if ( isset( $cyclic_ids[ (int) $parent_id ] ) || isset( $visited[ (int) $parent_id ] ) ) {
					break;
				}
				$visited[ (int) $parent_id ] = true;

				// When display_comments=stream, the parent comment may not be part of the
				// returned results, so we manually fetch it.
				if ( empty( $ref[ $parent_id ] ) ) {
					$direct_parent = new BBoss_Activity_Activity( $parent_id );
					if ( isset( $direct_parent->secondary_item_id ) ) {
						// If the direct parent is not an activity update, that means we've reached
						// the parent activity item (eg. new_blog_post).
						if ( 'activity_update' !== $direct_parent->type ) {
							if ( 'activity_comment' === $direct_parent->type ) {
								$parent_id = $direct_parent->secondary_item_id;
							} else {
								// the parent activity item (eg. new_blog_post).
								$parent_id = $r->item_id;
							}
						} else {
							$parent_id = $direct_parent->secondary_item_id;
						}
					} else {
						// Something went wrong.  Short-circuit the depth calculation.
						$parent_id = $r->item_id;
					}
				} else {
					$parent_id = $ref[ $parent_id ]->secondary_item_id;
				}
			}
			$ref[ $r->id ]->depth = $depth;
		}

		return $comments;
	}

	/**
	 * Remember comments loaded in this request.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param array $comments Comment tree (comments with nested `children`) or flat list.
	 * @param int   $root_id  ID of the root activity the comments belong to.
	 */
	protected static function bb_register_loaded_comments( $comments, $root_id ) {
		$root_id = (int) $root_id;
		if ( empty( $root_id ) || empty( $comments ) || ! is_array( $comments ) ) {
			return;
		}

		$nodes = array();
		self::bb_flatten_comment_tree( $comments, $nodes );

		// Keep the list bounded in long requests (CLI, background jobs).
		if ( count( self::$bb_loaded_comment_roots ) + count( $nodes ) > self::LOADED_COMMENTS_LIMIT ) {
			self::bb_reset_loaded_comments();
		}

		foreach ( $nodes as $node ) {
			if ( empty( $node->id ) ) {
				continue;
			}

			$node_id = (int) $node->id;

			// A comment loaded again (for example a cached tree after the built one) replaces
			// the older object, and its lookups are made again.
			self::$bb_loaded_comments[ $root_id ][ $node_id ] = $node;
			self::$bb_loaded_comment_roots[ $node_id ]        = $root_id;
			unset( self::$bb_children_count_primed[ $node_id ] );
			foreach ( array_keys( self::$bb_viewer_children_count_primed ) as $viewer ) {
				unset( self::$bb_viewer_children_count_primed[ $viewer ][ $node_id ] );
			}
		}
	}

	/**
	 * Get the IDs of the comments loaded in this request together with a comment.
	 *
	 * These are the comments of the same root activity that get_activity_comments() returned
	 * in this request, so code that runs once per rendered comment can load its data for all
	 * of them in one query. A comment that was not loaded that way is returned alone.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int $comment_id Comment ID.
	 *
	 * @return int[] Comment IDs, including `$comment_id`.
	 */
	public static function bb_get_loaded_comment_ids( $comment_id ) {
		$comment_id = (int) $comment_id;

		if ( empty( self::$bb_loaded_comment_roots[ $comment_id ] ) ) {
			return empty( $comment_id ) ? array() : array( $comment_id );
		}

		return array_keys( self::$bb_loaded_comments[ self::$bb_loaded_comment_roots[ $comment_id ] ] );
	}

	/**
	 * Forget the comments loaded in this request.
	 *
	 * @since BuddyBoss 3.8.3
	 */
	public static function bb_reset_loaded_comments() {
		self::$bb_loaded_comments       = array();
		self::$bb_loaded_comment_roots  = array();
		self::$bb_children_count_primed = array();
		self::bb_reset_viewer_children_counts();
	}

	/**
	 * Forget the child counts counted for viewers in this request.
	 *
	 * It runs when comments are loaded again, saved or deleted, and when a moderation
	 * record changes (see BBoss_Core_Suspend::bb_reset_request_suspended_content()).
	 *
	 * @since BuddyBoss 3.8.3
	 */
	public static function bb_reset_viewer_children_counts() {
		self::$bb_viewer_children_counts       = array();
		self::$bb_viewer_children_count_primed = array();
	}

	/**
	 * Get the root activity whose comments a child count reads.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param object $activity Activity or activity comment.
	 *
	 * @return int
	 */
	protected static function bb_get_count_root_id( $activity ) {
		if ( isset( $activity->type ) && 'activity_comment' === $activity->type && ! empty( $activity->item_id ) ) {
			return (int) $activity->item_id;
		}

		return isset( $activity->id ) ? (int) $activity->id : 0;
	}

	/**
	 * Whether the comment counts of a thread are the same for every viewer.
	 *
	 * Child counts are cached for every viewer (`bp_activity_comment_count_<id>`). With the
	 * Moderation component, the count query leaves out, for the current viewer, the comments
	 * of members they blocked or are blocked by; such counts must not be cached for others,
	 * nor served from what another viewer counted.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int $root_id ID of the root activity of the comments.
	 *
	 * @return bool
	 */
	public static function bb_comment_counts_are_shared( $root_id ) {
		/**
		 * Filters whether the comment counts of a thread are the same for every viewer.
		 *
		 * Return false when the count query gives the current viewer counts another viewer
		 * may not get. The counts are then counted for this viewer and kept for the request.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param bool $shared  Whether the counts are the same for every viewer.
		 * @param int  $root_id ID of the root activity of the comments.
		 */
		return (bool) apply_filters( 'bb_activity_comment_counts_are_shared', true, (int) $root_id );
	}

	/**
	 * Get the variant of a cached comment tree.
	 *
	 * All trees of an activity share one cache key, so every existing cache delete clears
	 * them, and each tree is stored under its variant. The variant holds everything the
	 * request can change in the tree: the spam status, the ORDER BY clause (after the
	 * `bp_activity_comments_get_misc_sql` filter), whether child counts are added to every
	 * comment, whether the legacy query built it, and the callbacks that filter the query
	 * (for example the Moderation component's, which are not added for an administrator who
	 * bypasses moderation). A tree is then never served to a request that asks for another
	 * spam status or order, or whose query is filtered differently.
	 *
	 * The tree does not depend on the viewer: see bb_filter_comment_tree_for_viewer().
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param string $spam              Spam status: 'ham_only', 'spam_only' or 'all'.
	 * @param string $order_sql         ORDER BY clause of the comment query.
	 * @param bool   $with_child_counts Whether child counts are added to every comment.
	 * @param bool   $use_legacy_query  Whether the legacy query builds the tree.
	 * @param int    $activity_id       Activity ID the tree belongs to.
	 *
	 * @return string Variant key.
	 */
	protected static function bb_get_comment_tree_cache_variant( $spam, $order_sql, $with_child_counts, $use_legacy_query, $activity_id ) {
		$variant = implode(
			'|',
			array(
				is_string( $spam ) && '' !== $spam ? $spam : 'all',
				md5( (string) $order_sql ),
				$with_child_counts ? 'counts' : 'tree',
				$use_legacy_query ? 'legacy' : 'query',
				self::bb_get_comment_query_filters_signature(),
			)
		);

		/**
		 * Filters the variant a comment tree is cached under.
		 *
		 * Add anything else that changes the tree for a request, so such trees are cached
		 * apart. Trees are cached for every viewer, so do not add per-viewer data: leave the
		 * comments a viewer must not see out with the `bb_activity_comment_tree_hidden_ids`
		 * filter instead.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param string $variant     Variant key.
		 * @param int    $activity_id Activity ID the tree belongs to.
		 * @param string $spam        Spam status.
		 * @param string $order_sql   ORDER BY clause of the comment query.
		 */
		return (string) apply_filters( 'bb_activity_comment_tree_cache_variant', $variant, $activity_id, $spam, $order_sql );
	}

	/**
	 * Get a signature of the callbacks that filter the comment tree query.
	 *
	 * The callbacks of `bp_activity_comments_get_join_sql` and
	 * `bp_activity_comments_get_where_conditions` decide which comments the tree holds, and
	 * they can differ between requests: the Moderation component adds none when it is
	 * inactive, or for an administrator who bypasses moderation (`modbypass`).
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @return string
	 */
	protected static function bb_get_comment_query_filters_signature() {
		global $wp_filter;

		$callbacks = array();
		foreach ( array( 'bp_activity_comments_get_join_sql', 'bp_activity_comments_get_where_conditions' ) as $hook ) {
			if ( empty( $wp_filter[ $hook ] ) || ! $wp_filter[ $hook ] instanceof WP_Hook ) {
				continue;
			}

			foreach ( $wp_filter[ $hook ]->callbacks as $priority => $hooked ) {
				foreach ( $hooked as $callback ) {
					$function = isset( $callback['function'] ) ? $callback['function'] : '';
					if ( is_string( $function ) ) {
						$name = $function;
					} elseif ( is_array( $function ) && isset( $function[0], $function[1] ) ) {
						$name = ( is_object( $function[0] ) ? get_class( $function[0] ) : (string) $function[0] ) . '::' . $function[1];
					} elseif ( is_object( $function ) ) {
						$name = get_class( $function );
					} else {
						$name = '';
					}

					$callbacks[] = $hook . ':' . $priority . ':' . $name;
				}
			}
		}

		return empty( $callbacks ) ? 'unfiltered' : md5( implode( '|', $callbacks ) );
	}

	/**
	 * Get the SQL condition that selects the comments after the "View more comments" cursor.
	 *
	 * Comments are listed by date, then by ID (see COMMENTS_ORDER_SQL and its tie-breaker), so
	 * the next page starts after the cursor comment in that same order:
	 * `a.date_recorded < t OR ( a.date_recorded = t AND a.id < x )` for a newest-first list,
	 * with `>` for an oldest-first list. `x` is the cursor comment and `t` its own date, read
	 * on the server. The timestamp the client sends is only used when the cursor comment no
	 * longer exists (for example it was deleted), because it is not always the recorded date
	 * (the REST `date` of an edited comment is the edit time). Dates are GMT, as stored.
	 *
	 * A `bp_activity_comments_get_misc_sql` filter that does not sort by date first keeps the
	 * cursor used before, which compares the ID first.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int        $last_comment_id        ID of the last comment of the previous page.
	 * @param int|string $last_comment_timestamp Its timestamp sent by the client: a Unix time or a date.
	 * @param string     $direction              Paging direction, 'ASC' or 'DESC'.
	 * @param string     $order_sql              ORDER BY clause of the comment query.
	 * @param int        $root_id                ID of the root activity of the comments.
	 *
	 * @return string SQL condition, starting with ' AND ', or an empty string.
	 */
	protected static function bb_get_comments_cursor_sql( $last_comment_id, $last_comment_timestamp, $direction, $order_sql, $root_id ) {
		global $wpdb;

		$last_comment_id = (int) $last_comment_id;
		if ( empty( $last_comment_id ) ) {
			return '';
		}

		$last_date = self::bb_get_comment_cursor_date( $last_comment_id, $root_id );

		// The cursor comment is gone: use the timestamp the client sent, as GMT.
		if ( empty( $last_date ) && ! empty( $last_comment_timestamp ) ) {
			if ( is_numeric( $last_comment_timestamp ) ) {
				$timestamp = (int) $last_comment_timestamp;
			} else {
				$timestamp = strtotime( sanitize_text_field( $last_comment_timestamp ) );
			}

			if ( ! empty( $timestamp ) && $timestamp > 0 ) {
				$last_date = gmdate( 'Y-m-d H:i:s', $timestamp );
			}
		}

		// No position to page from: list from the start, as without a cursor.
		if ( empty( $last_date ) ) {
			return '';
		}

		$comparison_op = ( 'DESC' === strtoupper( (string) $direction ) ) ? '<' : '>';

		// The list is sorted by date first: page by date, then by ID within the same date.
		if ( is_string( $order_sql ) && preg_match( '/\bORDER\s+BY\s+(`?a`?\.)?`?date_recorded`?(\s|,|$)/i', $order_sql ) ) {
			return $wpdb->prepare(
				" AND ( a.date_recorded {$comparison_op} %s OR ( a.date_recorded = %s AND a.id {$comparison_op} %d ) ) ", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$last_date,
				$last_date,
				$last_comment_id
			);
		}

		// Any other order: the ID-first cursor used before.
		$comparison_eq_op = ( 'DESC' === strtoupper( (string) $direction ) ) ? '>=' : '<=';

		return $wpdb->prepare(
			" AND ( a.id {$comparison_op} %d OR ( a.id {$comparison_eq_op} %d AND a.date_recorded {$comparison_op} %s ) ) ", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$last_comment_id,
			$last_comment_id,
			$last_date
		);
	}

	/**
	 * Get the recorded date (GMT) of the comment a "View more comments" page starts after.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int $comment_id Comment ID.
	 * @param int $root_id    ID of the root activity the comment must belong to.
	 *
	 * @return string Date as stored, or an empty string when the comment is not in that thread.
	 */
	protected static function bb_get_comment_cursor_date( $comment_id, $root_id ) {
		global $wpdb;

		$comment_id = (int) $comment_id;
		$root_id    = (int) $root_id;

		$row = wp_cache_get( $comment_id, 'bp_activity' );
		if ( empty( $row ) || ! isset( $row->date_recorded, $row->item_id, $row->type ) ) {
			$bp  = bboss();
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT id, item_id, type, date_recorded FROM {$bp->activity->table_name} WHERE id = %d", $comment_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		if (
			empty( $row ) ||
			'activity_comment' !== $row->type ||
			( ! empty( $root_id ) && $root_id !== (int) $row->item_id ) ||
			empty( $row->date_recorded )
		) {
			return '';
		}

		return (string) $row->date_recorded;
	}

	/**
	 * Add an `a.id` tie-breaker to a comment ORDER BY clause that has none.
	 *
	 * The "View more comments" cursor pages by comment ID within the same second, so the
	 * query must sort comments recorded in the same second by ID in the paging direction.
	 * A `bp_activity_comments_get_misc_sql` filter that replaces the clause with only
	 * `ORDER BY a.date_recorded DESC` drops the default tie-breaker, and such comments
	 * would be repeated or never reached.
	 *
	 * Clauses that already sort by an `id` column, or that have no ORDER BY, are returned
	 * unchanged.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param string $misc      ORDER BY (and optional LIMIT) clause.
	 * @param string $direction Paging direction, 'ASC' or 'DESC'. Empty uses the direction
	 *                          of the first ORDER BY column.
	 *
	 * @return string The clause, with `a.id <direction>` appended to the ORDER BY when needed.
	 */
	public static function bb_add_comments_order_tiebreaker( $misc, $direction = '' ) {
		if ( ! is_string( $misc ) || ! preg_match( '/^(.*?\bORDER\s+BY\s+)(.+?)(\s+LIMIT\s+.*)?$/is', $misc, $matches ) ) {
			return $misc;
		}

		$order_by = rtrim( $matches[2], " \t\n\r\0\x0B;" );

		// Already sorted by an ID column (a.id, `id`, id), so the order is stable.
		if ( preg_match( '/(^|[^\w$])`?id`?(\s|,|\)|$)/i', $order_by ) ) {
			return $misc;
		}

		$direction = strtoupper( (string) $direction );
		if ( 'ASC' !== $direction && 'DESC' !== $direction ) {
			$first     = explode( ',', $order_by, 2 );
			$direction = preg_match( '/\bDESC\b/i', $first[0] ) ? 'DESC' : 'ASC';
		}

		$limit = isset( $matches[3] ) ? $matches[3] : '';

		return $matches[1] . $order_by . ', a.id ' . $direction . $limit;
	}

	/**
	 * Find the comments whose parent chain loops back to themselves.
	 *
	 * A comment that is its own parent, or two or more comments that are each other's
	 * parents, can only come from corrupt `secondary_item_id` data. Such comments cannot be
	 * nested, so the tree builder puts them at the root. Comments that hang below a loop
	 * are not part of it and nest as usual.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param array $ref Comments keyed by ID, each with a `secondary_item_id`.
	 *
	 * @return array IDs of the comments that are part of a loop, as keys.
	 */
	protected static function get_cyclic_comment_ids( $ref ) {
		$cyclic = array();
		$done   = array();

		foreach ( array_keys( $ref ) as $start_id ) {
			$start_id = (int) $start_id;
			if ( isset( $done[ $start_id ] ) ) {
				continue;
			}

			// Walk up the parents inside this result until the chain leaves it, reaches a
			// comment already checked, or comes back to a comment on this walk.
			$path       = array();
			$current_id = $start_id;
			while ( isset( $ref[ $current_id ] ) && ! isset( $done[ $current_id ] ) && ! isset( $path[ $current_id ] ) ) {
				$path[ $current_id ] = true;
				$current_id          = (int) $ref[ $current_id ]->secondary_item_id;
			}

			// Back on this walk: the comments from that point on form the loop.
			$in_loop = false;
			foreach ( array_keys( $path ) as $path_id ) {
				if ( isset( $path[ $current_id ] ) && $path_id === $current_id ) {
					$in_loop = true;
				}
				if ( $in_loop ) {
					$cyclic[ $path_id ] = true;
				}
				$done[ $path_id ] = true;
			}
		}

		return $cyclic;
	}

	/**
	 * Re-resolve every viewer-dependent name value on a nested activity comment tree.
	 *
	 * The comment tree is cached per activity in the persistent, global `bp_activity_comments`
	 * group with no viewer in the key, so one request's tree is served verbatim to the next
	 * visitor — including a logged-out one. Three values on each node carry a member's name and
	 * must therefore be rebuilt for the current viewer rather than served from the cache:
	 *
	 * - `user_fullname`, resolved by bboss_core_get_user_displayname(), which redacts a name part
	 *   the viewer may not see;
	 * - `action`, the rendered sentence ("<a…>Name</a> posted a new activity comment") that the
	 *   REST endpoint returns as `title`. get_activity_data() generates it through
	 *   bboss_activity_generate_action_string() -> bboss_core_get_userlink() ->
	 *   bboss_core_get_user_displayname(), so it is resolved for whoever populated the cache;
	 * - `display_name`, the raw wp_users column get_activity_data() copies onto each node. It is
	 *   the same for every viewer, but it is refreshed here so a rename is not served stale — the
	 *   cache is invalidated only when a comment is added, edited or deleted, never when a name
	 *   or its visibility changes, which is also why this re-resolution belongs on every read.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param array $comments Nested comment tree as returned by get_activity_comments().
	 * @return array The same tree with its name values resolved for the current viewer.
	 */
	protected static function bb_refresh_comment_tree_viewer_fields( $comments ) {
		if ( empty( $comments ) || ! is_array( $comments ) || ! bboss_is_active( 'xprofile' ) ) {
			return $comments;
		}

		$nodes = array();
		self::bb_flatten_comment_tree( $comments, $nodes );

		if ( empty( $nodes ) ) {
			return $comments;
		}

		// Resolve the whole tree in one batch first. bp_core_get_user_displaynames() calls
		// cache_users() and bb_core_prime_user_displayname_caches(), which fill the WP user,
		// xprofile-data and visibility caches that the per-node action regeneration below reads
		// back one member at a time — so rebuilding the action strings costs no extra queries.
		$fullnames = (array) bboss_core_get_user_displaynames( wp_list_pluck( $nodes, 'user_id' ) );

		foreach ( $nodes as $node ) {
			$user_id = isset( $node->user_id ) ? (int) $node->user_id : 0;

			if ( $user_id && ! empty( $fullnames[ $user_id ] ) ) {
				$node->user_fullname = $fullnames[ $user_id ];
			}

			if ( $user_id && isset( $node->display_name ) ) {
				// The raw wp_users row, read straight from the `users` cache group that
				// cache_users() filled above. get_userdata() resolves to the same value, but wraps
				// the row in a WP_User whose construction also loads and maps the member's
				// capabilities — work nothing here reads, paid once per node.
				$user_data = BBoss_Core_User::get_core_userdata( $user_id );

				// Only when the user still exists: get_activity_data() leaves the property alone
				// for a deleted user, and the cache-hit path must not diverge from it.
				if ( ! empty( $user_data ) ) {
					$node->display_name = $user_data->display_name;
				}
			}

			// Regenerate unconditionally, keeping the cached string only when no format callback
			// is registered for the type (bp_activity_generate_action_string() returns false).
			// This is what BP_Activity_Activity::get() already does to every top-level activity in
			// the same response through generate_action_strings(), and unlike a "only when the
			// stored action column was empty" rule it also disinfects trees written by an earlier
			// version — the group is persistent and has no TTL, so a leaking entry would otherwise
			// survive the upgrade until the activity's comments changed.
			$generated_action = bboss_activity_generate_action_string( $node );
			if ( false !== $generated_action ) {
				$node->action = $generated_action;
			}
		}

		return $comments;
	}

	/**
	 * Collect every comment object of a nested comment tree into a flat list.
	 *
	 * @since BuddyBoss 3.5.0
	 *
	 * @param array $comments Nested comment tree (objects with a `children` array).
	 * @param array $nodes    Accumulator, passed by reference.
	 */
	private static function bb_flatten_comment_tree( $comments, &$nodes ) {
		foreach ( (array) $comments as $comment ) {
			if ( ! is_object( $comment ) ) {
				continue;
			}

			$nodes[] = $comment;

			if ( ! empty( $comment->children ) ) {
				self::bb_flatten_comment_tree( $comment->children, $nodes );
			}
		}
	}

	/**
	 * Rebuild nested comment tree under an activity or activity comment.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @global wpdb $wpdb WordPress database abstraction object.
	 *
	 * @param int $parent_id ID of an activity or activity comment.
	 * @param int $left      Node boundary start for activity or activity comment.
	 * @return int Right Node boundary of activity or activity comment.
	 */
	public static function rebuild_activity_comment_tree( $parent_id, $left = 1 ) {
		global $wpdb;

		$bp = bboss();

		// The right value of this node is the left value + 1.
		$right = intval( $left + 1 );

		// Get all descendants of this node.
		$comments    = self::get_child_comments( $parent_id );
		$descendants = wp_list_pluck( $comments, 'id' );

		// Loop the descendants and recalculate the left and right values.
		foreach ( (array) $descendants as $descendant_id ) {
			$right = self::rebuild_activity_comment_tree( $descendant_id, $right );
		}

		// We've got the left value, and now that we've processed the children
		// of this node we also know the right value.
		if ( 1 === $left ) {
			$wpdb->query( $wpdb->prepare( "UPDATE {$bp->activity->table_name} SET mptt_left = %d, mptt_right = %d WHERE id = %d", $left, $right, $parent_id ) );
		} else {
			$wpdb->query( $wpdb->prepare( "UPDATE {$bp->activity->table_name} SET mptt_left = %d, mptt_right = %d WHERE type = 'activity_comment' AND id = %d", $left, $right, $parent_id ) );
		}

		// Return the right value of this node + 1.
		return intval( $right + 1 );
	}

	/**
	 * Get child comments of an activity or activity comment.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @global wpdb $wpdb WordPress database abstraction object.
	 *
	 * @param int $parent_id ID of an activity or activity comment.
	 * @return object Numerically indexed array of child comments.
	 */
	public static function get_child_comments( $parent_id ) {
		global $wpdb;

		$bp        = bboss();
		$cache_key = 'bp_get_child_comments_' . $parent_id;
		$result    = wp_cache_get( $cache_key, 'bp_activity_comments' );

		if ( false === $result ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery
			$result = $wpdb->get_results( $wpdb->prepare( "SELECT id FROM {$bp->activity->table_name} WHERE type = 'activity_comment' AND secondary_item_id = %d", $parent_id ) );
			wp_cache_set( $cache_key, $result, 'bp_activity_comments' );
		}

		return $result;
	}

	/**
	 * Get a list of components that have recorded activity associated with them.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param bool $skip_last_activity If true, components will not be
	 *                                 included if the only activity type associated with them is
	 *                                 'last_activity'. (Since 2.0.0, 'last_activity' is stored in
	 *                                 the activity table, but these items are not full-fledged
	 *                                 activity items.) Default: true.
	 * @return array List of component names.
	 */
	public static function get_recorded_components( $skip_last_activity = true ) {
		global $wpdb;

		$bp = bboss();

		if ( true === $skip_last_activity ) {
			$components = $wpdb->get_col( "SELECT DISTINCT component FROM {$bp->activity->table_name} WHERE action != '' AND action != 'last_activity' ORDER BY component ASC" );
		} else {
			$components = $wpdb->get_col( "SELECT DISTINCT component FROM {$bp->activity->table_name} ORDER BY component ASC" );
		}

		return $components;
	}

	/**
	 * Get sitewide activity items for use in an RSS feed.
	 *
	 * @since BuddyPress 1.0.0
	 *
	 * @param int $limit Optional. Number of items to fetch. Default: 35.
	 * @return array $activity_feed List of activity items, with RSS data added.
	 */
	public static function get_sitewide_items_for_feed( $limit = 35 ) {
		$activities    = bboss_activity_get_sitewide( array( 'max' => $limit ) );
		$activity_feed = array();

		for ( $i = 0, $count = count( $activities ); $i < $count; ++$i ) {
			$title                              = explode( '<span', $activities[ $i ]['content'] );
			$activity_feed[ $i ]['title']       = trim( wp_strip_all_tags( $title[0] ) );
			$activity_feed[ $i ]['link']        = $activities[ $i ]['primary_link'];
			$activity_feed[ $i ]['description'] = @sprintf( $activities[ $i ]['content'], '' );
			$activity_feed[ $i ]['pubdate']     = $activities[ $i ]['date_recorded'];
		}

		return $activity_feed;
	}

	/**
	 * SQL condition for an activity that is visible site wide.
	 *
	 * A comment copies the hide_sitewide value of the item it belongs to (its item_id) only when
	 * it is written, so a group made private later leaves its older comments at 0. A comment
	 * counts as visible only while that item is visible too.
	 *
	 * The item is read with a correlated scalar subquery on the primary key, which only runs
	 * for comment rows; a missing item or a NULL value counts as visible, like the row's own
	 * check. A `NOT EXISTS` form is materialized by MariaDB into full scans of the activity
	 * table, one per scope branch, and doubled the feed query on a 200k-row table.
	 *
	 * @since BuddyBoss 3.7.1
	 *
	 * @param string $alias Alias of the activity table in the outer query, without the dot.
	 *
	 * @return string SQL condition.
	 */
	public static function get_visible_sitewide_sql( $alias = 'a' ) {
		$table = bboss()->activity->table_name;

		return "( {$alias}.hide_sitewide = 0 AND ( {$alias}.type <> 'activity_comment' OR COALESCE( ( SELECT hp.hide_sitewide FROM {$table} hp WHERE hp.id = {$alias}.item_id ), 0 ) = 0 ) )";
	}

	/**
	 * Create SQL IN clause for filter queries.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @see BBoss_Activity_Activity::get_filter_sql()
	 *
	 * @param string     $field The database field.
	 * @param array|bool $items The values for the IN clause, or false when none are found.
	 * @return string|false
	 */
	public static function get_in_operator_sql( $field, $items ) {
		global $wpdb;

		// Split items at the comma.
		if ( ! is_array( $items ) ) {
			$items = explode( ',', $items );
		}

		// Array of prepared integers or quoted strings.
		$items_prepared = array();

		// Clean up and format each item.
		foreach ( $items as $item ) {
			// Clean up the string.
			$item = trim( $item );
			// Pass everything through prepare for security and to safely quote strings.
			$items_prepared[] = ( is_numeric( $item ) ) ? $wpdb->prepare( '%d', $item ) : $wpdb->prepare( '%s', $item );
		}

		// Build IN operator sql syntax.
		if ( count( $items_prepared ) ) {
			return sprintf( '%s IN ( %s )', trim( $field ), implode( ',', $items_prepared ) );
		} else {
			return false;
		}
	}

	/**
	 * Create filter SQL clauses.
	 *
	 * @since BuddyPress 1.5.0
	 *
	 * @param array $filter_array {
	 *     Fields and values to filter by.
	 *
	 *     @type array|string|int $user_id      User ID(s).
	 *     @type array|string     $object       Corresponds to the 'component'
	 *                                          column in the database.
	 *     @type array|string     $action       Corresponds to the 'type' column
	 *                                          in the database.
	 *     @type array|string|int $primary_id   Corresponds to the 'item_id'
	 *                                          column in the database.
	 *     @type array|string|int $secondary_id Corresponds to the
	 *                                          'secondary_item_id' column in the database.
	 *     @type int              $offset       Return only those items with an ID greater
	 *                                          than the offset value.
	 *     @type string           $since        Return only those items that have a
	 *                                          date_recorded value greater than a
	 *                                          given MySQL-formatted date.
	 * }
	 * @return string The filter clause, for use in a SQL query.
	 */
	public static function get_filter_sql( $filter_array ) {

		$filter_sql = array();

		if ( ! empty( $filter_array['user_id'] ) ) {
			$user_sql = self::get_in_operator_sql( 'a.user_id', $filter_array['user_id'] );
			if ( ! empty( $user_sql ) ) {
				$filter_sql[] = $user_sql;
			}
		}

		if ( ! empty( $filter_array['object'] ) ) {
			$object_sql = self::get_in_operator_sql( 'a.component', $filter_array['object'] );
			if ( ! empty( $object_sql ) ) {
				$filter_sql[] = $object_sql;
			}
		}

		if ( ! empty( $filter_array['action'] ) ) {
			$action_sql = self::get_in_operator_sql( 'a.type', $filter_array['action'] );
			if ( ! empty( $action_sql ) ) {
				$filter_sql[] = $action_sql;
			}
		}

		if ( ! empty( $filter_array['primary_id'] ) ) {
			$pid_sql = self::get_in_operator_sql( 'a.item_id', $filter_array['primary_id'] );
			if ( ! empty( $pid_sql ) ) {
				$filter_sql[] = $pid_sql;
			}
		}

		if ( ! empty( $filter_array['secondary_id'] ) ) {
			$sid_sql = self::get_in_operator_sql( 'a.secondary_item_id', $filter_array['secondary_id'] );
			if ( ! empty( $sid_sql ) ) {
				$filter_sql[] = $sid_sql;
			}
		}

		if ( ! empty( $filter_array['offset'] ) ) {
			$sid_sql      = absint( $filter_array['offset'] );
			$filter_sql[] = "a.id >= {$sid_sql}";
		}

		if ( ! empty( $filter_array['since'] ) ) {
			// Validate that this is a proper Y-m-d H:i:s date.
			// Trick: parse to UNIX date then translate back.
			$translated_date = gmdate( 'Y-m-d H:i:s', strtotime( $filter_array['since'] ) );
			if ( $translated_date === $filter_array['since'] ) {
				if ( ! empty( $filter_array['since_date_column'] ) && 'date_updated' === $filter_array['since_date_column'] ) {
					$filter_sql[] = "a.date_updated > '{$translated_date}'";
				} else {
					$filter_sql[] = "a.date_recorded > '{$translated_date}'";
				}
			}
		}

		// Show unanswered activities only where clause.
		if ( ! empty( $filter_array['unanswered_only'] ) && ! apply_filters( 'bb_activity_unanswered_only_remove_sql', false ) ) {
			$filter_sql[] = "uac.item_id IS NULL";
		}

		if ( empty( $filter_sql ) ) {
			return false;
		}

		/**
		 * Filter the activity get filter sql.
		 *
		 * @since BuddyBoss 2.8.80
		 *
		 * @param string $filter_sql   The filter sql.
		 * @param array  $filter_array The filter array.
		 */
		return apply_filters( 'bb_activity_activity_get_filter_sql', join( ' AND ', $filter_sql ), $filter_array );
	}

	/**
	 * Get the date/time of last recorded activity.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @return string ISO timestamp.
	 */
	public static function get_last_updated() {
		global $wpdb;

		$bp = bboss();

		return $wpdb->get_var( "SELECT date_recorded FROM {$bp->activity->table_name} ORDER BY date_recorded DESC LIMIT 1" );
	}

	/**
	 * Get favorite count for a given user.
	 *
	 * @since BuddyPress 1.2.0
	 * @since BuddyBoss 2.5.20 Added `$activity_type` property to indicate whether the current ID is activity or comment.
	 *
	 * @param int    $user_id       The ID of the user whose favorites you're counting.
	 * @param string $activity_type Activity type.
	 *
	 * @return int $value A count of the user's favorites.
	 */
	public static function total_favorite_count( $user_id, $activity_type = 'activity' ) {

		// Get activities from user meta.
		$favorite_activity_entries = function_exists( 'bboss_activity_get_user_reacted_item_ids' )
			? bboss_activity_get_user_reacted_item_ids( $user_id, $activity_type )
			: array();
		if ( ! empty( $favorite_activity_entries ) ) {
			return count( $favorite_activity_entries );
		}

		// No favorites.
		return 0;
	}

	/**
	 * Check whether an activity item exists with a given string content.
	 *
	 * @since BuddyPress 1.1.0
	 *
	 * @param string $content The content to filter by.
	 * @return int|false The ID of the first matching item if found, otherwise false.
	 */
	public static function check_exists_by_content( $content ) {
		global $wpdb;

		$bp = bboss();

		$result = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$bp->activity->table_name} WHERE content = %s", $content ) );

		return is_numeric( $result ) ? (int) $result : false;
	}

	/**
	 * Hide all activity for a given user.
	 *
	 * @since BuddyPress 1.2.0
	 *
	 * @param int $user_id The ID of the user whose activity you want to mark hidden.
	 * @return mixed
	 */
	public static function hide_all_for_user( $user_id ) {
		global $wpdb;

		$bp = bboss();

		return $wpdb->get_var( $wpdb->prepare( "UPDATE {$bp->activity->table_name} SET hide_sitewide = 1 WHERE user_id = %d", $user_id ) );
	}

	/**
	 * Hide all is/has blocked user activity comments on other member posts.
	 *
	 * @since BuddyBoss 2.3.50
	 *
	 * @param array|object $activity_comments The activity object or array.
	 *
	 * @return array|object
	 */
	public static function get_filtered_activity_comments( $activity_comments ) {
		if ( ! empty( $activity_comments ) ) {
			foreach ( $activity_comments as $activity_id => $activity_comment ) {
				if (
					! empty( $activity_comment ) &&
					bboss_moderation_is_user_blocked_by( $activity_comment->user_id ) ||
					bboss_moderation_is_user_blocked( $activity_comment->user_id )
				) {
					unset( $activity_comments[ $activity_id ] );
				} elseif ( ! empty( $activity_comment->children ) ) {
					$activity_comment->children = self::get_filtered_activity_comments( $activity_comment->children );
				}
			}
		}

		return $activity_comments;
	}

	/**
	 * Get all activity children comments count and top level comment count based on id.
	 *
	 * @since BuddyBoss 2.5.80
	 * @since BuddyBoss 3.8.3 Reads the cache before building the query, and counts all
	 *                              comments loaded in the same request in one query.
	 *
	 * @param array $args Array of arguments.
	 *
	 * @return array Array of child and top level comment count.
	 */
	public static function bb_get_all_activity_comment_children_count( $args = array() ) {
		$all_child_count = 0;
		$top_level_count = 0;

		$activity = null;
		if ( ! empty( $args['activity'] ) ) {
			$activity = $args['activity'];
		}

		if (
			empty( $activity ) &&
			! $activity instanceof BBoss_Activity_Activity &&
			empty( $activity->id )
		) {
			return array(
				'all_child_count' => $all_child_count,
				'top_level_count' => $top_level_count,
			);
		}

		$comment_id = $activity->id;

		global $wpdb, $bp;

		// The cache key has no spam status, so only the counts without spam (what every
		// template and the REST comment endpoint ask for) are cached. Other statuses are
		// counted on each call, so they are never served to a request without spam.
		$use_cache   = isset( $args['spam'] ) && 'ham_only' === $args['spam'];
		$cache_group = 'bp_activity_comment_count_' . $comment_id;

		// The counts can differ per viewer (with the Moderation component, the members they
		// blocked or are blocked by). Such counts are kept for this viewer and request only.
		$shared = $use_cache && self::bb_comment_counts_are_shared( self::bb_get_count_root_id( $activity ) );
		$viewer = get_current_user_id();

		if ( $use_cache && ! $shared ) {
			if ( ! isset( self::$bb_viewer_children_counts[ $viewer ][ (int) $comment_id ] ) ) {
				self::bb_prime_loaded_comment_children_counts( $comment_id, false );
			}

			if ( isset( self::$bb_viewer_children_counts[ $viewer ][ (int) $comment_id ] ) ) {
				$counted = self::$bb_viewer_children_counts[ $viewer ][ (int) $comment_id ];

				return array(
					'all_child_count' => isset( $counted['all_child_count'] ) ? intval( $counted['all_child_count'] ) : 0,
					'top_level_count' => isset( $counted['top_level_count'] ) ? intval( $counted['top_level_count'] ) : 0,
				);
			}
		}

		if ( $shared ) {
			$cached = wp_cache_get( $cache_group, 'bp_activity_comments' );

			// A comment loaded with others in this request: count all of them in one query.
			if ( false === $cached && self::bb_prime_loaded_comment_children_counts( $comment_id ) ) {
				$cached = wp_cache_get( $cache_group, 'bp_activity_comments' );
			}

			if ( false !== $cached ) {
				return array(
					'all_child_count' => isset( $cached['all_child_count'] ) ? intval( $cached['all_child_count'] ) : 0,
					'top_level_count' => isset( $cached['top_level_count'] ) ? intval( $cached['top_level_count'] ) : 0,
				);
			}
		}

		$all_child_count_condition = 'a.item_id = ' . self::bb_get_children_count_item_id( $activity );

		// Select conditions.
		// When filtering spam (ham_only), also count orphaned comments in top_level_count.
		// Orphaned comments are replies to spam comments - they should be counted as root level.
		$top_level_case = 'a.secondary_item_id = ' . $comment_id;

		if ( ! empty( $args['spam'] ) && 'ham_only' === $args['spam'] ) {
			// Get spam comment IDs for this activity to include orphaned comments in count.
			$spam_comment_ids = self::get_spam_comment_ids( $comment_id );

			if ( ! empty( $spam_comment_ids ) ) {
				$spam_ids_list  = implode( ',', array_map( 'intval', $spam_comment_ids ) );
				$top_level_case = "(a.secondary_item_id = {$comment_id} OR a.secondary_item_id IN ({$spam_ids_list}))";
			}
		}

		$select_sql = 'SELECT
			COUNT(*) AS all_child_count,
			SUM( CASE WHEN ' . $top_level_case . ' THEN 1 ELSE 0 END ) AS top_level_count';

		$from_sql = ' FROM ' . $bp->activity->table_name . ' a';

		// Where conditions.
		$where_conditions           = array();
		$where_conditions[]         = $all_child_count_condition;
		$where_conditions['a.type'] = "a.type = 'activity_comment'";

		if ( ! empty( $args['spam'] ) ) {
			if ( 'ham_only' == $args['spam'] ) {
				$where_conditions['a.is_spam'] = 'a.is_spam = 0';
			} elseif ( 'spam_only' == $args['spam'] ) {
				$where_conditions['a.is_spam'] = 'a.is_spam = 1';
			} else {
				$where_conditions['a.is_spam'] = 'a.is_spam = ""';
			}
		}

		if ( ! empty( $activity->mptt_left ) ) {
			$where_conditions['a.mptt_left'] = "a.mptt_left > $activity->mptt_left";
		}
		if ( ! empty( $activity->mptt_right ) ) {
			$where_conditions['a.mptt_right'] = "a.mptt_left < $activity->mptt_right";
		}

		$where_conditions = apply_filters( 'bb_activity_comments_count_get_where_conditions', $where_conditions, '' );
		$where_sql        = 'WHERE ' . join( ' AND ', $where_conditions );

		$join_sql = apply_filters( 'bb_activity_comments_count_get_join_sql', '', '' );

		$total_comment_sql = "{$select_sql} {$from_sql} {$join_sql} {$where_sql}";

		$counts          = $wpdb->get_row( $total_comment_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$all_child_count = isset( $counts['all_child_count'] ) ? intval( $counts['all_child_count'] ) : 0;
		$top_level_count = isset( $counts['top_level_count'] ) ? intval( $counts['top_level_count'] ) : 0;

		if ( $shared ) {
			wp_cache_set( $cache_group, $counts, 'bp_activity_comments' );
		} elseif ( $use_cache ) {
			self::$bb_viewer_children_counts[ $viewer ][ (int) $comment_id ] = $counts;
		}

		return array(
			'all_child_count' => $all_child_count,
			'top_level_count' => $top_level_count,
		);
	}

	/**
	 * Get the item ID whose comments bb_get_all_activity_comment_children_count() counts.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param object $activity Activity or activity comment.
	 *
	 * @return int|string Value compared with `a.item_id`.
	 */
	protected static function bb_get_children_count_item_id( $activity ) {
		if ( 'activity' === $activity->component && 0 === $activity->item_id && 0 === $activity->secondary_item_id ) {
			// Condition for activity feed comments.
			return $activity->id;
		} elseif (
			'activity' === $activity->component &&
			'activity_update' === $activity->type &&
			in_array(
				$activity->privacy,
				array(
					'media',
					// @bbwt-com-start addons-media
					'video',
					'document',
					// @bbwt-com-end addons-media
				),
				true
			) &&
			0 === $activity->item_id &&
			0 !== $activity->secondary_item_id
		) {
			// Condition for individual media, video, document activity comments.
			return $activity->id;
		} elseif ( 'activity' !== $activity->component ) {
			// Condition for blogs, groups, etc feed comments.
			return $activity->id;
		} elseif ( 'activity_comment' === $activity->type && 0 === $activity->mptt_left && 0 === $activity->mptt_right ) {
			// The Condition for new added comment mptt_left and mptt_right will be 0 at that time.
			return $activity->id;
		}

		// Condition for child of activity comments.
		return $activity->item_id;
	}

	/**
	 * Count the children of every comment loaded together with a comment, in one query.
	 *
	 * Rendering a comment asks for its child count (the `has-child-comments` class, the
	 * ReadyLaunch replies count, the REST child counts). Counted one by one, that is one
	 * query, plus one moderation lookup, per comment. This counts the comments that
	 * get_activity_comments() loaded with `$comment_id` in this request all at once and
	 * stores each result in the same cache entry, with the same value, that
	 * bb_get_all_activity_comment_children_count() stores for 'ham_only':
	 *
	 * - It reads the same rows: the comments without spam of the same item, through the same
	 *   `bb_activity_comments_count_get_where_conditions` and
	 *   `bb_activity_comments_count_get_join_sql` filters (moderation removes the comments of
	 *   suspended and blocked members there, row by row). The query is bounded to the mptt
	 *   range that holds every counted comment, and each comment's own bounds are applied
	 *   afterwards.
	 * - The top level count also counts the replies to a spam comment whose item is the
	 *   comment, as get_spam_comment_ids() does.
	 *
	 * Comments whose count is cached already, comments without mptt bounds and comments that
	 * were not loaded with others are left to the per-comment query.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * When the counts are not the same for every viewer (`$shared` false), they are counted
	 * the same way for the current viewer and kept for this viewer and request only.
	 *
	 * @param int  $comment_id Comment ID.
	 * @param bool $shared     Optional. Whether the counts are cached for every viewer. Default true.
	 *
	 * @return bool True when the counts of the comments loaded with `$comment_id` were looked up.
	 */
	protected static function bb_prime_loaded_comment_children_counts( $comment_id, $shared = true ) {
		global $wpdb;

		$comment_id = (int) $comment_id;
		$viewer     = get_current_user_id();

		if ( $shared ) {
			$primed = &self::$bb_children_count_primed;
		} else {
			if ( ! isset( self::$bb_viewer_children_count_primed[ $viewer ] ) ) {
				self::$bb_viewer_children_count_primed[ $viewer ] = array();
			}
			$primed = &self::$bb_viewer_children_count_primed[ $viewer ];
		}

		if (
			empty( self::$bb_loaded_comment_roots[ $comment_id ] ) ||
			isset( $primed[ $comment_id ] )
		) {
			return false;
		}

		$loaded = self::$bb_loaded_comments[ self::$bb_loaded_comment_roots[ $comment_id ] ];

		$targets = array();
		foreach ( $loaded as $id => $comment ) {
			if ( isset( $primed[ $id ] ) ) {
				continue;
			}

			$primed[ $id ] = true;

			if ( empty( $comment->mptt_left ) || empty( $comment->mptt_right ) ) {
				continue;
			}

			$targets[ $id ] = $comment;
		}

		if ( empty( $targets ) ) {
			return true;
		}

		// Leave the counts that are cached already.
		if ( $shared ) {
			$cache_keys = array();
			foreach ( array_keys( $targets ) as $id ) {
				$cache_keys[ $id ] = 'bp_activity_comment_count_' . $id;
			}

			$cached = wp_cache_get_multiple( array_values( $cache_keys ), 'bp_activity_comments' );
			foreach ( $cache_keys as $id => $cache_key ) {
				if ( isset( $cached[ $cache_key ] ) && false !== $cached[ $cache_key ] ) {
					unset( $targets[ $id ] );
				}
			}
		} else {
			foreach ( array_keys( $targets ) as $id ) {
				if ( isset( self::$bb_viewer_children_counts[ $viewer ][ (int) $id ] ) ) {
					unset( $targets[ $id ] );
				}
			}
		}

		if ( empty( $targets ) ) {
			return true;
		}

		$bp = bboss();

		// Replies to a spam comment whose item is the comment itself are top level too.
		$spam_parent_ids = array();
		$target_ids_sql  = implode( ',', array_map( 'intval', array_keys( $targets ) ) );
		$spam_rows       = $wpdb->get_results( "SELECT id, item_id FROM {$bp->activity->table_name} WHERE type = 'activity_comment' AND is_spam = 1 AND item_id IN ({$target_ids_sql})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		foreach ( (array) $spam_rows as $spam_row ) {
			$spam_parent_ids[ (int) $spam_row->item_id ][ (int) $spam_row->id ] = true;
		}

		// One query per counted item (the root activity for comments in a tree).
		$targets_by_item = array();
		foreach ( $targets as $id => $comment ) {
			$targets_by_item[ (string) self::bb_get_children_count_item_id( $comment ) ][ $id ] = $comment;
		}

		foreach ( $targets_by_item as $item_id => $item_targets ) {
			// The rows inside any counted comment are inside the range from the lowest left
			// bound to the highest right bound of the counted comments. Read only that range,
			// so a page of comments does not read the whole thread.
			$range_left  = min( array_map( 'intval', wp_list_pluck( $item_targets, 'mptt_left' ) ) );
			$range_right = max( array_map( 'intval', wp_list_pluck( $item_targets, 'mptt_right' ) ) );

			// The same conditions as the per-comment count, with the bounds of that range.
			$where_conditions                 = array();
			$where_conditions[]               = 'a.item_id = ' . $item_id;
			$where_conditions['a.type']       = "a.type = 'activity_comment'";
			$where_conditions['a.is_spam']    = 'a.is_spam = 0';
			$where_conditions['a.mptt_left']  = "a.mptt_left > {$range_left}";
			$where_conditions['a.mptt_right'] = "a.mptt_left < {$range_right}";

			/** This filter is documented in bb_get_all_activity_comment_children_count() */
			$where_conditions = apply_filters( 'bb_activity_comments_count_get_where_conditions', $where_conditions, '' );
			$where_sql        = 'WHERE ' . join( ' AND ', $where_conditions );

			/** This filter is documented in bb_get_all_activity_comment_children_count() */
			$join_sql = apply_filters( 'bb_activity_comments_count_get_join_sql', '', '' );

			$rows = $wpdb->get_results( "SELECT a.id, a.mptt_left, a.secondary_item_id FROM {$bp->activity->table_name} a {$join_sql} {$where_sql}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			$lefts           = array();
			$lefts_by_parent = array();
			foreach ( (array) $rows as $row ) {
				$lefts[] = (int) $row->mptt_left;

				$lefts_by_parent[ (int) $row->secondary_item_id ][] = (int) $row->mptt_left;
			}
			sort( $lefts );

			foreach ( $item_targets as $id => $comment ) {
				$left  = (int) $comment->mptt_left;
				$right = (int) $comment->mptt_right;

				// Rows strictly inside the comment's bounds.
				$all_child_count = self::bb_count_sorted_between( $lefts, $left, $right );

				// Direct replies, and replies to spam comments whose item is the comment.
				$parent_ids      = array( $id => true ) + ( isset( $spam_parent_ids[ $id ] ) ? $spam_parent_ids[ $id ] : array() );
				$top_level_count = 0;
				foreach ( array_keys( $parent_ids ) as $parent_id ) {
					if ( empty( $lefts_by_parent[ $parent_id ] ) ) {
						continue;
					}
					foreach ( $lefts_by_parent[ $parent_id ] as $child_left ) {
						if ( $child_left > $left && $child_left < $right ) {
							++$top_level_count;
						}
					}
				}

				$counted = array(
					'all_child_count' => $all_child_count,
					'top_level_count' => $top_level_count,
				);

				if ( $shared ) {
					wp_cache_set( 'bp_activity_comment_count_' . $id, $counted, 'bp_activity_comments' );
				} else {
					self::$bb_viewer_children_counts[ $viewer ][ (int) $id ] = $counted;
				}
			}
		}

		return true;
	}

	/**
	 * Count the values of a sorted list that are strictly between two bounds.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int[] $sorted Sorted integers.
	 * @param int   $low    Lower bound, excluded.
	 * @param int   $high   Upper bound, excluded.
	 *
	 * @return int
	 */
	private static function bb_count_sorted_between( $sorted, $low, $high ) {
		if ( $high <= $low ) {
			return 0;
		}

		// First index with a value > $low, and first index with a value >= $high.
		$from = self::bb_sorted_first_index( $sorted, $low, false );
		$to   = self::bb_sorted_first_index( $sorted, $high, true );

		return max( 0, $to - $from );
	}

	/**
	 * Get the first index of a sorted list whose value is above (or at) a bound.
	 *
	 * @since BuddyBoss 3.8.3
	 *
	 * @param int[] $sorted    Sorted integers.
	 * @param int   $bound     Bound.
	 * @param bool  $inclusive True for the first value >= $bound, false for the first > $bound.
	 *
	 * @return int
	 */
	private static function bb_sorted_first_index( $sorted, $bound, $inclusive ) {
		$low  = 0;
		$high = count( $sorted );

		while ( $low < $high ) {
			$mid = (int) ( ( $low + $high ) / 2 );
			if ( $inclusive ? $sorted[ $mid ] < $bound : $sorted[ $mid ] <= $bound ) {
				$low = $mid + 1;
			} else {
				$high = $mid;
			}
		}

		return $low;
	}

	/**
	 * Get activity status by id.
	 *
	 * @since BuddyBoss 2.6.10
	 *
	 * @param int $activity_id Activity Id.
	 *
	 * @return string Activity status.
	 */
	public static function bb_get_activity_status( $activity_id = 0 ) {

		if ( empty( $activity_id ) ) {
			return false;
		}

		global $wpdb;

		$bp        = bboss();
		$cache_key = 'bb_get_activity_status_' . $activity_id;
		$status    = wp_cache_get( $cache_key, 'bp_activity' );

		if ( false === $status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$status = $wpdb->get_var( $wpdb->prepare( "SELECT `status` FROM {$bp->activity->table_name} WHERE id = %d", $activity_id ) );
			wp_cache_set( $cache_key, $status, 'bp_activity' );
		}

		return $status;
	}

	/**
	 * Get spam comment IDs for an activity.
	 *
	 * Used to identify orphaned comments (non-spam replies to spam comments)
	 * that should appear at root level when their parent is marked as spam.
	 *
	 * @since BuddyBoss 2.21.0
	 *
	 * @param int $activity_id The activity ID to get spam comment IDs for.
	 *
	 * @return array Array of spam comment IDs.
	 */
	private static function get_spam_comment_ids( $activity_id ) {
		static $cache = array();

		$activity_id = (int) $activity_id;

		if ( ! isset( $cache[ $activity_id ] ) ) {
			global $wpdb;
			$bp = bboss();

			$cache[ $activity_id ] = $wpdb->get_col(
				$wpdb->prepare(
					"SELECT id FROM {$bp->activity->table_name} WHERE type = 'activity_comment' AND item_id = %d AND is_spam = 1",
					$activity_id
				)
			);
		}

		return $cache[ $activity_id ];
	}
}
