<?php
/**
 * University footer, rendered as the last element inside <body> on every
 * public page, after the theme's own footer (which keeps the site's own
 * footer content).
 *
 * The Toolkit's ilw-footer draws the university section and the legal row;
 * the site's own identity, social accounts, address and link columns are
 * passed to its slots. The <noscript> copy keeps the footer complete when
 * the Toolkit script does not run.
 *
 * @package IopnBrandingPressbooks
 *
 * @var array<string, mixed> $brand  See Branding::build().
 * @var array<string, mixed> $campus See CampusFooter::normalise().
 */

use IopnBrandingPressbooks\Render\Template;
?>
<section class="iopn-brand iopn-brand--footer iopn-brand--<?php echo esc_attr( $brand['mode'] ); ?>" aria-label="<?php esc_attr_e( 'University of Illinois footer', 'iopn-branding-pressbooks' ); ?>">
	<?php if ( 'toolkit' === $brand['mode'] ) : ?>
		<ilw-footer source="<?php echo esc_attr( $brand['utmSource'] ); ?>">
			<p slot="site-name"><a href="<?php echo esc_url( $brand['siteUrl'] ); ?>"><?php echo esc_html( $brand['siteName'] ); ?></a></p>

			<?php if ( $brand['socialLinks'] ) : ?>
				<nav slot="social" aria-label="<?php esc_attr_e( 'Social media', 'iopn-branding-pressbooks' ); ?>">
					<ul>
						<?php foreach ( $brand['socialLinks'] as $link ) : ?>
							<li><a href="<?php echo esc_url( $link['url'] ); ?>" data-service="<?php echo esc_attr( strtolower( $link['label'] ) ); ?>"><?php echo esc_html( $link['label'] ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</nav>
			<?php endif; ?>

			<?php if ( $brand['address'] || $brand['email'] || $brand['phone'] ) : ?>
				<div slot="address"><?php echo Template::render( 'contact', [ 'brand' => $brand ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template. ?></div>
			<?php endif; ?>

			<?php if ( ! $brand['cookieConsent'] ) : ?>
				<?php /* Occupying the slot stops ilw-footer from loading the campus OneTrust banner. */ ?>
				<span slot="cookies-button" hidden></span>
			<?php endif; ?>

			<?php echo Template::render( 'link-menus', [ 'brand' => $brand, 'variant' => 'toolkit' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template. ?>
		</ilw-footer>
		<noscript><?php echo Template::render( 'static-footer', [ 'brand' => $brand, 'campus' => $campus, 'id_prefix' => 'iopn-brand-noscript' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template. ?></noscript>
	<?php else : ?>
		<?php echo Template::render( 'static-footer', [ 'brand' => $brand, 'campus' => $campus, 'id_prefix' => 'iopn-brand-static' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template. ?>
	<?php endif; ?>
</section>
