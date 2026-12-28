<?php

/**
 * Slashed member content and the wp_kses() parsers.
 *
 * @group core
 * @group kses
 * @group bb_kses_unslash_tag_quotes
 */
class BP_Tests_Core_Kses extends BP_UnitTestCase {

	/**
	 * Link as typed in an editor.
	 *
	 * @var string
	 */
	protected $link = '<a href="https://www.example.nl/a?b=1&amp;c=2">my "site"</a>';

	/**
	 * Post content as the activity form sends it after the link button was used.
	 *
	 * @var string
	 */
	protected $post = '<p>It\'s "q" C:\\dir <span class="medium-editor-create-link"><a href="https://www.example.nl/a?b=1&amp;c=2">LINK</a></span></p>';

	public function set_up() {
		parent::set_up();

		add_filter( 'bp_is_activity_edit_enabled', '__return_true' );
		add_filter( 'bb_is_activity_comment_edit_enabled', '__return_true' );
		add_filter( 'bb_is_activity_post_title_enabled', '__return_false' );

		// No edit window, so an edit never depends on what an earlier test left in the options.
		add_filter( 'bp_get_activity_edit_time', array( $this, 'no_edit_window' ) );
		add_filter( 'bb_get_activity_comment_edit_time', array( $this, 'no_edit_window' ) );
	}

	/**
	 * The edit time value that means "always editable".
	 *
	 * @return int
	 */
	public function no_edit_window() {
		return -1;
	}

	public function tear_down() {
		remove_filter( 'wp_kses_force_legacy_parser', '__return_true', 999 );
		remove_filter( 'wp_kses_force_legacy_parser', '__return_false', 999 );
		remove_filter( 'bp_is_activity_edit_enabled', '__return_true' );
		remove_filter( 'bb_is_activity_comment_edit_enabled', '__return_true' );
		remove_filter( 'bb_is_activity_post_title_enabled', '__return_false' );
		remove_filter( 'bp_get_activity_edit_time', array( $this, 'no_edit_window' ) );
		remove_filter( 'bb_get_activity_comment_edit_time', array( $this, 'no_edit_window' ) );

		parent::tear_down();
	}

	/**
	 * Choose the wp_kses() parser.
	 *
	 * WordPress before 7.2 has only the legacy parser, so a test that asks for the HTML API
	 * parser there is skipped instead of quietly running on the legacy one. The skip goes by
	 * the WordPress version and not by a function of core, so these tests fail, and do not
	 * skip, when a later WordPress changes how wp_kses() is built.
	 *
	 * @param bool $legacy Whether to use the legacy parser.
	 */
	protected function use_legacy_parser( $legacy ) {
		if ( ! $legacy && version_compare( get_bloginfo( 'version' ), '7.2-alpha', '<' ) ) {
			$this->markTestSkipped( 'The HTML API parser needs WordPress 7.2.' );
		}

		remove_filter( 'wp_kses_force_legacy_parser', '__return_true', 999 );
		remove_filter( 'wp_kses_force_legacy_parser', '__return_false', 999 );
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
	 * Every kses filter that receives slashed member content, with both parsers.
	 */
	public function data_filters_and_parsers() {
		$data = array();

		foreach ( array( 'bp_activity_filter_kses', 'bp_messages_filter_kses', 'bp_groups_filter_kses', 'xprofile_filter_kses' ) as $filter ) {
			$data[ $filter . ', legacy parser' ]   = array( $filter, true );
			$data[ $filter . ', HTML API parser' ] = array( $filter, false );
		}

		return $data;
	}

	public function test_only_quotes_inside_tags_lose_their_slash() {
		$this->use_legacy_parser( false );

		$this->assertSame(
			'<p>It\\\'s \\"quoted\\" <a href="https://example.com/a\\\\b" target="_blank">x</a> \\"end\\"</p>',
			bb_kses_unslash_tag_quotes( '<p>It\\\'s \\"quoted\\" <a href=\\"https://example.com/a\\\\b\\" target=\\"_blank\\">x</a> \\"end\\"</p>' )
		);

		// An unclosed tag at the end of the content is still a tag.
		$this->assertSame( 'a <a href="https://example.com', bb_kses_unslash_tag_quotes( 'a <a href=\\"https://example.com' ) );
	}

	public function test_content_is_untouched_when_the_legacy_parser_is_used() {
		$this->use_legacy_parser( true );

		$slashed = '<a href=\\"https://example.com/a\\\\\\">x</a>';

		$this->assertSame( $slashed, bb_kses_unslash_tag_quotes( $slashed ) );
	}

	public function test_content_is_untouched_when_the_default_of_core_is_removed() {
		// Without this callback wp_kses() goes back to the legacy parser.
		remove_filter( 'wp_kses_force_legacy_parser', '__return_false' );

		$slashed = '<a title=\\"a \\\\\\"b\\" href=\\"https://example.com\\">x</a>';

		$this->assertSame( $slashed, bb_kses_unslash_tag_quotes( $slashed ) );
	}

	/**
	 * The helper goes by what wp_kses() does with a slashed tag.
	 *
	 * @dataProvider data_parsers
	 */
	public function test_parser_check_follows_wp_kses( $legacy ) {
		$this->use_legacy_parser( $legacy );

		$clean = '<a href="#">' === wp_kses( '<a href=\\"#\\">', array( 'a' => array( 'href' => true ) ) );

		$this->assertSame( $legacy, $clean );
		$this->assertSame( $clean, bb_kses_strips_tag_slashes() );

		// The answer follows the parser when it is switched in the same request.
		$this->use_legacy_parser( ! $legacy );
		$this->assertSame( ! $legacy, bb_kses_strips_tag_slashes() );
	}

	/**
	 * @dataProvider data_parsers
	 */
	public function test_nothing_to_unslash( $legacy ) {
		$this->use_legacy_parser( $legacy );

		foreach ( array( '<a href="https://example.com">x</a>', 'say \\"hi\\"', '', null, array( 'a' ) ) as $content ) {
			$this->assertSame( $content, bb_kses_unslash_tag_quotes( $content ) );
		}
	}

	/**
	 * @dataProvider data_filters_and_parsers
	 */
	public function test_slashed_link_is_kept( $filter, $legacy ) {
		$this->use_legacy_parser( $legacy );

		$once = $filter( wp_slash( $this->link ) );
		$this->assertStringContainsString( '<a href="https://www.example.nl/a?b=1&amp;c=2">', $once );

		// Unslashed content, as it is read from the database, gives the same link.
		$this->assertStringContainsString( '<a href="https://www.example.nl/a?b=1&amp;c=2">', $filter( $this->link ) );
	}

	/**
	 * @dataProvider data_filters_and_parsers
	 */
	public function test_disallowed_markup_is_still_removed( $filter, $legacy ) {
		$this->use_legacy_parser( $legacy );

		$content = '<a href="javascript:alert(1)" onclick="alert(1)">a</a>'
			. '<script>alert(1)</script>'
			. '<a href="https://www.example.nl" onmouseover="alert(1)">b</a>'
			. '<a href=" &#106;avascript:alert(1)">c</a>'
			. '<svg onload="alert(1)"><iframe src="https://www.example.nl"></iframe>';

		foreach ( array( $content, wp_slash( $content ), wp_slash( wp_slash( $content ) ) ) as $value ) {
			$tags = implode( '', $this->get_tags( $filter( $value ) ) );

			$this->assertStringContainsString( '<a', $tags );
			$this->assertDoesNotMatchRegularExpression( '/javascript|\son\w+\s*=|<script|<svg|<iframe/i', $tags );
		}
	}

	/**
	 * @dataProvider data_parsers
	 */
	public function test_activity_and_comment_keep_a_slashed_link( $legacy ) {
		$this->use_legacy_parser( $legacy );

		$u = self::factory()->user->create();
		$a = bp_activity_post_update(
			array(
				'user_id' => $u,
				'content' => wp_slash( $this->link ),
			)
		);
		$c = bp_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'content'     => wp_slash( $this->link ),
			)
		);

		foreach ( array( $a, $c ) as $id ) {
			$activity = new BP_Activity_Activity( $id );
			$this->assert_link_is_intact( $activity->content );
		}
	}

	/**
	 * A post saved from the form and then edited three times keeps the same stored content.
	 *
	 * @dataProvider data_parsers
	 */
	public function test_activity_post_is_unchanged_by_repeated_edits( $legacy ) {
		$this->use_legacy_parser( $legacy );

		$u = self::factory()->user->create();
		self::set_current_user( $u );

		$id = bp_activity_post_update(
			array(
				'user_id' => $u,
				'content' => wp_slash( $this->post ),
			)
		);
		$this->assertNotEmpty( $id );

		$first = ( new BP_Activity_Activity( $id ) )->content;
		$this->assert_post_is_intact( $first );

		for ( $edit = 1; $edit <= 3; $edit++ ) {
			// The edit form gets the content from here and posts it back slashed.
			$data = bp_activity_get_edit_data( $id );
			$this->assertSame( stripslashes( $first ), $data['content'], 'edit form ' . $edit );

			$result = bp_activity_post_update(
				array(
					'id'      => $id,
					'user_id' => $u,
					'content' => wp_slash( $data['content'] ),
				)
			);

			$this->assertSame( $id, $result, 'edit ' . $edit );
			$this->assertSame( $first, ( new BP_Activity_Activity( $id ) )->content, 'edit ' . $edit );
		}
	}

	/**
	 * @dataProvider data_parsers
	 */
	public function test_activity_comment_is_unchanged_by_repeated_edits( $legacy ) {
		$this->use_legacy_parser( $legacy );

		$u = self::factory()->user->create();
		self::set_current_user( $u );

		$a = bp_activity_post_update(
			array(
				'user_id' => $u,
				'content' => 'Post',
			)
		);
		$c = bp_activity_new_comment(
			array(
				'user_id'     => $u,
				'activity_id' => $a,
				'content'     => wp_slash( $this->post ),
			)
		);
		$this->assertNotEmpty( $c );

		$first = ( new BP_Activity_Activity( $c ) )->content;
		$this->assert_post_is_intact( $first );

		for ( $edit = 1; $edit <= 3; $edit++ ) {
			$result = bp_activity_new_comment(
				array(
					'id'          => $c,
					'user_id'     => $u,
					'activity_id' => $a,
					'content'     => wp_slash( stripslashes( ( new BP_Activity_Activity( $c ) )->content ) ),
				)
			);

			$this->assertSame( $c, $result, 'edit ' . $edit );
			$this->assertSame( $first, ( new BP_Activity_Activity( $c ) )->content, 'edit ' . $edit );
		}
	}

	/**
	 * @dataProvider data_parsers
	 */
	public function test_group_post_is_unchanged_by_an_edit( $legacy ) {
		$this->use_legacy_parser( $legacy );

		$u = self::factory()->user->create();
		self::set_current_user( $u );

		$g  = self::factory()->group->create( array( 'creator_id' => $u ) );
		$id = groups_post_update(
			array(
				'user_id'  => $u,
				'group_id' => $g,
				'content'  => wp_slash( $this->post ),
			)
		);
		$this->assertNotEmpty( $id );

		$first = ( new BP_Activity_Activity( $id ) )->content;
		$this->assert_post_is_intact( $first );

		$result = groups_post_update(
			array(
				'id'             => $id,
				'user_id'        => $u,
				'group_id'       => $g,
				'title_required' => true,
				'post_title'     => 'Links',
				'content'        => wp_slash( stripslashes( $first ) ),
			)
		);

		$this->assertSame( $id, $result );
		$this->assertSame( $first, ( new BP_Activity_Activity( $id ) )->content );
	}

	/**
	 * @dataProvider data_parsers
	 */
	public function test_scheduled_post_keeps_a_slashed_link( $legacy ) {
		$this->use_legacy_parser( $legacy );

		$u = self::factory()->user->create();
		self::set_current_user( $u );

		$id = bp_activity_post_update(
			array(
				'user_id'       => $u,
				'content'       => wp_slash( $this->post ),
				'status'        => bb_get_activity_scheduled_status(),
				'recorded_time' => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ),
			)
		);
		$this->assertNotEmpty( $id );

		$activity = new BP_Activity_Activity( $id );

		$this->assertSame( bb_get_activity_scheduled_status(), $activity->status );
		$this->assert_post_is_intact( $activity->content );
	}

	/**
	 * The draft handler filters the slashed content and user meta removes the slashes once.
	 *
	 * @dataProvider data_parsers
	 */
	public function test_draft_content_equals_the_typed_content( $legacy ) {
		$this->use_legacy_parser( $legacy );

		$u = self::factory()->user->create();

		bp_update_user_meta( $u, 'draft_user', array( 'data' => array( 'content' => bp_activity_filter_kses( wp_slash( $this->post ) ) ) ) );

		$draft = bp_get_user_meta( $u, 'draft_user', true );

		$this->assertSame( $this->post, $draft['data']['content'] );
	}

	/**
	 * Both parsers store the same row, and it is shown with the link as typed.
	 *
	 * @dataProvider data_parsers
	 */
	public function test_stored_activity_equals_the_legacy_parser_row( $legacy ) {
		$this->use_legacy_parser( $legacy );

		$id = bp_activity_post_update(
			array(
				'user_id' => self::factory()->user->create(),
				'content' => wp_slash( $this->post ),
			)
		);

		$activity = new BP_Activity_Activity( $id );

		$this->assertSame(
			'<p>It\\\'s \\"q\\" C:\\\\dir <span class="medium-editor-create-link"><a href="https://www.example.nl/a?b=1&amp;c=2">LINK</a></span></p>',
			$activity->content
		);

		$shown = apply_filters( 'bp_get_activity_content_body', $activity->content, $activity );

		$this->assertStringContainsString( 'href="https://www.example.nl/a?b=1&amp;c=2"', $shown );
		$this->assertStringNotContainsString( '&quot;', $shown );
	}

	/**
	 * @dataProvider data_parsers
	 */
	public function test_message_keeps_a_slashed_link( $legacy ) {
		$this->use_legacy_parser( $legacy );

		$message_id = messages_new_message(
			array(
				'sender_id'  => self::factory()->user->create(),
				'recipients' => array( self::factory()->user->create() ),
				'subject'    => 'Links',
				'content'    => wp_slash( $this->link ),
				'return'     => 'id',
			)
		);

		$message = new BP_Messages_Message( $message_id );
		$this->assert_link_is_intact( $message->message );
	}

	/**
	 * @dataProvider data_parsers
	 */
	public function test_group_description_keeps_a_slashed_link_when_saved_again( $legacy ) {
		$this->use_legacy_parser( $legacy );

		$content  = $this->link;
		$group_id = groups_create_group(
			array(
				'creator_id'  => self::factory()->user->create(),
				'name'        => 'Links',
				'description' => wp_slash( $content ),
				'status'      => 'public',
			)
		);

		for ( $save = 1; $save <= 3; $save++ ) {
			$group = new BP_Groups_Group( $group_id );
			$this->assert_link_is_intact( $group->description );

			// The edit form shows the description without slashes and posts it slashed.
			groups_edit_base_group_details(
				array(
					'group_id'       => $group_id,
					'name'           => 'Links',
					'description'    => wp_slash( stripslashes( $group->description ) ),
					'notify_members' => false,
				)
			);
		}
	}

	/**
	 * Check the link in a stored value.
	 *
	 * @param string $stored Stored content.
	 */
	protected function assert_link_is_intact( $stored ) {
		$this->assertStringContainsString( 'href="https://www.example.nl/a?b=1&amp;c=2"', stripslashes( $stored ) );
		$this->assertStringNotContainsString( '&quot;', $stored );
	}

	/**
	 * Check a stored activity post made from $this->post.
	 *
	 * @param string $stored Stored content.
	 */
	protected function assert_post_is_intact( $stored ) {
		$this->assertSame( $this->post, stripslashes( $stored ) );
		$this->assertStringNotContainsString( '&quot;', $stored );
	}

	/**
	 * The tags in a piece of HTML.
	 *
	 * @param string $html HTML.
	 * @return string[]
	 */
	protected function get_tags( $html ) {
		preg_match_all( '/<[^>]*>/', $html, $matches );

		return $matches[0];
	}
}
