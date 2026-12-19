<?php
/**
 * Site footer: a saved Block chosen as the footer, or the theme's own
 * (template-parts/footer/footer.php).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
do_action( 'zola_before_footer' );
if ( ! zola_render_footer_block() ) {
	get_template_part( 'template-parts/footer/footer' );
}
do_action( 'zola_after_footer' );
wp_footer();
?>
</body>
</html>
