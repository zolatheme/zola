<?php
/**
 * Share links for the current post, as chosen in the Customizer (Share).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! zola_share_links_visible() ) {
	return;
}
$zola_share_url   = get_permalink();
$zola_share_title = get_the_title();
?>
<nav class="single-article__share" aria-label="<?php esc_attr_e( 'Share this post', 'zola' ); ?>">
	<strong><?php echo esc_html( get_theme_mod( 'zola_share_label', __( 'Share', 'zola' ) ) ); ?></strong>
	<?php if ( get_theme_mod( 'zola_share_facebook', true ) ) : ?><a href="<?php echo esc_url( 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $zola_share_url ) ); ?>" target="_blank" rel="noopener noreferrer">Facebook</a><?php endif; ?>
	<?php if ( get_theme_mod( 'zola_share_x', true ) ) : ?><a href="<?php echo esc_url( 'https://twitter.com/intent/tweet?text=' . rawurlencode( $zola_share_title ) . '&url=' . rawurlencode( $zola_share_url ) ); ?>" target="_blank" rel="noopener noreferrer">X</a><?php endif; ?>
	<?php if ( get_theme_mod( 'zola_share_linkedin', true ) ) : ?><a href="<?php echo esc_url( 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $zola_share_url ) ); ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a><?php endif; ?>
	<?php if ( get_theme_mod( 'zola_share_copy_link', true ) ) : ?><button type="button" data-copy-link="<?php echo esc_url( $zola_share_url ); ?>"><?php esc_html_e( 'Copy link', 'zola' ); ?></button><?php endif; ?>
</nav>
