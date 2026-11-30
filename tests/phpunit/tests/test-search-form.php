<?php

class Search_Form_Test extends PLL_UnitTestCase {
	public $structure = '/%postname%/';

	/**
	 * @param WP_UnitTest_Factory $factory
	 */
	public static function wpSetUpBeforeClass( WP_UnitTest_Factory $factory ) {
		parent::wpSetUpBeforeClass( $factory );

		self::create_language( 'en_US' );
		self::create_language( 'fr_FR' );
	}

	public function set_up() {
		parent::set_up();

		global $wp_rewrite;

		self::$model->options['hide_default'] = 1;

		// switch to pretty permalinks
		$wp_rewrite->init();
		$wp_rewrite->extra_rules_top = array(); // brute force since WP does not do it :(
		$wp_rewrite->set_permalink_structure( $this->structure );

		create_initial_taxonomies();

		$this->links_model = self::$model->get_links_model();
		$this->links_model->init();

		// flush rules
		$wp_rewrite->flush_rules();

		$this->frontend = new PLL_Frontend( $this->links_model );
		$this->frontend->init();

		// Block rendering enqueues scripts that translate options through pll__().
		require_once POLYLANG_DIR . '/src/api.php'; // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.NotAbsolutePath
	}

	public function test_admin_bar_search_form() {
		require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';

		$this->frontend->curlang = self::$model->get_language( 'fr' );

		$admin_bar = new WP_Admin_Bar();
		$admin_bar->add_menus();
		do_action_ref_array( 'admin_bar_menu', array( &$admin_bar ) ); // ndeed add menus to the admin bar
		$node = $admin_bar->get_node( 'search' );

		$this->assertStringContainsString( home_url( '/fr/' ), $node->title );
	}

	public function test_get_search_form() {
		global $wp_rewrite;

		$this->frontend->curlang = self::$model->get_language( 'fr' );
		$form = get_search_form( false ); // don't echo

		$this->assertStringContainsString( 'action="' . home_url( '/fr/' ) . '"', $form );

		$wp_rewrite->set_permalink_structure( '' );
		$this->frontend->links_model = self::$model->get_links_model();

		$form = get_search_form( false );
		$this->assertStringContainsString( '<input type="hidden" name="lang" value="fr" />', $form );
	}

	public function test_search_block() {
		global $wp_rewrite;

		$this->frontend->curlang = self::$model->get_language( 'fr' );
		$form                = do_blocks( '<!-- wp:search /-->' );
		$form_button_outside = do_blocks( '<!-- wp:search {"showLabel":false,"buttonUseIcon":true,"align":"left"} /-->' );
		$form_button_inside  = do_blocks( '<!-- wp:search {"showLabel":false,"buttonPosition":"button-inside","buttonUseIcon":true,"align":"left"} /-->' );
		$form_no_button      = do_blocks( '<!-- wp:search {"showLabel":false,"buttonPosition":"no-button","buttonUseIcon":true,"align":"left"} /-->' );
		$form_button_only    = do_blocks( '<!-- wp:search {"showLabel":false,"buttonPosition":"button-only","buttonUseIcon":true,"isSearchFieldHidden":true,"align":"left"} /-->' );

		$this->assertStringContainsString( 'action="' . home_url( '/fr/' ) . '"', $form );
		$this->assertStringContainsString( 'action="' . home_url( '/fr/' ) . '"', $form_button_outside );
		$this->assertStringContainsString( 'action="' . home_url( '/fr/' ) . '"', $form_button_inside );
		$this->assertStringContainsString( 'action="' . home_url( '/fr/' ) . '"', $form_no_button );
		$this->assertStringContainsString( 'action="' . home_url( '/fr/' ) . '"', $form_button_only );

		$wp_rewrite->set_permalink_structure( '' );
		$this->frontend->links_model = self::$model->get_links_model();

		$form = do_blocks( '<!-- wp:search /-->' );
		$this->assertStringContainsString( '<input type="hidden" name="lang" value="fr" />', $form );
	}

	/**
	 * Issue #829
	 */
	public function test_get_search_form_with_wrong_initial_url() {
		$this->frontend->curlang = self::$model->get_language( 'fr' );
		$form = '<form role="search" method="get" class="search-form" action="http://example.org/fr/accueil/">
				<label>
					<span class="screen-reader-text">Search for:</span>
					<input type="search" class="search-field" placeholder="Search &hellip;" value="test" name="s" />
				</label>
				<input type="submit" class="search-submit" value="Search" />
			</form>';
		$form = apply_filters( 'get_search_form', $form );
		$this->assertStringContainsString( 'action="' . home_url( '/fr/' ) . '"', $form );
	}

	/**
	 * PR #780
	 */
	public function test_search_form_is_not_emptied() {
		$this->frontend->curlang = self::$model->get_language( 'fr' );
		$form = '<form action="http://example.org" method="get"><input type="submit" value="Search" /></form>';
		$form = apply_filters( 'get_search_form', $form );
		$this->assertEquals( '<form action="http://example.org/fr/" method="get"><input type="submit" value="Search" /></form>', $form );
	}

	/**
	 * PR #780
	 */
	public function test_search_form_with_simple_quotes_in_html() {
		$this->frontend->curlang = self::$model->get_language( 'fr' );
		$form = "<form action='http://example.org' method='get'><input type='submit' value='Search' /></form>";
		$form = apply_filters( 'get_search_form', $form );
		$this->assertEquals( "<form action=\"http://example.org/fr/\" method='get'><input type='submit' value='Search' /></form>", $form );
	}

	/**
	 * PR #780
	 */
	public function test_search_form_with_no_quotes_in_html() {
		$this->frontend->curlang = self::$model->get_language( 'fr' );
		$form = '<form action=http://example.org method=get><input type=submit value=Search /></form>';
		$form = apply_filters( 'get_search_form', $form );
		$this->assertEquals( '<form action="http://example.org/fr/" method=get><input type=submit value=Search /></form>', $form );
	}

	/**
	 * A class (or any other attribute value) that contains the text "action=" must stay inside that attribute.
	 *
	 * @ticket #3219
	 * @see https://github.com/polylang/polylang-pro/issues/3219
	 */
	public function test_search_form_does_not_rewrite_action_text_inside_attributes() {
		$this->frontend->curlang = self::$model->get_language( 'fr' );

		$class = 'x action=yy tabindex=0 autofocus onfocus=alert(1)';
		$form  = '<form role="search" method="get" action="http://example.org/" class="' . $class . '"></form>';
		$form  = apply_filters( 'get_search_form', $form );

		$processor = new WP_HTML_Tag_Processor( $form );
		$this->assertTrue( $processor->next_tag( 'form' ) );
		$this->assertSame( 'http://example.org/fr/', $processor->get_attribute( 'action' ) );
		$this->assertSame( $class, $processor->get_attribute( 'class' ) );
		$this->assertNull( $processor->get_attribute( 'onfocus' ) );
		$this->assertNull( $processor->get_attribute( 'autofocus' ) );
		$this->assertNull( $processor->get_attribute( 'tabindex' ) );
		// The inserted action URL must not close the class attribute.
		$this->assertDoesNotMatchRegularExpression( '/class="[^"]*action="/', $form );
	}

	/**
	 * Contributor-stored Search block class names are escaped by core, then printed on the form.
	 * Rewriting that text as if it were the action attribute injects attributes such as onfocus.
	 *
	 * @ticket #3219
	 * @see https://github.com/polylang/polylang-pro/issues/3219
	 */
	public function test_search_block_classname_does_not_inject_form_attributes() {
		$this->frontend->curlang = self::$model->get_language( 'fr' );

		$class = 'x action=yy tabindex=0 autofocus onfocus=alert(1)';
		$html  = do_blocks(
			'<!-- wp:search ' . wp_json_encode(
				array(
					'label'      => 'Search',
					'buttonText' => 'Search',
					'tagName'    => 'form',
					'className'  => $class,
				)
			) . ' /-->'
		);

		$processor = new WP_HTML_Tag_Processor( $html );
		$this->assertTrue( $processor->next_tag( 'form' ) );
		// Core prints the class on the form when tagName is form. This fails if that markup changes and the test no longer reaches the bug.
		$this->assertStringContainsString( 'action=yy', (string) $processor->get_attribute( 'class' ) );
		$this->assertStringContainsString( 'onfocus=alert(1)', (string) $processor->get_attribute( 'class' ) );

		$this->assertSame( 'http://example.org/fr/', $processor->get_attribute( 'action' ) );
		$this->assertNull( $processor->get_attribute( 'onfocus' ) );
		$this->assertNull( $processor->get_attribute( 'autofocus' ) );
		$this->assertNull( $processor->get_attribute( 'tabindex' ) );
		$this->assertDoesNotMatchRegularExpression( '/class="[^"]*action="/', $html );
	}
}
