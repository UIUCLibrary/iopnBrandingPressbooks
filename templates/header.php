<?php
/**
 * University header, rendered as the first element inside <body> of every
 * public page, ahead of the theme's own header.
 *
 * In toolkit mode the Toolkit's ilw-header draws the Block I and the Illinois
 * wordmark, and the site's own identity is passed to its slots, which is how
 * the OJS branding layer does it. The measurements inside that component are
 * not reproducible by hand, so using it is what keeps the spacing identical
 * across the services. The <noscript> copy is the hand-coded equivalent, for
 * the case where the Toolkit script does not run.
 *
 * @package IopnBrandingPressbooks
 *
 * @var array<string, mixed> $brand See Branding::build().
 */

use IopnBrandingPressbooks\Render\Template;
?>
<section class="iopn-brand iopn-brand--header iopn-brand--<?php echo esc_attr( $brand['mode'] ); ?>" aria-label="<?php esc_attr_e( 'University of Illinois header', 'iopn-branding-pressbooks' ); ?>">
	<?php if ( 'toolkit' === $brand['mode'] ) : ?>
		<ilw-header menu="none" source="<?php echo esc_attr( $brand['utmSource'] ); ?>" compact>
			<a slot="primary-unit" href="<?php echo esc_url( $brand['primaryUnitUrl'] ); ?>"><?php echo esc_html( $brand['primaryUnitName'] ); ?></a>
			<a slot="site-name" href="<?php echo esc_url( $brand['siteUrl'] ); ?>">
			<?php if ( $brand['siteMarkUrl'] ) : ?>
				<img class="iopn-brand__site-mark" src="<?php echo esc_url( $brand['siteMarkUrl'] ); ?>" alt="<?php echo esc_attr( $brand['siteName'] ); ?>" width="103" height="30" decoding="async">
			<?php else : ?>
				<?php echo esc_html( $brand['siteName'] ); ?>
			<?php endif; ?>
			</a>
		</ilw-header>
		<noscript><?php echo Template::render( 'static-header', [ 'brand' => $brand, 'id_prefix' => 'iopn-brand-noscript' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template. ?></noscript>
	<?php else : ?>
		<?php echo Template::render( 'static-header', [ 'brand' => $brand, 'id_prefix' => 'iopn-brand-static' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template. ?>
	<?php endif; ?>
</section>
