<?php
/**
 * Call to Action block markup.
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$zola_layout = in_array( $attributes['layout'] ?? '', array( 'inline', 'stacked' ), true ) ? $attributes['layout'] : 'inline';
$zola_new    = ! empty( $attributes['newTab'] );

$zola_level   = (int) ( $attributes['headingLevel'] ?? 3 );
$zola_level   = ( $zola_level >= 2 && $zola_level <= 6 ) ? $zola_level : 3;
$zola_heading = isset( $attributes['heading'] ) ? trim( wp_kses_post( (string) $attributes['heading'] ) ) : '';
$zola_text    = isset( $attributes['text'] ) ? trim( wp_kses_post( (string) $attributes['text'] ) ) : '';

/**
 * Build one button, or an empty string when it has no label or link.
 */
$zola_button = static function ( $label, $url, $variant, $new_tab ) {
	$label = is_string( $label ) ? trim( $label ) : '';
	$url   = is_string( $url ) ? esc_url( $url ) : '';
	if ( '' === $label || '' === $url ) {
		return '';
	}
	$rel = $new_tab ? ' target="_blank" rel="noopener noreferrer"' : '';
	return '<a class="zola-cta__button zola-cta__button--' . $variant . '" href="' . $url . '"' . $rel . '>' . esc_html( $label ) . '</a>';
};

$zola_primary   = $zola_button( $attributes['primaryText'] ?? '', $attributes['primaryUrl'] ?? '', 'primary', $zola_new );
$zola_secondary = $zola_button( $attributes['secondaryText'] ?? '', $attributes['secondaryUrl'] ?? '', 'secondary', $zola_new );

if ( '' === $zola_heading && '' === $zola_text && '' === $zola_primary && '' === $zola_secondary ) {
	return '';
}

$zola_wrapper = get_block_wrapper_attributes( array( 'class' => 'zola-cta zola-cta--' . $zola_layout ) );
?>
<div <?php echo $zola_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php if ( '' !== $zola_heading || '' !== $zola_text ) : ?>
		<div class="zola-cta__text">
			<?php
			if ( '' !== $zola_heading ) {
				printf( '<h%1$d class="zola-cta__heading">%2$s</h%1$d>', $zola_level, $zola_heading ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Level is an integer; heading sanitized with wp_kses_post.
			}
			if ( '' !== $zola_text ) {
				echo '<p class="zola-cta__description">' . $zola_text . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with wp_kses_post.
			}
			?>
		</div>
	<?php endif; ?>
	<?php if ( '' !== $zola_primary || '' !== $zola_secondary ) : ?>
		<div class="zola-cta__actions">
			<?php
			echo $zola_primary;   // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure above.
			echo $zola_secondary; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in the closure above.
			?>
		</div>
	<?php endif; ?>
</div>
