<?php
/**
 * Search results.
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
			'eyebrow' => __( 'Search', 'zola' ),
			/* translators: %s: the words searched for. */
			'title'   => sprintf( esc_html__( 'Results for “%s”', 'zola' ), esc_html( get_search_query() ) ),
		) );
		get_template_part( 'template-parts/posts/archive', null, array(
			'empty'       => __( 'No results yet. Try another search term.', 'zola' ),
			'search_form' => true,
		) );
	endif;
	?>
</main>
<?php get_footer(); ?>
