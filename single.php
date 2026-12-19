<?php
/**
 * One post.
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
	while ( have_posts() ) :
		the_post();
		// A single post template built in Zola Builder, or the theme's own.
		if ( ! zola_render_site_main() ) {
			get_template_part( 'template-parts/posts/single' );
		}
	endwhile;
	?>
</main>
<?php get_footer(); ?>
