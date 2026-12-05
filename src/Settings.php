<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @package IopnBrandingPressbooks
 */

namespace IopnBrandingPressbooks;

/**
 * The plugin's settings: defaults, validation, and how saved values turn into
 * what the header and footer render.
 *
 * Values live in a single network option so one configuration covers every
 * book site on the network, which is what "the university header and footer
 * on all of our sites" means.
 */
final class Settings {

	/** The network option the whole configuration is stored in. */
	public const OPTION = 'iopn_branding_pressbooks';

	public const MODE_TOOLKIT = 'toolkit';
	public const MODE_STATIC  = 'static';
	public const MODE_NONE    = 'none';
	public const MODES        = [ self::MODE_TOOLKIT, self::MODE_STATIC, self::MODE_NONE ];

	public const FAVICON_ILLINOIS = 'illinois';
	public const FAVICON_IOPN     = 'iopn';
	public const FAVICON_NONE     = 'none';
	public const FAVICONS         = [ self::FAVICON_ILLINOIS, self::FAVICON_IOPN, self::FAVICON_NONE ];

	public const CONTACT_LIBRARY = 'library';
	public const CONTACT_CUSTOM  = 'custom';
	public const CONTACT_SOURCES = [ self::CONTACT_LIBRARY, self::CONTACT_CUSTOM ];

	/** Sent as utm_source with links back to illinois.edu, as the Toolkit components do. */
	public const UTM_SOURCE = 'IOPN';

	public const ILLINOIS_URL          = 'https://illinois.edu/';
	public const TOOLKIT_BASE_URL      = 'https://cdn.toolkit.illinois.edu';
	public const TOOLKIT_MAJOR_VERSION = '3';

	public const FAVICON_ILLINOIS_ICO = 'https://cdn.brand.illinois.edu/favicon.ico';
	public const FAVICON_ILLINOIS_SVG = 'https://cdn.brand.illinois.edu/favicon.svg';

	/** The Library's own footer details, matching library.illinois.edu. */
	public const LIBRARY_ADDRESS   = "1408 W. Gregory Dr.\nUrbana, IL 61801";
	public const LIBRARY_PHONE     = '217-333-2290';
	public const LIBRARY_SITE_NAME = 'Main Library Information';
	public const LIBRARY_SITE_URL  = 'https://www.library.illinois.edu/';
	public const LIBRARY_CONTACT_URL = 'https://www.library.illinois.edu/ask-us/';

	/** The Library's own social accounts, as library.illinois.edu lists them. */
	public const LIBRARY_SOCIAL_LINKS = <<<'LINKS'
Facebook | https://www.facebook.com/uillinoislibrary
Instagram | https://www.instagram.com/uillinoislibrary/
TikTok | https://www.tiktok.com/@uillinoislibrary
Reddit | https://www.reddit.com/user/UIllinoisLibrary
LINKS;

	/** The IOPN footer columns, pre-filled so the network works out of the box. */
	public const DEFAULT_FOOTER_LINKS = <<<'LINKS'
# About
About IOPN | https://iopn.library.illinois.edu/iopn-mission/
Advisory Board | https://iopn.library.illinois.edu/advisory-board/
Policies | https://iopn.library.illinois.edu/policies/
IOPN News | https://iopn.library.illinois.edu/news/
Contact | https://iopn.library.illinois.edu/contact/
Accessibility | https://iopn.library.illinois.edu/policies/#accessibility
# Publishing Without Walls
About PWW | https://iopn.library.illinois.edu/publishing-without-wallscatalog
PWW Catalog | https://iopn.library.illinois.edu/books/pww/catalog
AFRO-PWW Project | https://pww.afro.illinois.edu
# Windsor & Downs
About Windsor and Downs | https://iopn.library.illinois.edu/windsor-downs-press/
Windsor and Downs Catalog | https://iopn.library.illinois.edu/books/windsor-downs/catalog
# IOPN Journals
About IOPN Journals | https://iopn.library.illinois.edu/iopn-journals/
IOPN Journals Catalog | https://iopn.library.illinois.edu/journals/
LINKS;

	/**
	 * Default values keyed by setting name.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return [
			'brandMode'       => self::MODE_TOOLKIT,
			// Themes that set html { font-size: 62.5% } shrink the Toolkit's rem-based text.
			'staticThemes'    => 'centerrow, centerrow-left, centerrow-right, centre, minimal, simple, newspaper, historical',
			'useSiteTitle'    => false,
			'siteName'        => 'Illinois Open Publishing Network',
			'siteUrl'         => 'https://iopn.library.illinois.edu/',
			'showSiteMark'    => true,
			'primaryUnitName' => 'University Library',
			'primaryUnitUrl'  => 'https://www.library.illinois.edu/',
			'footerLinks'     => self::DEFAULT_FOOTER_LINKS,
			'contactSource'   => self::CONTACT_LIBRARY,
			'contactAddress'  => self::LIBRARY_ADDRESS,
			'contactEmail'    => '',
			'contactPhone'    => self::LIBRARY_PHONE,
			'socialLinks'     => self::LIBRARY_SOCIAL_LINKS,
			'cookieConsent'   => true,
			'favicon'         => self::FAVICON_ILLINOIS,
			'showOnPrivate'   => false,
		];
	}

	/** @return array<string, string[]> */
	private static function enums(): array {
		return [
			'brandMode'     => self::MODES,
			'favicon'       => self::FAVICONS,
			'contactSource' => self::CONTACT_SOURCES,
		];
	}

	/** @return string[] */
	public static function booleans(): array {
		return [ 'useSiteTitle', 'showSiteMark', 'cookieConsent', 'showOnPrivate' ];
	}

	/**
	 * Read one setting, falling back to the default.
	 *
	 * @param string $name Setting name.
	 * @return mixed
	 */
	public static function get( string $name ) {
		if ( 'useLibraryContact' === $name ) {
			return self::CONTACT_LIBRARY === self::get( 'contactSource' );
		}

		$defaults = self::defaults();
		if ( ! array_key_exists( $name, $defaults ) ) {
			return null;
		}

		$saved = self::stored();
		$value = array_key_exists( $name, $saved ) ? $saved[ $name ] : $defaults[ $name ];

		return self::normalise( $name, $value );
	}

	/**
	 * Every setting, defaulted, in the order the form shows them.
	 *
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		$values = [];
		foreach ( array_keys( self::defaults() ) as $name ) {
			$values[ $name ] = self::get( $name );
		}
		return $values;
	}

	/**
	 * Validate and save a complete settings array.
	 *
	 * This is the `sanitize_callback` for `register_setting`, so it runs on
	 * every save. It never trusts its input: unknown keys are dropped, enums
	 * are checked against their list, and anything invalid falls back to the
	 * previous value rather than reaching a public page.
	 *
	 * @param mixed $input Raw request value.
	 * @return array<string, mixed> The value to store.
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : [];
		$previous = self::all();
		$clean    = [];

		foreach ( self::defaults() as $name => $default ) {
			if ( in_array( $name, self::booleans(), true ) ) {
				// Unchecked checkboxes are absent from the request, so absence means false.
				$clean[ $name ] = ! empty( $input[ $name ] );
				continue;
			}

			$value = isset( $input[ $name ] ) && is_string( $input[ $name ] ) ? trim( $input[ $name ] ) : '';

			if ( isset( self::enums()[ $name ] ) ) {
				$clean[ $name ] = in_array( $value, self::enums()[ $name ], true ) ? $value : $previous[ $name ];
				continue;
			}

			if ( in_array( $name, [ 'siteUrl', 'primaryUnitUrl' ], true ) ) {
				$clean[ $name ] = LinkListParser::is_allowed_url( $value ) ? $value : $previous[ $name ];
				continue;
			}

			if ( 'contactEmail' === $name ) {
				$clean[ $name ] = '' === $value || is_email( $value ) ? $value : '';
				continue;
			}

			if ( 'footerLinks' === $name || 'socialLinks' === $name ) {
				// Parse with the same parser the footer renders with, so anything
				// the footer would silently drop is rejected at save time instead.
				$errors = [];
				if ( 'footerLinks' === $name ) {
					LinkListParser::parse_sections( $value, $errors );
				} else {
					LinkListParser::parse_links( $value, $errors );
				}
				$clean[ $name ] = $errors ? $previous[ $name ] : $value;
				continue;
			}

			if ( 'siteName' === $name && '' === $value ) {
				$clean[ $name ] = $previous[ $name ];
				continue;
			}

			$clean[ $name ] = $value;
		}

		return $clean;
	}

	/**
	 * The values exactly as stored, without defaults applied.
	 *
	 * @return array<string, mixed>
	 */
	private static function stored(): array {
		$stored = get_site_option( self::OPTION, [] );
		return is_array( $stored ) ? $stored : [];
	}

	/**
	 * How the current site's pages render the branding.
	 *
	 * Toolkit rendering falls back to hand-coded markup for themes listed in
	 * "static themes", because the Toolkit's rem-based sizes shrink under
	 * themes that reduce the root font size.
	 *
	 * @param string $theme_directory The active theme's directory name.
	 * @return string One of MODES.
	 */
	public static function mode_for_theme( string $theme_directory ): string {
		$mode = (string) self::get( 'brandMode' );
		if ( self::MODE_TOOLKIT === $mode && in_array( $theme_directory, self::parse_theme_list( (string) self::get( 'staticThemes' ) ), true ) ) {
			return self::MODE_STATIC;
		}
		return $mode;
	}

	/**
	 * Split a comma- and/or whitespace-separated theme list.
	 *
	 * @param string $value Raw list.
	 * @return string[]
	 */
	public static function parse_theme_list( string $value ): array {
		$themes = preg_split( '/[\s,]+/', $value );
		return array_values( array_filter( (array) $themes, 'strlen' ) );
	}

	/**
	 * A bundled asset's URL.
	 *
	 * @param string $relative Path inside the plugin, e.g. "assets/css/x.css".
	 * @return string
	 */
	public static function asset_url( string $relative ): string {
		return plugins_url( $relative, IOPN_BRANDING_PRESSBOOKS_FILE );
	}

	/**
	 * A bundled asset's cache-busting version: its modification time.
	 *
	 * @param string $relative Path inside the plugin.
	 * @return string|null
	 */
	public static function asset_version( string $relative ): ?string {
		$path = IOPN_BRANDING_PRESSBOOKS_DIR . $relative;
		$time = is_readable( $path ) ? filemtime( $path ) : false;
		return false === $time ? null : (string) $time;
	}

	/**
	 * Coerce a stored value to its setting's type.
	 *
	 * @param string $name  Setting name.
	 * @param mixed  $value Stored value.
	 * @return mixed
	 */
	private static function normalise( string $name, $value ) {
		if ( in_array( $name, self::booleans(), true ) ) {
			return (bool) $value;
		}

		$value = is_scalar( $value ) ? (string) $value : '';

		$allowed = self::enums()[ $name ] ?? null;
		if ( $allowed && ! in_array( $value, $allowed, true ) ) {
			return self::defaults()[ $name ];
		}

		return $value;
	}
}
