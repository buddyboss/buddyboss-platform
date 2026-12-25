<?php
/**
 * Tests for the order of translated select options under WPML.
 *
 * @package BuddyBoss\Tests
 * @since   BuddyBoss [BBVERSION]
 */

/**
 * Translated select options follow the alphabet of the page language, with the empty option first.
 *
 * @package BuddyBoss
 * @group core
 * @group xprofile
 */
class BP_Tests_WPML_Profile_Field_Options_Order extends BP_UnitTestCase {

	/**
	 * Locale of the page.
	 *
	 * @var string
	 */
	protected $page_locale = 'fr_FR';

	/**
	 * WPML default language of the site.
	 *
	 * @var string
	 */
	protected $default_language = 'en';

	/**
	 * Load the WPML helper and set the page language.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	public function setUp(): void {
		parent::setUp();

		if ( ! class_exists( 'SitePress' ) ) {
			eval( 'class SitePress {}' ); // phpcs:ignore Squiz.PHP.Eval.Discouraged -- Test stub.
		}

		require_once buddypress()->compatibility_dir . '/class-bb-wpml-helpers.php';

		add_filter( 'locale', array( $this, 'filter_locale' ) );
		add_filter( 'wpml_current_language', array( $this, 'filter_language' ) );
		add_filter( 'wpml_default_language', array( $this, 'filter_default_language' ) );
	}

	/**
	 * Return the locale of the page.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	public function filter_locale() {
		return $this->page_locale;
	}

	/**
	 * Return the WPML language of the page.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	public function filter_language() {
		return substr( $this->page_locale, 0, 2 );
	}

	/**
	 * Return the WPML default language.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	public function filter_default_language() {
		return $this->default_language;
	}

	/**
	 * Get the helper, with or without the intl extension.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param bool $use_intl Whether the intl extension may be used.
	 */
	protected function get_helper( $use_intl ) {
		if ( $use_intl ) {
			if ( ! extension_loaded( 'intl' ) ) {
				$this->markTestSkipped( 'The intl extension is not loaded.' );
			}

			return BB_WPML_Helpers::instance();
		}

		return new class() extends BB_WPML_Helpers {
			/**
			 * Do not register the hooks again.
			 */
			public function __construct() {}

			/**
			 * Act like a server without the intl extension.
			 *
			 * @param string $locale Locale code.
			 */
			protected function bb_wpml_get_collator( $locale ) {
				return null;
			}
		};
	}

	/**
	 * Sort options and return the labels in the order shown.
	 *
	 * @since BuddyBoss [BBVERSION]
	 *
	 * @param array  $labels   Option labels.
	 * @param string $order_by Order of the field.
	 * @param bool   $use_intl Whether the intl extension may be used.
	 */
	protected function get_sorted_labels( $labels, $order_by, $use_intl ) {
		$html = '<option value="">----</option>';
		foreach ( $labels as $label ) {
			$html .= '<option value="' . esc_attr( $label ) . '">' . esc_html( $label ) . '</option>';
		}

		$html = $this->get_helper( $use_intl )->bb_wpml_profile_field_options_order( $html, (object) array( 'order_by' => $order_by ) );

		preg_match_all( '/<option[^>]*>(.*?)<\/option>/s', $html, $matches );

		return $matches[1];
	}

	/**
	 * Labels in the order each language expects, and whether the order needs the intl extension.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	public function data_languages() {
		$orders = array(
			'French'    => array( 'fr_FR', array( 'Allemagne', 'Autriche', 'Écosse', 'espagne', 'États-Unis', 'Zambie' ), true ),
			'German'    => array( 'de_DE', array( 'Afghanistan', 'Ägypten', 'Oman', 'Österreich', 'Zypern' ), true ),
			'Swedish'   => array( 'sv_SE', array( 'Oman', 'Skottland', 'Zambia', 'Åland', 'Österrike' ), true ),
			'Finnish'   => array( 'fi', array( 'Espoo', 'Oulu', 'Turku', 'Åbo' ), true ),
			'Norwegian' => array( 'nb_NO', array( 'Bergen', 'Oslo', 'Tromsø', 'Ørland' ), true ),
			'Danish'    => array( 'da_DK', array( 'Arboga', 'Oslo', 'Zürich', 'Ærø', 'Ørsted', 'Ålborg' ), false ),
			'Czech'     => array( 'cs_CZ', array( 'Cypr', 'Čína', 'Dánsko', 'Chile', 'Irsko' ), false ),
			'Greek'     => array( 'el', array( 'Άγιος', 'Αθήνα', 'Βόλος', 'Έδεσσα', 'Ελλάδα' ), false ),
		);

		$cases = array();
		foreach ( $orders as $name => $order ) {
			$cases[ $name . ' with intl' ] = array( $order[0], $order[1], true );
			if ( $order[2] ) {
				$cases[ $name . ' without intl' ] = array( $order[0], $order[1], false );
			}
		}

		return $cases;
	}

	/**
	 * Labels follow the alphabet of the page language in both directions.
	 *
	 * @dataProvider data_languages
	 *
	 * @param string $locale   Locale of the page.
	 * @param array  $expected Labels in ascending order.
	 * @param bool   $use_intl Whether the intl extension may be used.
	 */
	public function test_labels_follow_the_alphabet_of_the_page_language( $locale, $expected, $use_intl ) {
		$this->page_locale = $locale;

		$labels = $expected;
		sort( $labels );

		$this->assertSame( array_merge( array( '----' ), $expected ), $this->get_sorted_labels( $labels, 'asc', $use_intl ) );
		$this->assertSame( array_merge( array( '----' ), array_reverse( $expected ) ), $this->get_sorted_labels( $labels, 'desc', $use_intl ) );
	}

	/**
	 * Run a test with and without the intl extension.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	public function data_intl() {
		return array(
			'with intl'    => array( true ),
			'without intl' => array( false ),
		);
	}

	/**
	 * The empty option stays first when a label starts with a symbol.
	 *
	 * @dataProvider data_intl
	 *
	 * @param bool $use_intl Whether the intl extension may be used.
	 */
	public function test_empty_option_stays_first( $use_intl ) {
		foreach ( array( '£ 20,000', '(Autre)', '+33', '$10', '"Q"' ) as $label ) {
			foreach ( array( 'asc', 'desc' ) as $order_by ) {
				$sorted = $this->get_sorted_labels( array( 'Zambie', $label, 'Allemagne' ), $order_by, $use_intl );

				$this->assertSame( '----', $sorted[0], $label . ' ' . $order_by );
				$this->assertCount( 4, $sorted );
			}
		}
	}

	/**
	 * The empty option moves to the top when another callback puts an option before it.
	 *
	 * @dataProvider data_intl
	 *
	 * @param bool $use_intl Whether the intl extension may be used.
	 */
	public function test_empty_option_is_found_after_another_option( $use_intl ) {
		$any     = '<option value="any">Any</option>';
		$empty   = '<option value="">----</option>';
		$germany = '<option value="Germany">Allemagne</option>';
		$zambia  = '<option value="Zambia">Zambie</option>';

		$helper = $this->get_helper( $use_intl );

		$this->assertSame(
			$empty . $germany . $any . $zambia,
			$helper->bb_wpml_profile_field_options_order( $any . $empty . $zambia . $germany, (object) array( 'order_by' => 'asc' ) )
		);
		$this->assertSame(
			$empty . $zambia . $any . $germany,
			$helper->bb_wpml_profile_field_options_order( $any . $empty . $zambia . $germany, (object) array( 'order_by' => 'desc' ) )
		);
	}

	/**
	 * A list without an empty option is reversed completely for a descending field.
	 *
	 * @dataProvider data_intl
	 *
	 * @param bool $use_intl Whether the intl extension may be used.
	 */
	public function test_list_without_an_empty_option( $use_intl ) {
		$html = $this->get_helper( $use_intl )->bb_wpml_profile_field_options_order(
			'<option value="b">Écosse</option><option value="a">Allemagne</option><option value="c">Zambie</option>',
			(object) array( 'order_by' => 'desc' )
		);

		$this->assertSame( '<option value="c">Zambie</option><option value="b">Écosse</option><option value="a">Allemagne</option>', $html );
	}

	/**
	 * Values, attributes, the selected option and escaped labels stay with their option.
	 *
	 * @dataProvider data_intl
	 *
	 * @param bool $use_intl Whether the intl extension may be used.
	 */
	public function test_option_markup_is_kept( $use_intl ) {
		$placeholder = '<option value="">----</option>';
		$zambia      = '<option value="Zambia" data-code="zm">Zambie</option>';
		$scotland    = '<option selected="selected" value="Scotland">Écosse</option>';
		$bosnia      = '<option value="Bosnia &amp; Herzegovina">Bosnie &amp; Herzégovine</option>';

		$html = $this->get_helper( $use_intl )->bb_wpml_profile_field_options_order(
			$placeholder . $zambia . $scotland . $bosnia,
			(object) array( 'order_by' => 'asc' )
		);

		$this->assertSame( $placeholder . $bosnia . $scotland . $zambia, $html );
	}

	/**
	 * Labels are compared as they are shown, not by their HTML entities.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	public function test_escaped_characters_are_compared_as_shown() {
		$this->assertSame(
			array( '----', 'L&#039;Aigle', 'L(a)' ),
			$this->get_sorted_labels( array( 'L(a)', "L'Aigle" ), 'asc', true )
		);
	}

	/**
	 * A label that is not valid UTF-8 does not remove options or break the order of the others.
	 *
	 * @since BuddyBoss [BBVERSION]
	 */
	public function test_invalid_utf8_label_keeps_every_option() {
		$html = $this->get_helper( true )->bb_wpml_profile_field_options_order(
			"<option value=\"\">----</option><option value=\"z\">Zambie</option><option value=\"x\">B\xC9</option><option value=\"a\">Allemagne</option>",
			(object) array( 'order_by' => 'asc' )
		);

		$this->assertSame( "<option value=\"\">----</option><option value=\"a\">Allemagne</option><option value=\"x\">B\xC9</option><option value=\"z\">Zambie</option>", $html );
	}

	/**
	 * A custom order is returned as it is.
	 *
	 * @dataProvider data_intl
	 *
	 * @param bool $use_intl Whether the intl extension may be used.
	 */
	public function test_custom_order_is_kept( $use_intl ) {
		$labels = array( 'Zambie', 'Écosse', 'Allemagne' );

		$this->assertSame( array_merge( array( '----' ), $labels ), $this->get_sorted_labels( $labels, 'custom', $use_intl ) );
	}

	/**
	 * An English page on a site whose default language is English is returned as it is.
	 *
	 * @dataProvider data_intl
	 *
	 * @param bool $use_intl Whether the intl extension may be used.
	 */
	public function test_english_page_on_english_default_site_is_kept( $use_intl ) {
		$this->page_locale      = 'en_US';
		$this->default_language = 'en';

		$html = '<option value="">----</option><option value="Zambia">Zambia</option><option value="Scotland">Scotland</option><option value="Austria">Austria</option>';

		foreach ( array( 'asc', 'desc' ) as $order_by ) {
			$this->assertSame( $html, $this->get_helper( $use_intl )->bb_wpml_profile_field_options_order( $html, (object) array( 'order_by' => $order_by ) ), $order_by );
		}
	}

	/**
	 * An English page is sorted when the default language of the site is not English.
	 *
	 * @dataProvider data_intl
	 *
	 * @param bool $use_intl Whether the intl extension may be used.
	 */
	public function test_english_page_on_other_default_site_is_sorted( $use_intl ) {
		$this->page_locale      = 'en_US';
		$this->default_language = 'fr';

		$labels = array( 'Zambia', 'Scotland', 'Austria', 'Germany' );

		$this->assertSame( array( '----', 'Austria', 'Germany', 'Scotland', 'Zambia' ), $this->get_sorted_labels( $labels, 'asc', $use_intl ) );
		$this->assertSame( array( '----', 'Zambia', 'Scotland', 'Germany', 'Austria' ), $this->get_sorted_labels( $labels, 'desc', $use_intl ) );
	}
}
