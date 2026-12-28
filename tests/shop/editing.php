<?php
/**
 * For the browser checks of what elements can do, in the throwaway store:
 *   php shop/editing.php on      pages and Blocks to work on; prints JSON: an administrator's cookies, the pages and the editor
 *   php shop/editing.php stored  the content of the page the checks edit
 *   php shop/editing.php off     removes them, with the Blocks the checks made
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) . '/wp-load.php';

const ZOLA_EDITING_TEST = 'Zola editing test';
$admin = (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0];
wp_set_current_user( $admin );
$ours = static fn( string $type ): array => get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'numberposts' => -1, 's' => ZOLA_EDITING_TEST, 'orderby' => 'ID', 'order' => 'ASC' ) );

if ( 'stored' === ( $argv[1] ?? '' ) ) {
	echo $ours( 'page' )[0]->post_content;
	exit;
}
foreach ( array_merge( $ours( 'page' ), $ours( 'wp_block' ), $ours( ZOLA_BUILDER_TEMPLATE_TYPE ) ) as $old ) {
	wp_delete_post( $old->ID, true );
}
WP_Session_Tokens::get_instance( $admin )->destroy_all();
if ( 'on' !== ( $argv[1] ?? '' ) ) {
	echo "off\n";
	exit;
}

$make = static fn( string $type, string $title, array $tree ): int => wp_insert_post( wp_slash( array(
	'post_type'    => $type,
	'post_status'  => 'publish',
	'post_title'   => ZOLA_EDITING_TEST . ': ' . $title,
	'post_content' => zola_builder_serialize_tree( zola_builder_sanitize_tree( $tree ) ),
	'page_template' => 'page' === $type ? 'templates/template-full-width.php' : '',
) ) );
$part = 'zola_builder_part';
$text = static fn( string $words ): array => zola_builder_part( 'paragraph', array(), $words );
$pics = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 6, 'fields' => 'ids' ) );

$strip = $make( 'wp_block', 'strip', array( $part( 'section', array( 'bg' => '#101828', 'color' => '#ffffff' ), array( $part( 'heading', array(), 'Talk to us today' ) ) ) ) );
$line  = $make( 'wp_block', 'line', array( $text( 'Call us on 02 123 4567' ) ) );
$edit  = $make( 'page', 'edited', array(
	$part( 'section', array( 'min_height' => '300px', 'bg' => '#dbeafe' ), array( $part( 'heading', array( 'level' => '1' ), 'Under it' ), $part( 'badge', array( 'place' => 'over', 'place_spot' => 'bottom-right' ), 'Laid over' ) ) ),
	$part( 'synced', array( 'block' => (string) $strip ) ),
	$part( 'section', array(), array( $part( 'tabs', array(), array( $part( 'tab', array( 'title' => 'One' ), array( $text( 'First words' ) ) ), $part( 'tab', array( 'title' => 'Two' ), array( $text( 'Second words' ) ) ) ) ) ) ),
) );
$seen  = $make( 'page', 'seen', array(
	$part( 'section', array(), array(
		$part( 'heading', array( 'level' => '1' ), 'What elements do' ),
		$part( 'gallery', array( 'ids' => implode( ',', $pics ), 'columns' => '3', 'slides' => '1', 'drag' => '1' ) ),
		$part( 'slider', array( 'effect' => 'fade', 'dots_style' => 'numbers' ), array( $part( 'slide', array(), array( $text( 'Slide one' ) ) ), $part( 'slide', array(), array( $text( 'Slide two' ) ) ) ) ),
		$part( 'row', array(), array( $part( 'col', array( 'span' => '6', 'order_m' => '2' ), array( $text( 'Left' ) ) ), $part( 'col', array( 'span' => '6', 'order_m' => '1' ), array( $text( 'Right' ) ) ) ) ),
		$part( 'image', array( 'id' => (string) $pics[0], 'id_m' => (string) $pics[1], 'caption' => 'hover', 'caption_text' => 'Words over it' ) ),
		$part( 'spacer', array( 'height' => '900px' ) ),
		$part( 'row', array( 'animation' => 'up', 'animation_each' => '1', 'animation_step' => '400' ), array_map( static fn( int $number ): array => $part( 'col', array( 'span' => '4' ), array( $text( 'Card ' . $number ) ) ), range( 1, 3 ) ) ),
		$part( 'accordion', array( 'faq' => '1' ), array( $part( 'accordion_item', array( 'title' => 'How long?' ), array( $text( 'Two days.' ) ) ) ) ),
		$part( 'synced', array( 'block' => (string) $line ) ),
	) ),
	$part( 'synced', array( 'block' => (string) $strip ) ),
) );

$expires = time() + HOUR_IN_SECONDS;
$token   = WP_Session_Tokens::get_instance( $admin )->create( $expires );
$cookies = array();
foreach ( array( AUTH_COOKIE => 'auth', LOGGED_IN_COOKIE => 'logged_in' ) as $name => $scheme ) {
	$cookies[] = array( 'name' => $name, 'value' => wp_generate_auth_cookie( $admin, $expires, $scheme, $token ), 'domain' => '127.0.0.1', 'path' => '/' );
}
echo wp_json_encode( array( 'cookies' => $cookies, 'edited' => get_permalink( $edit ), 'seen' => get_permalink( $seen ), 'builder' => zola_builder_launch_url( $edit ), 'pictures' => array_map( 'wp_get_attachment_url', array_slice( $pics, 0, 2 ) ) ) );
