<?php
/**
 * Zola Builder element: Account Nav Item — an account icon for the header,
 * leading to the log-in page or the member's account.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Account Nav Item element. */
function zola_builder_register_account_item_element(): void {
	zola_builder_register_element( 'zola_account_item', array(
		'title'   => __( 'Account Nav Item', 'zola' ),
		'icon'    => 'user',
		'group'   => 'navigation',
		'styles'  => array( 'zola-builder-nav' ),
		'options' => array(
			'icon' => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ), 'default' => 'user' ),
		),
		'render'  => 'zola_builder_render_account_item',
	) );
}
add_action( 'init', 'zola_builder_register_account_item_element', 9 );

function zola_builder_render_account_item( array $atts ): string {
	$label = is_user_logged_in() ? __( 'My account', 'zola' ) : __( 'Log in', 'zola' );
	return '<a class="zola-el-icon-link zola-el-account-item" href="' . esc_url( zola_builder_account_url() ) . '">' . zola_icon( '' === $atts['icon'] ? 'user' : $atts['icon'] ) . '<span class="screen-reader-text">' . esc_html( $label ) . '</span></a>';
}
