<?php

namespace WP_Syntex\Polylang\Tests\Site_Health;

class Options_Cpt_Test extends TestCase {

	public function tear_down() {
		remove_filter( 'pll_get_post_types', '__return_empty_array' );
		$this->pll_admin->model->cache->clean( 'post_types' );

		_unregister_post_type( 'trcpt' );

		parent::tear_down();
	}

	public function test_cpt_field_from_model() {
		$fields = $this->get_pll_options_fields();

		$this->assert_option_field(
			$fields,
			'cpt',
			'Translated post types',
			implode( ', ', $this->pll_admin->model->get_translated_post_types() )
		);
	}

	public function test_cpt_field_includes_custom_post_type() {
		register_post_type( 'trcpt' ); // phpcs:ignore WordPress.NamingConventions.ValidPostTypeSlug

		$this->pll_admin->options->set( 'post_types', array( 'trcpt' ) );
		$this->pll_admin->model->cache->clean( 'post_types' );

		$fields = $this->get_pll_options_fields();

		$this->assertStringContainsString( 'trcpt', (string) $fields['cpt']['value'], 'cpt field should include the custom post type.' );
	}

	public function test_cpt_field_omitted_when_none_translated() {
		add_filter( 'pll_get_post_types', '__return_empty_array' );
		$this->pll_admin->model->cache->clean( 'post_types' );

		$fields = $this->get_pll_options_fields();

		$this->assertArrayNotHasKey( 'cpt', $fields, 'cpt should be omitted when no post types are translated.' );
	}
}
