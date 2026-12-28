<?php
/**
 * Stand-in for the App API cache, which the test suite does not load. It only records the purged groups and components.
 *
 * @package BuddyBoss\Tests
 */

namespace BuddyBoss\Performance;

if ( ! class_exists( 'BuddyBoss\Performance\Cache' ) ) {

	/**
	 * Records the groups passed to purge_by_group() and the components passed to purge_by_component(),
	 * and ignores every other call.
	 */
	class Cache {

		/**
		 * Purged groups, in order.
		 *
		 * @var string[]
		 */
		public static $purged = array();

		/**
		 * Purged components, in order.
		 *
		 * @var string[]
		 */
		public static $purged_components = array();

		/**
		 * Get an instance.
		 *
		 * @return Cache
		 */
		public static function instance() {
			return new self();
		}

		/**
		 * Record a purged group.
		 *
		 * @param string $group_name Group name.
		 */
		public function purge_by_group( $group_name ) {
			self::$purged[] = $group_name;
		}

		/**
		 * Record a purged component.
		 *
		 * @param string $component Component name.
		 */
		public function purge_by_component( $component ) {
			self::$purged_components[] = $component;
		}

		/**
		 * Ignore every other cache call.
		 *
		 * @param string $name      Method name.
		 * @param array  $arguments Arguments.
		 */
		public function __call( $name, $arguments ) {}
	}
}
