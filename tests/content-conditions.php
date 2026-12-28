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

$cond_field = zola_builder_get_element( 'zola_text' )['options']['show_if'] ?? array();
$cond_clean = static fn( string $said ): string => zola_builder_sanitize_value( $cond_field, $said );
zola_check( 'conditions: every element has them, in their own group', 'conditions' === ( $cond_field['group'] ?? '' ) && isset( zola_builder_get_element( 'zola_section' )['options']['show_if'] ) );
zola_check( 'conditions: the roles to choose from are the site\'s', isset( zola_builder_condition_kinds()['role']['value']['choices']['administrator'] ) );
zola_check( 'conditions: a sentence is stored the one way', 'visitor in and role is editor or date from 2026-12-01T10:00' === $cond_clean( "  visitor  in and role is editor\n or date from 2026-12-01T10:00 " ), $cond_clean( "  visitor  in and role is editor\n or date from 2026-12-01T10:00 " ) );
zola_check( 'conditions: a check without its value, or with one that is no date, is left out', 'visitor out' === $cond_clean( 'date from and visitor out or date until tomorrow or role is' ) );
zola_check( 'conditions: nothing in a sentence can end the block or attribute it is stored in', '' === $cond_clean( 'role is "><script> or role is --\' or [zola_text] is x' ), $cond_clean( 'role is "><script> or role is --\' or [zola_text] is x' ) );
zola_check( 'conditions: a check the site does not know now stays, and keeps the element from everyone', 'role is gone or planet is mars' === $cond_clean( 'role is gone or planet is mars' ) && ! str_contains( $html( $cond_text( ' show_if="role is gone or planet is mars"', 'Left out' ) ), 'Left out' ) );
if ( function_exists( 'pll_languages_list' ) ) {
	zola_check( 'conditions: with a translation plugin, a language can be chosen', count( zola_builder_condition_kinds()['language']['value']['choices'] ) > 1 );
}
zola_check( 'conditions: the five options that said this before still do', 'visitor in and role is editor and date until 2026-12-01T10:00' === ( $tree( $cond_text( ' show_to="in" show_role="editor" show_until="2026-12-01T10:00"', 'x' ) )[0]['atts']['show_if'] ?? '' ) );

wp_set_current_user( 0 );
$out = $html( $cond_text( ' show_if="visitor in"', 'Members only' ) . $cond_text( ' show_if="visitor out"', 'Guests only' ) . $cond_text( '', 'For all' ) );
zola_check( 'conditions: a visitor sees what is for visitors, not for members', ! str_contains( $out, 'Members only' ) && str_contains( $out, 'Guests only' ) && str_contains( $out, 'For all' ), $out );
$out = $html( $cond_text( ' show_if="role is administrator"', 'Admins only' ) );
zola_check( 'conditions: a role is never met by a visitor', ! str_contains( $out, 'Admins only' ), $out );

$cond_admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( $cond_admin ) {
	wp_set_current_user( (int) $cond_admin[0] );
	$out = $html( $cond_text( ' show_if="visitor in"', 'Members only' ) . $cond_text( ' show_if="visitor out"', 'Guests only' ) . $cond_text( ' show_if="role is administrator"', 'Admins only' ) . $cond_text( ' show_if="role is subscriber"', 'Subscribers only' ) );
	zola_check( 'conditions: a signed-in administrator sees what is for members and for the role', str_contains( $out, 'Members only' ) && ! str_contains( $out, 'Guests only' ) && str_contains( $out, 'Admins only' ) && ! str_contains( $out, 'Subscribers only' ), $out );
	wp_set_current_user( 0 );
}

$out = $html(
	$cond_text( ' show_if="date from ' . $cond_time( '+1 day' ) . '"', 'Not yet' )
	. $cond_text( ' show_if="date until ' . $cond_time( '-1 day' ) . '"', 'Over' )
	. $cond_text( ' show_if="date from ' . $cond_time( '-1 day' ) . ' and date until ' . $cond_time( '+1 day' ) . '"', 'Running now' )
);
zola_check( 'conditions: dates leave out what has not started and what is over', ! str_contains( $out, 'Not yet' ) && ! str_contains( $out, 'Over' ) && str_contains( $out, 'Running now' ), $out );

$out = $html( $cond_text( ' show_if="visitor in and role is editor or visitor out"', 'Either way' ) . $cond_text( ' show_if="visitor out and role is editor"', 'Never both' ) . $cond_text( ' show_if="role not editor"', 'Not an editor' ) );
zola_check( 'conditions: "and" binds first, one group is enough, and "is not" turns a check round', str_contains( $out, 'Either way' ) && ! str_contains( $out, 'Never both' ) && str_contains( $out, 'Not an editor' ), $out );

$out = $html( '[zola_section show_if="visitor in"][zola_row][zola_col][zola_text]Inside a hidden section[/zola_text][/zola_col][/zola_row][/zola_section]' );
zola_check( 'conditions: a container left out takes its children with it', ! str_contains( $out, 'Inside a hidden section' ) && ! str_contains( $out, 'zola-el-section' ), $out );

$out = zola_builder_render_preview( $tree( $cond_text( ' show_if="visitor in"', 'Members only' ) . $cond_text( ' show_if="date from ' . $cond_time( '+1 day' ) . '"', 'Not yet' ) ) );
zola_check( 'conditions: the editor shows every element', str_contains( $out, 'Members only' ) && str_contains( $out, 'Not yet' ), $out );
zola_check( 'conditions: they are not written on the page as classes or styles', ! str_contains( $html( $cond_text( ' show_if="visitor out"', 'x' ) ), 'show' ) );

$cond_filter = static fn( bool $met, array $atts ): bool => $met && 'Blocked' !== ( $atts['layer'] ?? '' );
add_filter( 'zola_builder_conditions_met', $cond_filter, 10, 2 );
$out = $html( $cond_text( ' layer="Blocked"', 'Filtered out' ) . $cond_text( '', 'Still here' ) );
remove_filter( 'zola_builder_conditions_met', $cond_filter, 10 );
zola_check( 'conditions: a filter can add a condition of its own', ! str_contains( $out, 'Filtered out' ) && str_contains( $out, 'Still here' ), $out );

wp_set_current_user( $cond_was );
