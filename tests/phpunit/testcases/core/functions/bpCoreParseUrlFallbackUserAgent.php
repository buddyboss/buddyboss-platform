<?php

/**
 * Tests for the fallback user agent retry in bp_core_parse_url().
 *
 * Outbound HTTP is mocked through `pre_http_request`, keyed on the request
 * user agent, so these tests make no network calls.
 *
 * @group core
 * @group functions
 * @group bp_core_parse_url
 * @group PROD10956
 */
class BP_Tests_Core_Functions_BpCoreParseUrlFallbackUserAgent extends BP_UnitTestCase {

	/**
	 * URL used for every preview request.
	 *
	 * @var string
	 */
	const URL = 'https://example.com/prod-10956/';

	/**
	 * Mocked responses keyed by user agent.
	 *
	 * @var array
	 */
	private $responses = array();

	/**
	 * User agent of each request made, in order.
	 *
	 * @var array
	 */
	private $user_agents = array();

	public function set_up() {
		parent::set_up();

		$this->responses   = array();
		$this->user_agents = array();

		delete_transient( $this->get_cache_key() );
		add_filter( 'pre_http_request', array( $this, 'mock_http' ), 10, 3 );
	}

	public function tear_down() {
		remove_filter( 'pre_http_request', array( $this, 'mock_http' ), 10 );
		remove_all_filters( 'bb_url_preview_user_agent' );
		remove_all_filters( 'bb_url_preview_fallback_user_agent' );
		delete_transient( $this->get_cache_key() );

		parent::tear_down();
	}

	/**
	 * Returns the mocked response for the request user agent.
	 *
	 * @param false|array $pre  Short-circuit value.
	 * @param array       $args Request arguments.
	 * @param string      $url  Request URL.
	 *
	 * @return array|WP_Error
	 */
	public function mock_http( $pre, $args, $url ) {
		if ( self::URL !== $url ) {
			return new WP_Error( 'unexpected_request', $url );
		}

		$user_agent          = $args['user-agent'];
		$this->user_agents[] = $user_agent;

		if ( ! isset( $this->responses[ $user_agent ] ) ) {
			return new WP_Error( 'unexpected_user_agent', $user_agent );
		}

		return $this->responses[ $user_agent ];
	}

	/**
	 * Builds a mocked HTML response.
	 *
	 * @param int    $code  HTTP status code.
	 * @param string $title Page title.
	 *
	 * @return array
	 */
	private function get_page( $code, $title ) {
		return array(
			'headers'  => array(),
			'body'     => '<html><head><title>' . $title . '</title></head><body></body></html>',
			'response' => array(
				'code'    => $code,
				'message' => get_status_header_desc( $code ),
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * Transient key bp_core_parse_url() caches the preview under.
	 *
	 * @return string
	 */
	private function get_cache_key() {
		return 'bb_oembed_' . md5( maybe_serialize( self::URL ) );
	}

	public function test_no_retry_when_default_user_agent_gets_200() {
		$user_agent = bb_get_url_preview_user_agent();

		$this->responses[ $user_agent ] = $this->get_page( 200, 'Real title' );

		$data = bp_core_parse_url( self::URL );

		$this->assertSame( 'Real title', $data['title'] );
		$this->assertSame( array( $user_agent ), $this->user_agents );
		$this->assertNotFalse( get_transient( $this->get_cache_key() ) );
	}

	public function test_retries_with_fallback_user_agent_after_403() {
		$user_agent          = bb_get_url_preview_user_agent();
		$fallback_user_agent = bb_get_url_preview_fallback_user_agent();

		$this->responses[ $user_agent ]          = $this->get_page( 403, 'Checking your browser...' );
		$this->responses[ $fallback_user_agent ] = $this->get_page( 200, 'Real title' );

		$data = bp_core_parse_url( self::URL );

		$this->assertSame( 'Real title', $data['title'] );
		$this->assertSame( array( $user_agent, $fallback_user_agent ), $this->user_agents );
		$this->assertNotFalse( get_transient( $this->get_cache_key() ) );
	}

	public function test_non_200_for_both_user_agents_returns_empty_and_is_not_cached() {
		$user_agent          = bb_get_url_preview_user_agent();
		$fallback_user_agent = bb_get_url_preview_fallback_user_agent();

		$this->responses[ $user_agent ]          = $this->get_page( 403, 'Checking your browser...' );
		$this->responses[ $fallback_user_agent ] = $this->get_page( 502, '502 Bad Gateway' );

		$data = bp_core_parse_url( self::URL );

		$this->assertEmpty( $data );
		$this->assertSame( array( $user_agent, $fallback_user_agent ), $this->user_agents );
		$this->assertFalse( get_transient( $this->get_cache_key() ) );
	}

	public function test_retries_with_fallback_user_agent_after_wp_error() {
		$user_agent          = bb_get_url_preview_user_agent();
		$fallback_user_agent = bb_get_url_preview_fallback_user_agent();

		$this->responses[ $user_agent ]          = new WP_Error( 'http_request_failed', 'cURL error 52: Empty reply from server' );
		$this->responses[ $fallback_user_agent ] = $this->get_page( 200, 'Real title' );

		$data = bp_core_parse_url( self::URL );

		$this->assertSame( 'Real title', $data['title'] );
		$this->assertSame( array( $user_agent, $fallback_user_agent ), $this->user_agents );
	}

	public function test_no_retry_when_user_agent_is_filtered_to_fallback() {
		$fallback_user_agent = bb_get_url_preview_fallback_user_agent();

		add_filter(
			'bb_url_preview_user_agent',
			static function () use ( $fallback_user_agent ) {
				return $fallback_user_agent;
			}
		);

		$this->responses[ $fallback_user_agent ] = $this->get_page( 403, 'Checking your browser...' );

		$data = bp_core_parse_url( self::URL );

		$this->assertEmpty( $data );
		$this->assertSame( array( $fallback_user_agent ), $this->user_agents );
	}

	public function test_retries_with_fallback_user_agent_after_429() {
		$this->assert_retried_after_status( 429 );
	}

	public function test_retries_with_fallback_user_agent_after_503() {
		$this->assert_retried_after_status( 503 );
	}

	public function test_retries_with_fallback_user_agent_after_202() {
		$this->assert_retried_after_status( 202 );
	}

	public function test_no_retry_after_404() {
		$this->assert_not_retried_after_status( 404 );
	}

	public function test_no_retry_after_410() {
		$this->assert_not_retried_after_status( 410 );
	}

	public function test_no_retry_after_timeout() {
		$user_agent = bb_get_url_preview_user_agent();

		$this->responses[ $user_agent ] = new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out after 5001 milliseconds with 0 bytes received' );

		$data = bp_core_parse_url( self::URL );

		$this->assertEmpty( $data );
		$this->assertSame( array( $user_agent ), $this->user_agents );
	}

	public function test_no_retry_when_fallback_user_agent_is_empty() {
		$user_agent = bb_get_url_preview_user_agent();

		add_filter( 'bb_url_preview_fallback_user_agent', '__return_empty_string' );

		$this->responses[ $user_agent ] = $this->get_page( 403, 'Checking your browser...' );

		$data = bp_core_parse_url( self::URL );

		$this->assertEmpty( $data );
		$this->assertSame( array( $user_agent ), $this->user_agents );
	}

	/**
	 * Asserts that a response with the given status is retried with the fallback user agent.
	 *
	 * @param int $code HTTP status code of the first response.
	 */
	private function assert_retried_after_status( $code ) {
		$user_agent          = bb_get_url_preview_user_agent();
		$fallback_user_agent = bb_get_url_preview_fallback_user_agent();

		$this->responses[ $user_agent ]          = $this->get_page( $code, 'Please wait...' );
		$this->responses[ $fallback_user_agent ] = $this->get_page( 200, 'Real title' );

		$data = bp_core_parse_url( self::URL );

		$this->assertSame( 'Real title', $data['title'] );
		$this->assertSame( array( $user_agent, $fallback_user_agent ), $this->user_agents );
	}

	/**
	 * Asserts that a response with the given status is not retried and not cached.
	 *
	 * @param int $code HTTP status code of the first response.
	 */
	private function assert_not_retried_after_status( $code ) {
		$user_agent = bb_get_url_preview_user_agent();

		$this->responses[ $user_agent ] = $this->get_page( $code, 'Page not found' );

		$data = bp_core_parse_url( self::URL );

		$this->assertEmpty( $data );
		$this->assertSame( array( $user_agent ), $this->user_agents );
		$this->assertFalse( get_transient( $this->get_cache_key() ) );
	}
}
