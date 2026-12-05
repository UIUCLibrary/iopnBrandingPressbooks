<?php
/**
 * Hand-coded university footer: used in "static" mode and as the <noscript>
 * fallback for the Toolkit's ilw-footer.
 *
 * Mirrors the brand's required structure: unit section, university section,
 * then the legal links with accessibility last.
 *
 * @package IopnBrandingPressbooks
 *
 * @var array<string, mixed> $brand     See Branding::build().
 * @var array<string, mixed> $campus    See CampusFooter::normalise().
 * @var string               $id_prefix Prefix for element IDs, unique per rendering.
 */

use IopnBrandingPressbooks\Render\Icons;
use IopnBrandingPressbooks\Render\Template;

$id_prefix = isset( $id_prefix ) ? $id_prefix : 'iopn-brand-static';
?>
<footer class="iopn-brand__footer">
	<div class="iopn-brand__footer-unit">
		<div class="iopn-brand__inner iopn-brand__footer-grid">
			<div class="iopn-brand__footer-identity">
				<p class="iopn-brand__footer-site-name"><a href="<?php echo esc_url( $brand['siteUrl'] ); ?>"><?php echo esc_html( $brand['siteName'] ); ?></a></p>

				<?php if ( $brand['socialLinks'] ) : ?>
					<nav class="iopn-brand__social" aria-label="<?php esc_attr_e( 'Social media', 'iopn-branding-pressbooks' ); ?>">
						<ul>
							<?php foreach ( $brand['socialLinks'] as $link ) : ?>
								<li><a href="<?php echo esc_url( $link['url'] ); ?>" data-service="<?php echo esc_attr( strtolower( $link['label'] ) ); ?>"><?php echo esc_html( $link['label'] ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</nav>
				<?php endif; ?>

				<?php if ( $brand['address'] || $brand['email'] || $brand['phone'] ) : ?>
					<div class="iopn-brand__address"><?php echo Template::render( 'contact', [ 'brand' => $brand ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template. ?></div>
				<?php endif; ?>
			</div>

			<div class="iopn-brand__footer-links"><?php echo Template::render( 'link-menus', [ 'brand' => $brand, 'variant' => 'static' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the template. ?></div>
		</div>
	</div>

	<div class="iopn-brand__footer-campus">
		<div class="iopn-brand__inner">
			<p class="iopn-brand__footer-logo">
				<a href="<?php echo esc_url( $brand['illinoisFooterUrl'] ); ?>" aria-label="<?php esc_attr_e( 'University of Illinois Urbana-Champaign', 'iopn-branding-pressbooks' ); ?>">
					<span class="iopn-brand__block-i"><?php echo Icons::block_i(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></span>
					<span class="iopn-brand__wordmark"><?php echo Icons::wordmark(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></span>
				</a>
			</p>
			<?php if ( ! empty( $campus['sections'] ) ) : ?>
				<div class="iopn-brand__campus-sections">
					<?php foreach ( $campus['sections'] as $index => $section ) : ?>
						<?php $section_id = $id_prefix . '-campus-' . ( $index + 1 ); ?>
						<nav class="iopn-brand__campus-section" aria-labelledby="<?php echo esc_attr( $section_id ); ?>">
							<h2 class="iopn-brand__footer-menu-title" id="<?php echo esc_attr( $section_id ); ?>"><span class="iopn-brand__footer-menu-label"><?php echo esc_html( $section['label'] ); ?></span></h2>
							<ul>
								<?php foreach ( $section['links'] as $link ) : ?>
									<li><a href="<?php echo esc_url( $link['href'] ); ?>"><?php echo esc_html( $link['label'] ); ?></a></li>
								<?php endforeach; ?>
							</ul>
						</nav>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="iopn-brand__footer-legal">
		<div class="iopn-brand__inner">
			<?php foreach ( $campus['legal'] as $link ) : ?>
				<a href="<?php echo esc_url( $link['href'] ); ?>"><?php echo esc_html( $link['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
	</div>
</footer>
