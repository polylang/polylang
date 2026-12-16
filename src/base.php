<?php
/**
 * @package Polylang
 */

use WP_Syntex\Polylang\Widgets;
use WP_Syntex\Polylang\REST\Request;
use WP_Syntex\Polylang\Capabilities\Capabilities;
use WP_Syntex\Polylang\Switcher\Assets as Switcher_Assets;

/**
 * Base class for both admin and frontend
 *
 * @since 1.2
 */
#[AllowDynamicProperties]
abstract class PLL_Base {
	/**
	 * Capabilities.
	 *
	 * @since 3.8
	 *
	 * @var Capabilities
	 */
	public $capabilities;

	/**
	 * Stores the plugin options.
	 *
	 * @var \WP_Syntex\Polylang\Options\Options
	 */
	public $options;

	/**
	 * @var PLL_Model
	 */
	public $model;

	/**
	 * Instance of a child class of PLL_Links_Model.
	 *
	 * @var PLL_Links_Model
	 */
	public $links_model;

	/**
	 * Registers hooks on insert / update post related actions and filters.
	 *
	 * @var PLL_CRUD_Posts|null
	 */
	public $posts;

	/**
	 * Registers hooks on insert / update term related action and filters.
	 *
	 * @var PLL_CRUD_Terms|null
	 */
	public $terms;

	/**
	 * @var Request
	 */
	public $request;

	/**
	 * Constructor.
	 *
	 * @since 1.2
	 *
	 * @param PLL_Links_Model $links_model Links Model.
	 */
	public function __construct( PLL_Links_Model &$links_model ) {
		$this->capabilities = new Capabilities();
		$this->links_model  = &$links_model;
		$this->model        = &$links_model->model;
		$this->options      = $this->model->options;
		$this->request      = new Request( $this->model );

		$GLOBALS['l10n_unloaded']['pll_string'] = true; // Short-circuit _load_textdomain_just_in_time() for 'pll_string' domain in WP 4.6+

		add_action( 'widgets_init', array( $this, 'widgets_init' ) );

		// User defined strings translations
		add_action( 'pll_language_defined', array( $this, 'load_strings_translations' ), 5 );
		add_action( 'change_locale', array( $this, 'load_strings_translations' ) ); // Since WP 4.7
		add_action( 'personal_options_update', array( $this, 'load_strings_translations' ), 1, 0 ); // Before WP, for confirmation request when changing the user email.
		add_action( 'lostpassword_post', array( $this, 'load_strings_translations' ), 10, 0 ); // Password reset email.
		// Switch_to_blog
		add_action( 'switch_blog', array( $this, 'switch_blog' ), 10, 2 );
	}

	/**
	 * Instantiates classes reacting to CRUD operations on posts and terms,
	 * only when at least one language is defined.
	 *
	 * @since 2.6
	 *
	 * @return void
	 */
	public function init() {
		if ( $this->model->has_languages() ) {
			$this->posts = new PLL_CRUD_Posts( $this );
			$this->terms = new PLL_CRUD_Terms( $this );

			// WordPress options.
			new PLL_Translate_Option( 'blogname', array(), array( 'context' => 'WordPress' ) );
			new PLL_Translate_Option( 'blogdescription', array(), array( 'context' => 'WordPress' ) );
			new PLL_Translate_Option( 'date_format', array(), array( 'context' => 'WordPress' ) );
			new PLL_Translate_Option( 'time_format', array(), array( 'context' => 'WordPress' ) );
		}
	}

	/**
	 * Registers our widgets
	 *
	 * @since 0.1
	 *
	 * @return void
	 */
	public function widgets_init() {
		register_widget( new Widgets\Languages( $this ) );

		// Overwrites the calendar widget to filter posts by language
		if ( ! defined( 'PLL_WIDGET_CALENDAR' ) || PLL_WIDGET_CALENDAR ) {
			unregister_widget( WP_Widget_Calendar::class );
			register_widget( Widgets\Calendar::class );
		}
	}

	/**
	 * Loads user defined strings translations
	 *
	 * @since 1.2
	 * @since 2.1.3 $locale parameter added.
	 *
	 * @param string $locale Language locale or slug. Defaults to current locale.
	 * @return void
	 */
	public function load_strings_translations( $locale = '' ) {
		if ( empty( $locale ) ) {
			$locale = ( is_admin() && ! Polylang::is_ajax_on_front() ) ? get_user_locale() : get_locale();
		}

		$language = $this->model->get_language( $locale );

		if ( ! empty( $language ) ) {
			$mo = new PLL_MO();
			$mo->import_from_db( $language );
			$GLOBALS['l10n']['pll_string'] = &$mo;
		} else {
			unset( $GLOBALS['l10n']['pll_string'] );
		}
	}

	/**
	 * Resets some variables when the blog is switched.
	 * Applied only if Polylang is active on the new blog.
	 *
	 * @since 1.5.1
	 *
	 * @param int $new_blog_id  New blog ID.
	 * @param int $prev_blog_id Previous blog ID.
	 * @return void
	 */
	public function switch_blog( $new_blog_id, $prev_blog_id ) {
		if ( (int) $new_blog_id === (int) $prev_blog_id ) {
			// Do nothing if same blog.
			return;
		}

		$this->links_model->remove_filters();

		if ( $this->is_active_on_current_site() ) {
			$this->links_model = $this->model->get_links_model();
		}
	}

	/**
	 * Checks if Polylang is active on the current blog (useful when the blog is switched).
	 *
	 * @since 3.5.2
	 *
	 * @return bool
	 */
	protected function is_active_on_current_site(): bool {
		return pll_is_plugin_active( POLYLANG_BASENAME ) && ! empty( $this->options['version'] );
	}

	/**
	 * Check if the customize menu should be removed or not.
	 *
	 * @since 3.2
	 *
	 * @return bool True if it should be removed, false otherwise.
	 */
	public function should_customize_menu_be_removed() {
		// Exit if a block theme isn't activated.
		if ( ! function_exists( 'wp_is_block_theme' ) || ! wp_is_block_theme() ) {
			return false;
		}

		return ! $this->is_customize_register_hooked();
	}

	/**
	 * Tells whether or not Polylang or third party callbacks are hooked to `customize_register`.
	 *
	 * @since 3.4.3
	 *
	 * @global $wp_filter
	 *
	 * @return bool True if Polylang's callbacks are hooked, false otherwise.
	 */
	protected function is_customize_register_hooked() {
		global $wp_filter;

		if ( empty( $wp_filter['customize_register'] ) || ! $wp_filter['customize_register'] instanceof WP_Hook ) {
			return false;
		}

		/*
		 * 'customize_register' is hooked by:
		 * @see PLL_Nav_Menu::create_nav_menu_locations()
		 * @see PLL_Frontend_Static_Pages::filter_customizer()
		 */
		$floor = 0;
		if ( ! empty( $this->nav_menu ) && (bool) $wp_filter['customize_register']->has_filter( 'customize_register', array( $this->nav_menu, 'create_nav_menu_locations' ) ) ) {
			++$floor;
		}

		if ( ! empty( $this->static_pages ) && (bool) $wp_filter['customize_register']->has_filter( 'customize_register', array( $this->static_pages, 'filter_customizer' ) ) ) {
			++$floor;
		}

		$count = array_sum( array_map( 'count', $wp_filter['customize_register']->callbacks ) );

		return $count > $floor;
	}

	/**
	 * Returns the Polylang admin pictogram as inline SVG or a menu icon data URI.
	 *
	 * Two admin contexts:
	 * - Side menu (`add_menu_page()`): default `$base64 = true`. WordPress outputs a base64
	 *   data URI on `div.wp-menu-image` and recolors `fill="…"` via wp-admin/js/svg-painter.js.
	 * - Admin bar: `$base64 = false`, then wrap the returned SVG in `.ab-icon`. Uses
	 *   `fill="currentColor"` so it follows admin bar link colors (dashicon-like hover/active).
	 *
	 * Keep fills as solid shapes (no `fill="none"` / strokes) for menu compatibility with svg-painter.
	 *
	 * @since 4.0
	 *
	 * @param bool $base64 Optional. True for `data:image/svg+xml;base64,…` (menu). False for raw SVG XML. Default true.
	 * @return string Base64 data URI when `$base64` is true, otherwise SVG markup.
	 */
	public function get_pll_pictogram( $base64 = true ) {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="-7 0 60 60" fill="currentColor" aria-hidden="true">
					<path fill-rule="evenodd" d="M29.1 58.06C13.85 58.06 1.47 45.69 1.47 30.43S13.85 2.81 29.1 2.81Z M29.1 12.02C18.93 12.02 10.68 20.26 10.68 30.43S18.93 48.85 29.1 48.85Z"/>
					<path d="m 29.101562,12.017578 v 23.753906 c 0.0019,-2.42e-4 0.0059,13.078125 0.0059,13.078125 0.57,0 1.133359,-0.03203 1.693359,-0.08203 6.59,-0.6 12.177969,-4.666953 14.917969,-10.376953 -0.41,0.05 -0.841484,0.07031 -1.271484,0.07031 -3.997551,-10e-7 -7.521719,-1.978784 -9.66211,-5.015626 2.167571,-1.657357 3.743639,-4.04503 4.353516,-6.802734 4.07,1.75 6.960156,5.705234 7.160156,10.365234 0.79,-2.049999 1.21875,-4.260078 1.21875,-6.580078 0,-6.27 -3.126015,-11.798906 -7.916016,-15.128906 -2.98,-2.07 -6.599999,-3.28125 -10.5,-3.28125 z"/>
					<path fill-rule="evenodd" d="m 26.61625,22.27 c 0,-5.213332 -7.82,-5.213332 -7.82,0 0,5.213332 7.82,5.213332 7.82,0 z"/>
				</svg>';

		if ( ! $base64 ) {
			return $svg;
		}

		// Admin menu icons must use this prefix; WordPress recolors fills via wp-admin/js/svg-painter.js.
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}
}
