<?php
/**
 * Testimonial block markup.
 *
 * @var array $attributes Block attributes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$zola_align  = in_array( $attributes['textAlign'] ?? '', array( 'left', 'center', 'right' ), true ) ? $attributes['textAlign'] : 'left';
$zola_card   = ! empty( $attributes['card'] );
$zola_rating = min( 5, max( 0, (int) ( $attributes['rating'] ?? 0 ) ) );

$zola_quote = isset( $attributes['quote'] ) ? trim( wp_kses_post( (string) $attributes['quote'] ) ) : '';
$zola_name  = isset( $attributes['authorName'] ) ? trim( wp_kses_post( (string) $attributes['authorName'] ) ) : '';
$zola_role  = isset( $attributes['authorRole'] ) ? trim( wp_kses_post( (string) $attributes['authorRole'] ) ) : '';

$zola_avatar   = '';
$zola_media_id = absint( $attributes['mediaId'] ?? 0 );
if ( $zola_media_id && wp_attachment_is_image( $zola_media_id ) ) {
	$zola_avatar = wp_get_attachment_image( $zola_media_id, 'thumbnail', false, array(
		'class'    => 'zola-testimonial__avatar',
		'alt'      => $zola_name,
		'loading'  => 'lazy',
		'decoding' => 'async',
	) );
} elseif ( ! empty( $attributes['mediaUrl'] ) && is_string( $attributes['mediaUrl'] ) ) {
	$zola_avatar = '<img class="zola-testimonial__avatar" src="' . esc_url( $attributes['mediaUrl'] ) . '" alt="' . esc_attr( $zola_name ) . '" loading="lazy" decoding="async">';
}

if ( '' === $zola_quote && '' === $zola_name && '' === $zola_avatar && 0 === $zola_rating ) {
	return '';
}

$zola_classes = 'zola-testimonial zola-testimonial--align-' . $zola_align;
if ( $zola_card ) {
	$zola_classes .= ' zola-testimonial--card';
}
$zola_wrapper = get_block_wrapper_attributes( array( 'class' => $zola_classes ) );
?>
<div <?php echo $zola_wrapper; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by get_block_wrapper_attributes(). ?>>
	<?php if ( $zola_rating > 0 ) : ?>
		<div class="zola-testimonial__stars" role="img" aria-label="<?php echo esc_attr( sprintf( __( 'Rated %d out of 5', 'zola' ), $zola_rating ) ); ?>"><?php echo esc_html( str_repeat( "\xe2\x98\x85", $zola_rating ) . str_repeat( "\xe2\x98\x86", 5 - $zola_rating ) ); ?></div>
	<?php endif; ?>
	<?php if ( '' !== $zola_quote ) : ?>
		<blockquote class="zola-testimonial__quote"><?php echo $zola_quote; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with wp_kses_post. ?></blockquote>
	<?php endif; ?>
	<?php if ( '' !== $zola_avatar || '' !== $zola_name || '' !== $zola_role ) : ?>
		<div class="zola-testimonial__person">
			<?php echo $zola_avatar; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Image markup escaped above. ?>
			<?php if ( '' !== $zola_name || '' !== $zola_role ) : ?>
				<div class="zola-testimonial__meta">
					<?php
					if ( '' !== $zola_name ) {
						echo '<cite class="zola-testimonial__name">' . $zola_name . '</cite>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with wp_kses_post.
					}
					if ( '' !== $zola_role ) {
						echo '<span class="zola-testimonial__role">' . $zola_role . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized with wp_kses_post.
					}
					?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>
