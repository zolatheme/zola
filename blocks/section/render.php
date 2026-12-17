<?php
/**
 * Section block markup.
 *
 * @var array  $attributes Block attributes.
 * @var string $content    Rendered inner blocks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$zola_width   = in_array( $attributes['contentWidth'] ?? '', array( 'wide', 'content', 'full' ), true ) ? $attributes['contentWidth'] : 'wide';
$zola_wrapper = get_block_wrapper_attributes( array(
	'class' => 'zola-section',
	'style' => zola_block_padding_vars( $attributes['padding'] ?? array() ),
) );
?>
<section <?php echo $zola_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php echo zola_block_background( $attributes ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by the helper. ?>
	<div class="zola-section__inner zola-section__inner--<?php echo esc_attr( $zola_width ); ?>"><?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered inner blocks. ?></div>
</section>
