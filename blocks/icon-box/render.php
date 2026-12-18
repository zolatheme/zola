<?php
/**
 * Icon Box block markup.
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$zola_layout = in_array( $attributes['layout'] ?? '', array( 'top', 'left', 'right' ), true ) ? $attributes['layout'] : 'top';
$zola_align  = in_array( $attributes['textAlign'] ?? '', array( 'left', 'center', 'right' ), true ) ? $attributes['textAlign'] : 'center';
$zola_circle = ! empty( $attributes['circle'] );
$zola_width  = zola_sanitize_css_length( $attributes['iconWidth'] ?? '' );

$zola_classes = 'zola-icon-box zola-icon-box--' . $zola_layout . ' zola-icon-box--align-' . $zola_align;
if ( $zola_circle ) {
	$zola_classes .= ' zola-icon-box--circle';
}

$zola_style = $zola_width ? '--zola-icon-w:' . $zola_width . ';' : '';
if ( $zola_circle ) {
	$zola_circle_color = sanitize_hex_color( is_string( $attributes['circleColor'] ?? null ) ? $attributes['circleColor'] : '' );
	if ( $zola_circle_color ) {
		$zola_style .= '--zola-icon-bg:' . $zola_circle_color . ';';
	}
}

$zola_wrapper = get_block_wrapper_attributes( array(
	'class' => $zola_classes,
	'style' => $zola_style,
) );

$zola_icon     = '';
$zola_media_id = absint( $attributes['mediaId'] ?? 0 );
if ( $zola_media_id && wp_attachment_is_image( $zola_media_id ) ) {
	// The picture shows at the icon's width (72px unless set), so the browser picks a file near that size.
	$zola_icon = wp_get_attachment_image( $zola_media_id, 'medium', false, array(
		'class'    => 'zola-icon-box__img',
		'alt'      => '',
		'loading'  => 'lazy',
		'decoding' => 'async',
		'sizes'    => preg_match( '/^\d+(\.\d+)?(px|r?em|vw)$/', $zola_width ) ? $zola_width : ( '' === $zola_width ? '72px' : '100vw' ),
	) );
} elseif ( ! empty( $attributes['mediaUrl'] ) && is_string( $attributes['mediaUrl'] ) ) {
	$zola_icon = '<img class="zola-icon-box__img" src="' . esc_url( $attributes['mediaUrl'] ) . '" alt="" loading="lazy" decoding="async">';
}

$zola_level = (int) ( $attributes['titleLevel'] ?? 3 );
$zola_level = ( $zola_level >= 2 && $zola_level <= 6 ) ? $zola_level : 3;
$zola_title = isset( $attributes['title'] ) ? trim( wp_kses_post( (string) $attributes['title'] ) ) : '';
$zola_text  = isset( $attributes['text'] ) ? trim( wp_kses_post( (string) $attributes['text'] ) ) : '';

if ( '' === $zola_icon && '' === $zola_title && '' === $zola_text ) {
	return '';
}
?>
<div <?php echo $zola_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php if ( '' !== $zola_icon ) : ?>
		<div class="zola-icon-box__icon"><?php echo $zola_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Image markup escaped above. ?></div>
	<?php endif; ?>
	<?php if ( '' !== $zola_title || '' !== $zola_text ) : ?>
		<div class="zola-icon-box__content">
			<?php
			if ( '' !== $zola_title ) {
				printf( '<h%1$d class="zola-icon-box__title">%2$s</h%1$d>', $zola_level, $zola_title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Level is an integer; title sanitized with wp_kses_post.
			}
			if ( '' !== $zola_text ) {
				echo zola_block_text( $zola_text, 'zola-icon-box__text' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with wp_kses_post.
			}
			?>
		</div>
	<?php endif; ?>
</div>
