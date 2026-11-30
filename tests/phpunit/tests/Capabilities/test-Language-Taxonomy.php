<?php

use WP_Syntex\Polylang\Capabilities\Capabilities;

/**
 * Broken access control: Contributors must not create language terms through `tax_input`.
 *
 * @ticket #3218 {@see https://github.com/polylang/polylang-pro/issues/3218}
 *
 * @group capabilities
 */
class Test_Language_Taxonomy extends PLL_Ajax_UnitTestCase {
	/**
	 * @var int
	 */
	protected static $contributor;

	/**
	 * @param PLL_UnitTest_Factory $factory
	 * @return void
	 */
	public static function pllSetUpBeforeClass( PLL_UnitTest_Factory $factory ) {
		parent::pllSetUpBeforeClass( $factory );

		$factory->language->create_many( 2 );

		self::$contributor = $factory->user->create( array( 'role' => 'contributor' ) );
	}

	public function set_up() {
		parent::set_up();

		$this->pll_env = ( new PLL_Context_Admin() )->get();
	}

	public function test_language_taxonomy_requires_manage_languages() {
		foreach ( array( 'language', 'term_language', 'post_translations', 'term_translations' ) as $taxonomy_name ) {
			$taxonomy = get_taxonomy( $taxonomy_name );

			$this->assertInstanceOf( WP_Taxonomy::class, $taxonomy, $taxonomy_name );
			$this->assertSame( Capabilities::LANGUAGES, $taxonomy->cap->manage_terms, $taxonomy_name );
			$this->assertSame( Capabilities::LANGUAGES, $taxonomy->cap->edit_terms, $taxonomy_name );
			$this->assertSame( Capabilities::LANGUAGES, $taxonomy->cap->delete_terms, $taxonomy_name );
			$this->assertSame( Capabilities::LANGUAGES, $taxonomy->cap->assign_terms, $taxonomy_name );
		}

		wp_set_current_user( self::$contributor );

		$this->assertFalse( current_user_can( Capabilities::LANGUAGES ) );
	}

	public function test_contributor_cannot_create_language_via_tax_input() {
		wp_set_current_user( self::$contributor );

		$post_id = self::factory()->post->create(
			array(
				'post_author' => self::$contributor,
				'post_status' => 'pending',
				'tax_input'   => array( 'language' => array( '2026' ) ),
			)
		);

		$this->assertIsInt( $post_id );
		$this->assertFalse( get_term_by( 'slug', '2026', 'language' ) );

		$this->pll_env->model->clean_languages_cache();

		$this->assertNotContains( '2026', $this->pll_env->model->get_languages_list( array( 'fields' => 'slug' ) ) );
	}

	public function test_contributor_cannot_create_translation_group_via_tax_input() {
		wp_set_current_user( self::$contributor );

		$post_id = self::factory()->post->create(
			array(
				'post_author' => self::$contributor,
				'post_status' => 'pending',
				'tax_input'   => array( 'post_translations' => array( 'pll_2026' ) ),
			)
		);

		$this->assertIsInt( $post_id );
		$this->assertFalse( get_term_by( 'slug', 'pll_2026', 'post_translations' ) );
		$this->assertFalse( is_object_in_term( $post_id, 'post_translations', 'pll_2026' ) );
	}

	/**
	 * Quick Edit posts `inline-save`. `PLL_Admin_Filters_Post::inline_edit_post()` checks `edit_post`, then `set_language()`.
	 * The language taxonomy's `assign_terms` cap is not consulted.
	 */
	public function test_contributor_can_assign_existing_language() {
		wp_set_current_user( self::$contributor );

		$post_id = self::factory()->post->create(
			array(
				'post_author' => self::$contributor,
				'post_status' => 'pending',
			)
		);

		$_POST    = array(
			'action'             => 'inline-save',
			'post_type'          => 'post',
			'post_ID'            => $post_id,
			'inline_lang_choice' => 'fr',
			'_inline_edit'       => wp_create_nonce( 'inlineeditnonce' ),
		);
		$_REQUEST = $_POST;

		try {
			$this->_handleAjax( 'inline-save' );
		} catch ( WPAjaxDieContinueException $e ) {
			unset( $e );
		} catch ( WPAjaxDieStopException $e ) {
			unset( $e );
		}

		$this->assertSame( 'fr', $this->pll_env->model->post->get_language( $post_id )->slug );
	}
}
