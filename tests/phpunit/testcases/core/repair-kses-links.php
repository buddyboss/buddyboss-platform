<?php
/**
 * Repair of links that the WordPress 7.2 kses parser damaged (PROD-11144).
 *
 * @group core
 * @group kses
 */
class BB_Tests_Core_Repair_Kses_Links extends BP_UnitTestCase {

	/**
	 * A link as it was stored after one save.
	 *
	 * @var string
	 */
	protected $damaged = '<p>It\\\'s <a href="//example.com/a?b=1&amp;c=2\\&quot;">LINK</a></p>';

	/**
	 * The same link repaired. The slash in the text stays.
	 *
	 * @var string
	 */
	protected $repaired = '<p>It\\\'s <a href="https://example.com/a?b=1&amp;c=2">LINK</a></p>';

	/**
	 * Updater replaced by the test.
	 *
	 * @var object
	 */
	protected $updater;

	/**
	 * WordPress version of the test run, restored after each test.
	 *
	 * @var string
	 */
	protected $wp_version;

	public function set_up() {
		global $bb_background_updater;

		parent::set_up();
		$this->wp_version = $GLOBALS['wp_version'];
		require_once buddypress()->plugin_dir . 'bp-core/bp-core-update.php';

		// Record the queued jobs instead of storing them.
		$this->updater         = $bb_background_updater;
		$bb_background_updater = new class() {
			public static $table_name = '';

			public $jobs = array();

			public function data( $data ) {
				$this->jobs[] = $data;
				return $this;
			}

			public function save() {
				return $this;
			}

			public function schedule_event() {}
		};

		// Later update steps read the queue table name from the updater.
		if ( is_object( $this->updater ) && isset( $this->updater::$table_name ) ) {
			$bb_background_updater::$table_name = $this->updater::$table_name;
		} elseif ( class_exists( 'BB_Background_Process' ) ) {
			$bb_background_updater::$table_name = BB_Background_Process::$table_name;
		}
	}

	public function tear_down() {
		global $bb_background_updater;

		$bb_background_updater = $this->updater;
		$GLOBALS['wp_version'] = $this->wp_version; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.
		delete_transient( 'bb_update_to_repair_kses_links' );
		bp_delete_option( 'bb_repair_kses_links_owed' );

		parent::tear_down();
	}

	/**
	 * @dataProvider data_damaged
	 */
	public function test_damaged_content_is_repaired( $stored, $expected, $urls = array() ) {
		$fixed = bb_repair_kses_links( $stored, $urls );

		$this->assertSame( $expected, $fixed );
		$this->assertSame( $expected, bb_repair_kses_links( $fixed, $urls ) );
	}

	public function data_damaged() {
		return array(
			'one save'                   => array( $this->damaged, $this->repaired ),
			'three saves'                => array( '<a href="\\&quot;&quot;//e.com/&quot;&quot;\\&quot;">x</a>', '<a href="https://e.com/">x</a>' ),
			'edited after the fix'       => array( '<span class="&quot;one&quot;"><a href="//e.com/&quot;">x</a></span>', '<span class="one"><a href="https://e.com/">x</a></span>' ),
			'slashed profile value'      => array( '<a href=\\"//e.com&quot;\\" rel=\\"nofollow\\">x</a>', '<a href=\\"https://e.com\\" rel=\\"nofollow\\">x</a>' ),
			'mention'                    => array( '<a class="\\&quot;bp-suggestions-mention\\&quot;" href="\\&quot;{{mention_user_id_14}}\\&quot;">@m</a>', '<a class="bp-suggestions-mention" href="{{mention_user_id_14}}">@m</a>' ),
			'emoji image'                => array( '<img alt="\\&quot;X\\&quot;" class="\\&quot;emojioneemoji\\&quot;" src="//cdn.e.com/1.png\\&quot;">', '<img alt="X" class="emojioneemoji" src="https://cdn.e.com/1.png">' ),
			'phrase search in the tag'   => array( '<a class="\\&quot;k\\&quot;" href="https://e.com/?q=&quot;foo&quot;">x</a>', '<a class="k" href="https://e.com/?q=&quot;foo&quot;">x</a>' ),
			'text ends in a slash'       => array( '<a href="//e.com/&quot;">' . str_repeat( 'a', 31 ) . '\\</a>', '<a href="https://e.com/">' . str_repeat( 'a', 31 ) . '\\</a>' ),
			'relative address'           => array( '<a href="\\&quot;/members/a/\\&quot;">x</a>', '<a href="/members/a/">x</a>' ),
			'mail address'               => array( '<a href="a@e.com\\&quot;">x</a>', '<a href="mailto:a@e.com">x</a>' ),
			'http from the preview'      => array( '<a href="//e.com/p\\&quot;">x</a>', '<a href="http://e.com/p">x</a>', array( 'http://e.com/p' ) ),
			'lost host from the preview' => array( '<a href="8080/x?a=1&amp;b=2\\&quot;">x</a>', '<a href="https://e.com:8080/x?a=1&amp;b=2">x</a>', array( 'https://e.com:8080/x?a=1&b=2' ) ),
			'lost host from the text'    => array( '<a href="Category:Foo\\&quot;">https://e.org/wiki/x:Category:Foo</a>', '<a href="https://e.org/wiki/x:Category:Foo">https://e.org/wiki/x:Category:Foo</a>' ),
			'colon before a slash'       => array( '<a href="/b\\&quot;" rel="\\&quot;nofollow\\&quot;">https://e.com/a:/b</a>', '<a href="https://e.com/a:/b" rel="nofollow">https://e.com/a:/b</a>' ),
			'colon before a query'       => array( '<a href="?b\\&quot;" rel="\\&quot;nofollow\\&quot;">https://e.com/a:?b</a>', '<a href="https://e.com/a:?b" rel="nofollow">https://e.com/a:?b</a>' ),
			'colon before a fragment'    => array( '<a href="#b\\&quot;" rel="\\&quot;nofollow\\&quot;">x</a>', '<a href="https://e.com/a:#b" rel="nofollow">x</a>', array( 'https://e.com/a:#b' ) ),
			'colon, address unknown'     => array( '<a href="/b\\&quot;" rel="\\&quot;nofollow\\&quot;">x</a>', '<a href="/b" rel="nofollow">x</a>' ),
			'colon, rel repaired before' => array( '<a href="/b\\&quot;" rel="nofollow">https://e.com/a:/b</a>', '<a href="https://e.com/a:/b" rel="nofollow">https://e.com/a:/b</a>' ),
		);
	}

	/**
	 * @dataProvider data_untouched
	 */
	public function test_other_content_is_not_changed( $stored, $urls = array() ) {
		$this->assertSame( $stored, bb_repair_kses_links( $stored, $urls ) );
	}

	public function data_untouched() {
		return array(
			'clean link'          => array( '<a href="https://e.com/" rel="nofollow">x</a> &quot;q&quot;' ),
			'quotes in a title'   => array( '<a href="https://e.com/" title="&quot;Hi&quot;">x</a>' ),
			'slash in a title'    => array( '<a title="C:\\&quot;" href="https://e.com/">x</a>' ),
			'quote in an address' => array( '<a href="https://e.com/?q=&quot;a&quot;b">x</a>' ),
			'phrase search'       => array( '<a href="https://e.com/?q=&quot;foo&quot;">x</a>' ),
			'phrase search here'  => array( '<a href=\\"/search/?s=&quot;foo&quot;\\">x</a>' ),
			'host lost'           => array( '<a href="8080/x\\&quot;">x</a>', array( 'https://e.com/other' ) ),
			'unsafe preview'      => array( '<a href="alert(1)\\&quot;">x</a>', array( 'javascript:alert(1)' ) ),
			'serialized value'    => array( serialize( array( '<a href="//e.com/&quot;">x</a>' ) ) ),
			'text that looks so'  => array( 'href="//e.com/\\&quot;"' ),
		);
	}

	/**
	 * A complete address that starts with "//" and ends in a quote can not be told apart from a damaged
	 * one: it gets https: and loses its last quote. The link button never saves such an address.
	 */
	public function test_protocol_relative_address_ending_in_a_quote_is_taken_for_a_damaged_one() {
		$this->assertSame(
			'<a href="https://cdn.e.com/?q=&quot;a">x</a>',
			bb_repair_kses_links( '<a href="//cdn.e.com/?q=&quot;a&quot;">x</a>' )
		);
	}

	public function test_activity_batch_repairs_the_row_and_clears_its_cache() {
		$u = self::factory()->user->create();
		$a = self::factory()->activity->create( array( 'user_id' => $u, 'type' => 'activity_update' ) );
		$c = bp_activity_new_comment( array( 'user_id' => $u, 'activity_id' => $a, 'content' => 'text' ) );
		$n = self::factory()->activity->create( array( 'user_id' => $u, 'content' => 'He said &quot;hi&quot;' ) );

		$table = buddypress()->activity->table_name;
		$this->damage( $table, 'content', array( $a, $c ) );
		$before = $this->row( $table, $a );

		// Prime the caches with the damaged content.
		$this->assertSame( $this->damaged, ( new BP_Activity_Activity( $a ) )->content );
		$this->assertStringContainsString( '&quot;', $this->comment_text( $a ) );

		bb_repair_kses_links_batch( 'activity', $a - 1 );

		$this->assertSame( $this->repaired, ( new BP_Activity_Activity( $a ) )->content );
		$this->assertSame( $this->repaired, ( new BP_Activity_Activity( $c ) )->content );
		$this->assertStringNotContainsString( '&quot;', $this->comment_text( $a ) );
		$this->assertSame( 'He said &quot;hi&quot;', ( new BP_Activity_Activity( $n ) )->content );

		// Only the content changed.
		$before->content = $this->repaired;
		$this->assertEquals( $before, $this->row( $table, $a ) );
	}

	public function test_activity_batch_takes_a_lost_host_from_the_saved_preview() {
		$a = self::factory()->activity->create();
		$this->damage( buddypress()->activity->table_name, 'content', array( $a ), '<a href="8080/x\\&quot;">x</a>' );
		bp_activity_update_meta( $a, '_link_preview_data', array( 'url' => 'https://e.com:8080/x' ) );

		bb_repair_kses_links_batch( 'activity', $a - 1 );

		$this->assertSame( '<a href="https://e.com:8080/x">x</a>', ( new BP_Activity_Activity( $a ) )->content );
	}

	public function test_other_tables_are_repaired_and_their_caches_cleared() {
		$u = self::factory()->user->create();
		self::set_current_user( $u );
		$g = self::factory()->group->create( array( 'creator_id' => $u ) );
		$f = self::factory()->xprofile_field->create( array( 'field_group_id' => self::factory()->xprofile_group->create(), 'type' => 'textarea' ) );
		xprofile_set_field_data( $f, $u, 'text' );
		$t = messages_new_message( array( 'sender_id' => $u, 'recipients' => array( self::factory()->user->create() ), 'subject' => 's', 'content' => 'text', 'date_sent' => '2026-01-01 10:00:00' ) );
		messages_new_message( array( 'sender_id' => $u, 'thread_id' => $t, 'subject' => 's', 'content' => 'newer', 'date_sent' => '2026-01-02 10:00:00' ) );

		$bp = buddypress();
		$m  = (int) $GLOBALS['wpdb']->get_var( "SELECT id FROM {$bp->messages->table_name_messages} WHERE thread_id = " . (int) $t . ' ORDER BY id ASC LIMIT 1' );
		$d  = (int) $GLOBALS['wpdb']->get_var( "SELECT id FROM {$bp->profile->table_name_data} WHERE field_id = " . (int) $f );

		$this->damage( $bp->messages->table_name_messages, 'message', array( $m ) );
		$this->damage( $bp->groups->table_name, 'description', array( $g ) );
		$this->damage( $bp->profile->table_name_data, 'value', array( $d ) );

		groups_get_group( $g );
		new BP_XProfile_ProfileData( $f, $u );
		BP_Messages_Thread::get_messages( $t );
		BP_Messages_Thread::get_messages( $t, '2026-01-01 10:00:00' );

		// Background jobs run without a logged-in member.
		self::set_current_user( 0 );
		bb_repair_kses_links_batch( 'messages', $m - 1 );
		bb_repair_kses_links_batch( 'groups', $g - 1 );
		bb_repair_kses_links_batch( 'xprofile', $d - 1 );

		self::set_current_user( $u );

		$this->assertSame( $this->repaired, $this->row( $bp->messages->table_name_messages, $m )->message );
		$messages = BP_Messages_Thread::get_messages( $t );
		$this->assertSame( $this->repaired, end( $messages )->message );
		$messages = BP_Messages_Thread::get_messages( $t, '2026-01-01 10:00:00' );
		$this->assertSame( $this->repaired, end( $messages )->message, 'an older page of the thread' );
		$this->assertSame( stripslashes( $this->repaired ), stripslashes( groups_get_group( $g )->description ) );
		$this->assertSame( stripslashes( $this->repaired ), stripslashes( ( new BP_XProfile_ProfileData( $f, $u ) )->value ) );
	}

	/**
	 * A sitewide notice and the "description" copy of the Bio field are repaired, and their caches cleared.
	 */
	public function test_notices_and_the_bio_copy_in_user_meta_are_repaired() {
		global $wpdb;

		$u = self::factory()->user->create();
		$h = self::factory()->user->create();
		self::set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		messages_send_notice( 'Subject', 'text' );

		$notices = buddypress()->messages->table_name_notices;
		$n       = (int) $wpdb->get_var( "SELECT id FROM {$notices} ORDER BY id DESC LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$this->damage( $notices, 'message', array( $n ) );

		update_user_meta( $u, 'description', 'text' );
		update_user_meta( $h, 'description', 'He said &quot;hi&quot; <a href="https://e.com/?q=&quot;foo&quot;">x</a>' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery -- Stores the damaged value the way the parser left it.
		$wpdb->update(
			$wpdb->usermeta,
			array( 'meta_value' => $this->damaged ),
			array(
				'user_id'  => $u,
				'meta_key' => 'description',
			)
		);
		wp_cache_flush();

		// Prime the caches with the damaged content.
		$this->assertSame( $this->damaged, BP_Messages_Notice::get_active()->message );
		$this->assertSame( $this->damaged, get_user_meta( $u, 'description', true ) );

		self::set_current_user( 0 );
		bb_repair_kses_links_batch( 'notices', $n - 1 );
		bb_repair_kses_links_batch( 'usermeta', 0 );

		$this->assertSame( $this->repaired, BP_Messages_Notice::get_active()->message );
		$this->assertSame( $this->repaired, get_user_meta( $u, 'description', true ) );
		$this->assertSame( 'He said &quot;hi&quot; <a href="https://e.com/?q=&quot;foo&quot;">x</a>', get_user_meta( $h, 'description', true ) );
	}

	/**
	 * The user meta scan reads only "description" rows.
	 */
	public function test_user_meta_scan_reads_only_description_rows() {
		$queries = array();
		$log     = function ( $query ) use ( &$queries ) {
			if ( false !== strpos( $query, $GLOBALS['wpdb']->usermeta ) && 0 === strpos( $query, 'SELECT' ) ) {
				$queries[] = $query;
			}
			return $query;
		};
		add_filter( 'query', $log );
		bb_repair_kses_links_batch( 'usermeta', 0 );
		remove_filter( 'query', $log );

		$this->assertNotEmpty( $queries );
		foreach ( $queries as $query ) {
			if ( false === strpos( $query, 'SHOW TABLES' ) ) {
				$this->assertStringContainsString( "meta_key = 'description'", $query );
			}
		}
	}

	public function test_batches_walk_all_rows_and_all_tables() {
		$ids = self::factory()->activity->create_many( 5 );
		$this->damage( buddypress()->activity->table_name, 'content', $ids );

		// Two rows looked at per batch, one repaired per batch.
		$args = array( 'activity', $ids[0] - 1 );
		$seen = array();
		for ( $i = 0; $i < 40 && $args; $i++ ) {
			$GLOBALS['bb_background_updater']->jobs = array();
			bb_repair_kses_links_batch( $args[0], $args[1], 2, 1 );
			$seen[] = $args[0];
			$jobs   = $GLOBALS['bb_background_updater']->jobs;
			$this->assertLessThanOrEqual( 1, count( $jobs ) );
			$args = $jobs ? $jobs[0]['args'] : null;
			if ( $args && 'activity' !== $args[0] ) {
				$args[1] = PHP_INT_MAX; // Skip the rows other tests or the install left there.
			}
		}

		$this->assertNull( $args, 'the last batch queues nothing' );
		$this->assertSame( array( 'activity', 'messages', 'groups', 'xprofile', 'notices', 'usermeta' ), array_values( array_unique( $seen ) ) );
		foreach ( $ids as $id ) {
			$this->assertSame( $this->repaired, ( new BP_Activity_Activity( $id ) )->content );
		}
	}

	public function test_an_edit_made_during_the_batch_is_kept() {
		global $wpdb;

		$a     = self::factory()->activity->create();
		$table = buddypress()->activity->table_name;
		$this->damage( $table, 'content', array( $a ) );

		// The member saves between the read and the write.
		$edited = false;
		$edit   = function ( $query ) use ( &$edited, $wpdb, $table, $a ) {
			if ( ! $edited && 0 === strpos( $query, "UPDATE {$table} SET content" ) ) {
				$edited = true;
				$wpdb->update( $table, array( 'content' => 'edited' ), array( 'id' => $a ) );
			}
			return $query;
		};
		add_filter( 'query', $edit );
		bb_repair_kses_links_batch( 'activity', $a - 1 );
		remove_filter( 'query', $edit );

		$this->assertTrue( $edited );
		$this->assertSame( 'edited', $this->row( $table, $a )->content );
	}

	public function test_a_batch_that_dies_halfway_leaves_no_old_text_in_the_cache() {
		$ids   = self::factory()->activity->create_many( 2 );
		$table = buddypress()->activity->table_name;
		$this->damage( $table, 'content', $ids );
		$this->assertSame( $this->damaged, ( new BP_Activity_Activity( $ids[0] ) )->content );

		// Stop at the write of the second row.
		$writes = 0;
		$stop   = function ( $query ) use ( &$writes, $table ) {
			if ( 0 === strpos( $query, "UPDATE {$table} SET content" ) && 2 === ++$writes ) {
				throw new RuntimeException( 'stop' );
			}
			return $query;
		};
		add_filter( 'query', $stop );
		try {
			bb_repair_kses_links_batch( 'activity', $ids[0] - 1 );
			$this->fail( 'the batch was not stopped' );
		} catch ( RuntimeException $e ) {
			$this->assertSame( 'stop', $e->getMessage() );
		}
		remove_filter( 'query', $stop );

		$this->assertSame( $this->repaired, ( new BP_Activity_Activity( $ids[0] ) )->content );

		// The job runs again and repairs the rest.
		bb_repair_kses_links_batch( 'activity', $ids[0] - 1 );
		$this->assertSame( $this->repaired, ( new BP_Activity_Activity( $ids[1] ) )->content );
	}

	public function test_upgrade_queues_one_job_and_repairs_nothing_itself() {
		$GLOBALS['wp_version'] = '7.2'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.

		$a = self::factory()->activity->create();
		$this->damage( buddypress()->activity->table_name, 'content', array( $a ) );

		bb_update_to_repair_kses_links();
		bb_update_to_repair_kses_links();

		$jobs = $GLOBALS['bb_background_updater']->jobs;
		$this->assertCount( 1, $jobs );
		$this->assertSame( 'bb_repair_kses_links_batch', $jobs[0]['callback'] );
		$this->assertSame( array( 'activity', 0 ), $jobs[0]['args'] );
		$this->assertSame( $this->damaged, $this->row( buddypress()->activity->table_name, $a )->content );
	}

	/**
	 * Before WordPress 7.2 kses never damaged a link, so the update queues no repair. 7.2 beta and RC builds
	 * already have the new kses parser, so they queue it.
	 *
	 * @dataProvider data_wp_versions
	 *
	 * @param string $version  WordPress version string.
	 * @param int    $expected Number of repair jobs.
	 */
	public function test_upgrade_queues_the_repair_from_wordpress_7_2( $version, $expected ) {
		$GLOBALS['wp_version'] = $version; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.

		bb_update_to_repair_kses_links();

		$this->assertCount( $expected, $GLOBALS['bb_background_updater']->jobs );
		$this->assertSame( (bool) $expected, (bool) get_transient( 'bb_update_to_repair_kses_links' ) );

		// A site that is not on WordPress 7.2 yet is remembered, any other site is not.
		$this->assertSame( ! $expected, (bool) bp_get_option( 'bb_repair_kses_links_owed' ) );
	}

	/**
	 * WordPress version strings and the repair jobs they lead to.
	 */
	public function data_wp_versions() {
		return array(
			'7.1.2'               => array( '7.1.2', 0 ),
			'7.1.99'              => array( '7.1.99', 0 ),
			'7.2-alpha-61000-src' => array( '7.2-alpha-61000-src', 1 ),
			'7.2-beta2'           => array( '7.2-beta2', 1 ),
			'7.2-RC1'             => array( '7.2-RC1', 1 ),
			'7.2'                 => array( '7.2', 1 ),
			'7.2.1'               => array( '7.2.1', 1 ),
			'7.3'                 => array( '7.3', 1 ),
		);
	}

	/**
	 * A site that was on WordPress before 7.2 when Platform was updated gets the repair once it runs WordPress 7.2:
	 * it may have been on 7.2 earlier, with damaged links still stored.
	 */
	public function test_repair_left_out_before_wordpress_7_2_is_queued_once_on_wordpress_7_2() {
		global $wpdb;

		$bp  = buddypress();
		$raw = $bp->db_version_raw;

		$GLOBALS['wp_version'] = '7.1.2'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.

		bp_update_option( '_bp_db_version', 23671 );
		$bp->db_version_raw = 23671;
		bp_version_updater();
		$bp->db_version_raw = $raw;

		$this->assertCount( 0, $this->repair_jobs() );
		$this->assertSame( '1', (string) bp_get_option( 'bb_repair_kses_links_owed' ) );
		$this->assertContains( $wpdb->get_var( "SELECT autoload FROM {$wpdb->options} WHERE option_name = 'bb_repair_kses_links_owed'" ), array( 'yes', 'on' ) );
		$this->assertArrayHasKey( 'bb_repair_kses_links_owed', wp_load_alloptions() );

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}
		$this->set_current_user( $admin );

		// Still on WordPress 7.1: nothing is queued and the repair stays remembered.
		bb_queue_owed_repair_kses_links();
		$this->assertCount( 0, $this->repair_jobs() );
		$this->assertNotEmpty( bp_get_option( 'bb_repair_kses_links_owed' ) );

		$GLOBALS['wp_version'] = '7.2'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.

		// A member and an AJAX request do not start it.
		$this->set_current_user( self::factory()->user->create() );
		bb_queue_owed_repair_kses_links();
		$this->set_current_user( $admin );
		add_filter( 'wp_doing_ajax', '__return_true' );
		bb_queue_owed_repair_kses_links();
		remove_filter( 'wp_doing_ajax', '__return_true' );
		$this->assertCount( 0, $this->repair_jobs() );
		$this->assertNotEmpty( bp_get_option( 'bb_repair_kses_links_owed' ) );

		// The admin screen of a user who can manage the site does, once.
		bb_queue_owed_repair_kses_links();
		$jobs = $this->repair_jobs();
		$this->assertCount( 1, $jobs );
		$this->assertSame( 'bb_repair_kses_links_batch', current( $jobs )['callback'] );
		$this->assertSame( array( 'activity', 0 ), current( $jobs )['args'] );
		$this->assertFalse( bp_get_option( 'bb_repair_kses_links_owed', false ) );
		$this->assertTrue( (bool) get_transient( 'bb_update_to_repair_kses_links' ) );

		bb_queue_owed_repair_kses_links();
		delete_transient( 'bb_update_to_repair_kses_links' );
		bb_queue_owed_repair_kses_links();
		$this->assertCount( 1, $this->repair_jobs() );
	}

	/**
	 * A site that was on WordPress 7.2 when Platform was updated has its one job from the update and nothing to
	 * catch up on.
	 */
	public function test_site_updated_on_wordpress_7_2_has_no_repair_left_to_queue() {
		$GLOBALS['wp_version'] = '7.2'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.

		bb_update_to_repair_kses_links();
		$this->assertCount( 1, $this->repair_jobs() );
		$this->assertFalse( bp_get_option( 'bb_repair_kses_links_owed', false ) );

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}
		$this->set_current_user( $admin );

		delete_transient( 'bb_update_to_repair_kses_links' );
		bb_queue_owed_repair_kses_links();

		$this->assertCount( 1, $this->repair_jobs() );
	}

	/**
	 * A site with no remembered repair, the usual case, runs no query in the check: the autoloaded options that
	 * every request has loaded answer it.
	 */
	public function test_check_for_a_remembered_repair_runs_no_query_when_nothing_is_remembered() {
		global $wpdb;

		$GLOBALS['wp_version'] = '7.2'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}
		$this->set_current_user( $admin );

		$this->assertSame( 0, $this->queries_of_the_check() );
		$this->assertCount( 0, $this->repair_jobs() );

		if ( is_multisite() ) {
			// The admin screen of another site of the network: the updater has read the root site's options just before.
			$this->setExpectedDeprecated( 'wpmu_new_blog' );
			switch_to_blog( self::factory()->blog->create() );
			$this->set_current_user( $admin );
			$queries = $this->queries_of_the_check();
			restore_current_blog();

			$this->assertSame( 0, $queries );
		}

		// A remembered repair is found the same way, and only then the database is written.
		update_option( 'bb_repair_kses_links_owed', 1, true );
		$this->assertGreaterThan( 0, $this->queries_of_the_check() );
		$this->assertCount( 1, $this->repair_jobs() );
	}

	/**
	 * Before WordPress 7.2, in an AJAX request and for a member the check does nothing, also when a repair is
	 * remembered.
	 */
	public function test_check_for_a_remembered_repair_runs_no_query_in_other_requests() {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}
		$member = self::factory()->user->create();

		update_option( 'bb_repair_kses_links_owed', 1, true );

		$GLOBALS['wp_version'] = '7.1.2'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.
		$this->set_current_user( $admin );
		$this->assertSame( 0, $this->queries_of_the_check() );

		$GLOBALS['wp_version'] = '7.2'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.
		$this->set_current_user( $member );
		$this->assertSame( 0, $this->queries_of_the_check() );

		$this->set_current_user( $admin );
		add_filter( 'wp_doing_ajax', '__return_true' );
		$queries = $this->queries_of_the_check();
		remove_filter( 'wp_doing_ajax', '__return_true' );
		$this->assertSame( 0, $queries );

		$this->assertCount( 0, $this->repair_jobs() );
		$this->assertArrayHasKey( 'bb_repair_kses_links_owed', wp_load_alloptions() );
	}

	/**
	 * The check runs on admin screens, after the updater.
	 */
	public function test_check_for_a_remembered_repair_runs_after_the_updater() {
		if ( ! function_exists( 'bp_admin_init' ) ) {
			require_once buddypress()->plugin_dir . 'bp-core/admin/bp-core-admin-actions.php';
		} elseif ( ! has_action( 'bp_admin_init', 'bp_setup_updater' ) ) {
			$this->markTestSkipped( 'The admin actions were loaded by an earlier test and their hooks reset.' );
		}

		$this->assertSame( 1000, has_action( 'bp_admin_init', 'bp_setup_updater' ) );
		$this->assertSame( 1001, has_action( 'bp_admin_init', 'bb_queue_owed_repair_kses_links' ) );
	}

	/**
	 * On a network the repair is remembered and queued on the root site, whatever site the admin screen belongs to.
	 */
	public function test_remembered_repair_is_queued_from_the_admin_screen_of_another_site() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}

		$GLOBALS['wp_version'] = '7.1.2'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.
		bb_update_to_repair_kses_links();

		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		grant_super_admin( $admin );
		$this->set_current_user( $admin );

		$GLOBALS['wp_version'] = '7.2'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.

		$this->setExpectedDeprecated( 'wpmu_new_blog' );
		$blog_id = self::factory()->blog->create();
		switch_to_blog( $blog_id );
		bb_queue_owed_repair_kses_links();
		$current = get_current_blog_id();
		$here    = get_transient( 'bb_update_to_repair_kses_links' );
		restore_current_blog();

		$this->assertSame( $blog_id, $current );
		$this->assertFalse( $here );
		$this->assertCount( 1, $this->repair_jobs() );
		$this->assertFalse( bp_get_option( 'bb_repair_kses_links_owed', false ) );
		$this->assertTrue( (bool) get_transient( 'bb_update_to_repair_kses_links' ) );
	}

	/**
	 * The update from a DB version below 23751 queues the repair once.
	 *
	 * @dataProvider data_db_versions
	 *
	 * @param int $from     Stored DB version.
	 * @param int $expected Number of repair jobs on WordPress 7.2 or later.
	 */
	public function test_version_updater_queues_the_repair_below_23751( $from, $expected ) {
		$bp  = buddypress();
		$raw = $bp->db_version_raw;

		$GLOBALS['wp_version'] = '7.2'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Sets the WordPress version under test.

		bp_update_option( '_bp_db_version', $from );
		$bp->db_version_raw = $from;

		bp_version_updater();

		$bp->db_version_raw = $raw;

		$jobs = wp_list_filter( $GLOBALS['bb_background_updater']->jobs, array( 'type' => 'repair_kses_links' ) );
		$this->assertCount( $expected, $jobs );
		if ( $expected ) {
			$this->assertSame( array( 'activity', 0 ), current( $jobs )['args'] );
		}
	}

	/**
	 * Stored DB versions and the repair jobs they lead to.
	 */
	public function data_db_versions() {
		return array(
			'23671' => array( 23671, 1 ),
			'23750' => array( 23750, 1 ),
			'23751' => array( 23751, 0 ),
		);
	}

	/**
	 * Queries the check runs in a request that starts with an empty object cache. Before the check runs, WordPress
	 * has loaded the autoloaded options of the site and the updater has read the DB version of the root site.
	 */
	protected function queries_of_the_check() {
		global $wpdb;

		wp_cache_flush();
		wp_load_alloptions();
		bb_is_db_update_pending();
		current_user_can( 'manage_options' );

		$before = $wpdb->num_queries;
		bb_queue_owed_repair_kses_links();

		return $wpdb->num_queries - $before;
	}

	/**
	 * The repair jobs queued so far.
	 */
	protected function repair_jobs() {
		return wp_list_filter( $GLOBALS['bb_background_updater']->jobs, array( 'type' => 'repair_kses_links' ) );
	}

	/**
	 * Store damaged content directly, as the filters no longer produce it.
	 */
	protected function damage( $table, $column, $ids, $content = null ) {
		global $wpdb;

		foreach ( $ids as $id ) {
			$wpdb->update( $table, array( $column => null === $content ? $this->damaged : $content ), array( 'id' => $id ) );
		}
		wp_cache_flush();
	}

	/**
	 * Text of the first comment, read through the comment tree. The tree is cached only on the page of a single post.
	 */
	protected function comment_text( $activity_id ) {
		$bp        = buddypress();
		$component = $bp->current_component;
		$action    = $bp->current_action;

		$bp->current_component = 'activity';
		$bp->current_action    = (string) $activity_id;

		$activity = new BP_Activity_Activity( $activity_id );
		$tree     = BP_Activity_Activity::get_activity_comments( $activity_id, $activity->mptt_left, $activity->mptt_right, 'ham_only', $activity_id );

		$bp->current_component = $component;
		$bp->current_action    = $action;

		$this->assertNotFalse( wp_cache_get( $activity_id, 'bp_activity_comments' ), 'the comment tree is cached' );

		return current( $tree )->content;
	}

	protected function row( $table, $id ) {
		global $wpdb;

		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) );
	}
}
