<?php

namespace WP_Syntex\Polylang\Tests\Site_Health;

class Options_Taxonomies_Test extends TestCase {

	public function tear_down() {
		remove_filter( 'pll_get_taxonomies', '__return_empty_array' );
		$this->pll_admin->model->cache->clean( 'taxonomies' );

		unregister_taxonomy( 'trtax' );

		parent::tear_down();
	}

	public function test_taxonomies_field_from_model() {
		$fields = $this->get_pll_options_fields();

		$this->assert_option_field(
			$fields,
			'taxonomies',
			'Translated taxonomies',
			implode( ', ', $this->pll_admin->model->get_translated_taxonomies() )
		);
	}

	public function test_taxonomies_field_includes_custom_taxonomy() {
		register_taxonomy( 'trtax', 'post' ); // phpcs:ignore WordPress.NamingConventions.ValidTaxonomySlug

		$this->pll_admin->options->set( 'taxonomies', array( 'trtax' ) );
		$this->pll_admin->model->cache->clean( 'taxonomies' );

		$fields = $this->get_pll_options_fields();

		$this->assertStringContainsString( 'trtax', (string) $fields['taxonomies']['value'], 'taxonomies field should include the custom taxonomy.' );
	}

	public function test_taxonomies_field_omitted_when_none_translated() {
		add_filter( 'pll_get_taxonomies', '__return_empty_array' );
		$this->pll_admin->model->cache->clean( 'taxonomies' );

		$fields = $this->get_pll_options_fields();

		$this->assertArrayNotHasKey( 'taxonomies', $fields, 'taxonomies should be omitted when no taxonomies are translated.' );
	}
}
