<?php
/**
 * Reaction class.
 *
 * @package BuddyBoss\Core
 * @since BuddyBoss 2.4.30
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'BB_Reaction' ) ) {

	/**
	 * BuddyBoss Reaction object.
	 *
	 * @since BuddyBoss 2.4.30
	 */
	#[\AllowDynamicProperties]
	class BB_Reaction {

		/**
		 * The single instance of the class.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @access private
		 * @var self
		 */
		private static $instance = null;

		/**
		 * Post type.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @access private
		 * @var mixed|null
		 */
		private static $post_type;

		/**
		 * User reaction table name.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @access public
		 * @var string
		 */
		public static $user_reaction_table = '';

		/**
		 * Reaction item types.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @var array
		 */
		private $registered_reaction_types = array();

		/**
		 * Reaction data table name.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @access public
		 * @var string
		 */
		public static $reaction_data_table = '';

		/**
		 * Cache group for user reaction.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @access public
		 * @var string
		 */
		public static $cache_group = 'bb_reactions';

		/**
		 * Cache group for reaction data.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @access public
		 * @var string
		 */
		public static $rd_cache_group = 'bb_reaction_data';

		/**
		 * Reactions of members on activity comments, loaded in bulk in this request.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @access protected
		 * @var array User ID => array( comment ID => array( 'count' => int, 'reaction_id' => int ) ).
		 */
		protected $bb_primed_comment_user_reactions = array();

		/**
		 * Reaction summaries of activity comments, loaded in bulk in this request.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @access protected
		 * @var array Comment ID => summary row, or false when the comment has none.
		 */
		protected $bb_primed_comment_summaries = array();

		/**
		 * Check initialize action status.
		 *
		 * @since  BuddyBoss 2.4.30
		 *
		 * @access private
		 * @var bool
		 */
		public static $status = false;

		/**
		 * Get the instance of this class.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @return Controller|BB_Reaction|null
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
		 * @since BuddyBoss 2.4.30
		 */
		public function __construct() {
			$bp_prefix = bp_core_get_table_prefix();
			// User reaction table.
			$bb_user_reactions         = $bp_prefix . 'bb_user_reactions';
			self::$user_reaction_table = $bb_user_reactions;
			// Reaction data table.
			$bb_reactions_data         = $bp_prefix . 'bb_reactions_data';
			self::$reaction_data_table = $bb_reactions_data;

			self::$post_type = 'bb_reaction';

			$this->bb_register_post_type();

			// Register an activity reaction item type.
			$this->bb_register_reaction_item_type(
				'activity',
				array(
					'validate_callback' => array( $this, 'bb_validate_activity_reaction_request' ),
				)
			);

			// Register an activity reaction item type.
			$this->bb_register_reaction_item_type(
				'activity_comment',
				array(
					'validate_callback' => array( $this, 'bb_validate_activity_comment_reaction_request' ),
				)
			);

			// Comment reactions loaded in bulk are read again after a reaction of the comment changes.
			add_action( 'bb_reaction_after_add_user_item_reaction', array( $this, 'bb_forget_primed_reactions_on_add' ), 10, 2 );
			add_action( 'bb_reaction_after_remove_user_item_reaction', array( $this, 'bb_forget_primed_reactions_on_remove' ), 10, 3 );
			add_action( 'bb_reaction_after_remove_user_item_reactions', array( $this, 'bb_forget_primed_reactions_on_bulk_remove' ), 10, 2 );
			add_action( 'bb_reaction_after_add_reactions_data', array( $this, 'bb_forget_primed_summary_on_save' ), 10, 2 );
			add_action( 'update_option_bb_all_reactions', array( $this, 'bb_reset_primed_activity_comment_reactions' ), 10, 0 );
		}

		/******************* Required functions ******************/

		/**
		 * Created custom table for reactions.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @return void
		 */
		public function create_table() {
			$sql             = array();
			$wpdb            = $GLOBALS['wpdb'];
			$charset_collate = $wpdb->get_charset_collate();

			// User reaction table.
			$bb_user_reactions = self::$user_reaction_table;

			// Table already exists, so maybe upgrade instead?
			$user_reactions_table_exists = $wpdb->query( "SHOW TABLES LIKE '{$bb_user_reactions}';" ); // phpcs:ignore
			if ( ! $user_reactions_table_exists ) {
				$sql[] = "CREATE TABLE {$bb_user_reactions} (
					id bigint(20) NOT NULL AUTO_INCREMENT,
					user_id bigint(20) NOT NULL,
					reaction_id bigint(20) NOT NULL,
					item_type varchar(20) NOT NULL,
					item_id bigint(20) NOT NULL,
					date_created datetime NOT NULL,
					PRIMARY KEY (id),
					KEY user_id (user_id),
					KEY reaction_id (reaction_id),
					KEY item_type (item_type),
					KEY item_id (item_id),
					KEY date_created (date_created)
				) {$charset_collate};";
			}

			// Reaction data table.
			$bb_reactions_data = self::$reaction_data_table;

			// Table already exists, so maybe upgrade instead?
			$reactions_data_table_exists = $wpdb->query( "SHOW TABLES LIKE '{$bb_reactions_data}';" ); // phpcs:ignore
			if ( ! $reactions_data_table_exists ) {
				$sql[] = "CREATE TABLE {$bb_reactions_data} (
					id bigint(20) NOT NULL AUTO_INCREMENT,
					`name` varchar(255)  NOT NULL,
					`value` longtext DEFAULT NULL,
					rel1 varchar(20) NOT NULL,
					rel2 varchar(20) NOT NULL,
    				rel3 varchar(20) NOT NULL,
					`date` datetime NOT NULL,
					PRIMARY KEY (id),
					KEY `name` (`name`),
					KEY rel1 (rel1),
					KEY rel2 (rel2),
					KEY rel3 (rel3),
					KEY `date` (`date`)
				) {$charset_collate};";
			}

			if ( ! empty( $sql ) ) {
				// Ensure that dbDelta() is defined.
				if ( ! function_exists( 'dbDelta' ) ) {
					require_once ABSPATH . 'wp-admin/includes/upgrade.php';
				}

				dbDelta( $sql );
			}
		}

		/**
		 * Register post type.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @return void
		 */
		public function bb_register_post_type() {
			if ( bp_is_root_blog() && ! is_network_admin() && function_exists( 'register_post_type' ) ) {
				register_post_type(
					self::$post_type,
					array(
						'description'         => __( 'Reactions', 'buddyboss' ),
						'labels'              => $this->bb_get_reaction_post_type_labels(),
						'menu_icon'           => 'dashicons-reaction-alt',
						'public'              => false,
						'show_ui'             => false,
						'show_in_rest'        => false,
						'exclude_from_search' => true,
						'show_in_admin_bar'   => false,
						'show_in_nav_menus'   => false,
					)
				);
			}
		}

		/**
		 * Return labels used by the reaction post type.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @return array
		 */
		public function bb_get_reaction_post_type_labels() {
			return array(
				'add_new'               => __( 'New Reaction', 'buddyboss' ),
				'add_new_item'          => __( 'Add New Reaction', 'buddyboss' ),
				'all_items'             => __( 'All Reactions', 'buddyboss' ),
				'edit_item'             => __( 'Edit Reaction', 'buddyboss' ),
				'filter_items_list'     => __( 'Filter Reaction list', 'buddyboss' ),
				'items_list'            => __( 'Reaction list', 'buddyboss' ),
				'items_list_navigation' => __( 'Reaction list navigation', 'buddyboss' ),
				'menu_name'             => __( 'Reactions', 'buddyboss' ),
				'name'                  => __( 'Reactions', 'buddyboss' ),
				'new_item'              => __( 'New Reaction', 'buddyboss' ),
				'not_found'             => __( 'No reactions found', 'buddyboss' ),
				'not_found_in_trash'    => __( 'No reactions found in trash', 'buddyboss' ),
				'search_items'          => __( 'Search Reactions', 'buddyboss' ),
				'singular_name'         => __( 'Reaction', 'buddyboss' ),
				'uploaded_to_this_item' => __( 'Uploaded to this reaction', 'buddyboss' ),
				'view_item'             => __( 'View Reaction', 'buddyboss' ),
			);
		}

		/******************* Reaction functions ******************/

		/**
		 * Add new reaction.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param array $args {
		 *                    Reaction arguments.
		 * @type string $name Name of the reaction.
		 * @type string $icon Icon filename or uploaded file.
		 *                    }
		 *
		 * @return int|void|WP_Error
		 */
		public function bb_add_reaction( $args ) {
			$r = bp_parse_args(
				$args,
				array(
					'name'              => '',
					'type'              => '',
					'icon'              => '',
					'icon_color'        => '#000000',
					'icon_text'         => '',
					'text_color'        => '#000000',
					'notification_text' => '',
					'icon_path'         => '',
					'mode'              => '',
					'is_emotion_active' => false,
					'menu_order'        => 0,
				)
			);

			$post_title = ! empty( $r['name'] ) ? sanitize_title( $r['name'] ) : '';
			if ( empty( $post_title ) ) {
				return;
			}

			// Found the post if exists based on the emotions mode.
			$args = array(
				'name'        => $post_title,
				'post_type'   => self::$post_type,
				'post_status' => 'publish',
				'numberposts' => 1,
			);

			if ( ! empty( $r['mode'] ) ) {
				$args['meta_query'] = array(
					array(
						'key'     => 'is_emotion',
						'value'   => ! empty( $r['mode'] ),
						'compare' => 'bool',
					),
				);
			}

			$existing_reaction = get_posts( $args );
			if ( ! empty( $existing_reaction ) ) {
				$existing_reaction = current( $existing_reaction );
				if ( is_a( $existing_reaction, 'WP_Post' ) ) {
					return $existing_reaction->ID;
				}
			}

			$post_content = array(
				'name'              => $r['name'],
				'type'              => $r['type'],
				'icon'              => $r['icon'],
				'icon_color'        => $r['icon_color'],
				'icon_text'         => $r['icon_text'],
				'text_color'        => $r['text_color'],
				'notification_text' => $r['notification_text'],
				'icon_path'         => $r['icon_path'],
			);

			// Prepare reaction data.
			$reaction_data = array(
				'post_title'   => $r['name'],
				'post_name'    => $post_title,
				'post_type'    => self::$post_type,
				'post_status'  => 'publish',
				'post_content' => maybe_serialize( $post_content ),
				'post_author'  => bp_loggedin_user_id(),
				'menu_order'   => $r['menu_order'],
			);

			// Insert the new reaction.
			$reaction_id = wp_insert_post( $reaction_data );

			// If the reaction was successfully added, update the transient.
			if ( ! is_wp_error( $reaction_id ) && ! empty( $reaction_id ) ) {

				if ( ! empty( $r['mode'] ) ) {
					if ( 'emotions' === $r['mode'] ) {
						update_post_meta( $reaction_id, 'is_emotion', true );

						if ( isset( $r['is_emotion_active'] ) ) {
							update_post_meta( $reaction_id, 'is_emotion_active', (bool) $r['is_emotion_active'] );
						}
					} elseif ( 'likes' === $r['mode'] ) {
						update_post_meta( $reaction_id, 'is_like', true );
					}
				}

				// Update bb_reactions transient.
				$this->bb_update_reactions_transient();
			}

			return $reaction_id;
		}

		/**
		 * Update existing reaction.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param int   $reaction_id Reaction ID.
		 * @param array $args List of arguments.
		 *
		 * @return int|void|WP_Error
		 */
		public function bb_update_reaction( $reaction_id, $args ) {
			$r = bp_parse_args(
				$args,
				array(
					'name'              => '',
					'type'              => '',
					'icon'              => '',
					'icon_color'        => '#000000',
					'icon_text'         => '',
					'text_color'        => '#000000',
					'notification_text' => '',
					'icon_path'         => '',
					'mode'              => '',
					'is_emotion_active' => false,
					'menu_order'        => 0,
				)
			);

			$post_title = ! empty( $r['name'] ) ? sanitize_title( $r['name'] ) : '';
			if ( empty( $post_title ) || empty( $reaction_id ) ) {
				return;
			}

			// Check post exists or not.
			$existing_reaction = get_post( $reaction_id );
			if ( empty( $existing_reaction ) ) {
				return;
			}

			$post_content = array(
				'name'              => $r['name'],
				'type'              => $r['type'],
				'icon'              => $r['icon'],
				'icon_color'        => $r['icon_color'],
				'icon_text'         => $r['icon_text'],
				'text_color'        => $r['text_color'],
				'notification_text' => $r['notification_text'],
				'icon_path'         => $r['icon_path'],
			);

			// Prepare reaction data.
			$reaction_data = array(
				'ID'           => $reaction_id,
				'post_title'   => $r['name'],
				'post_name'    => $post_title,
				'post_type'    => self::$post_type,
				'post_status'  => 'publish',
				'post_content' => maybe_serialize( $post_content ),
				'post_author'  => bp_loggedin_user_id(),
				'menu_order'   => $r['menu_order'],
			);

			// Update the existing reaction.
			$reaction_id = wp_update_post( $reaction_data );

			// If the reaction was successfully updated then update the transient.
			if ( ! is_wp_error( $reaction_id ) && ! empty( $reaction_id ) ) {

				if ( ! empty( $r['mode'] ) ) {
					if ( 'emotions' === $r['mode'] ) {
						update_post_meta( $reaction_id, 'is_emotion', true );

						if ( isset( $r['is_emotion_active'] ) ) {
							update_post_meta( $reaction_id, 'is_emotion_active', (bool) $r['is_emotion_active'] );
						}
					} elseif ( 'likes' === $r['mode'] ) {
						update_post_meta( $reaction_id, 'is_like', true );
					}
				}

				// Update bb_reactions transient.
				$this->bb_update_reactions_transient();
			}

			return $reaction_id;
		}

		/**
		 * Remove reaction.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param int $reaction_id Reaction id.
		 *
		 * @return void
		 */
		public function bb_remove_reaction( $reaction_id ) {
			if ( empty( $reaction_id ) ) {
				return;
			}

			// Check if the reaction post exists.
			$reaction = get_post( $reaction_id );
			if ( ! isset( $reaction->post_type ) || self::$post_type !== $reaction->post_type ) {
				return;
			}

			$success = wp_delete_post( $reaction_id, true );

			if ( ! empty( $success ) && ! is_wp_error( $success ) ) {
				$this->bb_update_reactions_transient();
			}
		}

		/**
		 * Get all reaction data.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param string $mode      Reaction mode 'like', 'emotions'. Default is 'likes'.
		 * @param bool   $is_active Fetch all active reactions. Default is true.
		 *
		 * @return array
		 */
		public function bb_get_reactions( $mode = 'likes', $is_active = true ) {
			$filtered_reactions = array();
			$reactions          = get_transient( 'bb_reactions' );

			if ( empty( $reactions ) ) {
				$this->bb_update_reactions_transient();
				$reactions = get_transient( 'bb_reactions' );
			}

			$all_reactions = ! empty( $reactions ) ? maybe_unserialize( $reactions ) : array();

			if ( ! empty( $all_reactions ) ) {
				$filtered_reactions = array_values(
					array_filter(
						$all_reactions,
						function ( $reaction ) use ( $mode, $is_active ) {
							if (
								( 'likes' === $mode && $reaction['is_like'] ) ||
								(
									'emotions' === $mode &&
									$reaction['is_emotion'] &&
									(
										! $is_active ||
										$reaction['is_emotion_active']
									)
								)
							) {
								return $reaction;
							}
						}
					)
				);
			}

			return $filtered_reactions;
		}

		/**
		 * Update the bb_reactions transient.
		 *
		 * @since BuddyBoss 2.4.30
		 */
		public function bb_update_reactions_transient() {
			// Get all reactions.
			$args = array(
				'post_type'              => self::$post_type,
				'posts_per_page'         => - 1,
				'orderby'                => 'menu_order',
				'order'                  => 'ASC',
				'post_status'            => 'publish',
				'suppress_filters'       => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			);

			$all_reactions = get_posts( $args );

			$reactions_data = array();
			if ( ! empty( $all_reactions ) ) {
				foreach ( $all_reactions as $reaction ) {
					$reaction_data = ! empty( $reaction->post_content ) ? maybe_unserialize( $reaction->post_content ) : '';
					if (
						! empty( $reaction_data ) &&
						is_array( $reaction_data ) &&
						isset( $reaction_data['name'] )
					) {
						$reactions_data[] = array(
							'id'                => $reaction->ID,
							'name'              => $reaction_data['name'],
							'icon'              => $reaction_data['icon'],
							'type'              => $reaction_data['type'],
							'icon_text'         => $reaction_data['icon_text'],
							'icon_color'        => $reaction_data['icon_color'],
							'text_color'        => $reaction_data['text_color'],
							'notification_text' => $reaction_data['notification_text'],
							'icon_path'         => $reaction_data['icon_path'],
							'is_like'           => (bool) get_post_meta( $reaction->ID, 'is_like', true ),
							'is_emotion'        => (bool) get_post_meta( $reaction->ID, 'is_emotion', true ),
							'is_emotion_active' => (bool) get_post_meta( $reaction->ID, 'is_emotion_active', true ),
						);
					}
				}
			}

			$reactions_data = ! empty( $reactions_data ) ? maybe_serialize( $reactions_data ) : '';
			// Update the transient.
			set_transient( 'bb_reactions', $reactions_data );
		}

		/**
		 * Register reaction item type.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param string $type Item Type.
		 * @param array  $args Array of arguments.
		 *
		 * @return void
		 */
		public function bb_register_reaction_item_type( $type, $args ) {
			$r = bp_parse_args(
				$args,
				array(
					'reaction_type'     => $type,
					'validate_callback' => '',
				)
			);

			if (
				empty( $r['reaction_type'] ) ||
				empty( $r['validate_callback'] ) ||
				isset( $this->registered_reaction_types[ $r['reaction_type'] ] ) ||
				! preg_match( '/^[a-zA-Z0-9_-]+$/', $r['reaction_type'] )
			) {
				return;
			}

			$this->registered_reaction_types[ $r['reaction_type'] ] = array(
				'reaction_type'     => $r['reaction_type'],
				'validate_callback' => $r['validate_callback'],
			);
		}

		/******************* Reaction user functions ******************/

		/**
		 * Function to add user reaction.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param array $args Arguments of user reaction.
		 *
		 * @return array|bool|object|WP_Error|null
		 */
		public function bb_add_user_item_reaction( $args ) {
			global $wpdb;

			$r = bp_parse_args(
				$args,
				array(
					'reaction_id'  => 0,
					'item_type'    => '',
					'item_id'      => 0,
					'user_id'      => bp_loggedin_user_id(),
					'date_created' => bp_core_current_time(),
					'error_type'   => 'bool',
				)
			);

			if ( true === self::$status ) { // Use self::$status to check.
				return false;
			}

			$all_registered_reaction_types = $this->bb_get_registered_reaction_item_types();

			if (
				empty( $all_registered_reaction_types ) ||
				! isset( $all_registered_reaction_types[ $r['item_type'] ] ) ||
				empty( $all_registered_reaction_types[ $r['item_type'] ]['validate_callback'] ) ||
				! is_callable( $all_registered_reaction_types[ $r['item_type'] ]['validate_callback'] )
			) {
				if ( 'wp_error' === $r['error_type'] ) {
					return new WP_Error(
						'bb_user_reactions_invalid_item_type',
						__( 'The item type is invalid.', 'buddyboss' )
					);
				}

				return false;
			} else {
				$validate_callback = $all_registered_reaction_types[ $r['item_type'] ]['validate_callback'];
				$validate_callback = call_user_func( $validate_callback, $r );
				if ( empty( $validate_callback ) ) {
					$r['item_id'] = 0;
				} else {
					$r['item_id'] = current( $validate_callback );
				}
			}

			// Reaction need reaction ID.
			if ( empty( $r['reaction_id'] ) ) {
				if ( 'wp_error' === $r['error_type'] ) {
					return new WP_Error( 'bb_user_reactions_empty_reaction_id', __( 'The reaction ID is required to add reaction.', 'buddyboss' ) );
				}

				return false;
				// Reaction need item type.
			} elseif ( empty( $r['item_type'] ) ) {
				if ( 'wp_error' === $r['error_type'] ) {
					return new WP_Error( 'bb_user_reactions_empty_item_type', __( 'The item type is required to add reaction.', 'buddyboss' ) );
				}

				return false;
				// Reaction need item id.
			} elseif ( empty( $r['item_id'] ) ) {
				if ( 'wp_error' === $r['error_type'] ) {
					return new WP_Error( 'bb_user_reactions_empty_item_id', __( 'The item id is required to add reaction.', 'buddyboss' ) );
				}

				return false;
			} elseif ( empty( $r['user_id'] ) ) {
				if ( 'wp_error' === $r['error_type'] ) {
					return new WP_Error( 'bb_user_reactions_empty_user_id', __( 'Invalid User ID.', 'buddyboss' ) );
				}

				return false;
			}

			$privacy_check = bb_validate_activity_privacy(
				array(
					'activity_id'     => $r['item_id'],
					'activity_type'   => $r['item_type'],
					'user_id'         => (int) $r['user_id'],
					'validate_action' => 'reaction',
				)
			);

			// Bail if activity privacy restrict.
			if ( is_wp_error( $privacy_check ) ) {
				return ( 'wp_error' === $r['error_type'] ) ? $privacy_check : false;
			}

			/**
			 * Fires before the add user item reaction in DB.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param array $r Args of user item reactions.
			 */
			do_action( 'bb_reaction_before_add_user_item_reaction', $r );

			$sql          = 'SELECT * FROM ' . self::$user_reaction_table . ' WHERE item_type = %s AND item_id = %d AND user_id = %d';
			$get_reaction = $wpdb->get_row( $wpdb->prepare( $sql, $r['item_type'], (int) $r['item_id'], (int) $r['user_id'] ) );  // phpcs:ignore
			if ( $get_reaction ) {
				$sql = $wpdb->prepare(
				// phpcs:ignore
					'UPDATE ' . self::$user_reaction_table . ' SET
						reaction_id = %d,
						date_created = %s
					WHERE
						id = %d
					',
					$r['reaction_id'],
					$r['date_created'],
					$get_reaction->id
				);
			} else {
				$sql = $wpdb->prepare(
					// phpcs:ignore
					'INSERT INTO ' . self::$user_reaction_table . ' (
						user_id,
						reaction_id,
						item_type,
						item_id,
						date_created
					) VALUES (
						%d, %d, %s, %d, %s
					)',
					(int) $r['user_id'],
					(int) $r['reaction_id'],
					$r['item_type'],
					(int) $r['item_id'],
					$r['date_created']
				);
			}

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( false === $wpdb->query( $sql ) ) {
				if ( 'wp_error' === $r['error_type'] ) {
					return new WP_Error( 'bb_reaction_cannot_add', __( 'There is an error while adding the reaction.', 'buddyboss' ) );
				} else {
					return false;
				}
			}

			$user_reaction_id = $wpdb->insert_id;
			if ( $get_reaction ) {
				$user_reaction_id = $get_reaction->id;
			}

			/**
			 * Fires after the add user item reaction in DB.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param int   $user_reaction_id User reaction id.
			 * @param array $r                Array of parsed arguments.
			 */
			do_action( 'bb_reaction_after_add_user_item_reaction', $user_reaction_id, $r );

			$this->bb_prepare_reaction_summary_data( $r );

			return $this->bb_get_user_reaction( $user_reaction_id );
		}

		/**
		 * Remove single user reaction based on reaction id.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param int $user_reaction_id ID of the user reaction.
		 *
		 * @return int|false True on success, false on failure or if no user reaction
		 *                   is found for the user.
		 */
		public function bb_remove_user_item_reaction( $user_reaction_id ) {
			global $wpdb;

			if ( empty( $user_reaction_id ) || true === self::$status ) { // Use self::$status to check.
				return false;
			}

			/**
			 * Fires before the remove user item reaction.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param int $user_reaction_id User reaction id.
			 */
			do_action( 'bb_reaction_before_remove_user_item_reaction', $user_reaction_id );

			$get = $this->bb_get_user_reaction( $user_reaction_id );

			if ( empty( $get->id ) ) {
				return false;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$deleted = $wpdb->delete(
				self::$user_reaction_table,
				array(
					'id' => $get->id,
				)
			);

			/**
			 * Fires after the remove user item reaction.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param int       $user_reaction_id User reaction id.
			 * @param int|false $deleted          The number of rows deleted, or false on error.
			 * @param object    $get              Reaction data.
			 */
			do_action( 'bb_reaction_after_remove_user_item_reaction', $user_reaction_id, $deleted, $get );

			$this->bb_prepare_reaction_summary_data(
				array(
					'item_id'     => $get->item_id,
					'item_type'   => $get->item_type,
					'user_id'     => $get->user_id,
					'reaction_id' => $get->reaction_id,
				)
			);

			return $deleted;
		}

		/**
		 * Remove user reactions based on args.
		 *
		 * @since BuddyBoss 2.4.30
		 * @since BuddyBoss [BBVERSION] A removal that names no item recounts every item it removed a reaction from.
		 *
		 * @param array $args Args of user reactions.
		 *
		 * @return bool|int|mysqli_result|WP_Error
		 */
		public function bb_remove_user_item_reactions( $args ) {
			global $wpdb;

			$r = bp_parse_args(
				$args,
				array(
					'reaction_id' => 0,
					'item_id'     => 0,
					'item_type'   => '',
					'user_id'     => bp_loggedin_user_id(),
					'error_type'  => 'bool',
				)
			);

			if ( true === self::$status ) { // Use self::$status to check.
				return false;
			}

			/**
			 * Fires before the remove user item reactions.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param array $r Args of user item reactions.
			 */
			do_action( 'bb_reaction_before_remove_user_item_reactions', $r );

			$where_args = array();

			if ( ! empty( $r['reaction_id'] ) ) {
				$where_args['reaction_id'] = $wpdb->prepare( 'reaction_id = %d', $r['reaction_id'] );
			}

			if ( ! empty( $r['item_id'] ) ) {
				$in                    = implode( ',', wp_parse_id_list( $r['item_id'] ) );
				$where_args['item_id'] = "item_id IN ({$in})";
			}

			if ( ! empty( $r['item_type'] ) ) {
				$where_args['item_type'] = $wpdb->prepare( 'item_type = %s', $r['item_type'] );
			}

			// User ID.
			if ( ! empty( $r['user_id'] ) ) {
				$where_args['user_id'] = $wpdb->prepare( 'user_id = %d', $r['user_id'] );
			}

			if ( empty( $where_args ) ) {
				if ( 'wp_error' === $r['error_type'] ) {
					return new WP_Error(
						'bb_user_remove_reactions_invalid_argument',
						__( 'Invalid request.', 'buddyboss' )
					);
				}

				return false;
			}

			// Join the where arguments for querying.
			$where_sql = ' WHERE ' . join( ' AND ', $where_args );

			// Fetch all reactions being deleted so we can perform more actions.
			// phpcs:ignore
			$get_reaction = $wpdb->get_col( 'SELECT id FROM ' . self::$user_reaction_table . " {$where_sql}" );

			// A removal that names no item, such as every reaction of a deleted member, spans many
			// items. Note them before the rows are gone, so the counts of each can be saved again.
			$recount_items = array();
			if ( empty( $r['item_id'] ) && ! empty( $get_reaction ) ) {
				// phpcs:ignore
				$recount_items = $wpdb->get_results( 'SELECT DISTINCT item_type, item_id FROM ' . self::$user_reaction_table . " {$where_sql}" );
			}

			// Attempt to delete reactions from the database.
			$deleted = $wpdb->query( 'DELETE FROM ' . self::$user_reaction_table . " {$where_sql}" ); // phpcs:ignore

			// Bail if nothing was deleted.
			if ( empty( $deleted ) ) {
				if ( 'wp_error' === $r['error_type'] ) {
					return new WP_Error(
						'bb_user_remove_reactions_invalid_request',
						__( 'Unable to removing the reaction.', 'buddyboss' )
					);
				}

				return false;
			}

			/**
			 * Fires after the remove user item reactions.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param int|false $deleted      The number of rows deleted, or false on error.
			 * @param array     $r            Args of user item reactions.
			 * @param object    $get_reaction Reaction data.
			 */
			do_action( 'bb_reaction_after_remove_user_item_reactions', $deleted, $r, $get_reaction );

			$this->bb_prepare_reaction_summary_data( $r );

			if ( ! empty( $recount_items ) ) {
				$this->bb_recount_items_after_removal( $recount_items );
			}

			return $deleted;
		}

		/**
		 * Save the counts of the items a removal without an item took reactions from.
		 *
		 * A few items are recounted in the request. More are handed to the background queue in
		 * batches per item type, so deleting a member with thousands of reactions stays fast.
		 *
		 * @since BuddyBoss [BBVERSION]
		 *
		 * @param object[] $items Rows with the `item_type` and `item_id` of each item.
		 *
		 * @return void
		 */
		protected function bb_recount_items_after_removal( $items ) {
			global $bb_background_updater;

			$item_ids = array();
			$total    = 0;
			foreach ( $items as $item ) {
				if ( empty( $item->item_type ) || empty( $item->item_id ) ) {
					continue;
				}

				$item_ids[ $item->item_type ][] = (int) $item->item_id;
				++$total;
			}

			// Without the queue (it starts on bp_init) the counts are still saved, in the request.
			$queue = (
				$total > 20 &&
				$bb_background_updater instanceof BB_Background_Updater
			);

			foreach ( $item_ids as $item_type => $type_item_ids ) {
				if ( ! $queue ) {
					bb_reaction_recount_items( $item_type, $type_item_ids );
					continue;
				}

				foreach ( array_chunk( $type_item_ids, 50 ) as $chunk ) {
					$bb_background_updater->push_to_queue(
						array(
							'type'     => 'reactions',
							'group'    => 'bb_reaction_recount_items',
							'priority' => 5,
							'callback' => 'bb_reaction_recount_items',
							'args'     => array( $item_type, $chunk ),
						)
					);
				}
			}

			if ( $queue ) {
				$bb_background_updater->save()->dispatch();
			}
		}

		/**
		 * Query for user reactions.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param array $args {
		 * An array of arguments. All items are optional.
		 *
		 * @type int         $reaction_id Reaction id.
		 * @type string      $item_type   Item type ( i.e - activity,activity_comment ).
		 * @type int         $item_id     Item id.
		 * @type int         $user_id     User id.
		 * @type int|bool    $per_page    Number of results per page. Default: 20.
		 * @type int         $paged       Which page of results to fetch. Using page=1 without per_page will result
		 *                                in no pagination. Default: 1.
		 * @type string      $order       ASC or DESC. Default: 'DESC'.
		 * @type string      $order_by    Column to order results by.
		 * @type string|bool $count_total If true, an additional DB query is run to count the total video items
		 *                                for the query. Default: false.
		 * @type string      $fields      Which fields to return. Specify 'id' to fetch a list of IDs.
		 *                                Default: 'all' (return BP_Subscription objects).
		 * }
		 *
		 * @return WP_Error|bool|array
		 */
		public function bb_get_user_reactions( $args = array() ) {
			global $wpdb;

			$r = bp_parse_args(
				$args,
				array(
					'id'          => 0,      // User reaction id.
					'reaction_id' => 0,      // Reaction id.
					'item_type'   => '',     // Item type ( i.e - activity ).
					'item_id'     => 0,      // Item id ( i.e - activity_id ).
					'user_id'     => 0,      // User Id.
					'per_page'    => 20,     // Results per page.
					'paged'       => 1,      // Page 1 without a per_page will result in no pagination.
					'order'       => 'DESC', // Order ASC or DESC.
					'order_by'    => 'id',   // Column to order by.
					'count_total' => false,  // Whether to use count_total.
					'fields'      => 'all',  // Fields to include.
					'error_type'  => 'bool',
				),
				'bb_reactions_get_reaction'
			);

			$all_registered_reaction_types = $this->bb_get_registered_reaction_item_types();

			if ( ! empty( $r['item_type'] ) ) {
				if (
					empty( $all_registered_reaction_types ) ||
					! isset( $all_registered_reaction_types[ $r['item_type'] ] ) ||
					empty( $all_registered_reaction_types[ $r['item_type'] ]['validate_callback'] ) ||
					! is_callable( $all_registered_reaction_types[ $r['item_type'] ]['validate_callback'] )
				) {
					if ( 'wp_error' === $r['error_type'] ) {
						return new WP_Error(
							'bb_user_reactions_invalid_item_type',
							__( 'The item type is invalid.', 'buddyboss' )
						);
					}

					return false;
				} elseif ( ! empty( $r['item_id'] ) ) {
					$validate_callback = $all_registered_reaction_types[ $r['item_type'] ]['validate_callback'];
					$validate_callback = call_user_func( $validate_callback, $r );
					if ( empty( $validate_callback ) ) {
						return $validate_callback;
					} else {
						$r['item_id'] = $validate_callback;
					}
				}
			}

			// Select conditions.
			$select_sql = 'SELECT DISTINCT ur.id';

			$from_sql = ' FROM ' . self::$user_reaction_table . ' ur';

			$join_sql = '';

			// Where conditions.
			$where_conditions = array();

			// Sorting.
			$sort = bp_esc_sql_order( $r['order'] );
			if ( 'ASC' !== $sort && 'DESC' !== $sort ) {
				$sort = 'DESC';
			}

			switch ( $r['order_by'] ) {
				case 'date_created':
					$r['order_by'] = 'date_created';
					break;

				default:
					$r['order_by'] = 'id';
					if ( ! empty( $r['before'] ) ) {
						$where_conditions['before'] = $wpdb->prepare( 'ur.id < %d', $r['before'] );
					}
					break;
			}
			$order_by = 'ur.' . $r['order_by'];

			// id.
			if ( ! empty( $r['id'] ) ) {
				$id_in                  = implode( ',', wp_parse_id_list( $r['id'] ) );
				$where_conditions['id'] = "ur.id IN ({$id_in})";
			}

			// user_id.
			if ( ! empty( $r['user_id'] ) ) {
				$user_id_in                  = implode( ',', wp_parse_id_list( $r['user_id'] ) );
				$where_conditions['user_id'] = "ur.user_id IN ({$user_id_in})";
			}

			// reaction_id.
			$where_conditions['reaction_id'] = $this->bb_get_user_reactions_reaction_where( $r['reaction_id'] );

			// item_id.
			if ( ! empty( $r['item_id'] ) ) {
				$item_id_in                  = implode( ',', wp_parse_id_list( $r['item_id'] ) );
				$where_conditions['item_id'] = "ur.item_id IN ({$item_id_in})";
			}

			if ( ! empty( $r['item_type'] ) ) {
				$where_conditions['item_type'] = $wpdb->prepare( 'ur.item_type = %s', $r['item_type'] );
			}

			/**
			 * Filters the MySQL WHERE conditions for the user reaction get sql method.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param array  $where_conditions Current conditions for MySQL WHERE statement.
			 * @param array  $r                Parsed arguments passed into method.
			 * @param string $select_sql       Current SELECT MySQL statement at point of execution.
			 * @param string $from_sql         Current FROM MySQL statement at point of execution.
			 * @param string $join_sql         Current INNER JOIN MySQL statement at point of execution.
			 */
			$where_conditions = apply_filters( 'bb_get_user_reactions_where_conditions', $where_conditions, $r, $select_sql, $from_sql, $join_sql );

			if ( empty( $where_conditions ) ) {
				$where_conditions[] = '1 = 1';
			}

			// Join the where conditions together.
			$where_sql = 'WHERE ' . join( ' AND ', $where_conditions );

			/**
			 * Filter the MySQL JOIN clause for the main user reaction query.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param string $join_sql   JOIN clause.
			 * @param array  $r          Method parameters.
			 * @param string $select_sql Current SELECT MySQL statement.
			 * @param string $from_sql   Current FROM MySQL statement.
			 * @param string $where_sql  Current WHERE MySQL statement.
			 */
			$join_sql = apply_filters( 'bb_get_user_reactions_join_sql', $join_sql, $r, $select_sql, $from_sql, $where_sql );

			$retval = array(
				'reactions' => null,
				'total'     => null,
			);

			// Sanitize page and per_page parameters.
			$page       = absint( $r['paged'] );
			$per_page   = absint( $r['per_page'] );
			$pagination = '';
			if ( ! empty( $per_page ) && ! empty( $page ) && - 1 !== $per_page ) {
				$start_val = intval( ( $page - 1 ) * $per_page );
				if ( ! empty( $where_conditions['before'] ) ) {
					$start_val = 0;
					unset( $where_conditions['before'] );
				}
				$pagination = $wpdb->prepare( 'LIMIT %d, %d', $start_val, intval( $per_page ) );
			}

			// Query first for user_reaction IDs.
			$paged_user_reactions_sql = "{$select_sql} {$from_sql} {$join_sql} {$where_sql} ORDER BY {$order_by} {$sort} {$pagination}";

			/**
			 * Filters the paged user reaction MySQL statement.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param string $user_reaction_ids_sql MySQL's statement used to query for Reaction IDs.
			 * @param array  $r                     Array of arguments passed into method.
			 */
			$paged_user_reactions_sql = apply_filters( 'bb_get_user_reactions_paged_sql', $paged_user_reactions_sql, $r );

			$cached = bp_core_get_incremented_cache( $paged_user_reactions_sql, self::$cache_group );
			if ( false === $cached ) {
				$paged_user_reactions_ids = $wpdb->get_col( $paged_user_reactions_sql ); // phpcs:ignore
				bp_core_set_incremented_cache( $paged_user_reactions_sql, self::$cache_group, $paged_user_reactions_ids );
			} else {
				$paged_user_reactions_ids = $cached;
			}

			if ( 'id' === $r['fields'] ) {
				// We only want the IDs.
				$paged_user_reactions = array_map( 'intval', $paged_user_reactions_ids );
			} else {
				$uncached_ids = bp_get_non_cached_ids( $paged_user_reactions_ids, self::$cache_group );
				if ( ! empty( $uncached_ids ) ) {
					$uncached_ids_sql = implode( ',', wp_parse_id_list( $uncached_ids ) );

					// phpcs:ignore
					$queried_data = $wpdb->get_results( 'SELECT * FROM ' . self::$user_reaction_table . " WHERE id IN ({$uncached_ids_sql})" );

					foreach ( (array) $queried_data as $urdata ) {
						wp_cache_set( $urdata->id, $urdata, self::$cache_group );
					}
				}

				$paged_user_reactions = array();
				foreach ( $paged_user_reactions_ids as $id ) {
					$user_reaction = wp_cache_get( $id, self::$cache_group );
					if ( ! empty( $user_reaction ) ) {
						$paged_user_reactions[] = $user_reaction;
					}
				}

				if ( 'all' !== $r['fields'] ) {
					$paged_user_reactions = array_unique( array_column( $paged_user_reactions, $r['fields'] ) );
				}
			}

			$retval['reactions'] = $paged_user_reactions;

			if ( ! empty( $r['count_total'] ) ) {
				/**
				 * Filters the total user reaction MySQL statement.
				 *
				 * @since BuddyBoss 2.4.30
				 *
				 * @param string $sql       MySQL statement used to query for total videos.
				 * @param string $where_sql MySQL WHERE statement portion.
				 * @param string $sort      Sort direction for query.
				 */
				$sql                      = 'SELECT count(DISTINCT ur.id) FROM ' . self::$user_reaction_table . " ur {$join_sql} {$where_sql}";
				$total_user_reactions_sql = apply_filters( 'bb_get_user_reactions_total_sql', $sql, $where_sql, $sort );
				$cached                   = bp_core_get_incremented_cache( $total_user_reactions_sql, self::$cache_group );
				if ( false === $cached ) {
					$total_user_reactions = $wpdb->get_var( $total_user_reactions_sql ); // phpcs:ignore
					bp_core_set_incremented_cache( $total_user_reactions_sql, self::$cache_group, $total_user_reactions );
				} else {
					$total_user_reactions = $cached;
				}

				$retval['total'] = $total_user_reactions;
			}

			return $retval;
		}

		/**
		 * Get the reaction condition of the user reactions query.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param int|array $reaction_id Reaction ID(s). Empty for every active reaction: the
		 *                               active emotions, or the like reaction in likes mode.
		 *
		 * @return string SQL condition on `ur.reaction_id`.
		 */
		protected function bb_get_user_reactions_reaction_where( $reaction_id ) {
			if ( ! empty( $reaction_id ) ) {
				$reaction_id_in = implode( ',', wp_parse_id_list( $reaction_id ) );
				if ( ! empty( $reaction_id_in ) ) {
					return "ur.reaction_id IN ({$reaction_id_in})";
				}

				return '1=0';
			}

			// If no reaction_id is specified, get all reactions having active emotions.
			if ( bb_is_reaction_emotions_enabled() ) {
				$reactions      = $this->bb_get_reactions( 'emotions' );
				$reaction_id_in = implode( ',', wp_list_pluck( $reactions, 'id' ) );
				if ( ! empty( $reaction_id_in ) ) {
					return "ur.reaction_id IN ({$reaction_id_in})";
				}

				return '1=0';
			}

			$reaction_id_in = $this->bb_reactions_get_like_reaction_id();
			if ( ! empty( $reaction_id_in ) ) {
				return "ur.reaction_id = {$reaction_id_in}";
			}

			return '1=0';
		}

		/**
		 * Get the reactions of a user on an activity comment, loaded in bulk.
		 *
		 * Rendering a comment asks whether the viewer reacted to it and with which reaction
		 * (bb_activity_is_item_favorite(), bb_activity_get_user_reaction_by_item(),
		 * bb_user_reacted_reaction_id()) and, for the REST API, how many members reacted
		 * (bb_activity_reaction_names_and_count()). Asked one comment at a time that is up to
		 * four queries per comment, one of them a full BP_Activity_Activity::get() to validate
		 * the comment. This reads them for every comment loaded with `$comment_id` in this
		 * request (BP_Activity_Activity::bb_get_loaded_comment_ids()) at once, with the same
		 * validation and the same conditions as bb_get_user_reactions() for every active
		 * reaction.
		 *
		 * Returns null when the bulk read does not apply (a custom validate callback, or a
		 * filter on the user reactions query that it would skip); the caller then uses the
		 * query for one comment.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param int $comment_id Activity comment ID.
		 * @param int $user_id    User ID. 0 counts the reactions of every member, as
		 *                        bb_get_user_reactions() does without a user.
		 *
		 * @return array|null {
		 *     @type int $count       Number of reactions, as bb_get_user_reactions_count().
		 *     @type int $reaction_id Reaction of the latest of them, 0 when none.
		 * }
		 */
		public function bb_get_activity_comment_user_reaction( $comment_id, $user_id ) {
			$comment_id = (int) $comment_id;
			$user_id    = (int) $user_id;

			if ( empty( $comment_id ) ) {
				return null;
			}

			if ( ! isset( $this->bb_primed_comment_user_reactions[ $user_id ][ $comment_id ] ) ) {
				$this->bb_prime_activity_comment_user_reactions( $this->bb_get_loaded_comment_ids( $comment_id ), $user_id );
			}

			if ( ! isset( $this->bb_primed_comment_user_reactions[ $user_id ][ $comment_id ] ) ) {
				return null;
			}

			return $this->bb_primed_comment_user_reactions[ $user_id ][ $comment_id ];
		}

		/**
		 * Get the reaction summary of an activity comment, loaded in bulk.
		 *
		 * Same row as bb_get_reactions_data( name = item_summary, rel1 = activity_comment,
		 * rel2 = comment ID, per_page = 1 ), read for every comment loaded with `$comment_id` in
		 * this request at once.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param int $comment_id Activity comment ID.
		 *
		 * @return object|false|null The summary row, false when the comment has none, null when
		 *                           the bulk read does not apply (a filter on the reaction data
		 *                           query that it would skip).
		 */
		public function bb_get_activity_comment_summary( $comment_id ) {
			$comment_id = (int) $comment_id;

			if ( empty( $comment_id ) ) {
				return null;
			}

			if ( ! array_key_exists( $comment_id, $this->bb_primed_comment_summaries ) ) {
				$this->bb_prime_activity_comment_summaries( $this->bb_get_loaded_comment_ids( $comment_id ) );
			}

			if ( ! array_key_exists( $comment_id, $this->bb_primed_comment_summaries ) ) {
				return null;
			}

			return $this->bb_primed_comment_summaries[ $comment_id ];
		}

		/**
		 * Forget the comment reactions loaded in bulk in this request.
		 *
		 * Runs when the reaction settings change; a single reaction change only forgets its comment.
		 *
		 * @since BuddyBoss 3.8.3
		 */
		public function bb_reset_primed_activity_comment_reactions() {
			$this->bb_primed_comment_user_reactions = array();
			$this->bb_primed_comment_summaries      = array();
		}

		/**
		 * Forget the bulk-loaded reactions and summary of one activity comment.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param string $item_type Item type.
		 * @param mixed  $item_id   Item ID.
		 */
		protected function bb_forget_primed_activity_comment( $item_type, $item_id ) {
			if ( 'activity_comment' !== $item_type ) {
				return;
			}

			if ( ! is_numeric( $item_id ) || empty( $item_id ) ) {
				$this->bb_reset_primed_activity_comment_reactions();

				return;
			}

			$item_id = (int) $item_id;
			unset( $this->bb_primed_comment_summaries[ $item_id ] );
			foreach ( array_keys( $this->bb_primed_comment_user_reactions ) as $user_id ) {
				unset( $this->bb_primed_comment_user_reactions[ $user_id ][ $item_id ] );
			}
		}

		/**
		 * Hook: a user reaction was added.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param int   $user_reaction_id User reaction ID.
		 * @param array $r                Arguments of the reaction.
		 */
		public function bb_forget_primed_reactions_on_add( $user_reaction_id, $r = array() ) {
			$this->bb_forget_primed_activity_comment( isset( $r['item_type'] ) ? $r['item_type'] : '', isset( $r['item_id'] ) ? $r['item_id'] : 0 );
		}

		/**
		 * Hook: a user reaction was removed.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param int       $user_reaction_id User reaction ID.
		 * @param int|false $deleted          Rows deleted.
		 * @param object    $reaction         The removed reaction.
		 */
		public function bb_forget_primed_reactions_on_remove( $user_reaction_id, $deleted = 0, $reaction = null ) {
			$this->bb_forget_primed_activity_comment( isset( $reaction->item_type ) ? $reaction->item_type : '', isset( $reaction->item_id ) ? $reaction->item_id : 0 );
		}

		/**
		 * Hook: user reactions were removed in bulk (for example all reactions of a member).
		 *
		 * Only a removal for given activity comments forgets just those comments. Any other
		 * removal (no item type, no item, or a reaction of every item) can touch any comment,
		 * so everything loaded in bulk is read again.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param int|false $deleted Rows deleted.
		 * @param array     $r       Arguments of the removal.
		 */
		public function bb_forget_primed_reactions_on_bulk_remove( $deleted = 0, $r = array() ) {
			$item_ids = ! empty( $r['item_id'] ) ? array_filter( wp_parse_id_list( $r['item_id'] ) ) : array();

			if ( isset( $r['item_type'] ) && 'activity_comment' === $r['item_type'] && ! empty( $item_ids ) ) {
				foreach ( $item_ids as $item_id ) {
					$this->bb_forget_primed_activity_comment( 'activity_comment', $item_id );
				}

				return;
			}

			$this->bb_reset_primed_activity_comment_reactions();
		}

		/**
		 * Hook: a reaction summary was saved.
		 *
		 * The REST API saves the summary of every comment it reads, so only that comment's
		 * summary is read again.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param int   $reaction_data_id Reaction data ID.
		 * @param array $r                Arguments of the reaction data.
		 */
		public function bb_forget_primed_summary_on_save( $reaction_data_id, $r = array() ) {
			if ( ! empty( $r['rel1'] ) && 'activity_comment' !== $r['rel1'] ) {
				return;
			}

			if ( ! empty( $r['rel1'] ) && ! empty( $r['rel2'] ) && is_numeric( $r['rel2'] ) ) {
				unset( $this->bb_primed_comment_summaries[ (int) $r['rel2'] ] );

				return;
			}

			$this->bb_primed_comment_summaries = array();
		}

		/**
		 * Get the comments loaded in this request together with a comment.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param int $comment_id Activity comment ID.
		 *
		 * @return int[]
		 */
		protected function bb_get_loaded_comment_ids( $comment_id ) {
			if ( class_exists( 'BP_Activity_Activity' ) && method_exists( 'BP_Activity_Activity', 'bb_get_loaded_comment_ids' ) ) {
				return BP_Activity_Activity::bb_get_loaded_comment_ids( $comment_id );
			}

			return array( (int) $comment_id );
		}

		/**
		 * Whether a bulk read would skip a filter on a query it replaces.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param string[] $hooks Filter names.
		 *
		 * @return bool
		 */
		protected function bb_has_query_filters( $hooks ) {
			foreach ( $hooks as $hook ) {
				if ( has_filter( $hook ) ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Load the reactions of a user on activity comments in one query.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param int[] $comment_ids Activity comment IDs.
		 * @param int   $user_id     User ID, 0 for every member.
		 */
		protected function bb_prime_activity_comment_user_reactions( $comment_ids, $user_id ) {
			global $wpdb;

			$user_id     = (int) $user_id;
			$comment_ids = array_filter( wp_parse_id_list( $comment_ids ) );
			if ( isset( $this->bb_primed_comment_user_reactions[ $user_id ] ) ) {
				$comment_ids = array_diff( $comment_ids, array_keys( $this->bb_primed_comment_user_reactions[ $user_id ] ) );
			}

			if ( empty( $comment_ids ) ) {
				return;
			}

			// Only the built-in validation can check many comments at once.
			$item_types = $this->bb_get_registered_reaction_item_types();
			$validate   = isset( $item_types['activity_comment']['validate_callback'] ) ? $item_types['activity_comment']['validate_callback'] : null;
			if (
				! is_array( $validate ) ||
				! isset( $validate[0], $validate[1] ) ||
				$this !== $validate[0] ||
				'bb_validate_activity_comment_reaction_request' !== $validate[1]
			) {
				return;
			}

			// The bulk read would skip these filters of bb_get_user_reactions().
			if (
				$this->bb_has_query_filters(
					array(
						'bp_before_bb_get_user_reactions_count_parse_args',
						'bp_after_bb_get_user_reactions_count_parse_args',
						'bp_before_bb_reactions_get_reaction_parse_args',
						'bp_after_bb_reactions_get_reaction_parse_args',
						'bb_get_user_reactions_where_conditions',
						'bb_get_user_reactions_join_sql',
						'bb_get_user_reactions_paged_sql',
						'bb_get_user_reactions_total_sql',
					)
				)
			) {
				return;
			}

			$result = array_fill_keys(
				$comment_ids,
				array(
					'count'       => 0,
					'reaction_id' => 0,
				)
			);

			// A comment that fails validation has no reactions, as in bb_get_user_reactions().
			$valid_ids = $this->bb_validate_activity_comment_reaction_request(
				array(
					'item_type' => 'activity_comment',
					'item_id'   => $comment_ids,
				)
			);
			$valid_ids = array_filter( wp_parse_id_list( $valid_ids ) );

			if ( ! empty( $valid_ids ) ) {
				$where_conditions = array(
					'user_id'     => ! empty( $user_id ) ? "ur.user_id IN ({$user_id})" : '',
					'reaction_id' => $this->bb_get_user_reactions_reaction_where( 0 ),
					'item_id'     => 'ur.item_id IN (' . implode( ',', $valid_ids ) . ')',
					'item_type'   => $wpdb->prepare( 'ur.item_type = %s', 'activity_comment' ),
				);
				$where_conditions = array_filter( $where_conditions );

				// Per comment: the count, as COUNT(DISTINCT ur.id) of the per-comment query, and
				// the newest reaction, the first row of its ORDER BY ur.id DESC. Only these are
				// read, not every reaction of the comments.
				$sql = 'SELECT ur.item_id, COUNT(DISTINCT ur.id) AS total, MAX(ur.id) AS newest_id FROM ' . self::$user_reaction_table . ' ur WHERE ' . join( ' AND ', $where_conditions ) . ' GROUP BY ur.item_id'; // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared

				$rows = bp_core_get_incremented_cache( $sql, self::$cache_group );
				if ( false === $rows ) {
					$rows = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					bp_core_set_incremented_cache( $sql, self::$cache_group, $rows );
				}

				$newest_ids = array();
				foreach ( (array) $rows as $row ) {
					$item_id = ! empty( $row->item_id ) ? (int) $row->item_id : 0;
					if ( empty( $item_id ) || ! isset( $result[ $item_id ] ) ) {
						continue;
					}

					$result[ $item_id ]['count'] = (int) $row->total;
					$newest_ids[ $item_id ]      = (int) $row->newest_id;
				}

				// The newest rows, from the same cache as bb_get_user_reactions().
				$uncached_ids = bp_get_non_cached_ids( array_values( $newest_ids ), self::$cache_group );
				if ( ! empty( $uncached_ids ) ) {
					$uncached_ids_sql = implode( ',', wp_parse_id_list( $uncached_ids ) );
					$queried_data     = $wpdb->get_results( 'SELECT * FROM ' . self::$user_reaction_table . " WHERE id IN ({$uncached_ids_sql})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

					foreach ( (array) $queried_data as $urdata ) {
						wp_cache_set( $urdata->id, $urdata, self::$cache_group );
					}
				}

				foreach ( $newest_ids as $item_id => $newest_id ) {
					$user_reaction = wp_cache_get( $newest_id, self::$cache_group );
					if ( ! empty( $user_reaction ) ) {
						$result[ $item_id ]['reaction_id'] = (int) $user_reaction->reaction_id;
					}
				}
			}

			foreach ( $result as $item_id => $data ) {
				$this->bb_primed_comment_user_reactions[ $user_id ][ $item_id ] = $data;
			}
		}

		/**
		 * Load the reaction summaries of activity comments in one query.
		 *
		 * @since BuddyBoss 3.8.3
		 *
		 * @param int[] $comment_ids Activity comment IDs.
		 */
		protected function bb_prime_activity_comment_summaries( $comment_ids ) {
			global $wpdb;

			$comment_ids = array_diff( array_filter( wp_parse_id_list( $comment_ids ) ), array_keys( $this->bb_primed_comment_summaries ) );
			if ( empty( $comment_ids ) ) {
				return;
			}

			// The bulk read would skip these filters of bb_get_reactions_data().
			if (
				$this->bb_has_query_filters(
					array(
						'bp_before_bb_get_reactions_data_parse_args',
						'bp_after_bb_get_reactions_data_parse_args',
						'bb_get_reactions_data_where_conditions',
						'bb_get_reactions_data_join_sql',
						'bb_get_reactions_data_paged_sql',
					)
				)
			) {
				return;
			}

			$rel2_in = "'" . implode( "','", array_map( 'intval', $comment_ids ) ) . "'";
			$sql     = $wpdb->prepare( 'SELECT rd.id, rd.rel2 FROM ' . self::$reaction_data_table . ' rd WHERE rd.rel1 = %s AND rd.name = %s', 'activity_comment', 'item_summary' ) . " AND rd.rel2 IN ({$rel2_in}) ORDER BY rd.id DESC"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared

			$rows = bp_core_get_incremented_cache( $sql, self::$rd_cache_group );
			if ( false === $rows ) {
				$rows = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				bp_core_set_incremented_cache( $sql, self::$rd_cache_group, $rows );
			}

			// Newest first: the first row of a comment is the one per_page = 1 returns.
			$summary_ids = array();
			foreach ( (array) $rows as $row ) {
				$item_id = (int) $row->rel2;
				if ( ! isset( $summary_ids[ $item_id ] ) ) {
					$summary_ids[ $item_id ] = (int) $row->id;
				}
			}

			// The rows, from the same cache as bb_get_reactions_data().
			$uncached_ids = bp_get_non_cached_ids( array_values( $summary_ids ), self::$rd_cache_group );
			if ( ! empty( $uncached_ids ) ) {
				$uncached_ids_sql = implode( ',', wp_parse_id_list( $uncached_ids ) );
				$queried_data     = $wpdb->get_results( 'SELECT * FROM ' . self::$reaction_data_table . " WHERE id IN ({$uncached_ids_sql})" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				foreach ( (array) $queried_data as $rddata ) {
					wp_cache_set( $rddata->id, $rddata, self::$rd_cache_group );
				}
			}

			foreach ( $comment_ids as $comment_id ) {
				$summary = false;
				if ( isset( $summary_ids[ $comment_id ] ) ) {
					$summary = wp_cache_get( $summary_ids[ $comment_id ], self::$rd_cache_group );
					$summary = ! empty( $summary ) ? $summary : false;
				}

				$this->bb_primed_comment_summaries[ $comment_id ] = $summary;
			}
		}

		/**
		 * Fetch single user reaction.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param int $user_reaction_id User reaction id.
		 *
		 * @return array|object|null|bool
		 */
		public function bb_get_user_reaction( $user_reaction_id ) {
			global $wpdb;

			if ( empty( $user_reaction_id ) ) {
				return false;
			}

			$get_reaction = wp_cache_get( $user_reaction_id, self::$cache_group );

			if ( false !== $get_reaction ) {
				return $get_reaction;
			}

			$sql          = 'SELECT * FROM ' . self::$user_reaction_table . ' WHERE id = %d';
			$get_reaction = $wpdb->get_row( $wpdb->prepare( $sql, $user_reaction_id ) ); // phpcs:ignore

			wp_cache_set( $user_reaction_id, $get_reaction, self::$cache_group );

			return $get_reaction;
		}

		/**
		 * Get user reactions count.
		 *
		 * @since BuddyBoss 2.4.30
		 * @since BuddyBoss 3.8.3 Counts the reactions of activity comments loaded together in bulk.
		 *
		 * @param array $args Args of the user reactions count.
		 *
		 * @return int
		 */
		public function bb_get_user_reactions_count( $args = array() ) {
			$r = bp_parse_args(
				$args,
				array(
					'reaction_id' => 0,      // Reaction id.
					'item_type'   => '',     // Item type ( i.e - Activity, Activity Comment ).
					'item_id'     => 0,      // Item id ( i.e - activity_id, activity_comment_id ).
					'user_id'     => 0,      // User Id.
					'per_page'    => 1,      // Pe Page 1.
					'paged'       => 1,      // Page 1 without a per_page will result in no pagination.
					'count_total' => true,   // Whether to use count_total.
				),
				'bb_get_user_reactions_count'
			);

			// The reactions of one activity comment for every active reaction: read with the
			// other comments loaded in this request.
			if (
				'activity_comment' === $r['item_type'] &&
				is_numeric( $r['item_id'] ) &&
				is_numeric( $r['user_id'] ) &&
				empty( $r['reaction_id'] ) &&
				empty( $r['id'] ) &&
				empty( $r['before'] )
			) {
				$comment_reaction = $this->bb_get_activity_comment_user_reaction( $r['item_id'], $r['user_id'] );
				if ( null !== $comment_reaction ) {
					return (int) $comment_reaction['count'];
				}
			}

			$total_count = $this->bb_get_user_reactions( $r );
			$total_count = ! empty( $total_count ) && ! empty( $total_count['total'] ) ? $total_count['total'] : 0;

			return (int) $total_count;
		}

		/**
		 * Get current user reactions count.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param array $args Args of the user reactions count.
		 *
		 * @return int
		 */
		public function bb_get_current_user_reactions_count( $args = array() ) {
			$r = bp_parse_args(
				$args,
				array(
					'user_id' => bp_loggedin_user_id(), // User Id.
				),
				'bb_get_current_user_reactions_count'
			);

			return $this->bb_get_user_reactions_count( $r );
		}

		/******************* Reaction data functions ******************/

		/**
		 * Get reactions data.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param array $args Args of reaction data.
		 *
		 * @return array
		 */
		public function bb_get_reactions_data( $args = array() ) {
			global $wpdb;

			$r = bp_parse_args(
				$args,
				array(
					'name'        => '',       // Item Summary.
					'rel1'        => '',       // Item type ( i.e - activity, activity_comment ).
					'rel2'        => '',       // Item id.
					'rel3'        => '',       // Reaction id.
					'name_in'     => array(),  // Include name as array ( i.e - array( 'item_summary', 'total_reactions_count' ) ).
					'rel1_in'     => array(),  // Include rel1 as array ( i.e - array( 'activity', 'activity_comment' ) ).
					'rel2_in'     => array(),  // Include rel1 as array ( i.e - array( '123', '456' ) ).
					'per_page'    => 20,       // Results per page.
					'paged'       => 1,        // Page 1 without a per_page will result in no pagination.
					'order'       => 'DESC',   // Order ASC or DESC.
					'order_by'    => 'id',     // Column to order by.
					'count_total' => false,    // Whether to use count_total.
					'fields'      => 'all',    // Fields to include.
				),
				'bb_get_reactions_data'
			);

			// Select conditions.
			$select_sql = 'SELECT rd.id';

			$from_sql = ' FROM ' . self::$reaction_data_table . ' rd';

			$join_sql = '';

			// Where conditions.
			$where_conditions = array();

			// Sorting.
			$sort = bp_esc_sql_order( $r['order'] );
			if ( 'ASC' !== $sort && 'DESC' !== $sort ) {
				$sort = 'DESC';
			}

			switch ( $r['order_by'] ) {
				case 'name':
				case 'rel1':
				case 'rel2':
				case 'rel3':
					break;

				default:
					$r['order_by'] = 'id';
					break;
			}
			$order_by = 'rd.' . $r['order_by'];

			// id.
			if ( ! empty( $r['id'] ) ) {
				$id_in                  = implode( ',', wp_parse_id_list( $r['id'] ) );
				$where_conditions['id'] = "rd.id IN ({$id_in})";
			}

			// rel1.
			if ( ! empty( $r['rel1'] ) ) {
				$where_conditions['rel1'] = $wpdb->prepare( 'rd.rel1 = %s', $r['rel1'] );
			}

			// rel2.
			if ( ! empty( $r['rel2'] ) ) {
				$where_conditions['rel2'] = $wpdb->prepare( 'rd.rel2 = %s', $r['rel2'] );
			}

			// rel3.
			if ( ! empty( $r['rel3'] ) ) {
				$where_conditions['rel3'] = $wpdb->prepare( 'rd.rel3 = %s', $r['rel3'] );
			}

			// name.
			if ( ! empty( $r['name'] ) ) {
				$where_conditions['name'] = $wpdb->prepare( 'rd.name = %s', $r['name'] );
			}

			// name_in.
			if ( ! empty( $r['name_in'] ) ) {
				$name_in_string              = implode( "','", wp_parse_slug_list( $r['name_in'] ) );
				$where_conditions['name_in'] = "rd.name IN ('{$name_in_string}')";
			}

			// rel1_in.
			if ( ! empty( $r['rel1_in'] ) ) {
				$rel1_in                     = implode( ',', wp_parse_id_list( $r['rel1_in'] ) );
				$where_conditions['rel1_in'] = "rd.rel1 IN ({$rel1_in})";
			}

			// rel2_in.
			if ( ! empty( $r['rel2_in'] ) ) {
				$rel2_in                     = implode( ',', wp_parse_id_list( $r['rel2_in'] ) );
				$where_conditions['rel2_in'] = "rd.rel2 IN ({$rel2_in})";
			}

			/**
			 * Filters the MySQL WHERE conditions for get reaction data sql method.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param array  $where_conditions Current conditions for MySQL WHERE statement.
			 * @param array  $r                Parsed arguments passed into method.
			 * @param string $select_sql       Current SELECT MySQL statement at point of execution.
			 * @param string $from_sql         Current FROM MySQL statement at point of execution.
			 * @param string $join_sql         Current INNER JOIN MySQL statement at point of execution.
			 */
			$where_conditions = apply_filters( 'bb_get_reactions_data_where_conditions', $where_conditions, $r, $select_sql, $from_sql, $join_sql );

			if ( empty( $where_conditions ) ) {
				$where_conditions['1'] = '1 = 1';
			}

			// Join the where conditions together.
			$where_sql = 'WHERE ' . join( ' AND ', $where_conditions );

			/**
			 * Filter the MySQL JOIN clause for the main reaction data query.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param string $join_sql   JOIN clause.
			 * @param array  $r          Method parameters.
			 * @param string $select_sql Current SELECT MySQL statement.
			 * @param string $from_sql   Current FROM MySQL statement.
			 * @param string $where_sql  Current WHERE MySQL statement.
			 */
			$join_sql = apply_filters( 'bb_get_reactions_data_join_sql', $join_sql, $r, $select_sql, $from_sql, $where_sql );

			$retval = array(
				'reaction_data' => null,
				'total'         => null,
			);

			// Sanitize page and per_page parameters.
			$page       = absint( $r['paged'] );
			$per_page   = absint( $r['per_page'] );
			$pagination = '';
			if ( ! empty( $per_page ) && ! empty( $page ) && - 1 !== $per_page ) {
				$pagination = $wpdb->prepare( 'LIMIT %d, %d', intval( ( $page - 1 ) * $per_page ), intval( $per_page ) );
			}

			// Query first for user_reaction IDs.
			$paged_reaction_data_sql = "{$select_sql} {$from_sql} {$join_sql} {$where_sql} ORDER BY {$order_by} {$sort} {$pagination}";

			/**
			 * Filters the paged reaction data MySQL statement.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param string $user_reaction_ids_sql MySQL's statement used to query for Reaction IDs.
			 * @param array  $r                     Array of arguments passed into method.
			 */
			$paged_reaction_data_sql = apply_filters( 'bb_get_reactions_data_paged_sql', $paged_reaction_data_sql, $r );

			$cached = bp_core_get_incremented_cache( $paged_reaction_data_sql, self::$rd_cache_group );
			if ( false === $cached ) {
				$paged_reaction_data_ids = $wpdb->get_col( $paged_reaction_data_sql ); // phpcs:ignore
				bp_core_set_incremented_cache( $paged_reaction_data_sql, self::$rd_cache_group, $paged_reaction_data_ids );
			} else {
				$paged_reaction_data_ids = $cached;
			}

			if ( 'id' === $r['fields'] ) {
				// We only want the IDs.
				$paged_reaction_data = array_map( 'intval', $paged_reaction_data_ids );
			} else {
				$uncached_ids = bp_get_non_cached_ids( $paged_reaction_data_ids, self::$rd_cache_group );
				if ( ! empty( $uncached_ids ) ) {
					$uncached_ids_sql = implode( ',', wp_parse_id_list( $uncached_ids ) );

					// phpcs:ignore
					$queried_data = $wpdb->get_results( 'SELECT * FROM ' . self::$reaction_data_table . " WHERE id IN ({$uncached_ids_sql})" );

					foreach ( (array) $queried_data as $rddata ) {
						wp_cache_set( $rddata->id, $rddata, self::$rd_cache_group );
					}
				}

				$paged_reaction_data = array();
				foreach ( $paged_reaction_data_ids as $id ) {
					$user_reaction = wp_cache_get( $id, self::$rd_cache_group );
					if ( ! empty( $user_reaction ) ) {
						$paged_reaction_data[] = $user_reaction;
					}
				}

				if ( 'all' !== $r['fields'] ) {
					$paged_reaction_data = array_unique( array_column( $paged_reaction_data, $r['fields'] ) );
				}
			}

			$retval['reaction_data'] = $paged_reaction_data;

			if ( ! empty( $r['count_total'] ) ) {
				/**
				 * Filters the total reaction data MySQL statement.
				 *
				 * @since BuddyBoss 2.4.30
				 *
				 * @param string $sql       MySQL statement used to query for total videos.
				 * @param string $where_sql MySQL WHERE statement portion.
				 * @param string $sort      Sort direction for query.
				 */
				$sql                     = 'SELECT count(DISTINCT rd.id) FROM ' . self::$reaction_data_table . " rd {$join_sql} {$where_sql}";
				$total_reaction_data_sql = apply_filters( 'bb_get_reactions_data_total_sql', $sql, $where_sql, $sort );
				$cached                  = bp_core_get_incremented_cache( $total_reaction_data_sql, self::$rd_cache_group );
				if ( false === $cached ) {
					$total_reaction_data = $wpdb->get_var( $total_reaction_data_sql ); // phpcs:ignore
					bp_core_set_incremented_cache( $total_reaction_data_sql, self::$rd_cache_group, $total_reaction_data );
				} else {
					$total_reaction_data = $cached;
				}

				$retval['total'] = $total_reaction_data;
			}

			return $retval;
		}

		/**
		 * Add reaction data.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param array $args Args of reaction data.
		 *
		 * @return false|int|WP_Error
		 */
		public function bb_add_reactions_data( $args ) {
			global $wpdb;

			$r = bp_parse_args(
				$args,
				array(
					'name'         => '',
					'value'        => '',
					'rel1'         => '',
					'rel2'         => '',
					'rel3'         => '',
					'date_created' => bp_core_current_time(),
					'error_type'   => '',
				)
			);

			/**
			 * Fires before the add user item reaction in DB.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param array $r Args of user item reactions.
			 */
			do_action( 'bb_reaction_before_add_reactions_data', $r );

			// Reaction need reaction ID.
			if ( empty( $r['name'] ) ) {
				if ( 'wp_error' === $r['error_type'] ) {
					return new WP_Error( 'bb_reaction_data_empty_name', __( 'The item summary is required to add reaction data.', 'buddyboss' ) );
				}

				return false;
				// Reaction need item type.
			}

			$reaction_data_id = 0;

			$reactions_data = $this->bb_get_reactions_data( $r );
			if ( ! empty( $reactions_data['reaction_data'] ) ) {
				$reaction_data    = current( $reactions_data['reaction_data'] );
				$reaction_data_id = $reaction_data->id;
				$sql              = $wpdb->prepare(
					// phpcs:ignore
					'UPDATE ' . self::$reaction_data_table . ' SET
                        value = %s,
                        date = %s
                    WHERE
                        rel1 = %s AND
                        rel2 = %s AND
                        rel3 = %s AND
                        name = %s
                    ',
					$r['value'],
					( ! empty( $r['date_created'] ) ? $r['date_created'] : $reaction_data->date ),
					( ! empty( $r['rel1'] ) ? $r['rel1'] : $reaction_data->rel1 ),
					( ! empty( $r['rel2'] ) ? $r['rel2'] : $reaction_data->rel2 ),
					( ! empty( $r['rel3'] ) ? $r['rel3'] : $reaction_data->rel3 ),
					$r['name']
				);
			} else {
				$sql = $wpdb->prepare(
					// phpcs:ignore
					'INSERT INTO ' . self::$reaction_data_table . ' (
                        name,
                        value,
                        rel1,
                        rel2,
                        rel3,
                        date
                    ) VALUES (
                        %s, %s, %s, %s, %s, %s
                    )',
					$r['name'],
					$r['value'],
					$r['rel1'],
					$r['rel2'],
					$r['rel3'],
					$r['date_created']
				);
			}

			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( false === $wpdb->query( $sql ) ) {
				if ( 'wp_error' === $r['error_type'] ) {
					return new WP_Error( 'bb_reaction_cannot_add', __( 'There is an error while adding the reaction data.', 'buddyboss' ) );
				} else {
					return false;
				}
			}

			if ( empty( $reaction_data_id ) ) {
				$reaction_data_id = $wpdb->insert_id;
			}

			/**
			 * Fires after the add user item reaction in DB.
			 *
			 * @since BuddyBoss 2.4.30
			 *
			 * @param int   $reaction_data_id Reaction data id.
			 * @param array $r                Args of user item reactions.
			 */
			do_action( 'bb_reaction_after_add_reactions_data', $reaction_data_id, $r );

			return $this->bb_get_reaction_data( $reaction_data_id );
		}

		/**
		 * Prepare reaction summary data when reaction to any item.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param array $args Args of reaction data.
		 *
		 * @return false|int|WP_Error
		 */
		public function bb_prepare_reaction_summary_data( $args ) {
			if ( empty( $args['item_id'] ) && empty( $args['item_type'] ) ) {
				return false;
			}

			$item_id   = $args['item_id'];
			$item_type = $args['item_type'];

			// Calculate total counts of each reaction and sum of all that reactions.
			$reaction_counts = $this->bb_fetch_reaction_counts( $args );

			/*
			// Fetch latest 10 reactions.
			$latest_reaction = $this->bb_get_user_reactions(
				array(
					'item_id'   => $item_id,
					'item_type' => $item_type,
					'per_page'  => 10,
					'order_by'  => 'date_created',
					'order'     => 'DESC',
				)
			);

			$last_10_reactions = ! empty( $latest_reaction['reactions'] ) ? $latest_reaction['reactions'] : array();

			// Fetch last 10 reactions.
			$last_reaction = $this->bb_get_user_reactions(
				array(
					'item_id'   => $args['item_id'],
					'item_type' => $args['item_type'],
					'per_page'  => 10,
					'order_by'  => 'date_created',
					'order'     => 'ASC',
				)
			);

			$first_10_reactions = ! empty( $last_reaction['reactions'] ) ? $last_reaction['reactions'] : array();
			*/

			// Prepare data array for bb_add_reactions_data function.
			$data = array(
				'reactions_count'    => $reaction_counts,
				'last_10_reactions'  => array(),
				'first_10_reactions' => array(),
			);

			// Store the data in bb_reactions_data table.
			return $this->bb_add_reactions_data(
				array(
					'name'  => 'item_summary',
					'value' => maybe_serialize( $data ),
					'rel1'  => $item_type,
					'rel2'  => $item_id,
					'rel3'  => '0',
				)
			);
		}

		/**
		 * Add or update total item reaction count.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param array $args Args of reaction data.
		 *
		 * @return false|int|WP_Error
		 */
		public function bb_total_item_reactions_count( $args ) {

			$item_id   = $args['item_id'];
			$item_type = $args['item_type'];

			$total_item_reactions_count = 0;

			$all_reactions = $this->bb_get_user_reactions(
				array(
					'count_total' => true,
					'per_page'    => 1,
					'paged'       => 1,
					'item_type'   => $item_type,
					'item_id'     => $item_id,
				)
			);

			if ( isset( $all_reactions['total'] ) ) {
				$total_item_reactions_count = $all_reactions['total'];
			}

			$total_item_reactions_data = $this->bb_add_reactions_data(
				array(
					'name'  => 'total_item_reactions_count',
					'value' => $total_item_reactions_count,
					'rel1'  => $item_type,
					'rel2'  => $item_id,
					'rel3'  => '0',
				)
			);

			if ( ! empty( $total_item_reactions_data->id ) ) {
				wp_cache_delete( $total_item_reactions_data->id, self::$rd_cache_group );
			}

			return $total_item_reactions_count;
		}

		/**
		 * Add or update total item reaction count based on reaction id.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param array $args Args of reaction data.
		 */
		public function bb_total_item_reaction_reactions_count( $args ) {

			$item_id     = $args['item_id'];
			$item_type   = $args['item_type'];
			$reaction_id = $args['reaction_id'];

			$reaction_data = $this->bb_get_reaction_reactions_count( $args );

			$reaction_args = array(
				'name'  => 'total_item_reaction_count',
				'rel1'  => $item_type,
				'rel2'  => $item_id,
				'value' => 0,
				'rel3'  => $reaction_id,
			);
			if ( ! empty( $reaction_data ) ) {
				foreach ( $reaction_data as $value ) {
					$reaction_args['value'] = $value->total;
					$reaction_args['rel3']  = $value->reaction_id;
					$this->bb_add_reactions_data( $reaction_args );
				}
			} else {
				$this->bb_add_reactions_data( $reaction_args );
			}

			$total_item_reactions_data = $this->bb_get_reactions_data(
				array(
					'name'        => 'total_item_reaction_count',
					'rel1'        => $item_type,
					'rel2'        => $item_id,
					'count_total' => false,
				)
			);

			if (
				! empty( $total_item_reactions_data['reaction_data'] ) &&
				! empty( $reaction_data )
			) {
				$reaction_ids         = array_unique( wp_list_pluck( $total_item_reactions_data['reaction_data'], 'rel3' ) );
				$updated_reaction_ids = array_unique( wp_list_pluck( $reaction_data, 'reaction_id' ) );
				$unwated              = array_diff( $reaction_ids, $updated_reaction_ids );
				if ( ! empty( $unwated ) ) {
					foreach ( $unwated as $unwanted_reaction_id ) {
						$this->bb_add_reactions_data(
							array(
								'name'  => 'total_item_reaction_count',
								'value' => 0,
								'rel1'  => $item_type,
								'rel2'  => $item_id,
								'rel3'  => $unwanted_reaction_id,
							)
						);
					}
				}
			}
		}

		/**
		 * Count every active reaction on the site and save the total.
		 *
		 * The count reads the reactions of the whole site, so do not call this when a member
		 * reacts. The saved `total_reactions_count` is the total at the time of the last call.
		 *
		 * @since BuddyBoss 2.4.30
		 * @since BuddyBoss [BBVERSION] No longer called on every reaction change.
		 *
		 * @return int|string Number of active reactions on the site.
		 */
		public function bb_total_reactions_count() {
			$total_reactions_count = 0;

			$all_reactions = $this->bb_get_user_reactions(
				array(
					'count_total' => true,
					'per_page'    => 1,
					'paged'       => 1,
				)
			);

			if ( isset( $all_reactions['total'] ) ) {
				$total_reactions_count = $all_reactions['total'];
			}

			$this->bb_add_reactions_data(
				array(
					'name'  => 'total_reactions_count',
					'value' => $total_reactions_count,
					'rel1'  => '0',
					'rel2'  => '0',
					'rel3'  => '0',
				)
			);

			return $total_reactions_count;
		}

		/**
		 * Fetch the single reaction data.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param int $reaction_data_id Reaction data id.
		 *
		 * @return array|bool|mixed|object|stdClass|null
		 */
		public function bb_get_reaction_data( $reaction_data_id ) {
			global $wpdb;

			if ( empty( $reaction_data_id ) ) {
				return false;
			}

			$reaction_data = wp_cache_get( $reaction_data_id, self::$rd_cache_group );
			if ( false !== $reaction_data ) {
				return $reaction_data;
			}

			// phpcs:ignore
			$sql           = $wpdb->prepare( 'SELECT * FROM ' . self::$reaction_data_table . " WHERE id = %d", $reaction_data_id );
			$reaction_data = $wpdb->get_row( $sql ); // phpcs:ignore

			wp_cache_set( $reaction_data_id, $reaction_data, self::$rd_cache_group );

			return $reaction_data;
		}

		/**
		 * Save and get the reaction counts of an item.
		 *
		 * @since BuddyBoss 2.4.30
		 * @since BuddyBoss [BBVERSION] No longer updates the site-wide `total_reactions_count`.
		 *
		 * @param array $args Args of reaction data.
		 *
		 * @return array Number of reactions keyed by reaction ID, and their sum as `total`.
		 */
		public function bb_fetch_reaction_counts( $args ) {

			$this->bb_total_item_reactions_count( $args ); // total_item_reactions_count.
			$this->bb_total_item_reaction_reactions_count( $args ); // total_item_reaction_count.

			// Calculate total counts of each reaction for the item.
			$reaction_counts = $this->bb_get_reaction_reactions_count( $args );

			$total_item_reaction_count = array_reduce(
				$reaction_counts,
				function ( $data, $item ) {
					$data[ $item->reaction_id ] = intval( $item->total );

					return $data;
				},
				array()
			);

			$total_item_reaction_count['total'] = array_sum( $total_item_reaction_count );

			return $total_item_reaction_count;
		}

		/******************* General functions ******************/

		/**
		 * Get registered reaction item types.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @return mixed|null
		 */
		public function bb_get_registered_reaction_item_types() {
			return apply_filters( 'bb_register_reaction_types', $this->registered_reaction_types );
		}

		/**
		 * Validate callback for reaction item type.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param array $args Array of arguments.
		 *
		 * @return bool|WP_Error|array
		 */
		public function bb_validate_activity_reaction_request( $args ) {
			$r = bp_parse_args(
				$args,
				array(
					'item_type' => '',
					'item_id'   => '',
				)
			);

			$valid_item_ids = array();

			if (
				! bp_is_active( 'activity' ) ||
				false === bp_is_activity_like_active()
			) {
				return $valid_item_ids;
			}

			$activities_ids = array();
			if ( ! empty( $r['item_id'] ) && 'activity' === $r['item_type'] ) {
				$activities = BP_Activity_Activity::get(
					array(
						'per_page'    => 0,
						'fields'      => 'ids',
						'show_hidden' => true, // Support hide_sitewide as true like document activity.
						'in'          => ! is_array( $r['item_id'] ) ? array( $r['item_id'] ) : $r['item_id'],
					),
				);

				if ( ! empty( $activities['activities'] ) ) {
					$activities_ids = $activities['activities'];
				}
			}

			return $activities_ids;
		}

		/**
		 * Setup Like reaction for the activity.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @return void
		 */
		public function bb_register_activity_like() {
			$reaction_id   = (int) bp_get_option( 'bb_reactions_default_like_reaction_added' );
			$prepared_args = array(
				'name'              => 'Likes',
				'icon'              => 'likes',
				'type'              => '',
				'icon_color'        => '',
				'icon_text'         => 'Likes',
				'text_color'        => '',
				'notification_text' => 'Likes',
				'icon_path'         => '',
				'mode'              => 'likes',
			);

			if ( empty( $reaction_id ) ) {
				$reaction_id = $this->bb_add_reaction( $prepared_args );

				if ( ! empty( $reaction_id ) ) {
					bp_update_option( 'bb_reactions_default_like_reaction_added', (int) $reaction_id );
				}
			} else {
				$this->bb_update_reaction( $reaction_id, $prepared_args );
			}
		}

		/**
		 * Function to fetch reaction total count with id.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @param array $args Array of arguments.
		 *
		 * @return array|object|stdClass[]|null
		 */
		public function bb_get_reaction_reactions_count( $args ) {
			global $wpdb;

			$item_id   = $args['item_id'];
			$item_type = $args['item_type'];

			$data_sql = 'SELECT reaction_id, count(id) AS total FROM ' . self::$user_reaction_table . ' WHERE item_type = %s and item_id = %d GROUP BY reaction_id;';
			$sql      = $wpdb->prepare( $data_sql, $item_type, $item_id ); // phpcs:ignore

			return $wpdb->get_results( $sql ); // phpcs:ignore
		}

		/**
		 * Get reaction id from option table.
		 *
		 * @since BuddyBoss 2.4.30
		 *
		 * @return int|void
		 */
		public function bb_reactions_get_like_reaction_id() {
			$reaction_id = (int) bp_get_option( 'bb_reactions_default_like_reaction_added' );

			if ( empty( $reaction_id ) ) {
				return;
			}

			return $reaction_id;
		}

		/**
		 * Get default reaction id.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @return bool|int
		 */
		public function bb_reactions_reaction_id() {
			static $reaction_id = array();

			$reaction_mode = bb_get_reaction_mode();

			if ( ! empty( $reaction_id[ $reaction_mode ] ) ) {
				return $reaction_id[ $reaction_mode ];
			}

			if ( bb_is_reaction_emotions_enabled() ) {
				$reactions                     = $this->bb_get_reactions( 'emotions' );
				$reaction                      = current( $reactions );
				$reaction_id[ $reaction_mode ] = $reaction['id'];
			} else {
				$reaction_id[ $reaction_mode ] = $this->bb_reactions_get_like_reaction_id();
			}

			return $reaction_id[ $reaction_mode ];
		}

		/**
		 * Get user reacted reaction id.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param array $args Array of arguments.
		 *
		 * @return int
		 */
		public function bb_user_reacted_reaction_id( $args ) {

			if ( empty( $args['item_id'] ) || empty( $args['item_type'] ) ) {
				return 0;
			}

			// Activity comments: read with the other comments loaded in this request.
			if ( 'activity_comment' === $args['item_type'] && is_numeric( $args['item_id'] ) ) {
				$comment_reaction = $this->bb_get_activity_comment_user_reaction( $args['item_id'], ! empty( $args['user_id'] ) ? $args['user_id'] : bp_loggedin_user_id() );
				if ( null !== $comment_reaction ) {
					return (int) $comment_reaction['reaction_id'];
				}
			}

			$user_reaction = $this->bb_get_user_reactions(
				array(
					'item_id'     => $args['item_id'],
					'item_type'   => $args['item_type'],
					'user_id'     => ! empty( $args['user_id'] ) ? $args['user_id'] : bp_loggedin_user_id(),
					'fields'      => 'reaction_id',
					'reaction_id' => bb_is_reaction_emotions_enabled() ? 0 : $this->bb_reactions_get_like_reaction_id(),
				)
			);

			if ( empty( $user_reaction['reactions'] ) ) {
				return 0;
			}

			$reaction_id = current( $user_reaction['reactions'] );

			return (int) $reaction_id;
		}

		/**
		 * Validate callback for a reaction item type for activity comment.
		 *
		 * @since BuddyBoss 2.5.20
		 *
		 * @param array $args Array of arguments.
		 *
		 * @return array|WP_Error
		 */
		public function bb_validate_activity_comment_reaction_request( $args ) {
			$r = bp_parse_args(
				$args,
				array(
					'item_type' => '',
					'item_id'   => '',
				)
			);

			$valid_item_ids = array();

			if (
				! bp_is_active( 'activity' ) ||
				false === bb_is_reaction_activity_comments_enabled()
			) {
				return $valid_item_ids;
			}

			$activity_comment_ids = array();
			if ( ! empty( $r['item_id'] ) && 'activity_comment' === $r['item_type'] ) {
				$activities = BP_Activity_Activity::get(
					array(
						'per_page'         => 0,
						'fields'           => 'ids',
						'display_comments' => true,
						'show_hidden'      => true, // Support hide_sitewide as true like document activity_comment.
						'in'               => ! is_array( $r['item_id'] ) ? array( $r['item_id'] ) : $r['item_id'],
					),
				);

				if ( ! empty( $activities['activities'] ) ) {
					$activity_comment_ids = $activities['activities'];
				}
			}

			return $activity_comment_ids;
		}
	}
}
