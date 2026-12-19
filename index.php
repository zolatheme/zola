<?php
/**
 * The blog: the latest posts, or the page chosen as the posts page.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
get_header();
?>
<main id="main-content" class="site-main page-main">
	<?php
	if ( ! zola_render_site_main() ) : // A template built in Zola Builder (Customizer > Site templates), or the theme's own.
		get_template_part( 'template-parts/pages/page-title', null, array(
			'class'   => 'page-intro--compact',
			'eyebrow' => __( 'Blog', 'zola' ),
			'title'   => esc_html( is_home() && get_option( 'page_for_posts' ) ? get_the_title( get_option( 'page_for_posts' ) ) : __( 'Latest posts', 'zola' ) ),
		) );
		get_template_part( 'template-parts/posts/archive', null, array(
			'pagination' => array( 'mid_size' => 1, 'prev_text' => esc_html__( 'Newer', 'zola' ), 'next_text' => esc_html__( 'Older', 'zola' ) ),
			'empty'      => __( 'Nothing published here yet. Add a post to get started.', 'zola' ),
		) );
	endif;
	?>
</main>
<?php get_footer(); ?>
