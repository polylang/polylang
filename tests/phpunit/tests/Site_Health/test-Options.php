<?php

namespace WP_Syntex\Polylang\Tests\Site_Health;

use WP_Debug_Data;

class Options_Test extends TestCase {

	public function test_info_options_section_structure() {
		$debug_info = WP_Debug_Data::debug_data();

		$this->assertArrayHasKey( 'pll_options', $debug_info, 'Debug information should contain pll_options.' );
		$this->assertSame(
			sprintf( '%s options', POLYLANG ),
			$debug_info['pll_options']['label'],
			'pll_options label should match.'
		);
		$this->assertIsArray( $debug_info['pll_options']['fields'], 'pll_options fields should be an array.' );
	}

	public function test_info_options_preserves_existing_debug_info() {
		$debug_info = WP_Debug_Data::debug_data();

		$this->assertSame(
			$this->pre_existing_data,
			$debug_info['pre_existing_data'] ?? array(),
			'Pre-existing data should be preserved unchanged.'
		);
	}

	public function test_post_types_and_taxonomies_options_have_no_own_fields() {
		$fields = $this->get_pll_options_fields();

		$this->assertArrayNotHasKey( 'post_types', $fields, 'post_types option should not appear as its own field.' );
	}

	public function test_unregistered_raw_option_is_skipped() {
		$options = $this->pll_admin->model->options;
		/** @var array $all_options */
		$all_options = self::getPropertyValue( $options, 'options' );

		$blog_id = get_current_blog_id();
		$all_options[ $blog_id ]['uninstall'] = 1;
		self::setPropertyValue( $options, 'options', $all_options );

		try {
			$fields = $this->get_pll_options_fields();

			$this->assertArrayNotHasKey( 'uninstall', $fields, 'Raw non-option values should not appear in site health.' );
		} finally {
			unset( $all_options[ $blog_id ]['uninstall'] );
			self::setPropertyValue( $options, 'options', $all_options );
		}
	}
}
