<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * The tests run against the real classes with the handful of WordPress
 * functions they call stubbed below, so no WordPress install is needed.
 */

define( 'IOPN_BRANDING_PRESSBOOKS_FILE', dirname( __DIR__ ) . '/iopn-branding-pressbooks.php' );
define( 'IOPN_BRANDING_PRESSBOOKS_DIR', dirname( __DIR__ ) . '/' );
define( 'IOPN_BRANDING_PRESSBOOKS_VERSION', '3.5.0.0' );

if ( ! defined( 'DAY_IN_SECONDS' ) ) {
	define( 'DAY_IN_SECONDS', 86400 );
	define( 'HOUR_IN_SECONDS', 3600 );
}

spl_autoload_register(
	static function ( $class ) {
		$prefix = 'IopnBrandingPressbooks\\';
		if ( 0 !== strncmp( $class, $prefix, strlen( $prefix ) ) ) {
			return;
		}
		$path = dirname( __DIR__ ) . '/src/' . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
		if ( is_file( $path ) ) {
			require $path;
		}
	}
);

/** Network option storage. */
$GLOBALS['iopn_test_options'] = [];

function get_site_option( $name, $default = false ) {
	return $GLOBALS['iopn_test_options'][ $name ] ?? $default;
}

function update_site_option( $name, $value ) {
	$GLOBALS['iopn_test_options'][ $name ] = $value;
	return true;
}

function is_email( $email ) {
	return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
}

function plugins_url( $path, $file = '' ) {
	return 'https://example.org/wp-content/plugins/iopn-branding-pressbooks/' . ltrim( $path, '/' );
}

function esc_url( $url ) {
	return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function __( $text, $domain = '' ) {
	return $text;
}

function esc_html__( $text, $domain = '' ) {
	return esc_html( $text );
}

function esc_attr__( $text, $domain = '' ) {
	return esc_attr( $text );
}

function esc_html_e( $text, $domain = '' ) {
	echo esc_html( $text );
}

function esc_attr_e( $text, $domain = '' ) {
	echo esc_attr( $text );
}

function esc_url_e( $text, $domain = '' ) {
	echo esc_url( $text );
}

function get_stylesheet() {
	return $GLOBALS['iopn_test_stylesheet'] ?? 'pressbooks-book';
}

function get_bloginfo( $show = 'name' ) {
	return $GLOBALS['iopn_test_blogname'] ?? 'Test Book';
}

function wp_specialchars_decode( $text, $quote = 'ENT_NOQUOTES' ) {
	return htmlspecialchars_decode( (string) $text, ENT_QUOTES );
}

function add_query_arg( $args, $url ) {
	return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . http_build_query( $args );
}

function wp_strip_all_tags( $text ) {
	return trim( strip_tags( (string) $text ) );
}

function apply_filters( $hook, $value ) {
	return $value;
}

function get_option( $name, $default = false ) {
	return $default;
}

function is_main_site() {
	return false;
}

$failures   = 0;
$assertions = 0;

function assertSame( $expected, $actual, $message ) {
	global $failures, $assertions;
	$assertions++;
	if ( $expected !== $actual ) {
		$failures++;
		fwrite( STDERR, sprintf(
			"FAIL: %s\n  expected: %s\n  actual:   %s\n",
			$message,
			var_export( $expected, true ),
			var_export( $actual, true )
		) );
	}
}

function assertTrue( $actual, $message ) {
	assertSame( true, (bool) $actual, $message );
}

function assertContains( $needle, $haystack, $message ) {
	global $failures, $assertions;
	$assertions++;
	if ( false === strpos( (string) $haystack, (string) $needle ) ) {
		$failures++;
		fwrite( STDERR, sprintf( "FAIL: %s\n  %s not found in output\n", $message, var_export( $needle, true ) ) );
	}
}

function assertNotContains( $needle, $haystack, $message ) {
	global $failures, $assertions;
	$assertions++;
	if ( false !== strpos( (string) $haystack, (string) $needle ) ) {
		$failures++;
		fwrite( STDERR, sprintf( "FAIL: %s\n  %s unexpectedly found in output\n", $message, var_export( $needle, true ) ) );
	}
}

function finish() {
	global $failures, $assertions;
	if ( $failures > 0 ) {
		fwrite( STDERR, sprintf( "%d of %d assertions failed.\n", $failures, $assertions ) );
		exit( 1 );
	}
	printf( "%d assertions passed.\n", $assertions );
}
