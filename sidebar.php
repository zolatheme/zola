<?php
/**
 * The blog sidebar, beside lists and posts when it is switched on in the
 * Customizer (Blog) and has widgets. Loaded by zola_render_blog_sidebar().
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>
<aside class="zola-sidebar" aria-label="<?php esc_attr_e( 'Blog sidebar', 'zola' ); ?>">
	<?php dynamic_sidebar( 'zola-blog-sidebar' ); ?>
</aside>
