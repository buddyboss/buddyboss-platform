<?php

/**
 * The link limit of bp_core_check_for_moderation().
 *
 * @group core
 * @group moderation
 * @group bp_core_check_for_moderation
 */
class BP_Tests_Core_Moderation_Links extends BP_UnitTestCase {

	/**
	 * Link counts handed to the 'comment_max_links_url' filter.
	 *
	 * @var array
	 */
	protected $counted = array();

	public function set_up() {
		parent::set_up();

		// The WordPress default.
		update_option( 'comment_max_links', 2 );

		$this->counted = array();
		add_filter( 'comment_max_links_url', array( $this, 'record_count' ), 1 );
	}

	public function tear_down() {
		remove_filter( 'comment_max_links_url', array( $this, 'record_count' ), 1 );
		remove_filter( 'wp_kses_force_legacy_parser', '__return_true', 999 );
		remove_filter( 'wp_kses_force_legacy_parser', '__return_false', 999 );
		remove_filter( 'bp_is_activity_edit_enabled', '__return_true' );
		remove_filter( 'bb_is_activity_post_title_enabled', '__return_false' );
		remove_filter( 'bp_get_activity_edit_time', array( $this, 'no_edit_window' ) );
		remove_filter( 'bp_bypass_check_for_moderation', '__return_true' );

		parent::tear_down();
	}

	/**
	 * Keep the count the function found, before any other callback changes it.
	 *
	 * @param int $num_links Number of links found.
	 * @return int
	 */
	public function record_count( $num_links ) {
		$this->counted[] = $num_links;

		return $num_links;
	}

	/**
	 * The edit time value that means "always editable".
	 *
	 * @return int
	 */
	public function no_edit_window() {
		return -1;
	}

	/**
	 * Choose the wp_kses() parser. WordPress before 7.2 has only the legacy one.
	 *
	 * @param bool $legacy Whether to use the legacy parser.
	 */
	protected function use_legacy_parser( $legacy ) {
		if ( ! $legacy && version_compare( get_bloginfo( 'version' ), '7.2-alpha', '<' ) ) {
			$this->markTestSkipped( 'The HTML API parser needs WordPress 7.2.' );
		}

		add_filter( 'wp_kses_force_legacy_parser', $legacy ? '__return_true' : '__return_false', 999 );
	}

	/**
	 * Both parsers.
	 */
	public function data_parsers() {
		return array(
			'legacy parser'   => array( true ),
			'HTML API parser' => array( false ),
		);
	}

	/**
	 * The count the function found for a member.
	 *
	 * @param string $content Content to check.
	 * @return int
	 */
	protected function count_for_member( $content ) {
		$this->counted = array();

		bp_core_check_for_moderation( self::factory()->user->create(), '', $content );

		$this->assertCount( 1, $this->counted );

		return $this->counted[0];
	}

	/**
	 * Content, the number of links it counts as, and why.
	 */
	public function data_counts() {
		$a = 'https://www.example.org/story/Bringing-land-back-to-life';
		$b = 'https://other.example.com/page';

		return array(
			// The link button with the cursor only: the address is the text and the href.
			'text is the href'                           => array( '<p>Read <a href="' . $a . '">' . $a . '</a></p>', 1 ),
			'text is the href, more attributes'          => array( '<a class="x" href="' . $a . '" rel="nofollow" target="_blank">' . $a . '</a>', 1 ),
			'text is the href, single quotes'            => array( "<a href='" . $a . "'>" . $a . '</a>', 1 ),
			'text is the href, inside the editor span'   => array( '<span class="medium-editor-create-link"><a href="' . $a . '">' . $a . '</a></span>', 1 ),
			'text is the href, white space around it'    => array( '<a href="' . $a . '"> ' . $a . "\n</a>", 1 ),
			'text is the href, http'                     => array( '<a href="http://example.org/">http://example.org/</a>', 1 ),
			'text is the href, ftp'                      => array( '<a href="ftp://example.org/file">ftp://example.org/file</a>', 1 ),
			'text is the href, & as &amp; in both'       => array( '<a href="https://example.org/?a=1&amp;b=2">https://example.org/?a=1&amp;b=2</a>', 1 ),
			'text is the href, & as &amp; in the href'   => array( '<a href="https://example.org/?a=1&amp;b=2">https://example.org/?a=1&b=2</a>', 1 ),
			'text is the href, & as &#038; in the text'  => array( '<a href="https://example.org/?a=1&amp;b=2">https://example.org/?a=1&#038;b=2</a>', 1 ),
			'text is the href, address in an address'    => array( '<a href="https://web.example.org/save/http://example.com/">https://web.example.org/save/http://example.com/</a>', 2 ),
			'two links, each with its own address'       => array( '<a href="' . $a . '">' . $a . '</a> <a href="' . $b . '">' . $b . '</a>', 2 ),
			'the same link twice'                        => array( '<a href="' . $a . '">' . $a . '</a> <a href="' . $a . '">' . $a . '</a>', 2 ),

			// Unchanged: one link with other text.
			'link on a word'                             => array( '<a href="' . $a . '">this story</a>', 1 ),
			'two links on words'                         => array( '<a href="' . $a . '">one</a> <a href="' . $b . '">two</a>', 2 ),

			// Unchanged: an address outside a link is counted.
			'no address'                                 => array( 'Nothing to see', 0 ),
			'bare address'                               => array( 'Look at ' . $a, 1 ),
			'two bare addresses'                         => array( $a . ' and ' . $b, 2 ),
			'the same bare address twice'                => array( $a . ' and ' . $a, 2 ),
			'bare ftp address'                           => array( 'ftp://example.org/file', 1 ),
			'bare address and a link to it'              => array( $a . ' <a href="' . $a . '">' . $a . '</a>', 2 ),
			'bare address and a link to it on a word'    => array( $a . ' <a href="' . $a . '">here</a>', 2 ),
			'address after the link'                     => array( '<a href="' . $a . '">' . $a . '</a> ' . $a, 2 ),

			// Unchanged: text that is not exactly the href counts as before.
			'text is another address'                    => array( '<a href="' . $a . '">' . $b . '</a>', 2 ),
			'text has a slash more'                      => array( '<a href="https://example.org">https://example.org/</a>', 2 ),
			'text has a slash less'                      => array( '<a href="https://example.org/">https://example.org</a>', 2 ),
			'text in another letter case'                => array( '<a href="https://example.org/a">https://EXAMPLE.org/a</a>', 2 ),
			'text with another scheme'                   => array( '<a href="https://example.org/a">http://example.org/a</a>', 2 ),
			'text with a word before the address'        => array( '<a href="' . $a . '">see ' . $a . '</a>', 2 ),
			'text with two addresses'                    => array( '<a href="' . $a . '">' . $a . ' ' . $b . '</a>', 3 ),
			'text inside another tag'                    => array( '<a href="' . $a . '"><b>' . $a . '</b></a>', 2 ),
			'text with a non-breaking space'             => array( '<a href="' . $a . '">' . $a . '&nbsp;</a>', 2 ),
			'text encoded twice'                         => array( '<a href="https://example.org/?a=1&amp;b=2">https://example.org/?a=1&amp;amp;b=2</a>', 2 ),
			'href without quotes'                        => array( '<a href=' . $a . '>' . $a . '</a>', 2 ),
			'href with slashed quotes'                   => array( '<a href=\\"' . $a . '\\">' . $a . '</a>', 2 ),
			'text equals another attribute, not href'    => array( '<a data-href="' . $a . '" href="' . $b . '">' . $a . '</a>', 3 ),
			'text equals the title, not the href'        => array( '<a title="' . $a . '" href="' . $b . '">' . $a . '</a>', 3 ),
			'text is the href of another link'           => array( '<a href="' . $a . '">one</a> <a href="' . $b . '">' . $a . '</a>', 3 ),
			'link without closing tag'                   => array( '<a href="' . $a . '">' . $a, 2 ),
			'not a link'                                 => array( '<abbr href="' . $a . '">' . $a . '</abbr>', 2 ),

			// The damaged forms WordPress 7.2 stored: the href has lost its scheme, so only the text counts.
			'damaged href'                               => array( '<a href="//www.example.org/story\\&quot;">https://www.example.org/story</a>', 1 ),
			'damaged href after an edit'                 => array( '<a href="\\&quot;//www.example.org/story&quot;\\&quot;">https://www.example.org/story</a>', 1 ),
		);
	}

	/**
	 * @dataProvider data_counts
	 */
	public function test_number_of_links_counted( $content, $expected ) {
		$this->assertSame( $expected, $this->count_for_member( $content ) );
	}

	/**
	 * One link whose text is its own address is accepted at the default limit of 2.
	 */
	public function test_member_can_post_one_link_whose_text_is_its_address() {
		$u    = self::factory()->user->create();
		$link = '<p>Read <a href="https://www.example.org/story">https://www.example.org/story</a></p>';

		$this->assertTrue( bp_core_check_for_moderation( $u, '', $link ) );
		$this->assertTrue( bp_core_check_for_moderation( $u, '', $link, 'wp_error' ) );
	}

	/**
	 * Content a member is refused at the default limit of 2.
	 */
	public function data_refused() {
		$a = 'https://www.example.org/story';
		$b = 'https://other.example.com/page';

		return array(
			'text is the href, plus another link' => array( '<a href="' . $a . '">' . $a . '</a> <a href="' . $b . '">more</a>' ),
			'text is the href, plus a bare one'   => array( '<a href="' . $a . '">' . $a . '</a> ' . $b ),
			'text is the href, same bare address' => array( '<a href="' . $a . '">' . $a . '</a> ' . $a ),
			'two links whose text is the href'    => array( '<a href="' . $a . '">' . $a . '</a> <a href="' . $b . '">' . $b . '</a>' ),
			'two different links on words'        => array( '<a href="' . $a . '">one</a> <a href="' . $b . '">two</a>' ),
			'two bare addresses'                  => array( $a . ' ' . $b ),
			'text is another address'             => array( '<a href="' . $a . '">' . $b . '</a>' ),
			'text has a slash more than the href' => array( '<a href="https://example.org">https://example.org/</a>' ),
		);
	}

	/**
	 * @dataProvider data_refused
	 */
	public function test_member_is_refused_at_the_limit( $content ) {
		$u = self::factory()->user->create();

		$this->assertFalse( bp_core_check_for_moderation( $u, '', $content ) );

		$error = bp_core_check_for_moderation( $u, '', $content, 'wp_error' );
		$this->assertInstanceOf( 'WP_Error', $error );
		$this->assertSame( 'bp_moderation_too_many_links', $error->get_error_code() );
	}

	/**
	 * A higher limit still works on the number of links: three links whose text is the href reach a limit of 3.
	 */
	public function test_limit_of_three() {
		update_option( 'comment_max_links', 3 );

		$u    = self::factory()->user->create();
		$link = '<a href="https://example.org/%1$d">https://example.org/%1$d</a>';
		$two  = sprintf( $link, 1 ) . sprintf( $link, 2 );

		$this->assertTrue( bp_core_check_for_moderation( $u, '', $two ) );
		$this->assertFalse( bp_core_check_for_moderation( $u, '', $two . sprintf( $link, 3 ) ) );
	}

	/**
	 * Without a limit nothing is counted, as before.
	 */
	public function test_no_limit() {
		update_option( 'comment_max_links', 0 );

		$u = self::factory()->user->create();

		$this->assertTrue( bp_core_check_for_moderation( $u, '', 'https://a.example.org https://b.example.org https://c.example.org' ) );
		$this->assertSame( array(), $this->counted );
	}

	/**
	 * A site administrator is not held to the limit, as before.
	 */
	public function test_administrator_is_exempt() {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}

		$content = 'https://a.example.org https://b.example.org <a href="https://c.example.org">https://d.example.org</a>';

		$this->assertTrue( bp_core_check_for_moderation( $admin, '', $content ) );
		$this->assertTrue( bp_core_check_for_moderation( $admin, '', $content, 'wp_error' ) );
		$this->assertSame( array(), $this->counted );

		$this->assertFalse( bp_core_check_for_moderation( self::factory()->user->create(), '', $content ) );
	}

	/**
	 * The bypass filter still skips the check.
	 */
	public function test_bypass_filter() {
		add_filter( 'bp_bypass_check_for_moderation', '__return_true' );

		$this->assertTrue( bp_core_check_for_moderation( self::factory()->user->create(), '', 'https://a.example.org https://b.example.org' ) );
		$this->assertSame( array(), $this->counted );
	}

	/**
	 * A mention is still taken off the count, next to a link whose text is its address.
	 */
	public function test_mention_and_one_link() {
		$u       = self::factory()->user->create();
		$mention = "<a class='bp-suggestions-mention' href='http://example.org/members/someone/' rel='nofollow'>@someone</a>";
		$link    = '<a href="https://www.example.org/story">https://www.example.org/story</a>';

		$this->assertTrue( bp_core_check_for_moderation( $u, '', $mention . ' ' . $link ) );
		$this->assertFalse( bp_core_check_for_moderation( $u, '', $mention . ' ' . $link . ' https://other.example.com' ) );
	}

	/**
	 * The activity form: a member posts one link made with the link button, edits it unchanged and
	 * comments with it. Two different links are still refused.
	 *
	 * @dataProvider data_parsers
	 */
	public function test_member_posts_edits_and_comments_with_one_link( $legacy ) {
		$this->use_legacy_parser( $legacy );

		add_filter( 'bp_is_activity_edit_enabled', '__return_true' );
		add_filter( 'bb_is_activity_post_title_enabled', '__return_false' );
		add_filter( 'bp_get_activity_edit_time', array( $this, 'no_edit_window' ) );

		$address = 'https://www.example.org/story/Bringing-land-back-to-life?a=1&amp;b=2';
		$post    = '<p>Some text <a href="' . $address . '">' . $address . '</a></p>';

		$u = self::factory()->user->create();
		self::set_current_user( $u );

		// The form sends the content slashed.
		$id = bp_activity_post_update(
			array(
				'user_id'    => $u,
				'content'    => wp_slash( $post ),
				'error_type' => 'wp_error',
			)
		);
		$this->assertIsInt( $id );

		$stored = ( new BP_Activity_Activity( $id ) )->content;
		$this->assertStringContainsString( 'href="' . $address . '"', $stored );
		$this->assertStringContainsString( '>' . $address . '</a>', $stored );

		// An unchanged edit.
		$data   = bp_activity_get_edit_data( $id );
		$edited = bp_activity_post_update(
			array(
				'id'         => $id,
				'user_id'    => $u,
				'content'    => wp_slash( $data['content'] ),
				'error_type' => 'wp_error',
			)
		);
		$this->assertSame( $id, $edited );
		$this->assertSame( $stored, ( new BP_Activity_Activity( $id ) )->content );

		// A comment with the same link.
		$comment = bp_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $id,
				'content'     => wp_slash( $post ),
				'error_type'  => 'wp_error',
			)
		);
		$this->assertIsInt( $comment );

		// The same content as REST sends it, not slashed.
		$rest = bp_activity_post_update(
			array(
				'user_id'    => $u,
				'content'    => $post,
				'error_type' => 'wp_error',
			)
		);
		$this->assertIsInt( $rest );

		// Two different links: refused, in a post and in a comment.
		$two = $post . '<p><a href="https://other.example.com/page">https://other.example.com/page</a></p>';

		$refused = bp_activity_post_update(
			array(
				'user_id'    => $u,
				'content'    => wp_slash( $two ),
				'error_type' => 'wp_error',
			)
		);
		$this->assertInstanceOf( 'WP_Error', $refused );
		$this->assertSame( 'bp_moderation_too_many_links', $refused->get_error_code() );

		$refused = bp_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $id,
				'content'     => wp_slash( $two ),
				'error_type'  => 'wp_error',
			)
		);
		$this->assertInstanceOf( 'WP_Error', $refused );
		$this->assertSame( 'bp_moderation_too_many_links', $refused->get_error_code() );
	}
}
