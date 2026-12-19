<?php
/**
 * Lists of posts: categories, tags, authors, dates, post types (portfolio
 * plugins included).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
get_header();
$zola_is_portfolio = zola_is_portfolio_archive();
?>
<main id="main-content" class="site-main page-main">
	<?php
	if ( ! zola_render_site_main() ) : // A template built in Zola Builder (Customizer > Site templates), or the theme's own.
		get_template_part( 'template-parts/pages/page-title', null, array(
			'eyebrow'     => $zola_is_portfolio ? get_theme_mod( 'zola_portfolio_archive_title', __( 'Portfolio', 'zola' ) ) : __( 'Archive', 'zola' ),
			'title'       => wp_kses_post( get_the_archive_title() ),
			'description' => true,
		) );
		get_template_part( 'template-parts/posts/archive', null, array(
			'grid_class' => $zola_is_portfolio ? 'post-grid--portfolio' : '',
			'pagination' => array( 'mid_size' => 1, 'prev_text' => esc_html__( 'Newer', 'zola' ), 'next_text' => esc_html__( 'Older', 'zola' ) ),
			'empty'      => __( 'Nothing published here yet.', 'zola' ),
		) );
	endif;
	?>
</main>
<?php get_footer(); ?>
