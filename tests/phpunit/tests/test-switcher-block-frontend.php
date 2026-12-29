<?php

use WP_Syntex\Polylang\Blocks\Language_Switcher\Standard;
use WP_Syntex\Polylang\Blocks\Language_Switcher\Navigation;

class Switcher_Block_Frontend_Test extends PLL_UnitTestCase {

	const PLL_SWITCHER_BLOCKS_DIR = PLL_TEST_DATA_DIR . 'fixtures/language-switcher-blocks/';

	private $switcher_block;
	private $navigation_block;

	public static function wpSetUpBeforeClass( WP_UnitTest_Factory $factory ) {
		parent::wpSetUpBeforeClass( $factory );

		self::create_language( 'en_US' );
		self::create_language( 'fr_FR' );
	}

	public function set_up() {
		parent::set_up();

		$options = self::create_options(
			array(
				'default_lang' => 'en',
			)
		);
		$model = new PLL_Model( $options );
		$links_model = new PLL_Links_Default( $model );
		$polylang = new PLL_Frontend( $links_model );

		// Mock the links to always return the same values
		$polylang->links = $this->getMockBuilder( PLL_Frontend_Links::class )
			->setConstructorArgs( array( &$polylang ) )
			->setMethods( array( 'get_translation_url' ) )
			->getMock();
		$polylang->links->method( 'get_translation_url' )
			->willReturnCallback(
				function ( $language ) use ( $options ) {
					return $language->slug === $options['default_lang'] ?
					'http://example.org/' :
					'http://example.org/' . $language->slug;
				}
			);

		$this->switcher_block   = ( new Standard\Block( $polylang ) )->init();
		$this->navigation_block = ( new Navigation\Block( $polylang ) )->init();

		// Need to register the block types
		do_action( 'init' );
	}

	public function tear_down() {
		WP_Block_Type_Registry::get_instance()->unregister( 'polylang/language-switcher' );
		WP_Block_Type_Registry::get_instance()->unregister( 'polylang/navigation-language-switcher' );

		parent::tear_down();
	}

	/**
	 * @dataProvider switcher_options_provider
	 * @param array  $options A list of options to pass to the switcher (through the block attributes).
	 * @param array  $context Context inherited from the core/navigation block.
	 * @param string $expected The name of a file containing the expected result.
	 */
	public function test_render_polylang_navigation_switcher_block( $options, $context, $expected ) {
		// We need to have some content in the defined languages
		$en = self::factory()->post->create();
		self::$model->post->set_language( $en, 'en' );

		$fr = self::factory()->post->create();
		self::$model->post->set_language( $fr, 'fr' );

		$switcher_args = array(
			'blockName'    => 'polylang/navigation-language-switcher',
			'innerContent' => array(),
			'attrs'        => $options,
		);

		$switcher = new WP_Block( $switcher_args, $context );

		$this->assertStringMatchesFormatFile(
			self::PLL_SWITCHER_BLOCKS_DIR . $expected,
			$switcher->render(),
			'The navigation language switcher block should have the same format as ' . $expected
		);
	}

	public function switcher_options_provider() {
		global $wp_version;

		// Backward compatibility with WordPress 6.9.
		$suffix_69 = version_compare( $wp_version, '7.0-alpha', '<' ) ? '-wp69' : '';
		// Backward compatibility with WordPress 7.0.
		$suffix_70 = version_compare( $wp_version, '7.1-alpha', '<' ) ? '-wp70' : '';
		if ( empty( $suffix_70 ) ) {
			$suffix = '';
		} elseif ( empty( $suffix_69 ) ) {
			$suffix = $suffix_70;
		} else {
			$suffix = $suffix_69;
		}

		if ( version_compare( $wp_version, '7.0-alpha', '<' ) ) {
			$suffix_bad_css = '-wp69';
		} elseif ( version_compare( $wp_version, '7.1-alpha', '<' ) ) {
			$suffix_bad_css = '-wp70';
		} else {
			$suffix_bad_css = '';
		}

		$data = array(
			'Display as list'                                        => array(
				'options'  => array(),
				'context'  => array(),
				'expected' => 'navigation-language-switcher-list' . $suffix_69 . '.html',
			),
			'Display as list with font and colors'                   => array(
				'options'  => array( 'layout' => 'horizontal' ),
				'context'  => array(
					'textColor'              => 'primary',
					'backgroundColor'        => 'secondary',
					'overlayTextColor'       => 'pale-pink',
					'overlayBackgroundColor' => 'vivid-red',
					'fontSize'               => 'x-large',
				),
				'expected' => 'navigation-language-switcher-list-with-font-and-color' . $suffix_70 . '.html',
			),
			'Display as list with custom font and custom colors' => array(
				'options'  => array(
					'layout'    => 'horizontal',
					'className' => 'test-class',
				),
				'context'  => array(
					'customTextColor'              => '#1a3647',
					'customBackgroundColor'        => '#a34a4a',
					'customOverlayTextColor'       => '#3f1a47',
					'customOverlayBackgroundColor' => '#d6c8d9',
					'style'                        => array(
						'typography' => array(
							'fontStyle'  => 'normal',
							'fontWeight' => '600',
							'fontSize'   => '17px',
						),
					),
				),
				'expected' => 'navigation-language-switcher-list-with-custom-font-and-color' . $suffix . '.html',
			),
			'Display as dropdown'                                    => array(
				'options'  => array( 'layout' => 'dropdown' ),
				'context'  => array(),
				'expected' => 'navigation-language-switcher-dropdown' . $suffix_69 . '.html',
			),
			'Display as dropdown with flags'                         => array(
				'options'  => array(
					'layout'     => 'dropdown',
					'show_flags' => true,
				),
				'context'  => array(),
				'expected' => 'navigation-language-switcher-dropdown-with-flags' . $suffix_69 . '.html',
			),
			'Display as dropdown with submenu icon before WP 7.0' => array(
				'options'          => array( 'layout' => 'dropdown' ),
				'context'          => array(
					'showSubmenuIcon' => true,
				),
				'expected'         => 'navigation-language-switcher-dropdown-with-icon-wp69.html',
				'core_max_version' => '6.9',
			),
			'Display as dropdown with submenu icon after WP 7.0' => array(
				'options'  => array( 'layout' => 'dropdown' ),
				'context'  => array(
					'showSubmenuIcon'     => true,
					'openSubmenusOnClick' => false,
					'submenuVisibility'   => 'hover',
				),
				'expected'         => 'navigation-language-switcher-dropdown-with-icon.html',
				'core_min_version' => '7.0-alpha',
			),
			'Display as dropdown with open on click'                 => array(
				'options'  => array( 'layout' => 'dropdown' ),
				'context'  => array(
					'openSubmenusOnClick' => true,
				),
				'expected' => 'navigation-language-switcher-dropdown-on-click' . $suffix_69 . '.html',
			),
			'Display as dropdown with submenu visibility on click'   => array(
				'options'          => array( 'layout' => 'dropdown' ),
				'context'          => array(
					'submenuVisibility' => 'click',
				),
				'expected'         => 'navigation-language-switcher-dropdown-on-click' . $suffix_69 . '.html',
				'core_min_version' => '7.0-alpha',
			),
			'Display as dropdown with font and colors'               => array(
				'options'  => array( 'layout' => 'dropdown' ),
				'context'  => array(
					'textColor'              => 'primary',
					'backgroundColor'        => 'secondary',
					'overlayTextColor'       => 'pale-pink',
					'overlayBackgroundColor' => 'vivid-red',
					'fontSize'               => 'x-large',
				),
				'expected' => 'navigation-language-switcher-dropdown-with-font-and-color' . $suffix_70 . '.html',
			),
			'Display as dropdown with custom font and custom colors' => array(
				'options'  => array(
					'layout'    => 'dropdown',
					'className' => 'test-class',
				),
				'context'  => array(
					'customTextColor'              => '#1a3647',
					'customBackgroundColor'        => '#a34a4a',
					'customOverlayTextColor'       => '#3f1a47',
					'customOverlayBackgroundColor' => '#d6c8d9',
					'style'                        => array(
						'typography' => array(
							'fontStyle'  => 'normal',
							'fontWeight' => '600',
							'fontSize'   => '17px',
						),
					),
				),
				'expected' => 'navigation-language-switcher-dropdown-with-custom-font-and-color' . $suffix . '.html',
			),
			'Displayed as dropdown with unauthorized CSS'            => array(
				'options'  => array(
					'layout' => 'dropdown',
				),
				'context'  => array(
					/**
					 * Add an unauthorized CSS property which must be filtered by safecss_filter_attr()
					 * from WP_Style_Engine_CSS_Declarations::filter_declaration().
					 * Also add some evil JavaScript (all JS evil anyway).
					 */
					'customOverlayBackgroundColor' => '#00ff00;" onclick="alert(\'toto\')"/><script>alert(\'toto\');<script/><ul style="',
					'style'                        => array(
						'typography' => array(
							'fontSize' => '0.9rem;" onclick="alert(\'toto\')"/><script>alert(\'toto\');<script/><ul style="',
						),
					),
				),
				'expected' => 'navigation-language-switcher-dropdown-bad-css' . $suffix_bad_css . '.html',
			),
		);

		return array_filter(
			$data,
			function ( $item ) use ( $wp_version ) {
				if ( ! empty( $item['core_max_version'] ) ) {
					return version_compare( $wp_version, $item['core_max_version'], '<' );
				}

				if ( ! empty( $item['core_min_version'] ) ) {
					return version_compare( $wp_version, $item['core_min_version'], '>=' );
				}

				return true;
			}
		);
	}

	/**
	 * Tests that Navigation wrapper adds Interactivity API directives and script module when the language switcher has a submenu.
	 *
	 * @return void
	 */
	public function test_navigation_wrapper_adds_submenu_interactivity() {
		$links_model       = self::$model->get_links_model();
		$frontend          = new \PLL_Frontend( $links_model );
		$frontend->curlang = self::$model->get_language( 'en' );

		$block_handler = new \WP_Syntex\Polylang\Blocks\Language_Switcher\Navigation\Block( $frontend );

		$switcher_html = '<li class="wp-block-navigation-item has-child open-on-click wp-block-polylang-navigation-language-switcher wp-block-navigation-submenu"><button aria-label="Languages submenu" class="wp-block-navigation-submenu__toggle" aria-expanded="false"><span class="wp-block-navigation-item__label">English</span></button><ul class="wp-block-navigation__submenu-container"><li><a href="/fr/">Français</a></li></ul></li>';
		$static_block  = array(
			'blockName' => 'core/navigation',
			'attrs'     => array(
				'overlayMenu'       => 'never',
				'showSubmenuIcon'   => false,
				'submenuVisibility' => 'hover',
			),
		);
		$static_html   = '<nav class="wp-block-navigation"><ul class="wp-block-navigation__container">' . $switcher_html . '</ul></nav>';

		$this->assertSame(
			$static_html,
			$block_handler->add_navigation_submenu_interactivity( $static_html, $static_block, new \WP_Block( $static_block ) )
		);

		$nav_html  = '<nav data-wp-interactive="core/navigation" class="wp-block-navigation"><ul class="wp-block-navigation__container">' . $switcher_html . '</ul></nav>';
		$nav_block = array(
			'blockName' => 'core/navigation',
			'attrs'     => array(
				'overlayMenu'         => 'mobile',
				'showSubmenuIcon'     => true,
				'openSubmenusOnClick' => true,
				'submenuVisibility'   => 'click',
			),
		);
		$rendered  = $block_handler->add_navigation_submenu_interactivity( $nav_html, $nav_block, new \WP_Block( $nav_block ) );

		$this->assertStringContainsString( 'data-wp-interactive="core/navigation"', $rendered );
		$this->assertStringContainsString( 'actions.toggleMenuOnClick"', $rendered );

		if ( function_exists( 'wp_script_modules' ) && method_exists( wp_script_modules(), 'get_queue' ) ) {
			$this->assertContains( '@wordpress/block-library/navigation/view', wp_script_modules()->get_queue() );
			if ( function_exists( 'wp_dequeue_script_module' ) ) {
				wp_dequeue_script_module( '@wordpress/block-library/navigation/view' );
			}
		}
	}
}
