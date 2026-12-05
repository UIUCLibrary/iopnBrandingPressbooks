<?php
/**
 * The site's own link columns in the university footer.
 *
 * @package IopnBrandingPressbooks
 *
 * @var array<string, mixed> $brand   See Branding::build().
 * @var string               $variant 'toolkit' (inside ilw-footer) or 'static'.
 */

$iopn_variant = isset( $variant ) ? $variant : 'static';

if ( ! $brand['footerSections'] ) {
	return;
}
?>
<div class="iopn-brand__footer-menus">
	<?php foreach ( $brand['footerSections'] as $iopn_index => $iopn_section ) : ?>
		<?php $iopn_id = 'iopn-brand-' . $iopn_variant . '-menu-' . ( $iopn_index + 1 ); ?>
		<nav class="iopn-brand__footer-menu" aria-labelledby="<?php echo esc_attr( $iopn_id ); ?>">
			<h2 class="iopn-brand__footer-menu-title" id="<?php echo esc_attr( $iopn_id ); ?>"><span class="iopn-brand__footer-menu-label"><?php echo esc_html( $iopn_section['label'] ); ?></span></h2>
			<ul>
				<?php foreach ( $iopn_section['links'] as $iopn_link ) : ?>
					<li><a href="<?php echo esc_url( $iopn_link['url'] ); ?>"><?php echo esc_html( $iopn_link['label'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endforeach; ?>
</div>
