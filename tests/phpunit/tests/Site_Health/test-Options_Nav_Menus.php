<?php

namespace WP_Syntex\Polylang\Tests\Site_Health;

class Options_Nav_Menus_Test extends TestCase {

	public function set_up() {
		parent::set_up();

		// Start from a known set of locations so test expectations can be hard-coded.
		$GLOBALS['_wp_registered_nav_menus'] = array();
		register_nav_menu( 'primary', 'Primary menu' );
		register_nav_menu( 'secondary', 'Secondary menu' );
	}

	public function tear_down() {
		$GLOBALS['_wp_registered_nav_menus'] = array();

		$this->pll_admin->options->reset( 'nav_menus' );

		parent::tear_down();
	}

	public function test_nav_menus_omitted_when_current_theme_empty() {
		$this->pll_admin->options->set(
			'nav_menus',
			array(
				'other-theme' => array(
					'primary' => array(
						'en' => 1,
					),
				),
			)
		);

		$fields = $this->get_pll_options_fields();

		$this->assertArrayNotHasKey( 'nav_menus', $fields, 'nav_menus should be omitted when the current theme has no locations.' );
	}

	public function test_nav_menus_unused_location() {
		$this->pll_admin->options->set(
			'nav_menus',
			array(
				get_stylesheet() => array(
					'primary' => array(),
				),
			)
		);

		$fields = $this->get_pll_options_fields();

		$this->assert_option_field( $fields, 'nav_menus', 'Nav_menus', 'primary: Not used' );
	}

	public function test_nav_menus_formats_language_map() {
		$menu_en = wp_create_nav_menu( 'menu_en_site_health' );
		$menu_fr = wp_create_nav_menu( 'menu_fr_site_health' );

		$lang_map = array(
			'en' => (int) $menu_en,
			'fr' => (int) $menu_fr,
		);

		$this->pll_admin->options->set(
			'nav_menus',
			array(
				get_stylesheet() => array(
					'primary' => $lang_map,
				),
			)
		);

		$expected = sprintf( 'primary: [en => %1$d, fr => %2$d]', $lang_map['en'], $lang_map['fr'] );

		$fields = $this->get_pll_options_fields();

		$this->assert_option_field( $fields, 'nav_menus', 'Nav_menus', $expected );
	}

	public function test_nav_menus_combines_locations() {
		$menu_en = wp_create_nav_menu( 'menu_en_combo' );

		$lang_map = array( 'en' => (int) $menu_en );

		$this->pll_admin->options->set(
			'nav_menus',
			array(
				get_stylesheet() => array(
					'primary'   => array(),
					'secondary' => $lang_map,
				),
			)
		);

		$expected = sprintf( 'primary: Not used | secondary: [en => %1$d]', $lang_map['en'] );

		$fields = $this->get_pll_options_fields();

		$this->assert_option_field( $fields, 'nav_menus', 'Nav_menus', $expected );
	}
}
