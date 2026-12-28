<?php
/**
 * Checks for the slider, video, posts and products elements, theme colors,
 * animations, edge shapes and presets. Included by content.php, which
 * defines $html and $tree.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

// Slider.
$out = $html( '[zola_slider][zola_slide]<p>A</p>[/zola_slide][zola_slide]<p>B</p>[/zola_slide][zola_slide]<p>C</p>[/zola_slide][/zola_slider]' );
zola_check( 'slider: every slide is labelled with its place', 3 === substr_count( $out, 'class="zola-el-slide ' ) && str_contains( $out, esc_attr( sprintf( __( '%1$d of %2$d', 'zola' ), 3, 3 ) ) ), $out );
zola_check( 'slider: one dot per slide, the first marked current', 3 === substr_count( $out, 'zola-el-slider__dot' ) - substr_count( $out, 'zola-el-slider__dots' ) && 1 === substr_count( $out, 'aria-current="true"' ), $out );
zola_check( 'slider: arrows and dots are buttons', 5 === substr_count( $out, '<button type="button"' ), $out );
zola_check( 'slider: the track can be reached by keyboard without script', str_contains( $out, 'zola-el-slider__track" tabindex="0"' ), $out );

// Video: nothing is fetched from the video site before a click.
$out = $html( '[zola_video url="https://www.youtube.com/watch?v=dQw4w9WgXcQ"][/zola_video]' );
zola_check( 'video: YouTube waits for a click', ! str_contains( $out, '<iframe' ) && str_contains( $out, 'href="https://www.youtube.com/watch?v=dQw4w9WgXcQ"' ), $out );
zola_check( 'video: YouTube plays from the no-cookie address', str_contains( $out, 'data-embed="https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ' ), $out );
$out = $html( '[zola_video url="https://vimeo.com/76979871"][/zola_video]' );
zola_check( 'video: Vimeo asks not to track', str_contains( $out, 'player.vimeo.com/video/76979871?' ) && str_contains( $out, 'dnt=1' ), $out );
foreach ( array( 'javascript:alert(1)', 'https://www.youtube.com/watch?v=abc&quot;&gt;&lt;script&gt;x', 'https://evil.example/watch?v=dQw4w9WgXcQ' ) as $bad ) {
	$out = $html( '[zola_video url="' . $bad . '"][/zola_video]' );
	zola_check( "video: a bad address shows nothing ($bad)", ! str_contains( $out, '<script' ) && ! str_contains( $out, 'javascript:' ) && ! str_contains( $out, 'data-embed' ), $out );
}

// Theme colors.
zola_check( 'colors: a theme color becomes its variable with a fallback', str_starts_with( zola_builder_color( 'global:accent' ), 'var(--zola-accent,#' ) );
zola_check( 'colors: a plain color stays as it is', '#123456' === zola_builder_color( '#123456' ) );
zola_check( 'colors: anything else is dropped', '' === zola_builder_color( 'global:nope' ) && '' === zola_builder_color( 'red;background:url(x)' ) && '' === zola_builder_color( 'var(--x)' ) );
zola_check( 'colors: the hex form of a theme color is a color', (bool) sanitize_hex_color( zola_builder_color_hex( 'global:accent' ) ) );
$out = $html( '[zola_section bg="global:accent" color="global:nope"][/zola_section]' );
zola_check( 'colors: a section uses the theme color and drops the unknown one', str_contains( $out, 'background-color:var(--zola-accent' ) && str_contains( $out, ';color:var(--zola-on-accent' ) && ! str_contains( $out, 'nope' ), $out );
$out = $html( '[zola_section bg="red;background:url(x)"][/zola_section]' );
zola_check( 'colors: style cannot be injected through a color', ! str_contains( $out, 'url(' ) && ! str_contains( $out, 'red;' ), $out );
// A color with its opacity behind it.
zola_check( 'colors: a see-through color is mixed with nothing', 'color-mix(in srgb,#123456 40%,transparent)' === zola_builder_color( '#123456/40' ) );
zola_check( 'colors: a see-through theme color stays tied to its variable', 1 === preg_match( '~^color-mix\(in srgb,var\(--zola-accent,#[0-9a-f]{3,6}\) 40%,transparent\)$~i', zola_builder_color( 'global:accent/40' ) ), zola_builder_color( 'global:accent/40' ) );
zola_check( 'colors: fully opaque is the plain color, more than that is not possible', '#123456' === zola_builder_color( '#123456/100' ) && '#123456' === zola_builder_color( '#123456/999' ) );
zola_check( 'colors: an opacity that is not one drops the color', '' === zola_builder_color( '#123456/4x' ) && '' === zola_builder_color( '#123456/' ) && '' === zola_builder_color( '#123456/40/50' ) && '' === zola_builder_color( "#123456/40\n" ) && '' === zola_builder_color( '/40' ) );
zola_check( 'colors: the hex form of a see-through color lies between it and the page background', zola_builder_color_hex( '#000000/50' ) !== '#000000' && 1 === preg_match( '/^#[0-9a-f]{6}$/', zola_builder_color_hex( '#000000/50' ) ) && zola_builder_color_hex( '#000/0' ) === strtolower( zola_builder_color_hex( zola_builder_global_colors()['paper']['value'] . '/99' ) ), zola_builder_color_hex( '#000/0' ) );
$out = zola_builder_serialize_tree( $tree( '[zola_section bg="global:accent/40" color="#fff/7" overlay="#000000/30"][/zola_section]' ) );
zola_check( 'colors: the opacity is stored, but not on an overlay, which has its own', str_contains( $out, '{"bg":"global:accent/40","color":"#fff/7","overlay":"#000000"}' ), $out );
zola_check( 'colors: a theme color is stored by name', str_contains( zola_builder_serialize_tree( $tree( '[zola_section bg="global:accent"][/zola_section]' ) ), '{"bg":"global:accent"}' ) );

// Animation.
$out = $html( '[zola_text animation="up" animation_time="800" animation_delay="100"]<p>x</p>[/zola_text]' );
zola_check( 'animation: the class and timing reach the page', str_contains( $out, 'zola-anim zola-anim--up' ) && str_contains( $out, '--zb-anim-time:800ms' ) && str_contains( $out, '--zb-anim-delay:100ms' ), $out );
$out = $html( '[zola_text animation="spin" animation_time="99999"]<p>x</p>[/zola_text]' );
zola_check( 'animation: unknown names are dropped', ! str_contains( $out, 'zola-anim' ), $out );
$theme_css = (string) file_get_contents( get_template_directory() . '/assets/css/builder/content.css' );
zola_check( 'animation: nothing is hidden until the script marks the page', ! preg_match( '~(^|\})\s*\.zola-anim[^{]*\{[^}]*opacity:\s*0~', $theme_css ) );

// Edge shapes.
$out = $html( '[zola_section shape_top="wave" shape_bottom="tilt"][/zola_section]' );
zola_check( 'shapes: both edges are drawn and hidden from screen readers', 2 === substr_count( $out, '<svg' ) && 2 === substr_count( $out, 'zola-el-shape ' ) && 2 === substr_count( $out, 'aria-hidden="true"' ), $out );
$out = $html( '[zola_section shape_bottom="<svg onload=x>"][/zola_section]' );
zola_check( 'shapes: an unknown shape draws nothing', ! str_contains( $out, '<svg' ) && ! str_contains( $out, 'onload' ), $out );

// Presets: every look of one element sets the same options.
foreach ( zola_builder_get_elements() as $tag => $element ) {
	$looks = $element['presets'] ?? array();
	if ( count( $looks ) < 2 ) {
		continue;
	}
	$keys = array_map( static function ( $look ) {
		$names = array_keys( $look['atts'] ?? array() );
		sort( $names );
		return implode( ',', $names );
	}, $looks );
	zola_check( "$tag: every preset sets the same options", 1 === count( array_unique( $keys ) ), implode( ' | ', $keys ) );
}

// Posts.
$published = (int) wp_count_posts()->publish;
if ( $published ) {
	$out = $html( '[zola_posts count="1"][/zola_posts]' );
	zola_check( 'posts: uses the theme post card', 1 === substr_count( $out, '<article class="post-card' ), $out );
	$out = $html( '[zola_posts count="1" post_type="nope&lt;script&gt;"][/zola_posts]' );
	zola_check( 'posts: an unknown post type shows no script', ! str_contains( $out, '<script' ) );
}
$server = rest_get_server();
zola_check( 'posts: the next-page route is registered', isset( $server->get_routes()['/zola/v1/list/(?P<kind>posts|products)/(?P<id>\d+)'] ) || (bool) preg_grep( '~^/zola/v1/list/~', array_keys( $server->get_routes() ) ) );

// Products without a shop plugin.
if ( ! class_exists( 'WooCommerce' ) ) {
	zola_check( 'products: not offered without a shop plugin', empty( zola_builder_get_element( 'zola_products' )['listed'] ) );
	wp_set_current_user( 0 );
	$out = $html( '[zola_products count="2"][/zola_products]' );
	zola_check( 'products: visitors see nothing without a shop plugin', '' === trim( wp_strip_all_tags( $out ) ), $out );
	wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );
}
