<?php

if ( is_multisite() ) :

	class Switch_Blog_Test extends PLL_Multisites_TestCase {

		public function set_up() {
			// Sets the same locale as English for the French language ('en_US').
			$this->languages['fr']['locale'] = 'en_US';

			parent::set_up();
		}

		/**
		 * Checks that the `pll__` function gets the right string translation when two languages are sharing the same locale, with multisite.
		 *
		 * @ticket #1870
		 * @see https://github.com/polylang/polylang-pro/issues/1870.
		 */
		public function test_strings_translation_with_same_language_locale_with_multisite() {
			$pll_admin = $this->get_pll_admin_env();

			$mo = new PLL_MO();
			$mo->add_entry( $mo->make_entry( 'Test en', 'Test fr' ) );
			$mo->export_to_db( $pll_admin->model->get_language( 'fr' ) );

			$pll_frontend          = $this->get_pll_frontend_env( array( 'force_lang' => 1 ) );
			$pll_frontend->curlang = $pll_frontend->model->get_language( 'en' );
			do_action( 'pll_language_defined' );

			switch_to_blog( (int) $this->blog_with_pll_plain_links->blog_id );

			restore_current_blog();
			switch_to_blog( (int) $this->blog_with_pll_directory->blog_id );

			$this->assertSame( 'Test en', pll__( 'Test en' ) );
		}

		/**
		 * Checks that switching to a blog with a static front page does not cache
		 * the origin blog's static page IDs in the target blog's languages list.
		 *
		 * @ticket #2029
		 * @see https://github.com/polylang/polylang/issues/2029
		 */
		public function test_static_front_page_is_refreshed_on_switch_blog() {
			// Give the target blog a static front page and a cold languages cache.
			switch_to_blog( (int) $this->blog_with_pll_plain_links->blog_id );

			$front_page_id = self::factory()->post->create(
				array(
					'post_type'  => 'page',
					'post_title' => 'Target front page',
				)
			);

			$pll_admin = $this->get_pll_admin_env();
			$pll_admin->model->post->set_language( $front_page_id, 'en' );

			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $front_page_id );
			$pll_admin->model->clean_languages_cache();
			delete_transient( 'pll_languages_list' );

			restore_current_blog();

			// The origin blog displays posts on the front page.
			update_option( 'show_on_front', 'posts' );

			$pll_frontend          = $this->get_pll_frontend_env( array( 'force_lang' => 1 ) );
			$pll_frontend->curlang = $pll_frontend->model->get_language( 'en' );
			do_action( 'pll_language_defined' );

			switch_to_blog( (int) $this->blog_with_pll_plain_links->blog_id );

			$language = $pll_frontend->model->get_language( 'en' );

			$this->assertNotEmpty( $language );
			$this->assertSame( $front_page_id, $language->page_on_front );

			restore_current_blog();
		}
	}

endif;
