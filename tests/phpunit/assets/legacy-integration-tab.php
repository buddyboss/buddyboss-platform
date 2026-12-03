<?php
/**
 * Third-party style BP_Admin_Integration_tab used by the PROD-10900 tests.
 *
 * Loaded after BP_Admin_Integration_tab, which only exists in admin requests.
 *
 * @package BuddyBoss\Tests
 */

if ( ! class_exists( 'BB_Tests_Legacy_Integration_Fixture_Tab' ) ) :

	/**
	 * Registers a section with a checkbox and a text field, like a third-party plugin tab.
	 */
	class BB_Tests_Legacy_Integration_Fixture_Tab extends BP_Admin_Integration_tab {

		/**
		 * Tab setup.
		 */
		public function initialize() {
			$this->tab_order = 60;
		}

		/**
		 * Register the tab fields.
		 */
		public function register_fields() {
			$this->add_section( 'prod10900_fixture_section', 'Fixture Booking Settings' );
			$this->add_checkbox_field( 'prod10900_fixture_enabled', 'Enable fixture integration' );
			$this->add_input_field( 'prod10900_fixture_label', 'Profile tab label' );
		}
	}

endif;

if ( ! class_exists( 'BB_Tests_Legacy_Integration_Hidden_Fixture_Tab' ) ) :

	/**
	 * Hidden third-party sub-tab: not in the tab navigation, opened by its own URL.
	 */
	class BB_Tests_Legacy_Integration_Hidden_Fixture_Tab extends BB_Tests_Legacy_Integration_Fixture_Tab {

		/**
		 * Tab setup.
		 */
		public function initialize() {
			$this->tab_order = 70;
		}

		/**
		 * The tab is not listed in the navigation.
		 *
		 * @return bool
		 */
		public function is_tab_visible() {
			return false;
		}
	}

endif;
