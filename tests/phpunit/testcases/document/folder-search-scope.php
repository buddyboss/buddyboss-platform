<?php
/**
 * Tests for the document folder search scope filters (PROD-10930).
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
