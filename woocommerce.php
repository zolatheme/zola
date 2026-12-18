<?php
/** Default WooCommerce wrapper. */
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
get_header();
?>
<main id="main-content" class="site-main page-main woocommerce-main">
	<div class="wrap">
		<?php zola_breadcrumbs(); ?>
		<?php woocommerce_content(); ?>
	</div>
</main>
<?php get_footer(); ?>

