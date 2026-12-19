<?php
/**
 * Sets up swatches in the throwaway store, or takes them away:
 *   php shop/swatches.php on [store folder]    a Colour attribute with three coloured values and a tee in two sizes (no green M); prints JSON
 *   php shop/swatches.php off [store folder]
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( $argv[2] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) ) . '/wp-load.php';

const ZOLA_SWATCH_TEST = 'Zola swatch tee';

foreach ( get_posts( array( 'post_type' => 'product', 'title' => ZOLA_SWATCH_TEST, 'numberposts' => -1, 'fields' => 'ids', 'post_status' => 'any' ) ) as $old ) {
	$product = wc_get_product( $old );
	if ( $product ) {
		$product->delete( true );
	}
}
$attribute_id = wc_attribute_taxonomy_id_by_name( 'zola-colour' );
if ( $attribute_id ) {
	wc_delete_attribute( $attribute_id );
}
remove_theme_mod( 'zola_swatches' );
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

$attribute_id = wc_create_attribute( array( 'name' => 'Colour', 'slug' => 'zola-colour', 'type' => 'select', 'order_by' => 'menu_order' ) );
$taxonomy     = wc_attribute_taxonomy_name( 'zola-colour' );
register_taxonomy( $taxonomy, 'product', array( 'hierarchical' => false ) );
$terms = array();
foreach ( array( 'Red' => '#d33c3c', 'Blue' => '#2f6fd6', 'Green' => '#2e9d5b' ) as $name => $hex ) {
	$term = wp_insert_term( $name, $taxonomy );
	update_term_meta( (int) $term['term_id'], 'zola_swatch_color', $hex );
	$terms[ sanitize_title( $name ) ] = (int) $term['term_id'];
}
$images = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 3, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids' ) );

$colour = new WC_Product_Attribute();
$colour->set_id( $attribute_id );
$colour->set_name( $taxonomy );
$colour->set_options( array_values( $terms ) );
$colour->set_visible( true );
$colour->set_variation( true );
$size = new WC_Product_Attribute();
$size->set_name( 'Size' );
$size->set_options( array( 'S', 'M' ) );
$size->set_visible( true );
$size->set_variation( true );
$tee = new WC_Product_Variable();
$tee->set_name( ZOLA_SWATCH_TEST );
$tee->set_attributes( array( $colour, $size ) );
$tee->set_image_id( (int) $images[0] );
$tee->save();
$index = 0;
foreach ( array_keys( $terms ) as $slug ) {
	foreach ( array( 'S', 'M' ) as $letter ) {
		if ( 'green' === $slug && 'M' === $letter ) {
			continue; // No green tee in M: the shop leaves that out once green is chosen.
		}
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $tee->get_id() );
		$variation->set_attributes( array( $taxonomy => $slug, 'size' => $letter ) );
		$variation->set_regular_price( '590' );
		$variation->set_image_id( (int) $images[ $index % count( $images ) ] );
		$variation->save();
	}
	++$index;
}
WC_Product_Variable::sync( $tee->get_id() );
set_theme_mod( 'zola_swatches', 'all' );

echo wp_json_encode( array(
	'product'  => get_permalink( $tee->get_id() ),
	'shop'     => get_permalink( wc_get_page_id( 'shop' ) ),
	'taxonomy' => $taxonomy,
	'name'     => ZOLA_SWATCH_TEST,
) );
