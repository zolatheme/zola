<?php
/**
 * Zola Builder element: Account Menu — "Log in" for a visitor; for a member,
 * their name opening the pages of their account (the shop's My Account pages
 * when the shop is on).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Account Menu element. */
function zola_builder_register_account_menu_element(): void {
	zola_builder_register_element( 'zola_account_menu', array(
		'title'   => __( 'Account Menu', 'zola' ),
		'icon'    => 'user-circle',
		'group'   => 'navigation',
		'styles'  => array( 'zola-builder-nav' ),
		'options' => array(
			'login' => array( 'type' => 'text', 'label' => __( 'Text for visitors', 'zola' ), 'default' => __( 'Log in', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_account_menu',
	) );
}
add_action( 'init', 'zola_builder_register_account_menu_element', 9 );

/** Where a visitor logs in and a member finds their account: the shop's My Account page, or WordPress' own. */
function zola_builder_account_url(): string {
	$url = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'myaccount' ) : '';
	if ( '' !== $url && wc_get_page_id( 'myaccount' ) > 0 ) {
		return $url;
	}
	return is_user_logged_in() ? (string) get_edit_profile_url() : wp_login_url( is_singular() ? (string) get_permalink() : home_url( '/' ) );
}

/** The pages of a member's account, label => address. */
function zola_builder_account_links(): array {
	if ( function_exists( 'wc_get_account_menu_items' ) && wc_get_page_id( 'myaccount' ) > 0 ) {
		$links = array();
		foreach ( wc_get_account_menu_items() as $endpoint => $label ) {
			$links[ $label ] = (string) wc_get_account_endpoint_url( $endpoint );
		}
		return $links;
	}
	return array(
		__( 'Profile', 'zola' ) => (string) get_edit_profile_url(),
		__( 'Log out', 'zola' ) => wp_logout_url( home_url( '/' ) ),
	);
}

function zola_builder_render_account_menu( array $atts ): string {
	if ( ! is_user_logged_in() || zola_builder_is_preview() ) {
		$text = '' === $atts['login'] ? __( 'Log in', 'zola' ) : $atts['login'];
		return '<div class="zola-el-account"><a class="zola-el-account__link" href="' . esc_url( zola_builder_account_url() ) . '">' . zola_icon( 'user' ) . '<span>' . esc_html( $text ) . '</span></a></div>';
	}
	$links = '';
	foreach ( zola_builder_account_links() as $label => $url ) {
		$links .= '<li><a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
	}
	$user = wp_get_current_user();
	return '<div class="zola-el-account"><details class="zola-el-account__menu"><summary class="zola-el-account__link">' . zola_icon( 'user' ) . '<span>' . esc_html( $user->display_name ) . '</span>' . zola_icon( 'chevron-down' ) . '</summary><ul class="zola-el-account__list" role="list">' . $links . '</ul></details></div>';
}
