<?php
/**
 * Tests for the document folder search scope filters and the index on the folder table's
 * parent column (PROD-10930).
 *
 * The scope filters live in Platform, but bp_document_get_folder_children() lives in
 * BuddyBoss Add-ons, which this suite does not load. A stand-in below answers from a fixture
 * map and counts its calls, so the filters can be checked both against the current Add-ons
 * lookup (every folder below, at any depth) and against the older one, whose single query
 * could stop part-way.
 *
 * @package BuddyBoss\Tests\Document
 */

if ( ! function_exists( 'bp_document_get_folder_children' ) ) {
	/**
	 * Stand-in for the Add-ons sub-folder lookup.
	 *
	 * @param int $folder_id Folder ID.
	 * @return array
	 */
	function bp_document_get_folder_children( $folder_id ) {
		return BB_Tests_Document_Folder_Search_Scope::children( $folder_id );
	}

	define( 'BB_TESTS_FOLDER_CHILDREN_STUB', true );
}

/**
 * @group document
 * @group document_folder_search
 */
class BB_Tests_Document_Folder_Search_Scope extends BP_UnitTestCase {

	/**
	 * Lookup answers by folder ID.
	 *
	 * @var array
	 */
	public static $map = array();

	/**
	 * Folder IDs the lookup was called with.
	 *
	 * @var array
	 */
	public static $calls = array();

	/**
	 * Answer for the stand-in lookup.
	 *
	 * @param int $folder_id Folder ID.
	 * @return array
	 */
	public static function children( $folder_id ) {
		self::$calls[] = (int) $folder_id;

		return isset( self::$map[ (int) $folder_id ] ) ? self::$map[ (int) $folder_id ] : array();
	}

	/**
	 * Filters under test: callback => folder clause column.
	 *
	 * @return array
	 */
	public function filters() {
		return array(
			'bp_friends_filter_document_scope'          => 'folder_id',
			'bp_friends_filter_folder_scope'            => 'parent',
			'bp_groups_filter_document_scope'           => 'folder_id',
			'bp_groups_filter_folder_scope'             => 'parent',
			'bp_members_filter_document_personal_scope' => 'folder_id',
			'bp_members_filter_folder_personal_scope'   => 'parent',
		);
	}

	public function setUp(): void {
		parent::setUp();

		if ( ! defined( 'BB_TESTS_FOLDER_CHILDREN_STUB' ) ) {
			$this->markTestSkipped( 'BuddyBoss Add-ons is loaded; its own tests cover the lookup.' );
		}

		// Documents support is reported off while Add-ons is not loaded; the filters bail then.
		add_filter( 'bp_is_profile_document_support_enabled', '__return_true' );
		add_filter( 'bp_is_group_document_support_enabled', '__return_true' );

		self::$map   = array();
		self::$calls = array();

		$user = self::factory()->user->create();
		self::set_current_user( $user );
	}

	/**
	 * The folder clause (folder_id / parent IN ...) of a scope filter's arguments.
	 *
	 * @param array $args Scope arguments.
	 * @return array|null
	 */
	protected function folder_clause( $args ) {
		foreach ( (array) $args as $part ) {
			if ( ! is_array( $part ) ) {
				continue;
			}
			if ( isset( $part['column'], $part['compare'] ) && in_array( $part['column'], array( 'folder_id', 'parent' ), true ) && 'IN' === $part['compare'] ) {
				return $part;
			}
			$nested = $this->folder_clause( $part );
			if ( null !== $nested ) {
				return $nested;
			}
		}

		return null;
	}

	/**
	 * The folder list the earlier per-sub-folder loop built from the same lookup: the
	 * lookup's own answer, then the folder (the inner lookups' result was never kept).
	 *
	 * @param int $folder_id Folder ID.
	 * @return array
	 */
	protected function earlier_loop( $folder_id ) {
		$folder_ids = array();
		$children   = isset( self::$map[ $folder_id ] ) ? self::$map[ $folder_id ] : array();
		foreach ( $children as $single_folder ) {
			array_push( $folder_ids, $single_folder );
		}
		$folder_ids[] = $folder_id;

		return $folder_ids;
	}

	/**
	 * Run each filter for a search inside $folder_id and check the IN list and the lookups.
	 *
	 * @param int $folder_id Folder searched.
	 */
	protected function assert_filters( $folder_id ) {
		foreach ( $this->filters() as $callback => $column ) {
			self::$calls = array();

			$args   = call_user_func(
				$callback,
				array(),
				array(
					'scope'        => 'groups',
					'search_terms' => 'report',
					'folder_id'    => $folder_id,
				)
			);
			$clause = $this->folder_clause( $args );

			$this->assertNotNull( $clause, "{$callback}: folder clause " . wp_json_encode( $args ) );
			$this->assertSame( $column, $clause['column'], "{$callback}: column" );
			$this->assertSame( $this->earlier_loop( $folder_id ), $clause['value'], "{$callback}: same IDs in the same order as the earlier loop" );
			$this->assertSame( array( $folder_id ), self::$calls, "{$callback}: one sub-folder lookup, for the searched folder only" );
		}
	}

	/**
	 * Current Add-ons lookup: every folder below, at any depth, ascending.
	 */
	public function test_search_inside_nested_folder_with_complete_lookup() {
		// 10 > 11, 12; 11 > 13, 14; 13 > 15.
		self::$map = array(
			10 => array( 11, 12, 13, 14, 15 ),
			11 => array( 13, 14, 15 ),
			12 => array(),
			13 => array( 15 ),
			14 => array(),
			15 => array(),
		);

		$this->assert_filters( 10 );
	}

	/**
	 * Older Add-ons lookup that stopped part-way: the filters keep exactly its answer, as the
	 * earlier loop did.
	 */
	public function test_search_inside_nested_folder_with_older_partial_lookup() {
		self::$map = array(
			10 => array( 11, 12, 13 ),
			11 => array( 13, 14, 15 ),
			13 => array( 15 ),
		);

		$this->assert_filters( 10 );
	}

	/**
	 * A folder without sub-folders: only the folder itself, one lookup.
	 */
	public function test_search_inside_leaf_folder() {
		self::$map = array( 20 => array() );

		$this->assert_filters( 20 );
	}

	/**
	 * Without search terms, or without a folder, there is no lookup.
	 */
	public function test_no_lookup_without_search_terms_or_folder() {
		self::$map = array( 10 => array( 11 ) );

		foreach ( array_keys( $this->filters() ) as $callback ) {
			self::$calls = array();
			call_user_func( $callback, array(), array( 'scope' => 'groups', 'folder_id' => 10 ) );
			call_user_func( $callback, array(), array( 'scope' => 'groups', 'search_terms' => 'report' ) );
			$this->assertSame( array(), self::$calls, "{$callback}: no lookup" );
		}
	}
}

/**
 * @group document
 * @group document_folder_index
 */
class BB_Tests_Document_Folder_Parent_Index extends BP_UnitTestCase {

	/**
	 * Folder table name.
	 *
	 * @var string
	 */
	protected $table;

	/**
	 * Every row of the options table when the test started: name => [ value, autoload ].
	 *
	 * @var array
	 */
	protected $saved_options = array();

	/**
	 * Session lock_wait_timeout when the test started.
	 *
	 * @var string
	 */
	protected $saved_lock_wait_timeout;

	public function setUp(): void {
		global $wpdb;

		parent::setUp();

		$this->table = bp_core_get_table_prefix() . 'bp_document_folder';

		/*
		 * ALTER TABLE commits the open transaction, so option rows written before it (by the
		 * updater, the schema install or the step) are not rolled back. Keep every row as it was,
		 * including the ones that did not exist, and put them back in tearDown().
		 */
		foreach ( $wpdb->get_results( "SELECT option_name, option_value, autoload FROM {$wpdb->options}" ) as $row ) {
			$this->saved_options[ $row->option_name ] = array( $row->option_value, $row->autoload );
		}

		$this->saved_lock_wait_timeout = $wpdb->get_var( 'SELECT @@SESSION.lock_wait_timeout' );

		// The table exists only once Documents has been installed.
		if ( ! function_exists( 'bp_core_install_document' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/admin/bp-core-admin-schema.php';
		}
		bp_core_install_document();
	}

	public function tearDown(): void {
		global $wpdb;

		parent::tearDown();

		// Leave the index in place for the rest of the suite.
		if ( ! $this->has_parent_index() ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "ALTER TABLE `{$this->table}` ADD INDEX parent (parent)" );
		}

		$wpdb->query( $wpdb->prepare( 'SET SESSION lock_wait_timeout = %d', (int) $this->saved_lock_wait_timeout ) );

		$now = array();
		foreach ( $wpdb->get_results( "SELECT option_name, option_value, autoload FROM {$wpdb->options}" ) as $row ) {
			$now[ $row->option_name ] = array( $row->option_value, $row->autoload );
		}
		foreach ( $now as $name => $row ) {
			if ( ! isset( $this->saved_options[ $name ] ) ) {
				$wpdb->delete( $wpdb->options, array( 'option_name' => $name ) );
			} elseif ( $this->saved_options[ $name ] !== $row ) {
				$wpdb->update(
					$wpdb->options,
					array(
						'option_value' => $this->saved_options[ $name ][0],
						'autoload'     => $this->saved_options[ $name ][1],
					),
					array( 'option_name' => $name )
				);
			}
		}
		foreach ( $this->saved_options as $name => $row ) {
			if ( ! isset( $now[ $name ] ) ) {
				$wpdb->insert(
					$wpdb->options,
					array(
						'option_name'  => $name,
						'option_value' => $row[0],
						'autoload'     => $row[1],
					)
				);
			}
		}

		$wpdb->query( 'COMMIT' );
		wp_cache_flush();
	}

	/**
	 * Whether the folder table has an index that starts with parent.
	 *
	 * @return bool
	 */
	protected function has_parent_index() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (bool) $wpdb->get_results( "SHOW INDEX FROM `{$this->table}` WHERE Column_name = 'parent' AND Seq_in_index = 1" );
	}

	/**
	 * Remove every index that starts with parent.
	 */
	protected function drop_parent_index() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results( "SHOW INDEX FROM `{$this->table}` WHERE Column_name = 'parent' AND Seq_in_index = 1" );
		foreach ( $rows as $row ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$wpdb->query( "ALTER TABLE `{$this->table}` DROP INDEX `{$row->Key_name}`" );
		}
	}

	/**
	 * A new install creates the index with the table (dbDelta adds it to an existing table).
	 */
	public function test_install_declares_parent_index() {
		$this->drop_parent_index();
		$this->assertFalse( $this->has_parent_index() );

		bp_core_install_document();

		$this->assertTrue( $this->has_parent_index() );
	}

	/**
	 * The upgrade step adds the index once, and running it again changes nothing.
	 */
	public function test_upgrade_step_adds_index_once() {
		global $wpdb;

		$this->drop_parent_index();

		bb_update_to_document_folder_parent_index();
		$this->assertTrue( $this->has_parent_index() );

		$wpdb->last_error = '';
		bb_update_to_document_folder_parent_index();
		$this->assertSame( '', $wpdb->last_error );

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$this->assertCount( 1, $wpdb->get_results( "SHOW INDEX FROM `{$this->table}` WHERE Column_name = 'parent'" ) );
	}

	/**
	 * An existing index that starts with parent, under another name, is kept and not doubled.
	 */
	public function test_upgrade_step_keeps_existing_index() {
		global $wpdb;

		$this->drop_parent_index();
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$wpdb->query( "ALTER TABLE `{$this->table}` ADD INDEX folder_parent_custom (parent, id)" );

		bb_update_to_document_folder_parent_index();

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$names = wp_list_pluck( $wpdb->get_results( "SHOW INDEX FROM `{$this->table}` WHERE Column_name = 'parent'" ), 'Key_name' );
		$this->assertSame( array( 'folder_parent_custom' ), $names );

		$this->drop_parent_index();
	}

	/**
	 * No folder table (Documents never turned on): nothing runs and nothing fails.
	 */
	public function test_upgrade_step_without_table() {
		global $wpdb;

		$prefix = function () {
			return 'bbtest_missing_';
		};
		add_filter( 'bp_core_get_table_prefix', $prefix );

		$wpdb->last_error = '';
		$before           = $wpdb->num_queries;
		bb_update_to_document_folder_parent_index();

		remove_filter( 'bp_core_get_table_prefix', $prefix );

		$this->assertSame( '', $wpdb->last_error );
		$this->assertSame( 1, $wpdb->num_queries - $before, 'only the table check runs' );
	}

	/**
	 * bp_version_updater() runs the step for sites below db version 23681 only.
	 *
	 * The updater also re-runs the schema install, which adds the index through dbDelta while
	 * the Media component is active. Documents can run from Add-ons without it, so the step
	 * is checked with Media off, where only the step adds the index.
	 */
	public function test_version_updater_runs_step_below_23681() {
		$components = bp_get_option( 'bp-active-components', array() );
		unset( $components['media'] );
		bp_update_option( 'bp-active-components', $components );

		$this->drop_parent_index();
		$this->run_updater_from( 23681 );
		$this->assertFalse( $this->has_parent_index(), 'a site already on 23681 does not run the step' );

		$this->run_updater_from( 23671 );
		$this->assertTrue( $this->has_parent_index(), 'a site on 23671 gets the index' );
	}

	/**
	 * The db version is at least the step's version, so the updater runs on update.
	 */
	public function test_db_version_reaches_step() {
		$this->assertGreaterThanOrEqual( 23681, (int) buddypress()->db_version );
	}

	/**
	 * Run bp_version_updater() as if the stored db version were $from.
	 *
	 * @param int $from Stored db version.
	 */
	protected function run_updater_from( $from ) {
		$bp  = buddypress();
		$raw = $bp->db_version_raw;

		bp_update_option( '_bp_db_version', $from );
		$bp->db_version_raw = $from;

		bp_version_updater();

		$bp->db_version_raw = $raw;
	}
}
