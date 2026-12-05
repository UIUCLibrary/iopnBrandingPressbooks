<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @package IopnBrandingPressbooks
 */

namespace IopnBrandingPressbooks\Render;

use IopnBrandingPressbooks\Http\CampusFooter;
use IopnBrandingPressbooks\LinkListParser;
use IopnBrandingPressbooks\Settings;

/**
 * The values the header and footer templates render, and the decision about
 * whether they render on the current request at all.
 *
 * The same settings serve the whole network, but the site name and the
 * "use the site's own title" option resolve per blog, so every book site
 * still names itself.
 */
final class Branding {

	/**
	 * The branding for the current request.
	 *
	 * Returns null when the header and footer must not render: the branding
	 * is turned off, the page is not a public one, or the request asks for
	 * content only (`?content_only=1`, which Pressbooks uses for exports and
	 * link checking).
	 *
	 * @return array|null
	 */
	public static function current(): ?array {
		if ( ! self::applies() ) {
			return null;
		}

		return self::build();
	}

	/**
	 * Whether the header and footer belong on this request.
	 *
	 * @return bool
	 */
	public static function applies(): bool {
		// Pressbooks' own content-only mode: no chrome, just the book.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display switch.
		if ( function_exists( 'pb_is_content_only' ) ? pb_is_content_only() : ! empty( $_GET['content_only'] ) ) {
			return false;
		}

		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return false;
		}

		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return false;
		}

		if ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) {
			return false;
		}

		if ( is_feed() || is_robots() || is_trackback() ) {
			return false;
		}

		// Preview screens are not public pages.
		if ( is_preview() ) {
			return false;
		}

		if ( Settings::MODE_NONE === Settings::mode_for_theme( get_stylesheet() ) ) {
			return false;
		}

		// A book the author has not made public keeps its own theme, unadorned.
		if ( ! self::is_public() && ! Settings::get( 'showOnPrivate' ) ) {
			return false;
		}

		/**
		 * Filter whether the branding renders on the current request.
		 *
		 * @param bool $applies Whether the header and footer render.
		 */
		return (bool) apply_filters( 'iopn_branding_pressbooks_applies', true );
	}

	/**
	 * The data the templates render.
	 *
	 * @return array<string, mixed>
	 */
	public static function build(): array {
		$use_library = (bool) Settings::get( 'useLibraryContact' );
		$contact     = self::contact( $use_library );
		$mode        = Settings::mode_for_theme( get_stylesheet() );

		return [
			'mode'              => $mode,
			'siteName'          => self::site_name( $use_library ),
			'siteUrl'           => $use_library ? Settings::LIBRARY_SITE_URL : (string) Settings::get( 'siteUrl' ),
			'siteMarkUrl'       => Settings::get( 'showSiteMark' ) ? Settings::asset_url( 'assets/images/iopn-wordmark-color.svg' ) : null,
			'primaryUnitName'   => (string) Settings::get( 'primaryUnitName' ),
			'primaryUnitUrl'    => (string) Settings::get( 'primaryUnitUrl' ),
			'useLibraryContact' => $use_library,
			'contact'           => $contact,
			'address'           => $contact['address'],
			'email'             => $contact['email'],
			'phone'             => $contact['phone'],
			'phoneHref'         => (string) preg_replace( '/[^\d+]/', '', $contact['phone'] ),
			'contactUrl'        => $use_library ? Settings::LIBRARY_CONTACT_URL : '',
			'socialLinks'       => LinkListParser::parse_links( (string) Settings::get( 'socialLinks' ) ),
			'footerSections'    => LinkListParser::parse_sections( (string) Settings::get( 'footerLinks' ) ),
			'cookieConsent'     => (bool) Settings::get( 'cookieConsent' ),
			'utmSource'         => Settings::UTM_SOURCE,
			'illinoisHeaderUrl' => CampusFooter::with_utm( Settings::ILLINOIS_URL, Settings::UTM_SOURCE, 'header' ),
			'illinoisFooterUrl' => CampusFooter::with_utm( Settings::ILLINOIS_URL, Settings::UTM_SOURCE, 'footer' ),
			'staticThemes'      => Settings::parse_theme_list( (string) Settings::get( 'staticThemes' ) ),
		];
	}

	/**
	 * The footer's site name: the Library's own while its details are shown.
	 *
	 * @param bool $use_library Whether the Library's own detail are shown.
	 * @return string
	 */
	private static function site_name( bool $use_library ): string {
		if ( $use_library ) {
			return Settings::LIBRARY_SITE_NAME;
		}

		if ( Settings::get( 'useSiteTitle' ) ) {
			$title = wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES );
			if ( '' !== trim( $title ) ) {
				return $title;
			}
		}

		return (string) Settings::get( 'siteName' );
	}

	/**
	 * The footer's contact details.
	 *
	 * The "University Library" source swaps in the Library's own address and
	 * telephone number; "custom" uses the entered details.
	 *
	 * @param bool $use_library Whether the Library's own details are shown.
	 * @return array{address: string, email: string, phone: string}
	 */
	private static function contact( bool $use_library ): array {
		if ( $use_library ) {
			return [
				'address' => Settings::LIBRARY_ADDRESS,
				'email'   => '',
				'phone'   => Settings::LIBRARY_PHONE,
			];
		}

		return [
			'address' => (string) Settings::get( 'contactAddress' ),
			'email'   => (string) Settings::get( 'contactEmail' ),
			'phone'   => (string) Settings::get( 'contactPhone' ),
		];
	}

	/**
	 * Whether the current book may be shown to the public.
	 *
	 * @return bool
	 */
	private static function is_public(): bool {
		// On the root publishing site there is no book of its own to hide.
		if ( function_exists( 'is_main_site' ) && is_main_site() ) {
			return true;
		}

		return '0' !== (string) get_option( 'blog_public', '1' );
	}

	/**
	 * The favicon links for the chosen icon.
	 *
	 * @return string
	 */
	public static function favicon_links(): string {
		switch ( Settings::get( 'favicon' ) ) {
			case Settings::FAVICON_ILLINOIS:
				return apply_filters(
					'iopn_branding_pressbooks_favicon_illinois',
					sprintf(
						'<link rel="icon" href="%1$s" sizes="any"><link rel="icon" href="%2$s" type="image/svg+xml">',
						esc_url( Settings::FAVICON_ILLINOIS_ICO ),
						esc_url( Settings::FAVICON_ILLINOIS_SVG )
					)
				);
			case Settings::FAVICON_IOPN:
				return apply_filters(
					'iopn_branding_pressbooks_favicon_iopn',
					sprintf(
						'<link rel="icon" href="%s" type="image/png" sizes="32x32">',
						esc_url( Settings::asset_url( 'assets/images/iopn-favicon-32x32.png' ) )
					)
				);
		}

		return '';
	}
}
