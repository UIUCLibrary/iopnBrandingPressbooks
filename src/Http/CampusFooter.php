<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @package IopnBrandingPressbooks
 */

namespace IopnBrandingPressbooks\Http;

use IopnBrandingPressbooks\LinkListParser;

/**
 * The university's own footer contents: the link columns and legal links
 * below the unit's own section.
 *
 * Read from the brand site's JSON footer feed and cached in a transient, so
 * a slow or unreachable brand site never delays a book page. The fallback
 * below matches the brand's required links, so the footer is never missing
 * its legal row.
 */
final class CampusFooter {

	public const ENDPOINT = 'https://api.brand.illinois.edu/footer';

	/** How long a fetched feed is reused, in seconds. */
	public const CACHE_TTL = DAY_IN_SECONDS;

	/** Transient name of the cached feed. */
	public const TRANSIENT = 'iopn_branding_pressbooks_campus_footer';

	/** How long a failed fetch is remembered, so a broken endpoint is not retried on every page view. */
	public const FAILURE_TTL = HOUR_IN_SECONDS;

	/** The links the brand requires, used when the feed cannot be read. */
	public const FALLBACK_LEGAL = [
		'privacy'       => [
			'label' => 'Privacy',
			'href'  => 'https://www.vpaa.uillinois.edu/resources/policies/privacy',
		],
		'copyright'     => [
			'label' => 'Copyright',
			'href'  => 'https://www.illinois.edu/copyright',
		],
		'accessibility' => [
			'label' => 'Accessibility',
			'href'  => 'https://www.illinois.edu/resources/accessibility',
		],
	];

	/**
	 * The feed, cached.
	 *
	 * @return array{sections: array<int, array{label: string, links: array<int, array{label: string, href: string}>}>, legal: array<string, array{label: string, href: string}>}
	 */
	public static function get(): array {
		$cached = get_site_transient( self::TRANSIENT );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$response = wp_safe_remote_get(
			self::ENDPOINT,
			[
				'timeout'    => 3,
				'user-agent' => 'iopn-branding-pressbooks/' . IOPN_BRANDING_PRESSBOOKS_VERSION,
				'headers'    => [ 'accept' => 'application/json' ],
			]
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			set_site_transient( self::TRANSIENT, self::normalise( null ), self::FAILURE_TTL );
			return self::normalise( null );
		}

		$feed = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $feed ) ) {
			set_site_transient( self::TRANSIENT, self::normalise( null ), self::FAILURE_TTL );
			return self::normalise( null );
		}

		$footer = self::normalise( $feed );
		set_site_transient( self::TRANSIENT, $footer, self::CACHE_TTL );
		return $footer;
	}

	/**
	 * Reduce the feed to the shape the footer renders, dropping anything
	 * unusable so a feed change cannot break the page.
	 *
	 * @param array|null $feed Decoded JSON, or null when unavailable.
	 * @return array{sections: array<int, array{label: string, links: array<int, array{label: string, href: string}>}>, legal: array<string, array{label: string, href: string}>}
	 */
	public static function normalise( ?array $feed ): array {
		$sections = [];
		$root     = is_array( $feed['illinois'] ?? null ) ? $feed['illinois'] : [];

		foreach ( (array) ( $root['sections'] ?? [] ) as $section ) {
			$label = isset( $section['label'] ) ? trim( (string) $section['label'] ) : '';
			if ( '' === $label ) {
				continue;
			}

			$links = [];
			foreach ( (array) ( $section['links'] ?? [] ) as $link ) {
				$item = self::link( $link, 'href' );
				if ( null !== $item ) {
					$links[] = $item;
				}
			}

			if ( $links ) {
				$sections[] = [
					'label' => $label,
					'links' => $links,
				];
			}
		}

		$legal = [];
		foreach ( self::FALLBACK_LEGAL as $key => $fallback ) {
			$item            = self::link( $root[ $key ] ?? null, 'href' );
			$legal[ $key ] = $item ?? $fallback;
		}

		return [
			'sections' => $sections,
			'legal'    => $legal,
		];
	}

	/**
	 * Append the plugin's UTM parameters to a link back to the university.
	 *
	 * @param string $url     Base URL.
	 * @param string $source  UTM source, e.g. "IOPN".
	 * @param string $campaign Component the link appears in, e.g. "header".
	 * @return string
	 */
	public static function with_utm( string $url, string $source, string $campaign ): string {
		return add_query_arg(
			[
				'utm_source'   => rawurlencode( $source ),
				'utm_medium'   => 'web',
				'utm_campaign' => rawurlencode( $campaign ),
			],
			$url
		);
	}

	/**
	 * Keep a feed link that has a label and an allowed address.
	 *
	 * @param mixed  $link Raw link.
	 * @param string $href Key holding the address.
	 * @return array{label: string, href: string}|null
	 */
	private static function link( $link, string $href ): ?array {
		if ( ! is_array( $link ) ) {
			return null;
		}

		$label   = isset( $link['label'] ) ? trim( wp_strip_all_tags( (string) $link['label'] ) ) : '';
		$address = isset( $link[ $href ] ) ? trim( (string) $link[ $href ] ) : '';

		if ( '' === $label || ! LinkListParser::is_allowed_url( $address ) ) {
			return null;
		}

		return [
			'label' => $label,
			'href'  => $address,
		];
	}
}
