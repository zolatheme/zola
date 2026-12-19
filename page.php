<?php
/**
 * One page with the default template.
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
		get_template_part( 'template-parts/pages/page' );
	endwhile;
	?>
</main>
<?php get_footer(); ?>
