<?php
/**
 * Copyright (c) 2026 Board of Trustees of the University of Illinois.
 * Distributed under the GNU GPL v3. For full terms see the file LICENSE.
 *
 * @package IopnBrandingPressbooks
 */

namespace IopnBrandingPressbooks\Render;

use IopnBrandingPressbooks\Http\CampusFooter;

/**
 * Places the header and footer inside <body> of the finished page.
 *
 * Pressbooks' themes never call `wp_body_open()`, and the publisher theme
 * prints no hook between <body> and its own markup, so there is no template
 * hook to hang onto. Instead the page is buffered from `template_redirect`
 * and rewritten once in `shutdown`, which runs after the theme's footer and
 * every enqueued script: the header goes straight after the opening <body>
 * tag, and the footer straight before </body>.
 *
 * Only the captured opening tag is carried over from the page. Everything
 * else is re-emitted from the buffer, so nothing is duplicated or lost.
 */
final class OutputBuffer {

	private static bool $started = false;

	/**
	 * Begin buffering the page.
	 *
	 * @return void
	 */
	public static function start(): void {
		if ( self::$started ) {
			return;
		}

		if ( ! ob_start() ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_ob_start
			return;
		}

		self::$started = true;

		/*
		 * WordPress core flushes every buffer in `wp_ob_end_flush_all`, hooked
		 * to `shutdown` at priority 1. That would discard the page before a
		 * plain `register_shutdown_function` callback could rewrite it, so the
		 * rewrite runs just before it, at priority 0.
		 */
		if ( function_exists( 'add_action' ) ) {
			add_action( 'shutdown', [ self::class, 'flush' ], 0 );
		} else {
			register_shutdown_function( [ self::class, 'flush' ] );
		}
	}

	/**
	 * Finish buffering: rewrite the page and write it out.
	 *
	 * @return void
	 */
	public static function flush(): void {
		if ( ! self::$started ) {
			return;
		}

		self::$started = false;

		if ( ob_get_level() < 1 ) {
			return;
		}

		$page  = (string) ob_get_clean();
		$brand = '' === $page ? null : Branding::current();

		if ( null === $brand ) {
			echo $page; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the page as the theme produced it.
			return;
		}

		$header = Template::render( 'header', [ 'brand' => $brand ] );
		$footer = Template::render(
			'footer',
			[
				'brand'  => $brand,
				'campus' => CampusFooter::get(),
			]
		);

		echo self::inject( $page, $header, $footer ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the page plus its already-escaped fragments.
	}

	/**
	 * Insert the fragments around the page's own content.
	 *
	 * Split out from flush() so the placement rules are testable without
	 * WordPress. A page with no usable <body> is returned untouched.
	 *
	 * @param string $page   The finished document.
	 * @param string $header Header markup, or '' for none.
	 * @param string $footer Footer markup, or '' for none.
	 * @return string
	 */
	public static function inject( string $page, string $header, string $footer ): string {
		if ( '' === $header && '' === $footer ) {
			return $page;
		}

		$body_start = self::body_tag_start( $page );
		if ( null === $body_start ) {
			return $page;
		}

		$body_end = strripos( $page, '</body>' );
		if ( false === $body_end || $body_end < $body_start ) {
			return $page;
		}

		$tag_length  = (int) strpos( $page, '>', $body_start ) - $body_start + 1;
		$opening_tag = substr( $page, $body_start, $tag_length );

		return substr( $page, 0, $body_start )
			. $opening_tag
			. $header
			. substr( $page, $body_start + $tag_length, $body_end - $body_start - $tag_length )
			. $footer
			. substr( $page, $body_end );
	}

	/**
	 * Offset of the page's opening <body> tag.
	 *
	 * Searching from the end of <head> keeps a <body> written inside a
	 * script, style or comment in the head from being mistaken for the
	 * document's own tag.
	 *
	 * @param string $page The finished document.
	 * @return int|null
	 */
	public static function body_tag_start( string $page ): ?int {
		$head_end = stripos( $page, '</head>' );
		$offset   = false === $head_end ? 0 : (int) $head_end;

		if ( preg_match( '/<body\b[^>]*>/i', $page, $match, PREG_OFFSET_CAPTURE, $offset ) ) {
			return $match[0][1];
		}

		// No head, or the body tag came first: accept the first one.
		if ( $offset > 0 && preg_match( '/<body\b[^>]*>/i', $page, $match, PREG_OFFSET_CAPTURE ) ) {
			return $match[0][1];
		}

		return null;
	}
}
