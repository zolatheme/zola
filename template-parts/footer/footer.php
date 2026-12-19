<?php
/**
 * The theme's own footer: logo, footer menu, copyright and the back-to-top
 * link, as set in the Customizer (Footer). Not used when a saved Block is
 * chosen as the footer.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$zola_copyright = trim( (string) get_theme_mod( 'zola_footer_copyright', '' ) );
$zola_copyright = $zola_copyright ? str_replace( '{year}', wp_date( 'Y' ), $zola_copyright ) : '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' );
?>
<footer class="site-footer">
	<div class="site-footer__main">
		<div class="site-footer__identity">
			<?php zola_site_brand( true ); ?>
		</div>
		<?php
		if ( get_theme_mod( 'zola_footer_show_menu', true ) ) {
			wp_nav_menu( array(
				'theme_location'       => 'footer',
				'container'            => 'nav',
				'container_aria_label' => esc_attr__( 'Footer navigation', 'zola' ),
				'menu_class'           => 'footer-menu',
				'fallback_cb'          => false,
			) );
		}
		?>
	</div>
	<div class="site-footer__bottom">
		<span><?php echo esc_html( $zola_copyright ); ?></span>
		<?php if ( get_theme_mod( 'zola_footer_show_back_to_top', true ) ) : ?><a href="#top" class="back-to-top"><?php esc_html_e( 'Back to top', 'zola' ); ?> <span aria-hidden="true">↑</span></a><?php endif; ?>
	</div>
</footer>
