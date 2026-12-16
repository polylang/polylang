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
	private const SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="-7 0 60 60" fill="currentColor" aria-hidden="true">
							<path fill-rule="evenodd" d="M29.1 58.06C13.85 58.06 1.47 45.69 1.47 30.43S13.85 2.81 29.1 2.81Z M29.1 12.02C18.93 12.02 10.68 20.26 10.68 30.43S18.93 48.85 29.1 48.85Z"/>
							<path d="m 29.101562,12.017578 v 23.753906 c 0.0019,-2.42e-4 0.0059,13.078125 0.0059,13.078125 0.57,0 1.133359,-0.03203 1.693359,-0.08203 6.59,-0.6 12.177969,-4.666953 14.917969,-10.376953 -0.41,0.05 -0.841484,0.07031 -1.271484,0.07031 -3.997551,-10e-7 -7.521719,-1.978784 -9.66211,-5.015626 2.167571,-1.657357 3.743639,-4.04503 4.353516,-6.802734 4.07,1.75 6.960156,5.705234 7.160156,10.365234 0.79,-2.049999 1.21875,-4.260078 1.21875,-6.580078 0,-6.27 -3.126015,-11.798906 -7.916016,-15.128906 -2.98,-2.07 -6.599999,-3.28125 -10.5,-3.28125 z"/>
							<path fill-rule="evenodd" d="m 26.61625,22.27 c 0,-5.213332 -7.82,-5.213332 -7.82,0 0,5.213332 7.82,5.213332 7.82,0 z"/>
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
