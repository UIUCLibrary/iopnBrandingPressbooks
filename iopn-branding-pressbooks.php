<?php
/**
 * Plugin Name:       IOPN Branding
 * Plugin URI:        https://github.com/UIUCLibrary/iopnBrandingPressbooks
 * Description:       Adds the University of Illinois header and footer to every public book site, whatever theme the book uses, with the same settings for the whole network.
 * Version:           3.5.0.0
 * Requires at least: 7.1.5
 * Requires PHP:      8.3
 * Requires Plugins:  pressbooks
 * Network:           true
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Author:            University of Illinois Library
 * Author URI:        https://www.library.illinois.edu/
 * Text Domain:       iopn-branding-pressbooks
 * Domain Path:       /languages
 *
 * @package IopnBrandingPressbooks
 */

/*
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 */

namespace IopnBrandingPressbooks;

use IopnBrandingPressbooks\Admin\SettingsPage;
use IopnBrandingPressbooks\Render\Assets;
use IopnBrandingPressbooks\Render\OutputBuffer;

defined( 'ABSPATH' ) || exit;

define( 'IOPN_BRANDING_PRESSBOOKS_FILE', __FILE__ );
define( 'IOPN_BRANDING_PRESSBOOKS_DIR', plugin_dir_path( __FILE__ ) );
define( 'IOPN_BRANDING_PRESSBOOKS_VERSION', '3.5.0.0' );

/**
 * Load a class.
 *
 * The plugin is small and namespaced, so a plain require keeps it readable
 * without a build step or a Composer dependency a site administrator would
 * have to install alongside it.
 *
 * @param string $class Fully-qualified class name.
 * @return void
 */
function autoload( string $class ): void {
	$prefix = __NAMESPACE__ . '\\';

	if ( 0 !== strpos( $class, $prefix ) ) {
		return;
	}

	$relative = substr( $class, strlen( $prefix ) );
	$path     = IOPN_BRANDING_PRESSBOOKS_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';

	if ( is_readable( $path ) ) {
		require_once $path;
	}
}

spl_autoload_register( __NAMESPACE__ . '\\autoload' );

/*
 * Only touch front-end output when Pressbooks is running. Evaluating these at
 * hook time rather than load time means the plugin never buffers a page on a
 * site where Pressbooks has been deactivated.
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( class_exists( '\Pressbooks\Book' ) ) {
			OutputBuffer::start();
		}
	}
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		if ( class_exists( '\Pressbooks\Book' ) ) {
			Assets::enqueue();
		}
	}
);

add_action( 'wp_head', [ Assets::class, 'print_favicon' ], 20 );

// Network Admin → Settings → IOPN Branding. admin_init runs in Network Admin too.
add_action( 'network_admin_menu', [ SettingsPage::class, 'register' ] );
add_action( 'admin_init', [ SettingsPage::class, 'register_fields' ] );
add_action( 'admin_init', [ SettingsPage::class, 'save' ] );

// Translate the plugin, when translations are shipped alongside it.
add_action(
	'init',
	static function (): void {
		load_plugin_textdomain( 'iopn-branding-pressbooks', false, dirname( plugin_basename( IOPN_BRANDING_PRESSBOOKS_FILE ) ) . '/languages' );
	}
);

/**
 * Refuse to activate anywhere but a network.
 *
 * One settings screen configures every book site, so the plugin has to be
 * network-activated to do anything at all.
 *
 * @param bool $network_wide Whether the activation is network-wide.
 * @return void
 */
function activate( $network_wide ): void {
	if ( $network_wide ) {
		return;
	}

	deactivate_plugins( plugin_basename( IOPN_BRANDING_PRESSBOOKS_FILE ) );

	wp_die(
		esc_html__( 'IOPN Branding configures one header and footer for every book site, so it has to be network activated.', 'iopn-branding-pressbooks' ),
		esc_html__( 'IOPN Branding', 'iopn-branding-pressbooks' ),
		[ 'back_link' => true ]
	);
}

register_activation_hook( __FILE__, __NAMESPACE__ . '\\activate' );
