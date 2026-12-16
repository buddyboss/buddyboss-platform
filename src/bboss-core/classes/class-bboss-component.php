<?php
/**
 * Component classes.
 *
 * @package BuddyBoss\Core
 * @since BuddyPress 1.5.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'BBoss_Component' ) ) :

	/**
	 * BuddyPress Component Class.
	 *
	 * The BuddyPress component class is responsible for simplifying the creation
	 * of components that share similar behaviors and routines. It is used
	 * internally by BuddyPress to create the bundled components, but can be
	 * extended to create other really neat things.
	 *
	 * @since BuddyPress 1.5.0
	 */
	#[\AllowDynamicProperties]
	class BBoss_Component {

		/** Variables *************************************************************/

		/**
		 * Translatable name for the component.
		 *
		 * @internal
		 * @var string $name
		 */
		public $name = '';

		/**
		 * Unique ID for the component.
		 *
		 * @since BuddyPress 1.5.0
		 * @var string $id
		 */
		public $id = '';

		/**
		 * Unique slug for the component, for use in query strings and URLs.
		 *
		 * @since BuddyPress 1.5.0
		 * @var string $slug
		 */
		public $slug = '';

		/**
		 * Does the component need a top-level directory?
		 *
		 * @since BuddyPress 1.5.0
		 * @var bool $has_directory
		 */
		public $has_directory = false;

		/**
		 * The path to the component's files.
		 *
		 * @since BuddyPress 1.5.0
		 * @var string $path
		 */
		public $path = '';

		/**
		 * The WP_Query loop for this component.
		 *
		 * @since BuddyPress 1.5.0
		 * @var WP_Query $query
		 */
		public $query = false;

		/**
		 * The current ID of the queried object.
		 *
		 * @since BuddyPress 1.5.0
		 * @var string $current_id
		 */
		public $current_id = '';

		/**
		 * Callback for formatting notifications.
		 *
		 * @since BuddyPress 1.5.0
		 * @var callable $notification_callback
		 */
		public $notification_callback = '';

		/**
		 * WordPress Toolbar links.
		 *
		 * @since BuddyPress 1.5.0
		 * @var array $admin_menu
		 */
		public $admin_menu = '';

		/**
		 * Placeholder text for component directory search box.
		 *
		 * @since BuddyPress 1.6.0
		 * @var string $search_string
		 */
		public $search_string = '';

		/**
		 * Root slug for the component.
		 *
		 * @since BuddyPress 1.6.0
		 * @var string $root_slug
		 */
		public $root_slug = '';

		/**
		 * Metadata tables for the component (if applicable).
		 *
		 * @since BuddyPress 2.0.0
		 *
		 * @var array
		 */
		public $meta_tables = array();

		/**
		 * Global tables for the component (if applicable).
		 *
		 * @since BuddyPress 2.0.0
		 *
		 * @var array
		 */
		public $global_tables = array();

		/**
		 * Query argument for component search URLs.
		 *
		 * @since BuddyPress 2.4.0
		 * @var string
		 */
		public $search_query_arg = 's';

		/**
		 * An array of globalized data for BB Blocks.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @var array
		 */
		public $block_globals = array();

		/** Methods ***************************************************************/

		/**
		 * Component loader.
		 *
		 * @since BuddyPress 1.5.0
		 * @since BuddyPress 1.9.0 Added $params as a parameter.
		 * @since BuddyPress 2.3.0 Added $params['features'] as a configurable value.
		 * @since BuddyPress 2.4.0 Added $params['search_query_arg'] as a configurable value.
		 *
		 * @param string $id   Unique ID. Letters, numbers, and underscores only.
		 * @param string $name Unique name. This should be a translatable name, eg.
		 *                     __( 'Groups', 'buddyboss-community-social-network-groups-forums' ).
		 * @param string $path The file path for the component's files. Used by {@link BBoss_Component::includes()}.
		 * @param array  $params {
		 *     Additional parameters used by the component.
		 *     @type int    $adminbar_myaccount_order Set the position for our menu under the WP Toolbar's "My Account menu".
		 *     @type array  $features                 An array of feature names. This is used to load additional files from your
		 *                                            component directory and for feature active checks. eg. array( 'awesome' )
		 *                                            would look for a file called "bp-{$this->id}-awesome.php" and you could use
		 *                                            bp_is_active( $this->id, 'awesome' ) to determine if the feature is active.
		 *     @type string $search_query_arg         String to be used as the query argument in component search URLs.
		 * }
		 */
		public function start( $id = '', $name = '', $path = '', $params = array() ) {

			// Internal identifier of component.
			$this->id = $id;

			// Internal component name.
			$this->name = $name;

			// Path for includes.
			$this->path = $path;

			// Miscellaneous component parameters that need to be set early on.
			if ( ! empty( $params ) ) {
				// Sets the position for our menu under the WP Toolbar's "My Account" menu.
				if ( ! empty( $params['adminbar_myaccount_order'] ) ) {
					$this->adminbar_myaccount_order = (int) $params['adminbar_myaccount_order'];
				}

				// Register features.
				if ( ! empty( $params['features'] ) ) {
					$this->features = array_map( 'sanitize_title', (array) $params['features'] );
				}

				if ( ! empty( $params['search_query_arg'] ) ) {
					$this->search_query_arg = sanitize_title( $params['search_query_arg'] );
				}

				// Set defaults if not passed.
			} else {
				// New component menus are added before the settings menu if not set.
				$this->adminbar_myaccount_order = 90;
			}

			// Move on to the next step.
			$this->setup_actions();
		}

		/**
		 * Set up component global variables.
		 *
		 * @since BuddyPress 1.5.0
		 *
		 * @param array $args {
		 *     All values are optional.
		 *     @type string   $slug                  The component slug. Used to construct certain URLs, such as 'friends' in
		 *                                           http://example.com/members/joe/friends/. Default: the value of $this->id.
		 *     @type string   $root_slug             The component root slug. Note that this value is generally unused if the
		 *                                           component has a root directory (the slug will be overridden by the
		 *                                           post_name of the directory page). Default: the slug of the directory page
		 *                                           if one is found, otherwise an empty string.
		 *     @type bool     $has_directory         Set to true if the component requires an associated WordPress page.
		 *     @type callable $notification_callback Optional. The callable function that formats the component's notifications.
		 *     @type string   $search_term           Optional. The placeholder text in the component directory search box. Eg,
		 *                                           'Search Groups...'.
		 *     @type array    $global_tables         Optional. An array of database table names.
		 *     @type array    $meta_tables           Optional. An array of metadata table names.
		 *     @type array    $block_globals         An array of globalized data for BB Blocks.
		 * }
		 */
		public function setup_globals( $args = array() ) {

			/** Slugs ************************************************************
			 */

			// If a WP directory page exists for the component, it should
			// be the default value of 'root_slug'.
			$default_root_slug = isset( bboss()->pages->{$this->id}->slug ) ? bboss()->pages->{$this->id}->slug : '';

			$r = bboss_parse_args(
				$args,
				array(
					'slug'                  => $this->id,
					'root_slug'             => $default_root_slug,
					'has_directory'         => false,
					'directory_title'       => '',
					'notification_callback' => '',
					'search_string'         => '',
					'global_tables'         => '',
					'meta_tables'           => '',
					'block_globals'         => array(),
				)
			);

			/**
			 * Filters the slug to be used for the permalink URI chunk after root.
			 *
			 * @since BuddyPress 1.5.0
			 *
			 * @param string $value Slug to use in permalink URI chunk.
			 */
			$this->slug = apply_filters( 'bp_' . $this->id . '_slug', $r['slug'] );

			/**
			 * Filters the slug used for root directory.
			 *
			 * @since BuddyPress 1.5.0
			 *
			 * @param string $value Root directory slug.
			 */
			$this->root_slug = apply_filters( 'bp_' . $this->id . '_root_slug', $r['root_slug'] );

			/**
			 * Filters the component's top-level directory if available.
			 *
			 * @since BuddyPress 1.5.0
			 *
			 * @param bool $value Whether or not there is a top-level directory.
			 */
			$this->has_directory = apply_filters( 'bp_' . $this->id . '_has_directory', $r['has_directory'] );

			/**
			 * Filters the component's directory title.
			 *
			 * @since BuddyPress 2.0.0
			 *
			 * @param string $value Title to use for the directory.
			 */
			$this->directory_title = apply_filters( 'bp_' . $this->id . '_directory_title', $r['directory_title'] );

			/**
			 * Filters the placeholder text for search inputs for component.
			 *
			 * @since BuddyPress 1.5.0
			 *
			 * @param string $value Name to use in search input placeholders.
			 */
			$this->search_string = apply_filters( 'bp_' . $this->id . '_search_string', $r['search_string'] );

			/**
			 * Filters the callable function that formats the component's notifications.
			 *
			 * @since BuddyPress 1.5.0
			 *
			 * @param string $value Function callback.
			 */
			$this->notification_callback = apply_filters( 'bp_' . $this->id . '_notification_callback', $r['notification_callback'] );

			// Set the global table names, if applicable.
			if ( ! empty( $r['global_tables'] ) ) {
				$this->register_global_tables( $r['global_tables'] );
			}

			// Set the metadata table, if applicable.
			if ( ! empty( $r['meta_tables'] ) ) {
				$this->register_meta_tables( $r['meta_tables'] );
			}

			/** BuddyPress *******************************************************
			 */

			// Register this component in the loaded components array.
			bboss()->loaded_components[ $this->slug ] = $this->id;

			/**
			 * Filters the $blocks global value.
			 *
			 * @since BuddyBoss 2.9.00
			 *
			 * @param array $blocks a list of global properties for blocks keyed
			 *                      by their corresponding block name.
			 */
			$block_globals = apply_filters( 'bb_' . $this->id . '_block_globals', $r['block_globals'] );
			if ( is_array( $block_globals ) && array_filter( $block_globals ) ) {
				foreach ( $block_globals as $block_name => $block_props ) {
					$this->block_globals[ $block_name ] = new stdClass();

					// Initialize an `items` property for Widget Block occurrences.
					$this->block_globals[ $block_name ]->items = array();

					// Set the global properties for the Block.
					$this->block_globals[ $block_name ]->props = (array) $block_props;
				}
			}

			/**
			 * Fires at the end of the setup_globals method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_' . $this->id . '_setup_globals' );
		}

		/**
		 * Include required files.
		 *
		 * Please note that, by default, this method is fired on the bp_include
		 * hook, with priority 8. This is necessary so that core components are
		 * loaded in time to be available to third-party plugins. However, this
		 * load order means that third-party plugins whose main files are
		 * loaded at bp_include with priority 10 (as recommended), will not be
		 * loaded in time for their includes() method to fire automatically.
		 *
		 * For this reason, it is recommended that your plugin has its own
		 * method or function for requiring necessary files. If you must use
		 * this method, you will have to call it manually in your constructor
		 * class, ie
		 *   $this->includes();
		 *
		 * Note that when you pass an array value like 'actions' to includes,
		 * it looks for the following three files (assuming your component is
		 * called 'my_component'):
		 *   - ./actions
		 *   - ./bp-my_component/actions
		 *   - ./bp-my_component/bp-my_component-actions.php
		 *
		 * @since BuddyPress 1.5.0
		 *
		 * @param array $includes An array of file names, or file name chunks,
		 *                        to be parsed and then included.
		 */
		public function includes( $includes = array() ) {

			// Bail if no files to include.
			if ( ! empty( $includes ) ) {
				$slashed_path = trailingslashit( $this->path );

				// Loop through files to be included.
				foreach ( (array) $includes as $file ) {

					// A build may carry the component directory and its files under the original
					// `bp-` names or the prefixed `bboss-` names of a generated edition; a provider
					// plugin that keeps the original names (BuddyBoss Addons) must be found either way.
					$paths = array();
					foreach ( array( 'bboss-', 'bp-' ) as $dir_prefix ) {
						// Passed with no extension.
						foreach ( array( 'bboss-', 'bp-', 'bb-' ) as $file_prefix ) {
							$paths[] = $dir_prefix . $this->id . '/' . $file_prefix . $this->id . '-' . $file . '.php';
						}
						$paths[] = $dir_prefix . $this->id . '/' . $file . '.php';
					}
					foreach ( array( 'bboss-', 'bp-', 'bb-' ) as $file_prefix ) {
						$paths[] = $file_prefix . $this->id . '-' . $file . '.php';
					}

					// Passed with extension.
					$paths[] = $file;
					foreach ( array( 'bboss-', 'bp-', 'bb-' ) as $file_prefix ) {
						$paths[] = $file_prefix . $this->id . '-' . $file;
					}
					foreach ( array( 'bboss-', 'bp-' ) as $dir_prefix ) {
						$paths[] = $dir_prefix . $this->id . '/' . $file;
					}

					foreach ( $paths as $path ) {
						if ( @is_file( $slashed_path . $path ) ) {
							require $slashed_path . $path;
							break;
						}
					}
				}
			}

			/**
			 * Fires at the end of the includes method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_' . $this->id . '_includes' );
		}

		/**
		 * Late includes method.
		 *
		 * Components should include files here only on specific pages using
		 * conditionals such as {@link bboss_is_current_component()}. Intentionally left
		 * empty.
		 *
		 * @since BuddyPress 3.0.0
		 */
		public function late_includes() {}

		/**
		 * Set up the actions.
		 *
		 * @since BuddyPress 1.5.0
		 */
		public function setup_actions() {

			// Setup globals.
			add_action( 'bp_setup_globals', array( $this, 'setup_globals' ), 10 );

			// Set up canonical stack.
			add_action( 'bp_setup_canonical_stack', array( $this, 'setup_canonical_stack' ), 10 );

			// Include required files. Called early to ensure that BP core
			// components are loaded before plugins that hook their loader functions
			// to bp_include with the default priority of 10. This is for backwards
			// compatibility; henceforth, plugins should register themselves by
			// extending this base class.
			add_action( 'bp_include', array( $this, 'includes' ), 8 );

			// Load files conditionally, based on certain pages.
			add_action( 'bp_late_include', array( $this, 'late_includes' ) );

			// Setup navigation.
			add_action( 'bp_setup_nav', array( $this, 'setup_nav' ), 10 );

			// Setup WP Toolbar menus.
			add_action( 'bp_setup_admin_bar', array( $this, 'setup_admin_bar' ), $this->adminbar_myaccount_order );

			// Setup component title.
			add_action( 'bp_setup_title', array( $this, 'setup_title' ), 10 );

			// Setup cache groups.
			add_action( 'bp_setup_cache_groups', array( $this, 'setup_cache_groups' ), 10 );

			// Register post types.
			add_action( 'bp_register_post_types', array( $this, 'register_post_types' ), 10 );

			// Register taxonomies.
			add_action( 'bp_register_taxonomies', array( $this, 'register_taxonomies' ), 10 );

			// Add the rewrite tags.
			add_action( 'bp_add_rewrite_tags', array( $this, 'add_rewrite_tags' ), 10 );

			// Add the rewrite rules.
			add_action( 'bp_add_rewrite_rules', array( $this, 'add_rewrite_rules' ), 10 );

			// Add the permalink structure.
			add_action( 'bp_add_permastructs', array( $this, 'add_permastructs' ), 10 );

			// Allow components to parse the main query.
			add_action( 'bp_parse_query', array( $this, 'parse_query' ), 10 );

			// Generate rewrite rules.
			add_action( 'bp_generate_rewrite_rules', array( $this, 'generate_rewrite_rules' ), 10 );

			// Register BP REST Endpoints.
			if ( bboss_rest_in_buddypress() && bboss_rest_api_is_available() ) {
				add_action( 'bp_rest_api_init', array( $this, 'rest_api_init' ), 10 );
			}

			// Register BB Blocks.
			if ( bboss_support_blocks() ) {
				add_action( 'bb_blocks_init', array( $this, 'blocks_init' ), 10 );
			}

			/**
			 * Fires at the end of the setup_actions method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_' . $this->id . '_setup_actions' );
		}

		/**
		 * Set up the canonical URL stack for this component.
		 *
		 * @since BuddyPress 2.1.0
		 */
		public function setup_canonical_stack() {}

		/**
		 * Set up component navigation.
		 *
		 * @since BuddyPress 1.5.0
		 *
		 * @see bboss_core_new_nav_item() For a description of the $main_nav
		 *      parameter formatting.
		 * @see bboss_core_new_subnav_item() For a description of how each item
		 *      in the $sub_nav parameter array should be formatted.
		 *
		 * @param array $main_nav Optional. Passed directly to bboss_core_new_nav_item().
		 *                        See that function for a description.
		 * @param array $sub_nav  Optional. Multidimensional array, each item in
		 *                        which is passed to bboss_core_new_subnav_item(). See that
		 *                        function for a description.
		 */
		public function setup_nav( $main_nav = array(), $sub_nav = array() ) {

			// No sub nav items without a main nav item.
			if ( ! empty( $main_nav ) ) {
				bboss_core_new_nav_item( $main_nav, 'members' );

				// Sub nav items are not required.
				if ( ! empty( $sub_nav ) ) {
					foreach ( (array) $sub_nav as $nav ) {
						bboss_core_new_subnav_item( $nav, 'members' );
					}
				}
			}

			/**
			 * Fires at the end of the setup_nav method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_' . $this->id . '_setup_nav' );
		}

		/**
		 * Set up the component entries in the WordPress Admin Bar.
		 *
		 * @since BuddyPress 1.5.0
		 *
		 * @see WP_Admin_Bar::add_menu() for a description of the syntax
		 *      required by each item in the $wp_admin_nav parameter array.
		 * @global object $wp_admin_bar
		 *
		 * @param array $wp_admin_nav An array of nav item arguments. Each item in this parameter
		 *                            array is passed to {@link WP_Admin_Bar::add_menu()}.
		 *                            See that method for a description of the required syntax for
		 *                            each item.
		 */
		public function setup_admin_bar( $wp_admin_nav = array() ) {

			// Bail if this is an ajax request.
			if ( defined( 'DOING_AJAX' ) ) {
				return;
			}

			// Do not proceed if BP_USE_WP_ADMIN_BAR constant is not set or is false.
			if ( ! bboss_use_wp_admin_bar() ) {
				return;
			}

			/**
			 * Filters the admin navigation passed into setup_admin_bar.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.9.0
			 *
			 * @param array $wp_admin_nav Array of navigation items to add.
			 */
			$wp_admin_nav = apply_filters( 'bp_' . $this->id . '_admin_nav', $wp_admin_nav );

			// Do we have Toolbar menus to add?
			if ( ! empty( $wp_admin_nav ) ) {
				// Fill in position if one wasn't passed for backpat.
				$pos         = 0;
				$not_set_pos = 1;
				foreach ( $wp_admin_nav as $key => $nav ) {
					if ( ! isset( $nav['position'] ) ) {
						$wp_admin_nav[ $key ]['position'] = $pos + $not_set_pos;

						if ( 9 !== $not_set_pos ) {
							++$not_set_pos;
						}
					} else {
						$pos = $nav['position'];

						// Reset not set pos to 1
						if ( $pos % 10 === 0 ) {
							$not_set_pos = 1;
						}
					}
				}

				// Sort admin nav by position.
				$wp_admin_nav = bboss_sort_by_key( $wp_admin_nav, 'position', 'num' );

				// Set this objects menus.
				$this->admin_menu = $wp_admin_nav;

				// Define the WordPress global.
				global $wp_admin_bar;

				// Add each admin menu.
				foreach ( $this->admin_menu as $admin_menu ) {
					$wp_admin_bar->add_menu( $admin_menu );
				}
			}

			/**
			 * Fires at the end of the setup_admin_bar method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_' . $this->id . '_setup_admin_bar' );
		}

		/**
		 * Set up the component title.
		 *
		 * @since BuddyPress 1.5.0
		 */
		public function setup_title() {

			/**
			 * Fires in the setup_title method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_' . $this->id . '_setup_title' );
		}

		/**
		 * Setup component-specific cache groups.
		 *
		 * @since BuddyPress 2.2.0
		 */
		public function setup_cache_groups() {

			/**
			 * Fires in the setup_cache_groups method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 2.2.0
			 */
			do_action( 'bp_' . $this->id . '_setup_cache_groups' );
		}

		/**
		 * Register global tables for the component, so that it may use WordPress's database API.
		 *
		 * @since BuddyPress 2.0.0
		 *
		 * @param array $tables Table names to register.
		 */
		public function register_global_tables( $tables = array() ) {

			/**
			 * Filters the global tables for the component, so that it may use WordPress' database API.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 * It allows for component-specific filtering of table names. To filter
			 * *all* tables, use the 'bp_core_get_table_prefix' filter instead.
			 *
			 * @since BuddyPress 1.6.0
			 */
			$tables = apply_filters( 'bp_' . $this->id . '_global_tables', $tables );

			// Add to the BuddyPress global object.
			if ( ! empty( $tables ) && is_array( $tables ) ) {
				foreach ( $tables as $global_name => $table_name ) {
					$this->$global_name = $table_name;
				}

				// Keep a record of the metadata tables in the component.
				$this->global_tables = $tables;
			}

			/**
			 * Fires at the end of the register_global_tables method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 2.0.0
			 */
			do_action( 'bp_' . $this->id . '_register_global_tables' );
		}

		/**
		 * Register component metadata tables.
		 *
		 * Metadata tables are registered in the $wpdb global, for
		 * compatibility with the WordPress metadata API.
		 *
		 * @since BuddyPress 2.0.0
		 *
		 * @param array $tables Table names to register.
		 */
		public function register_meta_tables( $tables = array() ) {
			global $wpdb;

			/**
			 * Filters the global meta_tables for the component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 * It allows for component-specific filtering of table names. To filter
			 * *all* tables, use the 'bp_core_get_table_prefix' filter instead.
			 *
			 * @since BuddyPress 2.0.0
			 */
			$tables = apply_filters( 'bp_' . $this->id . '_meta_tables', $tables );

			/**
			 * Add the name of each metadata table to WPDB to allow BuddyPress
			 * components to play nicely with the WordPress metadata API.
			 */
			if ( ! empty( $tables ) && is_array( $tables ) ) {
				foreach ( $tables as $meta_prefix => $table_name ) {
					$wpdb->{$meta_prefix . 'meta'} = $table_name;
				}

				// Keep a record of the metadata tables in the component.
				$this->meta_tables = $tables;
			}

			/**
			 * Fires at the end of the register_meta_tables method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 2.0.0
			 */
			do_action( 'bp_' . $this->id . '_register_meta_tables' );
		}

		/**
		 * Set up the component post types.
		 *
		 * @since BuddyPress 1.5.0
		 */
		public function register_post_types() {

			/**
			 * Fires in the register_post_types method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_' . $this->id . '_register_post_types' );
		}

		/**
		 * Register component-specific taxonomies.
		 *
		 * @since BuddyPress 1.5.0
		 */
		public function register_taxonomies() {

			/**
			 * Fires in the register_taxonomies method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_' . $this->id . '_register_taxonomies' );
		}

		/**
		 * Add any additional rewrite tags.
		 *
		 * @since BuddyPress 1.5.0
		 */
		public function add_rewrite_tags() {

			/**
			 * Fires in the add_rewrite_tags method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_' . $this->id . '_add_rewrite_tags' );
		}

		/**
		 * Add any additional rewrite rules.
		 *
		 * @since BuddyPress 1.9.0
		 */
		public function add_rewrite_rules() {

			/**
			 * Fires in the add_rewrite_rules method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.9.0
			 */
			do_action( 'bp_' . $this->id . '_add_rewrite_rules' );
		}

		/**
		 * Add any permalink structures.
		 *
		 * @since BuddyPress 1.9.0
		 */
		public function add_permastructs() {

			/**
			 * Fires in the add_permastructs method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.9.0
			 */
			do_action( 'bp_' . $this->id . '_add_permastructs' );
		}

		/**
		 * Allow components to parse the main query.
		 *
		 * @since BuddyPress 1.9.0
		 *
		 * @param object $query The main WP_Query.
		 */
		public function parse_query( $query ) {

			/**
			 * Fires in the parse_query method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.9.0
			 *
			 * @param object $query Main WP_Query object. Passed by reference.
			 */
			do_action_ref_array( 'bp_' . $this->id . '_parse_query', array( &$query ) );
		}

		/**
		 * Generate any additional rewrite rules.
		 *
		 * @since BuddyPress 1.5.0
		 */
		public function generate_rewrite_rules() {

			/**
			 * Fires in the generate_rewrite_rules method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyPress 1.5.0
			 */
			do_action( 'bp_' . $this->id . '_generate_rewrite_rules' );
		}

		/**
		 * Init the BuddyBoss REST API.
		 *
		 * @since BuddyBoss 1.3.5
		 *
		 * @param array $controllers The list of BP REST controllers to load.
		 */
		public function rest_api_init( $controllers = array() ) {
			// Skip REST endpoint registration for inactive components.
			//
			// `bp_is_active()` checks `active_components` and
			// `required_components` *by key*, but `required_components`
			// stores names as values (`[ 0 => 'members', 1 => 'xprofile',
			// 2 => 'core' ]`) — so `bp_is_active( 'core' )` returns
			// false even though `core` is always loaded. Without the
			// `in_array()` fallback, foundational components like `core`
			// silently lose their REST endpoints (e.g. `BB_REST_Topics_Endpoint`)
			// the moment the standalone Platform REST API plugin is off
			// and Platform's bundled controllers become the only path.
			if (
				! bboss_is_active( $this->id ) &&
				! in_array( $this->id, (array) bboss()->required_components, true )
			) {
				return;
			}

			if ( is_array( $controllers ) && $controllers ) {
				// Built-in controllers.
				$_controllers = $controllers;

				/**
				 * Use this filter to disable all or some REST API controllers
				 * for the component.
				 *
				 * This is a dynamic hook that is based on the component string ID.
				 *
				 * @since BuddyBoss 1.3.5
				 *
				 * @param array $controllers The list of BuddyBoss REST API controllers to load.
				 */
				$controllers = (array) apply_filters( 'bp_' . $this->id . '_rest_api_controllers', $controllers );

				foreach( $controllers as $controller ) {
					if ( ! in_array( $controller, $_controllers, true ) || ! class_exists( $controller ) ) {
						continue;
					}

					$component_controller = new $controller;
					$component_controller->register_routes();
				}
			}

			/**
			 * Fires in the rest_api_init method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyBoss 1.3.5
			 */
			do_action( 'bp_' . $this->id . '_rest_api_init' );
		}

		/**
		 * Register the BB Blocks.
		 *
		 * @since BuddyBoss 2.9.00
		 *
		 * @see `BBoss_Block->construct()` for a full description of a BB Block arguments.
		 *
		 * @param array $blocks The list of BB Blocks to register.
		 */
		public function blocks_init( $blocks = array() ) {
			// Skip block registration for inactive components.
			// Same caveat as `rest_api_init()` above: `bp_is_active()`
			// returns false for components in `required_components`
			// because that array stores names as values, not keys. Honor
			// required components explicitly so foundational components
			// like `core` keep registering their blocks.
			if (
				! bboss_is_active( $this->id ) &&
				! in_array( $this->id, (array) bboss()->required_components, true )
			) {
				return;
			}

			/**
			 * Filter here to add new BB Blocks, disable some or all BB Blocks for a component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyBoss 2.9.00
			 *
			 * @param array $blocks The list of BB Blocks for the component.
			 */
			$blocks = (array) apply_filters( 'bb_' . $this->id . '_register_blocks', $blocks );
			$blocks = array_filter( $blocks );

			if ( $blocks ) {
				foreach ( $blocks as $block ) {
					bboss_register_block( $block );
				}
			}

			/**
			 * Fires in the blocks_init method inside BBoss_Component.
			 *
			 * This is a dynamic hook that is based on the component string ID.
			 *
			 * @since BuddyBoss 2.9.00
			 */
			do_action( 'bb_' . $this->id . '_blocks_init' );
		}
	}
endif; // BP_Component.
