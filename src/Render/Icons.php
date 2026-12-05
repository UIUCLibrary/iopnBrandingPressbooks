<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @package IopnBrandingPressbooks
 */

namespace IopnBrandingPressbooks\Render;

use IopnBrandingPressbooks\Settings;

/**
 * Inline versions of the university marks.
 *
 * Inlining rather than linking keeps the header and footer intact while the
 * page is still loading and under a Content Security Policy that restricts
 * images. The paths come from the Illinois Web Toolkit (MIT) and ship with
 * the plugin, so nothing is fetched at render time and the artwork has a
 * single source: assets/images/.
 */
final class Icons {

	/**
	 * The Block I, coloured through CSS custom properties.
	 *
	 * @return string
	 */
	public static function block_i(): string {
		return '<svg class="iopn-brand__block-i-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 34.67" aria-hidden="true" focusable="false">'
			. '<path class="iopn-brand__block-i-outline" d="M24 9.33V0H0v9.33h5.33v16H0v9.33h24v-9.33h-5.33v-16H24zm-5.33 17.34h4v6.67H1.33v-6.67h4c.74 0 1.33-.6 1.33-1.33v-16C6.67 8.6 6.07 8 5.33 8h-4V1.33h21.33V8h-4c-.74 0-1.33.6-1.33 1.33v16c0 .74.6 1.34 1.34 1.34z"/>'
			. '<path class="iopn-brand__block-i-fill" d="M18.67 8h4V1.33H1.33V8h4c.74 0 1.33.6 1.33 1.33v16c0 .74-.6 1.33-1.33 1.33h-4v6.67h21.33v-6.67h-4c-.74 0-1.33-.6-1.33-1.33v-16c0-.73.6-1.33 1.34-1.33z"/>'
			. '</svg>';
	}

	/**
	 * The "University of Illinois Urbana-Champaign" wordmark for the header.
	 *
	 * Path from the Illinois Web Toolkit's ilw-header (MIT). A single path
	 * filled with currentColor, so the enclosing link's hover colour
	 * recolours it. Distinct from the IOPN mark: this one is wide and thin
	 * (378.6 x 10.1) and sits beside the Block I, whereas the IOPN mark
	 * (350 x 102) is the site mark below the unit name.
	 *
	 * @return string
	 */
	public static function illinois_wordmark(): string {
		return '<svg class="iopn-brand__wordmark-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 378.6 10.1" aria-hidden="true" focusable="false" fill="currentColor">'
			. '<path d="' . self::illinois_wordmark_path() . '"/>'
			. '</svg>';
	}

	/**
	 * The Illinois wordmark path data, read from the bundled SVG.
	 *
	 * @return string
	 */
	private static function illinois_wordmark_path(): string {
		$path = IOPN_BRANDING_PRESSBOOKS_DIR . 'assets/images/illinois-wordmark.svg';
		if ( ! is_readable( $path ) ) {
			return '';
		}

		$markup = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled asset.

		if ( preg_match( '/<path\b[^>]*\bd="([^"]+)"/', $markup, $matches ) ) {
			return $matches[1];
		}

		return '';
	}

	/**
	 * The IOPN wordmark for dark backgrounds.
	 *
	 * The lettering in this variant is white.
	 *
	 * @return string
	 */
	public static function wordmark(): string {
		return self::svg( 'assets/images/iopn-wordmark-white.svg', 'iopn-brand__wordmark-svg' );
	}

	/**
	 * Read a bundled SVG and return it inline and decorative.
	 *
	 * The file is parsed only far enough to borrow its viewBox, the group's
	 * transform and its paths, so the markup follows the same conventions as
	 * block_i(). Each path keeps its own fill.
	 *
	 * @param string $relative Path inside the plugin.
	 * @param string $class    Class for the root element.
	 * @return string
	 */
	private static function svg( string $relative, string $class ): string {
		$path = IOPN_BRANDING_PRESSBOOKS_DIR . $relative;
		if ( ! is_readable( $path ) ) {
			return '';
		}

		$markup = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled asset.

		$view_box = '0 0 378.6 10.1';
		if ( preg_match( '/viewBox="([^"]+)"/', $markup, $matches ) ) {
			$view_box = $matches[1];
		}

		if ( ! preg_match( '/<g([^>]*)>(.*)<\/g>/s', $markup, $group ) || ! preg_match_all( '/<path\b[^>]*\/>/', $group[2], $paths ) ) {
			return '';
		}

		// The source files draw in Illustrator's y-up coordinates and rely on
		// the group's transform to flip them into the viewBox. Dropping the
		// wrapper without its transform renders the wordmark mirrored.
		$group_attrs = '';
		if ( preg_match( '/\btransform="([^"]+)"/', $group[1], $transform ) ) {
			$group_attrs = sprintf( ' transform="%s"', esc_attr( $transform[1] ) );
		}

		return sprintf(
			'<svg class="%1$s" xmlns="http://www.w3.org/2000/svg" viewBox="%2$s" aria-hidden="true" focusable="false"><g%4$s>%3$s</g></svg>',
			esc_attr( $class ),
			esc_attr( $view_box ),
			implode( '', $paths[0] ),
			$group_attrs
		);
	}
}
