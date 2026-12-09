<?php

/**
 * Directory pages (bp-pages) with a translation plugin.
 *
 * WPML is not installed in the test suite, so its API filters are faked:
 * 'en' is the default language, 'de' the second one, and each test page
 * created in setUp() has one German translation.
 *
 * @group core
 * @group wpml
 * @covers ::bp_core_on_directory_page_delete
 * @covers ::bp_core_get_directory_pages
 * @covers ::bb_core_clear_directory_pages_cache
 */
class BB_Tests_Core_Functions_BbCoreDirectoryPagesWpml extends BP_UnitTestCase {

	/**
	 * Current fake WPML language.
	 *
	 * @var string
	 */
	protected $current_language = 'en';

	/**
	 * Default-language page ID => German page ID.
	 *
	 * @var array
	 */
	protected $en_to_de = array();

	/**
	 * German page ID => default-language page ID.
	 *
	 * @var array
	 */
	protected $de_to_en = array();

	/**
	 * Default-language Members page ID.
	 *
	 * @var int
	 */
	protected $members_en;

	/**
	 * German Members page ID.
	 *
	 * @var int
	 */
	protected $members_de;

	/**
	 * Default-language Activity page ID.
	 *
	 * @var int
	 */
	protected $activity_en;

	/**
	 * German Activity page ID.
	 *
	 * @var int
	 */
	protected $activity_de;

	/**
	 * The stored bp-pages before the test.
	 *
	 * @var array
	 */
	protected $stored_pages;

	/**
	 * Calls of the stored-ID filter.
	 *
	 * @var int
	 */
	protected $stored_id_lookups = 0;

	public function setUp(): void {
		parent::setUp();

		// Hooks added here are removed again by the test case tear down.
		if ( ! class_exists( 'BB_WPML_Helpers' ) ) {
			require_once BP_PLUGIN_DIR . 'bp-core/compatibility/class-bb-wpml-helpers.php';
		} else {
			BB_WPML_Helpers::instance()->compatibility_init();
		}

		add_filter( 'wpml_default_language', array( $this, 'fake_default_language' ) );
		add_filter( 'wpml_current_language', array( $this, 'fake_current_language' ) );
		add_filter( 'wpml_object_id', array( $this, 'fake_object_id' ), 10, 4 );

		$this->members_en  = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'members' ) );
		$this->members_de  = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'mitglieder' ) );
		$this->activity_en = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'activity' ) );
		$this->activity_de = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'aktivitaet' ) );

		$this->en_to_de = array(
			$this->members_en  => $this->members_de,
			$this->activity_en => $this->activity_de,
		);
		$this->de_to_en = array_flip( $this->en_to_de );

		$this->stored_pages             = (array) bp_get_option( 'bp-pages', array() );
		$this->stored_pages['members']  = $this->members_en;
		$this->stored_pages['activity'] = $this->activity_en;
		bp_update_option( 'bp-pages', $this->stored_pages );

		$this->current_language = 'en';
	}

	public function fake_default_language() {
		return 'en';
	}

	public function fake_current_language() {
		return $this->current_language;
	}

	public function fake_object_id( $element_id, $element_type = '', $return_original = true, $language = null ) {
		$language   = $language ? $language : $this->current_language;
		$element_id = (int) $element_id;

		if ( 'de' === $language && isset( $this->en_to_de[ $element_id ] ) ) {
			return $this->en_to_de[ $element_id ];
		}

		if ( 'en' === $language && isset( $this->de_to_en[ $element_id ] ) ) {
			return $this->de_to_en[ $element_id ];
		}

		return $element_id;
	}

	/**
	 * Store bp-pages without the default-language save filter, as an older version did.
	 *
	 * @param array $page_ids Page IDs to store.
	 */
	protected function store_raw_pages( $page_ids ) {
		$callback   = array( BB_WPML_Helpers::instance(), 'bb_core_save_wpml_default_directory_page_ids' );
		$has_filter = has_filter( 'pre_update_option_bp-pages', $callback );

		remove_filter( 'pre_update_option_bp-pages', $callback, 10 );
		bp_update_option( 'bp-pages', $page_ids );

		if ( false !== $has_filter ) {
			add_filter( 'pre_update_option_bp-pages', $callback, 10, 1 );
		}
	}

	/**
	 * Ticket case 1: delete an unrelated post while German is current.
	 */
	public function test_unrelated_delete_in_second_language_keeps_stored_ids() {
		$post_id = self::factory()->post->create();

		$this->current_language = 'de';
		wp_delete_post( $post_id, true );

		$this->assertSame( $this->stored_pages, bp_get_option( 'bp-pages' ) );
	}

	/**
	 * Ticket case 2: another writer saves the filtered map while German is current.
	 */
	public function test_save_in_second_language_stores_default_ids() {
		$this->current_language = 'de';
		bp_core_update_directory_page_ids( bp_core_get_directory_page_ids( 'all' ) );

		$stored = bp_get_option( 'bp-pages' );
		$this->assertSame( $this->members_en, (int) $stored['members'] );
		$this->assertSame( $this->activity_en, (int) $stored['activity'] );
	}

	/**
	 * Ticket case 3: delete a page that two components share.
	 */
	public function test_delete_shared_page_removes_every_component() {
		$shared   = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$expected = $this->stored_pages;

		$page_ids             = $this->stored_pages;
		$page_ids['register'] = $shared;
		$page_ids['activate'] = $shared;
		bp_update_option( 'bp-pages', $page_ids );

		wp_delete_post( $shared, true );

		$stored = bp_get_option( 'bp-pages' );
		$this->assertArrayNotHasKey( 'register', $stored );
		$this->assertArrayNotHasKey( 'activate', $stored );
		$this->assertSame( $expected, $stored );
	}

	/**
	 * Ticket case 4: delete an unrelated post in the default language.
	 */
	public function test_unrelated_delete_in_default_language_keeps_stored_ids() {
		$post_id = self::factory()->post->create();

		wp_delete_post( $post_id, true );

		$this->assertSame( $this->stored_pages, bp_get_option( 'bp-pages' ) );
	}

	/**
	 * Deleting the German translation keeps the Members mapping and drops the German cache entry.
	 */
	public function test_delete_translation_keeps_mapping_and_clears_cache() {
		wp_cache_delete( 'directory_pages', 'bp_pages' );

		$this->current_language = 'de';
		$pages                  = bp_core_get_directory_pages();
		$this->assertSame( $this->members_de, (int) $pages->members->id );

		wp_delete_post( $this->members_de, true );

		$this->assertSame( $this->stored_pages, bp_get_option( 'bp-pages' ) );

		// The German entry is rebuilt, so it no longer points at the deleted page.
		$pages = bp_core_get_directory_pages();
		$this->assertFalse( isset( $pages->members->id ) && $this->members_de === (int) $pages->members->id );
	}

	/**
	 * A stored translated ID is mapped back to the default page when the translation is deleted.
	 */
	public function test_delete_stored_translation_heals_mapping() {
		$corrupted            = $this->stored_pages;
		$corrupted['members'] = $this->members_de;
		$this->store_raw_pages( $corrupted );

		wp_delete_post( $this->members_de, true );

		$stored = bp_get_option( 'bp-pages' );
		$this->assertArrayHasKey( 'members', $stored );
		$this->assertSame( $this->members_en, (int) $stored['members'] );
	}

	/**
	 * Deleting the default-language page still removes its component.
	 */
	public function test_delete_default_page_removes_component() {
		$this->current_language = 'de';
		wp_delete_post( $this->members_en, true );

		$this->assertArrayNotHasKey( 'members', bp_get_option( 'bp-pages' ) );
	}

	/**
	 * Ticket case 6: the DB version 23661 upgrade step stores the default-language IDs.
	 */
	public function test_upgrade_repair_stores_default_ids() {
		$corrupted             = $this->stored_pages;
		$corrupted['members']  = $this->members_de;
		$corrupted['activity'] = $this->activity_de;
		$this->store_raw_pages( $corrupted );

		bb_repair_wpml_directory_page_ids_on_upgrade();

		$this->assertSame( $this->stored_pages, array_map( 'intval', bp_get_option( 'bp-pages' ) ) );

		// Running it again changes nothing.
		bb_repair_wpml_directory_page_ids_on_upgrade();
		$this->assertSame( $this->stored_pages, array_map( 'intval', bp_get_option( 'bp-pages' ) ) );
	}

	/**
	 * The upgrade repair does not run the mapping without a WPML default language.
	 */
	public function test_upgrade_repair_waits_for_default_language() {
		$corrupted            = $this->stored_pages;
		$corrupted['members'] = $this->members_de;
		$this->store_raw_pages( $corrupted );

		add_filter( 'wpml_default_language', '__return_empty_string', 20 );
		bb_repair_wpml_directory_page_ids_on_upgrade();
		remove_filter( 'wpml_default_language', '__return_empty_string', 20 );

		$this->assertSame( $this->members_de, (int) bp_get_option( 'bp-pages' )['members'] );
	}

	/**
	 * The upgrade repair maps the IDs itself, even when the save filter is not registered.
	 */
	public function test_upgrade_repair_does_not_need_the_save_filter() {
		$corrupted            = $this->stored_pages;
		$corrupted['members'] = $this->members_de;
		$this->store_raw_pages( $corrupted );

		$callback = array( BB_WPML_Helpers::instance(), 'bb_core_save_wpml_default_directory_page_ids' );
		remove_filter( 'pre_update_option_bp-pages', $callback, 10 );
		bb_repair_wpml_directory_page_ids_on_upgrade();

		$this->assertSame( $this->members_en, (int) bp_get_option( 'bp-pages' )['members'] );
	}

	/**
	 * Ticket case 5: cache built in German, then English requested.
	 */
	public function test_directory_pages_cache_is_per_language() {
		wp_cache_delete( 'directory_pages', 'bp_pages' );

		$this->current_language = 'de';
		$pages                  = bp_core_get_directory_pages();
		$this->assertSame( get_post_field( 'post_name', $this->members_de ), $pages->members->slug );

		$this->current_language = 'en';
		$pages                  = bp_core_get_directory_pages();
		$this->assertSame( $this->members_en, (int) $pages->members->id );
		$this->assertSame( get_post_field( 'post_name', $this->members_en ), $pages->members->slug );
	}

	/**
	 * Saving bp-pages clears the cache entry of every language.
	 */
	public function test_update_clears_cache_of_every_language() {
		$this->current_language = 'de';
		bp_core_get_directory_pages();
		$this->current_language = 'en';
		bp_core_get_directory_pages();

		$new_members = self::factory()->post->create( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'community' ) );
		$page_ids            = $this->stored_pages;
		$page_ids['members'] = $new_members;
		bp_update_option( 'bp-pages', $page_ids );

		foreach ( array( 'de', 'en' ) as $language ) {
			$this->current_language = $language;
			$this->assertSame( $new_members, (int) bp_core_get_directory_pages()->members->id, $language );
		}
	}

	/**
	 * Remove a translation's language data, as WPML does on 'delete_post' before Platform's handler.
	 *
	 * @param int $post_id ID of the post being deleted.
	 */
	public function fake_wpml_delete_language_data( $post_id ) {
		$post_id = (int) $post_id;

		if ( isset( $this->de_to_en[ $post_id ] ) ) {
			unset( $this->en_to_de[ $this->de_to_en[ $post_id ] ], $this->de_to_en[ $post_id ] );
		}
	}

	/**
	 * WPML handles 'delete_post' first: deleting the German translation still keeps the mapping
	 * and clears the German cache entry.
	 */
	public function test_delete_translation_after_wpml_removed_its_language_data() {
		add_action( 'delete_post', array( $this, 'fake_wpml_delete_language_data' ), 1 );

		$this->current_language = 'de';
		$pages                  = bp_core_get_directory_pages();
		$this->assertSame( $this->members_de, (int) $pages->members->id );

		wp_delete_post( $this->members_de, true );

		$this->assertSame( $this->stored_pages, bp_get_option( 'bp-pages' ) );

		$pages = bp_core_get_directory_pages();
		$this->assertSame( $this->members_en, (int) $pages->members->id );
	}

	/**
	 * WPML handles 'delete_post' first: a stored translated ID is still mapped back to the default page.
	 */
	public function test_delete_stored_translation_after_wpml_removed_its_language_data() {
		add_action( 'delete_post', array( $this, 'fake_wpml_delete_language_data' ), 1 );

		$corrupted            = $this->stored_pages;
		$corrupted['members'] = $this->members_de;
		$this->store_raw_pages( $corrupted );

		wp_delete_post( $this->members_de, true );

		$stored = bp_get_option( 'bp-pages' );
		$this->assertArrayHasKey( 'members', $stored );
		$this->assertSame( $this->members_en, (int) $stored['members'] );
	}
	/**
	 * Saving the German Members page while English is current clears the German cache entry.
	 */
	public function test_save_translation_in_default_language_clears_its_cache() {
		$this->current_language = 'de';
		$this->assertSame( get_post_field( 'post_name', $this->members_de ), bp_core_get_directory_pages()->members->slug );

		$this->current_language = 'en';
		wp_update_post( array( 'ID' => $this->members_de, 'post_name' => 'mitglieder-neu' ) );

		$this->current_language = 'de';
		$this->assertSame( 'mitglieder-neu', bp_core_get_directory_pages()->members->slug );
	}

	/**
	 * Saving the English Members page while German is current clears the English cache entry.
	 */
	public function test_save_default_page_in_second_language_clears_its_cache() {
		$this->current_language = 'en';
		$this->assertSame( get_post_field( 'post_name', $this->members_en ), bp_core_get_directory_pages()->members->slug );

		$this->current_language = 'de';
		wp_update_post( array( 'ID' => $this->members_en, 'post_name' => 'community-en' ) );

		$this->current_language = 'en';
		$this->assertSame( 'community-en', bp_core_get_directory_pages()->members->slug );
	}

	/**
	 * Count calls of the stored-ID filter.
	 *
	 * @param int $post_id Post ID.
	 *
	 * @return int
	 */
	public function count_stored_id_lookup( $post_id ) {
		++$this->stored_id_lookups;

		return $post_id;
	}

	/**
	 * Deleting a post that is not a page does not look up translations.
	 */
	public function test_delete_non_page_skips_translation_lookup() {
		$post_id                 = self::factory()->post->create();
		$this->stored_id_lookups = 0;
		add_filter( 'bb_core_get_directory_page_stored_id', array( $this, 'count_stored_id_lookup' ), 1 );

		wp_delete_post( $post_id, true );

		$this->assertSame( 0, $this->stored_id_lookups );
		$this->assertSame( $this->stored_pages, bp_get_option( 'bp-pages' ) );
	}
}
