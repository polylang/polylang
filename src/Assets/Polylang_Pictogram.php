<?php
/**
 * @package Polylang
 */

namespace WP_Syntex\Polylang\Assets;

/**
 * Polylang brand pictogram for the WordPress admin.
 *
 * Reads the SVG from disk (no hardcoded markup).
 *
 * @since 4.0
 */
final class Polylang_Pictogram {

	/**
	 * Absolute path to the pictogram SVG file.
	 *
	 * @var string
	 */
	private const FILE_PATH = \POLYLANG_ROOT_DIR . '/src/Assets/icons/polylang-pictogram.svg';

	/**
	 * Prevents instantiation; use static methods only.
	 */
	private function __construct() {}

	/**
	 * Returns admin bar markup for the language filter root item (`flag` property).
	 *
	 * Wraps the pictogram in `.ab-icon` so it follows admin bar link colors (`fill="currentColor"`).
	 *
	 * @since 4.0
	 *
	 * @return string HTML: `<span class="ab-icon">` + SVG + `</span>`.
	 */
	public static function get_svg(): string {
		return '<span class="ab-icon">' . self::get_markup() . '</span>';
	}

	/**
	 * Returns a base64 data URI for `add_menu_page()` menu icons.
	 *
	 * WordPress recolors fills via wp-admin/js/svg-painter.js. Keep solid fills in the SVG
	 * (no `fill="none"` / strokes) for menu compatibility.
	 *
	 * @since 4.0
	 *
	 * @return string `data:image/svg+xml;base64,…`
	 */
	public static function get_base64(): string {
		return 'data:image/svg+xml;base64,' . base64_encode( self::get_markup() );
	}

	/**
	 * Reads the SVG file contents.
	 *
	 * @since 4.0
	 *
	 * @return string SVG markup, or an empty string if the file cannot be read.
	 */
	private static function get_markup(): string {
		$svg = file_get_contents( self::FILE_PATH ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents

		return is_string( $svg ) ? $svg : '';
	}
}
