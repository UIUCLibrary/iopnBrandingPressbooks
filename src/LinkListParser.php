<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @package IopnBrandingPressbooks
 */

namespace IopnBrandingPressbooks;

/**
 * Parses the plugin's plain-text link lists.
 *
 * Two formats, both one entry per line:
 *
 *   Sectioned (footer columns)     Flat (social accounts)
 *   # Heading                      Facebook | https://facebook.com/…
 *   Label | https://example.edu/   GitHub | https://github.com/…
 *
 * Only http, https and mailto addresses are accepted, so a stored list can
 * never introduce a script URL into a page.
 */
final class LinkListParser {

	/** @var string[] */
	private const ALLOWED_SCHEMES = [ 'http', 'https', 'mailto' ];

	/**
	 * Parse the footer's columns.
	 *
	 * Lines before the first heading are dropped, as are headings with no
	 * usable links under them.
	 *
	 * @param string   $text  The stored textarea value.
	 * @param string[] $errors Collects one message per unusable line.
	 * @return array<int, array{label: string, links: array<int, array{label: string, url: string}>}>
	 */
	public static function parse_sections( string $text, array &$errors = [] ): array {
		$sections = [];
		$current  = null;

		foreach ( self::lines( $text ) as $line ) {
			if ( 0 === strpos( $line, '#' ) ) {
				$heading = trim( substr( $line, 1 ) );
				if ( '' === $heading ) {
					$errors[] = $line;
					continue;
				}
				if ( null !== $current && $current['links'] ) {
					$sections[] = $current;
				}
				$current = [
					'label' => $heading,
					'links' => [],
				];
				continue;
			}

			$link = self::parse_link( $line );
			if ( null === $link ) {
				$errors[] = $line;
				continue;
			}
			if ( null !== $current ) {
				$current['links'][] = $link;
			}
		}

		if ( null !== $current && $current['links'] ) {
			$sections[] = $current;
		}

		return $sections;
	}

	/**
	 * Parse a flat list of links, such as the social accounts.
	 *
	 * @param string   $text   The stored textarea value.
	 * @param string[] $errors Collects one message per unusable line.
	 * @return array<int, array{label: string, url: string}>
	 */
	public static function parse_links( string $text, array &$errors = [] ): array {
		$links = [];
		foreach ( self::lines( $text ) as $line ) {
			$link = self::parse_link( $line );
			if ( null === $link ) {
				$errors[] = $line;
				continue;
			}
			$links[] = $link;
		}
		return $links;
	}

	/**
	 * Parse one "Label | URL" line.
	 *
	 * @param string $line A single trimmed line.
	 * @return array{label: string, url: string}|null Null when the line is unusable.
	 */
	public static function parse_link( string $line ): ?array {
		$parts = array_map( 'trim', explode( '|', $line ) );
		if ( 2 !== count( $parts ) ) {
			return null;
		}
		[ $label, $url ] = $parts;
		if ( '' === $label || ! self::is_allowed_url( $url ) ) {
			return null;
		}
		return [
			'label' => $label,
			'url'   => $url,
		];
	}

	/**
	 * Whether a URL is one the header and footer may link to.
	 *
	 * @param string $url Candidate URL.
	 * @return bool
	 */
	public static function is_allowed_url( string $url ): bool {
		$url = trim( $url );
		if ( '' === $url || preg_match( '/[\s\x00-\x1f]/', $url ) ) {
			return false;
		}

		$parts = parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) ) {
			return false;
		}

		$scheme = strtolower( $parts['scheme'] );
		if ( ! in_array( $scheme, self::ALLOWED_SCHEMES, true ) ) {
			return false;
		}

		if ( 'mailto' === $scheme ) {
			$address = (string) ( $parts['path'] ?? '' );
			return (bool) filter_var( $address, FILTER_VALIDATE_EMAIL );
		}

		return ! empty( $parts['host'] ) && (bool) filter_var( $url, FILTER_VALIDATE_URL );
	}

	/**
	 * Split the textarea value into trimmed, non-empty lines.
	 *
	 * @param string $text Raw value.
	 * @return string[]
	 */
	private static function lines( string $text ): array {
		$text  = str_replace( "\r\n", "\n", $text );
		$lines = array_map( 'trim', explode( "\n", $text ) );
		return array_values(
			array_filter(
				$lines,
				static fn( $line ) => '' !== $line
			)
		);
	}
}
