<?php
/**
 * For the browser checks of the Customizer, in the throwaway store:
 *   php shop/customizer.php on     a front page, a blog page, a plain page and a menu; prints JSON: an administrator's cookies and the addresses
 *   php shop/customizer.php block  makes a Block the site's header and footer; prints its title
 *   php shop/customizer.php off    puts the settings back and deletes what the checks made
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) . '/wp-load.php';

const ZOLA_CUSTOMIZER_TEST = 'Zola customizer test';
$admin   = (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0];
$mode    = $argv[1] ?? '';
$mods    = 'theme_mods_' . get_stylesheet();
$options = array( $mods, 'show_on_front', 'page_on_front', 'page_for_posts' );
wp_set_current_user( $admin );

if ( 'block' === $mode ) {
	$content = '[zola_section][zola_text]<p>Drawn by a Block</p>[/zola_text][/zola_section]';
	$block   = wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => ZOLA_CUSTOMIZER_TEST . ' block', 'post_content' => zola_builder_serialize_tree( zola_builder_sanitize_tree( zola_builder_parse_content( $content ) ) ) ) );
	set_theme_mod( 'zola_template_header', $block );
	set_theme_mod( 'zola_footer_block', $block );
	echo get_the_title( $block );
	exit;
}

// Put back what an earlier run changed.
$kept = get_option( 'zola_customizer_test' );
foreach ( is_array( $kept ) ? $kept : array() as $option => $value ) {
	null === $value ? delete_option( $option ) : update_option( $option, $value );
}
delete_option( 'zola_customizer_test' );
foreach ( get_posts( array( 'post_type' => array( 'page', 'post', 'wp_block', 'customize_changeset' ), 'post_status' => 'any', 'numberposts' => -1, 's' => ZOLA_CUSTOMIZER_TEST ) ) as $old ) {
	wp_delete_post( $old->ID, true );
}
wp_delete_nav_menu( ZOLA_CUSTOMIZER_TEST );
WP_Session_Tokens::get_instance( $admin )->destroy_all();
if ( 'on' !== $mode ) {
	echo "off\n";
	exit;
}

update_option( 'zola_customizer_test', array_combine( $options, array_map( static fn( string $option ): mixed => get_option( $option, null ), $options ) ), false );
delete_option( $mods );
$make  = static fn( string $type, string $name, string $content ): int => wp_insert_post( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => ZOLA_CUSTOMIZER_TEST . ' ' . $name, 'post_content' => $content ) );
$front = $make( 'page', 'front', str_repeat( '<p>More words for a long page.</p>', 60 ) );
$blog  = $make( 'page', 'blog', '' );
$make( 'page', 'plain', '<p>Words.</p>' );
$post = $make( 'post', 'post', str_repeat( '<p>Words of a post.</p>', 40 ) );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $front );
update_option( 'page_for_posts', $blog );

$menu = wp_create_nav_menu( ZOLA_CUSTOMIZER_TEST );
$item = static fn( string $title, int $parent = 0 ): int => wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => $title, 'menu-item-url' => home_url( '/#' . sanitize_title( $title ) ), 'menu-item-parent-id' => $parent, 'menu-item-status' => 'publish' ) );
$item( 'First' );
$item( 'Under', $item( 'Second' ) );
set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu, 'top_bar' => $menu ) );
set_theme_mod( 'zola_transparent_header', false );
set_theme_mod( 'zola_header_builder_layout', wp_json_encode( array(
	'desktop' => array( 'rows' => array( 'top' => array( 'left' => array( 'html_1' ), 'center' => array(), 'right' => array( 'menu_top' ) ), 'main' => array( 'left' => array( 'logo' ), 'center' => array( 'menu' ), 'right' => array( 'button', 'cart' ) ), 'bottom' => array( 'left' => array(), 'center' => array(), 'right' => array() ) ) ),
	'mobile'  => array( 'rows' => array( 'top' => array( 'left' => array(), 'center' => array(), 'right' => array() ), 'main' => array( 'left' => array( 'logo' ), 'center' => array(), 'right' => array( 'menu' ) ), 'bottom' => array( 'left' => array(), 'center' => array(), 'right' => array() ) ) ),
) ) );

$expires = time() + HOUR_IN_SECONDS;
$token   = WP_Session_Tokens::get_instance( $admin )->create( $expires );
$cookies = array();
foreach ( array( AUTH_COOKIE => 'auth', LOGGED_IN_COOKIE => 'logged_in' ) as $name => $scheme ) {
	$cookies[] = array( 'name' => $name, 'value' => wp_generate_auth_cookie( $admin, $expires, $scheme, $token ), 'domain' => '127.0.0.1', 'path' => '/' );
}
echo wp_json_encode( array( 'cookies' => $cookies, 'customizer' => admin_url( 'customize.php' ), 'home' => home_url( '/' ), 'blog' => get_permalink( $blog ), 'post' => get_permalink( $post ) ) );
