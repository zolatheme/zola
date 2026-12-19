<?php
/**
 * Sets or removes theme settings in the throwaway store, for the browser checks:
 *   php shop/mod.php set zola_sticky_add_to_cart true [key value …]   values are JSON (true, 3, "text")
 *   php shop/mod.php unset zola_sticky_add_to_cart [key …]
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) . '/wp-load.php';

$args = array_slice( $argv, 2 );
if ( 'set' === ( $argv[1] ?? '' ) ) {
	foreach ( array_chunk( $args, 2 ) as $pair ) {
		set_theme_mod( $pair[0], json_decode( $pair[1] ?? 'null', true ) );
	}
} elseif ( 'unset' === ( $argv[1] ?? '' ) ) {
	foreach ( $args as $key ) {
		remove_theme_mod( $key );
	}
}
echo "done\n";
