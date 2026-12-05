<?php
/**
 * The site's contact details, shared by the Toolkit footer's address slot
 * and the hand-coded footer.
 *
 * Same shape as the Library's own footer (library.illinois.edu): the
 * address, then the telephone number.
 *
 * @package IopnBrandingPressbooks
 *
 * @var array<string, mixed> $brand See Branding::build().
 */

if ( ! $brand['address'] && ! $brand['email'] && ! $brand['phone'] ) {
	return;
}

$iopn_lines = [];

if ( $brand['address'] ) {
	$iopn_lines[] = nl2br( esc_html( $brand['address'] ), false );
}

if ( $brand['email'] ) {
	$iopn_lines[] = sprintf(
		'<a href="%1$s">%2$s</a>',
		esc_url( 'mailto:' . $brand['email'] ),
		esc_html( $brand['email'] )
	);
}

if ( $brand['phone'] ) {
	$iopn_lines[] = esc_html( $brand['phone'] );
}
?>
<p><?php echo implode( '<br>', $iopn_lines ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></p>
