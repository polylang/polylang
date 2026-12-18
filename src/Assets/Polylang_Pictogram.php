<?php
/**
 * @package Polylang
 */

namespace WP_Syntex\Polylang\Assets;

/**
 * Polylang brand pictogram for the WordPress admin (hardcoded SVG, no filesystem read).
 *
 * @since 4.0
 */
final class Polylang_Pictogram {

	/**
	 * Inline SVG markup shared by admin contexts.
	 *
	 * @var string
	 */
	private const SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="1.47 2.81 46.05 55.25" aria-hidden="true">
							<path fill-rule="evenodd" d="M29.1 58.06a27.625 27.625 0 0 1 0-55.25zm0-46.04a18.415 18.415 0 0 0 0 36.83z"/>
							<path d="M29.1 12.02v23.75l.01 13.08c.57 0 1.13-.03 1.69-.08 6.59-.6 12.18-4.67 14.92-10.38a11.79 11.79 0 0 1-10.93-4.95 11.77 11.77 0 0 0 4.35-6.8c4.07 1.75 6.96 5.7 7.16 10.37.79-2.05 1.22-4.26 1.22-6.58 0-6.27-3.13-11.8-7.92-15.13a18.34 18.34 0 0 0-10.5-3.28M26.616 22.27a3.91 3.91 0 1 0-7.82 0 3.91 3.91 0 1 0 7.82 0"/>
						</svg>';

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
		return '<span class="ab-icon">' . self::SVG . '</span>';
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
		return 'data:image/svg+xml;base64,' . base64_encode( self::SVG );
	}
}
