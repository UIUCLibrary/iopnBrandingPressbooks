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
 * The Toolkit stylesheet, the plugin's own stylesheet, and the favicon.
 *
 * The Toolkit bundle is the versioned file the campus brand site publishes
 * (cdn.toolkit.illinois.edu/3/toolkit.css and .js). It registers its
 * components on load, so a classic script tag is enough; the components then
 * upgrade the <ilw-footer> element the template has already printed. If the
 * bundle never loads, the <noscript> markup keeps the footer complete.
 */
final class Assets {

	public const TOOLKIT_HANDLE = 'iopn-branding-toolkit';
	public const STYLE_HANDLE   = 'iopn-branding';

	/**
	 * Queue the stylesheets and the script.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		$mode = Settings::mode_for_theme( get_stylesheet() );

		if ( Settings::MODE_TOOLKIT === $mode ) {
			wp_enqueue_style(
				self::TOOLKIT_HANDLE,
				Settings::TOOLKIT_BASE_URL . '/' . Settings::TOOLKIT_MAJOR_VERSION . '/toolkit.css',
				[],
				Settings::TOOLKIT_MAJOR_VERSION
			);

			wp_enqueue_script(
				self::TOOLKIT_HANDLE,
				Settings::TOOLKIT_BASE_URL . '/' . Settings::TOOLKIT_MAJOR_VERSION . '/toolkit.js',
				[],
				Settings::TOOLKIT_MAJOR_VERSION,
				[ 'strategy' => 'defer' ]
			);
		}

		wp_enqueue_style(
			self::STYLE_HANDLE,
			Settings::asset_url( 'assets/css/iopn-branding.css' ),
			Settings::MODE_TOOLKIT === $mode ? [ self::TOOLKIT_HANDLE ] : [],
			Settings::asset_version( 'assets/css/iopn-branding.css' )
		);
	}

	/**
	 * Print the chosen favicon.
	 *
	 * Printed after the theme's own <link rel="icon"> tags, where the later
	 * declaration wins, so the chosen icon replaces the theme's without
	 * suppressing the theme's other icon links.
	 *
	 * @return void
	 */
	public static function print_favicon(): void {
		$links = Branding::favicon_links();
		if ( '' !== $links ) {
			echo $links; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in favicon_links().
		}
	}
}
