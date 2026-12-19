<?php
/** Default WooCommerce wrapper. */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
get_header();
?>
<main id="main-content" class="site-main page-main woocommerce-main">
	<?php
	// A product page or shop template built in Zola Builder (Customizer > Site templates), or the shop's own.
	$zola_template = zola_site_template_for_request();
	if ( '' !== $zola_template && zola_site_template_id( $zola_template ) ) :
		if ( is_singular() ) {
			the_post();
		}
		zola_render_site_main();
	else :
		?>
		<div class="wrap">
			<?php zola_breadcrumbs(); ?>
			<?php
			// The filters beside or above the list, and the part that changes when they are used (inc/woocommerce/filters.php).
			zola_shop_filters_open();
			woocommerce_content();
			zola_shop_filters_close();
			?>
		</div>
		<?php
	endif;
	?>
</main>
<?php get_footer(); ?>

