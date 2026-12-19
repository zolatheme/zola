<?php
/**
 * Checks for the display conditions every element has (Advanced > Display conditions).
 * Included by content.php, which defines $html and $tree. The visitor is switched in
 * memory only, and put back at the end.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$cond_was  = get_current_user_id();
$cond_text = static fn( string $atts, string $words ): string => '[zola_text' . $atts . ']' . $words . '[/zola_text]';
$cond_time = static fn( string $change ): string => current_datetime()->modify( $change )->format( 'Y-m-d\TH:i' );

$cond_options = zola_builder_get_element( 'zola_text' )['options'];
zola_check( 'conditions: every element has them, in their own group', isset( $cond_options['show_to'], $cond_options['show_role'], $cond_options['show_from'], $cond_options['show_until'] ) && 'conditions' === $cond_options['show_to']['group'] && isset( zola_builder_get_element( 'zola_section' )['options']['show_to'] ) );
zola_check( 'conditions: the roles to choose from are the site\'s', isset( $cond_options['show_role']['choices']['administrator'], $cond_options['show_role']['choices'][''] ) );
zola_check( 'conditions: a value outside the choices is dropped', '' === zola_builder_sanitize_value( $cond_options['show_to'], 'sometimes' ) && '' === zola_builder_sanitize_value( $cond_options['show_role'], 'nobody' ) && '' === zola_builder_sanitize_value( $cond_options['show_from'], 'tomorrow' ) );
if ( function_exists( 'pll_languages_list' ) ) {
	zola_check( 'conditions: with a translation plugin, a language can be chosen', isset( $cond_options['show_lang']['choices'][''] ) && count( $cond_options['show_lang']['choices'] ) > 1 );
}

wp_set_current_user( 0 );
$out = $html( $cond_text( ' show_to="in"', 'Members only' ) . $cond_text( ' show_to="out"', 'Guests only' ) . $cond_text( '', 'For all' ) );
zola_check( 'conditions: a visitor sees what is for visitors, not for members', ! str_contains( $out, 'Members only' ) && str_contains( $out, 'Guests only' ) && str_contains( $out, 'For all' ), $out );
$out = $html( $cond_text( ' show_role="administrator"', 'Admins only' ) );
zola_check( 'conditions: a role is never met by a visitor', ! str_contains( $out, 'Admins only' ), $out );

$cond_admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( $cond_admin ) {
	wp_set_current_user( (int) $cond_admin[0] );
	$out = $html( $cond_text( ' show_to="in"', 'Members only' ) . $cond_text( ' show_to="out"', 'Guests only' ) . $cond_text( ' show_role="administrator"', 'Admins only' ) . $cond_text( ' show_role="subscriber"', 'Subscribers only' ) );
	zola_check( 'conditions: a signed-in administrator sees what is for members and for the role', str_contains( $out, 'Members only' ) && ! str_contains( $out, 'Guests only' ) && str_contains( $out, 'Admins only' ) && ! str_contains( $out, 'Subscribers only' ), $out );
	wp_set_current_user( 0 );
}

$out = $html(
	$cond_text( ' show_from="' . $cond_time( '+1 day' ) . '"', 'Not yet' )
	. $cond_text( ' show_until="' . $cond_time( '-1 day' ) . '"', 'Over' )
	. $cond_text( ' show_from="' . $cond_time( '-1 day' ) . '" show_until="' . $cond_time( '+1 day' ) . '"', 'Running now' )
);
zola_check( 'conditions: dates leave out what has not started and what is over', ! str_contains( $out, 'Not yet' ) && ! str_contains( $out, 'Over' ) && str_contains( $out, 'Running now' ), $out );

$out = $html( '[zola_section show_to="in"][zola_row][zola_col][zola_text]Inside a hidden section[/zola_text][/zola_col][/zola_row][/zola_section]' );
zola_check( 'conditions: a container left out takes its children with it', ! str_contains( $out, 'Inside a hidden section' ) && ! str_contains( $out, 'zola-el-section' ), $out );

$out = zola_builder_render_preview( $tree( $cond_text( ' show_to="in"', 'Members only' ) . $cond_text( ' show_from="' . $cond_time( '+1 day' ) . '"', 'Not yet' ) ) );
zola_check( 'conditions: the editor shows every element', str_contains( $out, 'Members only' ) && str_contains( $out, 'Not yet' ), $out );
zola_check( 'conditions: they are not written on the page as classes or styles', ! str_contains( $html( $cond_text( ' show_to="out"', 'x' ) ), 'show' ) );

$cond_filter = static fn( bool $met, array $atts ): bool => $met && 'Blocked' !== ( $atts['layer'] ?? '' );
add_filter( 'zola_builder_conditions_met', $cond_filter, 10, 2 );
$out = $html( $cond_text( ' layer="Blocked"', 'Filtered out' ) . $cond_text( '', 'Still here' ) );
remove_filter( 'zola_builder_conditions_met', $cond_filter, 10 );
zola_check( 'conditions: a filter can add a condition of its own', ! str_contains( $out, 'Filtered out' ) && str_contains( $out, 'Still here' ), $out );

wp_set_current_user( $cond_was );
