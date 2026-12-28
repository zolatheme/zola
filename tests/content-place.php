<?php
/**
 * Checks for how elements move and where they lie: the animations, played once,
 * again or with the scrolling, on the parts one after another; parallax; an
 * element laid over its container; what is cut off; the order of columns.
 * Included by content.php, which defines $html and $tree. Nothing is stored.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$place_text = static fn( string $atts, string $words = 'x' ): string => '[zola_text' . $atts . ']<p>' . $words . '</p>[/zola_text]';

$out = $html( $place_text( ' animation="blur" animation_play="again" animation_ease="spring" animation_far="80"' ) );
zola_check( 'motion: an animation that plays every time, with a spring', str_contains( $out, 'zola-anim zola-anim--blur zola-anim-again' ) && str_contains( $out, '--zb-anim-far:80px' ) && str_contains( $out, '--zb-anim-ease:cubic-bezier(' ), $out );
$out = $html( $place_text( ' animation="up" animation_play="scroll" animation_time="900"' ) );
zola_check( 'motion: one that follows the scrolling has no clock and is not watched by the script', str_contains( $out, 'zola-anim-scroll zola-anim--up' ) && ! str_contains( $out, '"zola-anim ' ) && ! str_contains( $out, '900ms' ), $out );
$out = $html( $place_text( ' parallax="-3"' ) . $place_text( ' parallax="0"', 'still' ) );
zola_check( 'motion: parallax below zero runs behind the page; at zero there is none', str_contains( $out, '--zb-parallax:-36px' ) && 1 === substr_count( $out, 'zola-parallax' ), $out );
zola_check( 'motion: what was left at its usual value is not written on the page', ! str_contains( $html( $place_text( ' animation="up"' ) ), '--zb-anim' ) );

$out = $html( '[zola_row animation="up" animation_each="1" animation_step="200" animation_delay="100"][zola_col]a[/zola_col][zola_col animation="fade"]b[/zola_col][zola_col]c[/zola_col][/zola_row]' );
preg_match( '/<div class="zola-el-row[^>]*>/', $out, $place_row );
zola_check( 'motion: on the parts one after another, not on the container', ! str_contains( $place_row[0], 'zola-anim' ) && str_contains( $out, '--zb-anim-delay:100ms' ) && str_contains( $out, '--zb-anim-delay:500ms' ) && 2 === substr_count( $out, 'zola-anim--up' ), $out );
zola_check( 'motion: a part with an animation of its own keeps it', 1 === substr_count( $out, 'zola-anim--fade' ) );
zola_check( 'motion: only what has parts offers it', isset( zola_builder_get_element( 'zola_row' )['options']['animation_each'], zola_builder_get_element( 'zola_gallery' )['options']['animation_each'] ) && ! isset( zola_builder_get_element( 'zola_text' )['options']['animation_each'] ) );
$place_pics = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 2, 'fields' => 'ids' ) );
if ( 2 === count( $place_pics ) ) {
	$out = $html( '[zola_gallery ids="' . implode( ',', $place_pics ) . '" animation="zoom" animation_each="1"]' );
	zola_check( 'motion: the pictures of a gallery come one after another', 2 === substr_count( $out, 'zola-anim--zoom' ) && 1 === substr_count( $out, '--zb-anim-delay:120ms' ), $out );
}

$out = $html( '[zola_section][zola_image src="https://example.com/a.png" place="over" place_spot="bottom-left" place_x="-12px" place_y="5%" place_x_m="0" z="3"][/zola_section]' );
zola_check( 'place: an element laid over its container, from a corner', str_contains( $out, 'zola-over zola-over--bottom zola-over--left zola-z' ) && str_contains( $out, '--zb-at-x:-12px;--zb-at-x-m:0px;--zb-at-y:5%;--zb-z:3' ), $out );
zola_check( 'place: the container holds it', 1 === preg_match( '/<section class="[^"]*zola-holds/', $out ), $out );
$out = $html( '[zola_section][zola_image src="https://example.com/a.png" place_x="9px"][/zola_section]' );
zola_check( 'place: in its place, how far it would move means nothing', ! str_contains( $out, 'zola-over' ) && ! str_contains( $out, 'zola-holds' ) && ! str_contains( $out, '9px' ), $out );
zola_check( 'place: a distance can be below zero, but is always a length', '-1.5rem' === zola_sanitize_css_offset( '-1.5rem' ) && '0px' === zola_sanitize_css_offset( '0' ) && '' === zola_sanitize_css_offset( '--5px' ) && '' === zola_sanitize_css_offset( '-' ) && '' === zola_sanitize_css_offset( 'calc(1px)' ) );
zola_check( 'place: a container can cut off what reaches past it, other elements have nothing to cut', str_contains( $html( '[zola_section overflow="clip-x"][/zola_section]' ), 'zola-clip-x' ) && ! isset( zola_builder_get_element( 'zola_text' )['options']['overflow'] ) );

$out = $html( '[zola_row turned="mobile"][zola_col]a[/zola_col][zola_col]b[/zola_col][zola_col order_m="1"]c[/zola_col][/zola_row]' );
zola_check( 'order: the last column first on phones only', str_contains( $out, '--zb-order-m:3' ) && str_contains( $out, '--zb-order-m:2' ) && ! str_contains( $out, '--zb-order-t' ) && ! str_contains( $out, '--zb-order:' ), $out );
zola_check( 'order: a column with a place of its own keeps it', str_contains( $out, '--zb-order-m:1' ) );
$out = zola_builder_serialize_tree( $tree( '[zola_row turned="tablet" animation="up" animation_each="1"][zola_col]a[/zola_col][/zola_row]' ) );
zola_check( 'order: what a container hands down is not stored with its parts', 1 === substr_count( $out, 'animation":' ) && ! str_contains( $out, '"order"' ), $out );
