<?php
/**
 * University header, rendered as the first element inside <body> of every
 * public page, ahead of the theme's own header.
 *
 * Hand-coded rather than left to the Toolkit's ilw-header: the component
 * draws its block I and wordmark from its CDN, which cannot be relied on for
 * a self-contained plugin, and this markup works whether or not any script
 * runs. The markup and measurements follow the Toolkit's light-DOM header.
 *
 * @package IopnBrandingPressbooks
 *
 * @var array<string, mixed> $brand See Branding::build().
 */

use IopnBrandingPressbooks\Render\Icons;
?>
<section class="iopn-brand iopn-brand--header iopn-brand--<?php echo esc_attr( $brand['mode'] ); ?>" aria-label="<?php esc_attr_e( 'University of Illinois header', 'iopn-branding-pressbooks' ); ?>">
	<header class="iopn-brand__header">
		<div class="iopn-brand__inner iopn-brand__header-inner">
			<a class="iopn-brand__illinois" href="<?php echo esc_url( $brand['illinoisHeaderUrl'] ); ?>" aria-label="<?php esc_attr_e( 'University of Illinois Urbana-Champaign', 'iopn-branding-pressbooks' ); ?>">
				<span class="iopn-brand__block-i"><?php echo Icons::block_i(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></span>
				<span class="iopn-brand__wordmark"><?php echo Icons::wordmark_dark(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></span>
			</a>
			<div class="iopn-brand__identity">
				<a class="iopn-brand__primary-unit" href="<?php echo esc_url( $brand['primaryUnitUrl'] ); ?>"><?php echo esc_html( $brand['primaryUnitName'] ); ?></a>
				<a class="iopn-brand__site-name" href="<?php echo esc_url( $brand['siteUrl'] ); ?>">
				<?php if ( $brand['siteMarkUrl'] ) : ?>
					<img class="iopn-brand__site-mark" src="<?php echo esc_url( $brand['siteMarkUrl'] ); ?>" alt="<?php echo esc_attr( $brand['siteName'] ); ?>" width="103" height="30" decoding="async">
				<?php else : ?>
					<?php echo esc_html( $brand['siteName'] ); ?>
				<?php endif; ?>
				</a>
			</div>
		</div>
	</header>
</section>
