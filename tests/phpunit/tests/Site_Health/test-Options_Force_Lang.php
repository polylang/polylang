<?php

namespace WP_Syntex\Polylang\Tests\Site_Health;

class Options_Force_Lang_Test extends TestCase {

	/**
	 * @testWith [0, "0: The language is set from content"]
	 *           [1, "1: The language is set from the directory name in pretty permalinks"]
	 *           [2, "2: The language is set from the subdomain name in pretty permalinks"]
	 *           [3, "3: The language is set from different domains"]
	 *
	 * @param int    $stored         Stored option value.
	 * @param string $expected_value Expected Site Health field value.
	 * @return void
	 */
	public function test_force_lang( int $stored, string $expected_value ) {
		// Allows force_lang = 0 in the option schema enum.
		update_option( 'pll_language_from_content_available', 'yes' );
		$this->pll_admin->options->set( 'force_lang', $stored );

		$fields = $this->get_pll_options_fields();

		$this->assert_option_field( $fields, 'force_lang', 'Force_lang', $expected_value );
	}

	public function test_force_lang_unknown_value_omits_field() {
		$previous = $this->pll_admin->options['force_lang'];

		try {
			$this->set_option_value_via_reflection( 'force_lang', 99 );

			$fields = $this->get_pll_options_fields();

			$this->assertArrayNotHasKey( 'force_lang', $fields, 'Unknown force_lang value should not produce a field.' );
		} finally {
			$this->set_option_value_via_reflection( 'force_lang', $previous );
		}
	}
}
