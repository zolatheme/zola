<?php
/**
 * Counter block markup.
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$zola_align  = in_array( $attributes['textAlign'] ?? '', array( 'left', 'center', 'right' ), true ) ? $attributes['textAlign'] : 'center';
$zola_number = isset( $attributes['number'] ) ? trim( (string) $attributes['number'] ) : '';
$zola_prefix = isset( $attributes['prefix'] ) ? trim( (string) $attributes['prefix'] ) : '';
$zola_suffix = isset( $attributes['suffix'] ) ? trim( (string) $attributes['suffix'] ) : '';
$zola_label  = isset( $attributes['label'] ) ? trim( wp_kses_post( (string) $attributes['label'] ) ) : '';

if ( '' === $zola_number && '' === $zola_label ) {
	return '';
}

$zola_count = '' !== $zola_number ? preg_replace( '/[^0-9.]/', '', $zola_number ) : '';
$zola_data  = ( '' !== $zola_count && is_numeric( $zola_count ) )
	? ' data-count="' . esc_attr( $zola_count ) . '" data-display="' . esc_attr( $zola_number ) . '"'
	: '';

$zola_wrapper = get_block_wrapper_attributes( array( 'class' => 'zola-counter zola-counter--align-' . $zola_align ) );
?>
<div <?php echo $zola_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php if ( '' !== $zola_number ) : ?>
		<div class="zola-counter__value">
			<?php if ( '' !== $zola_prefix ) : ?><span class="zola-counter__prefix"><?php echo esc_html( $zola_prefix ); ?></span><?php endif; ?>
			<span class="zola-counter__number"<?php echo $zola_data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Attributes escaped above. ?>><?php echo esc_html( $zola_number ); ?></span>
			<?php if ( '' !== $zola_suffix ) : ?><span class="zola-counter__suffix"><?php echo esc_html( $zola_suffix ); ?></span><?php endif; ?>
		</div>
	<?php endif; ?>
	<?php if ( '' !== $zola_label ) : ?>
		<div class="zola-counter__label"><?php echo $zola_label; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with wp_kses_post. ?></div>
	<?php endif; ?>
</div>
