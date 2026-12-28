<?php
/**
 * Zola Builder elements: the My account page, laid out in the builder.
 *
 * **Account** hands the page to the shop's own account code, which still decides
 * what a visitor sees: the sign-in and register forms when signed out, the lost
 * password and email confirmation pages, and its notices. Only where the shop would
 * draw the signed-in account (its `myaccount/my-account.php` template) are the parts
 * placed in the builder drawn instead, in any rows and columns: **Account Menu
 * Links** (the shop's account menu) and **Account Content** (the dashboard, orders,
 * downloads, addresses and account details, as the menu chooses). Ready-made layouts
 * are listed under "Account page" in the Sections tab.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Account element and its parts. */
function zola_builder_register_account_elements(): void {
	$shop = array(
		'group'  => 'shop',
		'listed' => zola_builder_has_shop(),
		'needs'  => 'shop',
		'styles' => array( 'zola-builder-shop' ),
	);
	zola_builder_register_element( 'zola_account', $shop + array(
		'title'     => __( 'Account', 'zola' ),
		'icon'      => 'user-circle',
		'container' => true,
		// Its parts are drawn when the shop gets to the signed-in account, not before.
		'loop'      => true,
		'help'      => __( 'For the My account page (WooCommerce > Settings > Advanced). Put Account Menu Links and Account Content inside it, in any rows and columns, and remove the shop’s own My Account block from the page. Visitors who are signed out still get the shop’s sign-in form.', 'zola' ),
		'options'   => array(),
		'render'    => 'zola_builder_render_account',
	) );
	zola_builder_register_element( 'zola_account_navigation', $shop + array(
		'title'   => __( 'Account Menu Links', 'zola' ),
		'icon'    => 'list-details',
		'help'    => __( 'Goes inside an Account element: the links to the dashboard, orders, addresses, account details and signing out.', 'zola' ),
		'options' => array(
			'layout' => array(
				'type'         => 'select',
				'label'        => __( 'Layout', 'zola' ),
				'default'      => 'list',
				'choices'      => array(
					'list' => __( 'List', 'zola' ),
					'tabs' => __( 'Tabs', 'zola' ),
				),
				'control'      => 'buttons',
				'choice_icons' => array( 'list' => 'layout-rows', 'tabs' => 'layout-columns' ),
			),
		),
		'render'  => 'zola_builder_render_account_navigation',
	) );
	zola_builder_register_element( 'zola_account_content', $shop + array(
		'title'  => __( 'Account Content', 'zola' ),
		'icon'   => 'user',
		'help'   => __( 'Goes inside an Account element: what the menu link chosen shows — the dashboard, orders, downloads, addresses or account details.', 'zola' ),
		'render' => 'zola_builder_render_account_content',
	) );
}
add_action( 'init', 'zola_builder_register_account_elements', 9 );

/** The Account element being drawn, while the shop draws its page: its node and whether it is for the editor. */
function &zola_builder_account_parts(): ?array {
	static $parts = null;
	return $parts;
}

/** The Account element: the shop's own account page, with the parts drawn where its signed-in account would be. */
function zola_builder_render_account( array $atts, string $inner, string $tag, array $node ): string {
	if ( ! zola_builder_checkout_ready() ) {
		return zola_builder_no_product( 'zola-el-account' );
	}
	$preview = zola_builder_rendering_preview();
	$parts   =& zola_builder_account_parts();
	$outer   = $parts;
	$parts   = array( $node, $preview );
	try {
		if ( zola_builder_is_preview() ) {
			// The editor: the parts as the person editing sees their own account.
			$html = '<div class="woocommerce">' . zola_builder_render_children( $node, $preview ) . '</div>';
		} else {
			add_filter( 'wc_get_template', 'zola_builder_account_template', 10, 2 );
			$html = WC_Shortcodes::my_account( array() );
			remove_filter( 'wc_get_template', 'zola_builder_account_template', 10 );
		}
	} finally {
		$parts = $outer;
	}
	return '<div class="zola-el-account">' . $html . '</div>';
}

/** While an Account element is drawn, the shop's signed-in account template is the builder's parts. */
function zola_builder_account_template( $located, $template_name ) {
	return 'myaccount/my-account.php' === $template_name && null !== zola_builder_account_parts()
		? ZOLA_DIR . '/inc/builder/elements/account-parts.php'
		: $located;
}

/** Account Menu Links: the shop's account menu, as a list or as tabs. */
function zola_builder_render_account_navigation( array $atts ): string {
	// On the page only inside an Account element, for someone signed in; the editor may draw one part alone.
	if ( ! is_user_logged_in() || ( null === zola_builder_account_parts() && ! zola_builder_is_preview() ) ) {
		return '';
	}
	// The editor's own query leaves the shop unsure the dashboard is open, though the content shows it: mark it.
	$mark = zola_builder_is_preview() && '' === WC()->query->get_current_endpoint();
	if ( $mark ) {
		add_filter( 'woocommerce_account_menu_item_classes', 'zola_builder_account_dashboard_active', 10, 2 );
	}
	ob_start();
	try {
		do_action( 'woocommerce_account_navigation' );
	} finally {
		remove_filter( 'woocommerce_account_menu_item_classes', 'zola_builder_account_dashboard_active', 10 );
	}
	return '<div class="zola-el-account-nav zola-el-account-nav--' . ( 'tabs' === $atts['layout'] ? 'tabs' : 'list' ) . '">' . ob_get_clean() . '</div>';
}

/** In the editor, the Dashboard link is the one shown as open when no other part of the account is. */
function zola_builder_account_dashboard_active( array $classes, string $endpoint ): array {
	if ( 'dashboard' === $endpoint && ! in_array( 'is-active', $classes, true ) ) {
		$classes[] = 'is-active';
	}
	return $classes;
}

/** Account Content: what the chosen menu link shows, with the shop's notices above it. */
function zola_builder_render_account_content(): string {
	// On the page only inside an Account element, for someone signed in; the editor may draw one part alone.
	if ( ! is_user_logged_in() || ( null === zola_builder_account_parts() && ! zola_builder_is_preview() ) ) {
		return '';
	}
	ob_start();
	echo '<div class="woocommerce-MyAccount-content">';
	do_action( 'woocommerce_account_content' );
	echo '</div>';
	return '<div class="zola-el-account-content">' . ob_get_clean() . '</div>';
}

/** Ready-made account pages, under "Account page" in the Sections tab. */
function zola_builder_account_ready_sections( array $sections ): array {
	if ( ! zola_builder_has_shop() ) {
		return $sections;
	}
	$sections['account-side'] = array(
		'title' => __( 'Menu beside the content', 'zola' ),
		'icon'  => 'layout-sidebar-right',
		'group' => 'account',
		'tree'  => zola_builder_part( 'section', array(), array(
			zola_builder_part( 'account', array(), array(
				zola_builder_part( 'row', array( 'gap' => '56px', 'gap_t' => '32px', 'gap_m' => '24px' ), array(
					zola_builder_part( 'col', array( 'span' => '3', 'span_t' => '12' ), array( zola_builder_part( 'account_navigation' ) ) ),
					zola_builder_part( 'col', array( 'span' => '9', 'span_t' => '12' ), array( zola_builder_part( 'account_content' ) ) ),
				) ),
			) ),
		) ),
	);
	$sections['account-tabs'] = array(
		'title' => __( 'Menu as tabs above the content', 'zola' ),
		'icon'  => 'layout-rows',
		'group' => 'account',
		'tree'  => zola_builder_part( 'section', array( 'width' => 'content' ), array(
			zola_builder_part( 'account', array(), array(
				zola_builder_part( 'account_navigation', array( 'layout' => 'tabs' ) ),
				zola_builder_part( 'account_content', array( 'mt' => '32px' ) ),
			) ),
		) ),
	);
	return $sections;
}
add_filter( 'zola_builder_ready_sections', 'zola_builder_account_ready_sections', 12 );
