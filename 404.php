<?php
/**
 * An address with nothing behind it.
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
	if ( ! zola_render_site_main() ) { // A template built in Zola Builder (Customizer > Site templates).
		get_template_part( 'template-parts/pages/not-found' );
	}
	?>
</main>
<?php get_footer(); ?>
