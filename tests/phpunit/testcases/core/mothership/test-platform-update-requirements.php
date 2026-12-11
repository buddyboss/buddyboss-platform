<?php
/**
 * Tests for the minimum WordPress / PHP versions carried by the Platform update item.
 *
 * @group core
 * @group mothership
 * @group updates
 */

use BuddyBoss\Core\Admin\Mothership\BB_Mothership_Loader;
use BuddyBossPlatform\GroundLevel\Mothership\Api\Response;

class BP_Tests_Core_Mothership_Platform_Update_Requirements extends BP_UnitTestCase {

	/**
	 * Loader instance under test.
	 *
	 * @var BB_Mothership_Loader
	 */
	protected $loader;

	/**
	 * Original private property values, restored after each test.
	 *
	 * @var array
	 */
	protected $saved = array();

	/**
	 * The `version` embed of the stubbed Mothership response.
	 *
	 * @var stdClass
	 */
	protected $version;

	public function set_up() {
		parent::set_up();

		if ( ! class_exists( Response::class ) ) {
			$this->markTestSkipped( 'The scoped Mothership vendor tree is not loaded.' );
		}

		$this->loader = BB_Mothership_Loader::instance();

		foreach ( array( 'container', 'pluginConnector' ) as $name ) {
			$this->saved[ $name ] = $this->get_private( $name );
		}

		// A Mothership version check for 9.9.9, as the API returns it: no requirement fields.
		$this->version = (object) array( 'url' => 'https://example.org/buddyboss-platform-9.9.9.zip' );
		$response      = new Response(
			(object) array(
				'number'    => '9.9.9',
				'_embedded' => (object) array( 'version' => $this->version ),
			),
			200
		);

		$products = new class( $response ) {
			private $response;

			public function __construct( $response ) {
				$this->response = $response;
			}

			public function getVersionCheck( $product_id, $params = array() ) { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
				return $this->response;
			}
		};

		$this->set_private(
			'container',
			new class( $products ) {
				private $products;

				public function __construct( $products ) {
					$this->products = $products;
				}

				public function get( $id ) {
					return $this->products;
				}
			}
		);

		$this->set_private(
			'pluginConnector',
			new class() {
				public $pluginId = 'buddyboss-platform-test'; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.PropertyNotSnakeCase

				public function allowPrereleaseVersions() { // phpcs:ignore WordPress.NamingConventions.ValidFunctionName.MethodNameInvalid
					return false;
				}
			}
		);

		delete_site_transient( 'bb_platform_update_check' );
	}

	public function tear_down() {
		foreach ( $this->saved as $name => $value ) {
			$this->set_private( $name, $value );
		}
		delete_site_transient( 'bb_platform_update_check' );

		parent::tear_down();
	}

	/**
	 * Read a private loader property.
	 *
	 * @param string $name Property name.
	 * @return mixed
	 */
	protected function get_private( $name ) {
		$prop = new ReflectionProperty( $this->loader, $name );
		$prop->setAccessible( true );
		return $prop->getValue( $this->loader );
	}

	/**
	 * Write a private loader property.
	 *
	 * @param string $name  Property name.
	 * @param mixed  $value Value.
	 */
	protected function set_private( $name, $value ) {
		$prop = new ReflectionProperty( $this->loader, $name );
		$prop->setAccessible( true );
		$prop->setValue( $this->loader, $value );
	}

	/**
	 * Build the update item for the given installed-plugin header data.
	 *
	 * @param array $header Header fields of the installed Platform.
	 * @return object|null
	 */
	protected function get_item( array $header ) {
		$plugin_file = 'buddyboss-platform/bp-loader.php';
		$plugins     = array(
			$plugin_file => array_merge(
				array(
					'Version'   => '3.8.2',
					'PluginURI' => 'https://buddyboss.com/',
				),
				$header
			),
		);

		$method = new ReflectionMethod( $this->loader, 'get_platform_update_item' );
		$method->setAccessible( true );

		return $method->invokeArgs( $this->loader, array( $plugins, $plugin_file, 0 ) );
	}

	public function test_update_item_carries_minimum_wp_and_php_versions() {
		$item = $this->get_item(
			array(
				'RequiresWP'  => '6.3',
				'RequiresPHP' => '7.4',
			)
		);

		$this->assertIsObject( $item );
		$this->assertSame( '9.9.9', $item->new_version );
		$this->assertSame( '6.3', $item->requires );
		$this->assertSame( '7.4', $item->requires_php );
	}

	public function test_cached_item_keeps_the_minimum_versions() {
		$this->get_item(
			array(
				'RequiresWP'  => '6.3',
				'RequiresPHP' => '7.4',
			)
		);

		$cached = get_site_transient( 'bb_platform_update_check' );

		$this->assertSame( '6.3', $cached['item']['requires'] );
		$this->assertSame( '7.4', $cached['item']['requires_php'] );
	}

	public function test_update_item_leaves_out_empty_minimums() {
		$item = $this->get_item(
			array(
				'RequiresWP'  => '',
				'RequiresPHP' => '',
			)
		);

		$this->assertIsObject( $item );
		$this->assertFalse( property_exists( $item, 'requires' ) );
		$this->assertFalse( property_exists( $item, 'requires_php' ) );
	}

	public function test_update_item_prefers_minimums_from_mothership_version_data() {
		$this->version->requires     = '6.6';
		$this->version->requires_php = '8.1';

		$item = $this->get_item(
			array(
				'RequiresWP'  => '6.3',
				'RequiresPHP' => '7.4',
			)
		);

		$this->assertSame( '6.6', $item->requires );
		$this->assertSame( '8.1', $item->requires_php );
	}

	public function test_update_item_matches_the_shipped_plugin_header() {
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$header = get_plugin_data( BBOSS_PLUGIN_DIR . 'bp-loader.php', false, false );

		$this->assertNotEmpty( $header['RequiresWP'] );
		$this->assertNotEmpty( $header['RequiresPHP'] );

		$item = $this->get_item(
			array(
				'RequiresWP'  => $header['RequiresWP'],
				'RequiresPHP' => $header['RequiresPHP'],
			)
		);

		$this->assertSame( $header['RequiresWP'], $item->requires );
		$this->assertSame( $header['RequiresPHP'], $item->requires_php );
		$this->assertSame( BBOSS_REQUIRED_PHP_VERSION, $header['RequiresPHP'] . '.0', 'The runtime check and the header must state the same PHP minimum.' );
	}
}
