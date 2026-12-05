<?php
/**
 * Hand-coded university header, used when the Toolkit script does not run.
 *
 * The Toolkit's ilw-header component is the source of the layout in toolkit
 * mode; this template is the equivalent markup for the static mode, and the
 * <noscript> copy in toolkit mode. Its measurements mirror the component's
 * compact header, so the two renderings line up.
 *
 * @package IopnBrandingPressbooks
 *
 * @var array<string, mixed> $brand      See Branding::build().
 * @var string               $id_prefix  Prefix for generated ids.
 */

use IopnBrandingPressbooks\Render\Icons;
?>
<header class="iopn-brand__header">
	<div class="iopn-brand__inner iopn-brand__header-inner">
		<a class="iopn-brand__illinois" href="<?php echo esc_url( $brand['illinoisHeaderUrl'] ); ?>" aria-label="<?php esc_attr_e( 'University of Illinois Urbana-Champaign', 'iopn-branding-pressbooks' ); ?>">
			<span class="iopn-brand__block-i"><?php echo Icons::block_i(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></span>
			<span class="iopn-brand__wordmark"><?php echo Icons::illinois_wordmark(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></span>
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
