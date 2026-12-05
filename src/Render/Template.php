<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @package IopnBrandingPressbooks
 */

namespace IopnBrandingPressbooks\Render;

/**
 * Loads the plugin's templates.
 *
 * Kept separate from Settings so the templates stay renderable in isolation,
 * including from the test harness.
 */
final class Template {

	/**
	 * Render a template and return its markup.
	 *
	 * @param string               $name Template file name without the extension.
	 * @param array<string, mixed> $vars Variables in the template's scope.
	 * @return string
	 */
	public static function render( string $name, array $vars = [] ): string {
		$path = IOPN_BRANDING_PRESSBOOKS_DIR . 'templates/' . $name . '.php';
		if ( ! is_readable( $path ) ) {
			return '';
		}

		// phpcs:ignore WordPress.PHP.DontExtract.extract_extract -- templates are internal, self-contained and documented.
		extract( $vars, EXTR_SKIP );

		ob_start();
		include $path;
		return (string) ob_get_clean();
	}
}
