<?php
/**
 * Activates the theme and WooCommerce and adds sample products: php products.php <store folder>
 * Run it twice: the first run only activates WooCommerce.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require $argv[1] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/plugin.php';
switch_theme( 'zola' );
wp_set_current_user( 1 );
if ( ! is_plugin_active( 'woocommerce/woocommerce.php' ) ) {
	activate_plugin( 'woocommerce/woocommerce.php' );
	echo "activated\n";
	exit; // Run again so WooCommerce loads.
}
WC_Install::install();
update_option( 'woocommerce_currency', 'THB' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_onboarding_profile', array( 'skipped' => true ) );
update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();
$cat = wp_insert_term( 'Shirts', 'product_cat' );
$image_ids = array();
foreach ( array( 'f2c94c', '56ccf2', 'eb5757', '6fcf97', 'bb6bd9', 'f2994a' ) as $i => $hex ) {
	$img = imagecreatetruecolor( 800, 800 );
	imagefill( $img, 0, 0, hexdec( $hex ) );
	$file = wp_upload_dir()['path'] . "/product-$i.jpg";
	imagejpeg( $img, $file, 80 );
	$id = wp_insert_attachment( array( 'post_title' => "Product $i", 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ), $file );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	$image_ids[] = $id;
}
foreach ( array( array( 'Plain tee', 490, '' ), array( 'Striped tee', 690, 490 ), array( 'Linen shirt', 1290, 990 ), array( 'Denim jacket', 2490, '' ), array( 'Oxford shirt', 1190, '' ) ) as $i => $data ) {
	$product = new WC_Product_Simple();
	$product->set_name( $data[0] );
	$product->set_regular_price( (string) $data[1] );
	if ( $data[2] ) {
		$product->set_sale_price( (string) $data[2] );
	}
	$product->set_short_description( 'A comfortable everyday piece made from soft cotton.' );
	$product->set_description( 'Longer description of the product.' );
	$product->set_image_id( $image_ids[ $i ] );
	$product->set_category_ids( array( $cat['term_id'] ) );
	$product->save();
}
$attribute = new WC_Product_Attribute();
$attribute->set_name( 'Size' );
$attribute->set_options( array( 'S', 'M', 'L' ) );
$attribute->set_visible( true );
$attribute->set_variation( true );
$variable = new WC_Product_Variable();
$variable->set_name( 'Hoodie' );
$variable->set_attributes( array( $attribute ) );
$variable->set_image_id( $image_ids[5] );
$variable->set_short_description( 'Warm hoodie in three sizes.' );
$variable->set_category_ids( array( $cat['term_id'] ) );
$variable->save();
foreach ( array( 'S', 'M', 'L' ) as $size ) {
	$variation = new WC_Product_Variation();
	$variation->set_parent_id( $variable->get_id() );
	$variation->set_attributes( array( 'size' => $size ) );
	$variation->set_regular_price( '1590' );
	$variation->set_sale_price( 'L' === $size ? '1290' : '' );
	$variation->save();
}
WC_Product_Variable::sync( $variable->get_id() );
update_option( 'blogdescription', 'Clothes for every day' );
wp_update_post( array( 'ID' => wc_get_page_id( 'shop' ), 'post_excerpt' => 'Shirts, tees and jackets made to last.' ) );
$layout = zola_get_header_builder_layout();
$layout['desktop']['rows']['main']['right'] = array( 'cart', 'account' );
set_theme_mod( 'zola_header_builder_layout', wp_json_encode( $layout ) );
echo "ready\n";
