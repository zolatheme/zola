<?php
/**
 * Zola Builder: what the header and navigation elements share — a menu read
 * as a tree, printed as a list, a bar with dropdowns or an accordion, the
 * panel that slides in from the side, and the search form.
 *
 * Panels open with the browser's popover (a button with popovertarget), so
 * menus, search and the cart work without a script, close with Escape or a
 * click outside, and their buttons say whether they are open.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The menus a navigation element can show: the main menu's place, or any menu by its id. */
function zola_builder_menu_choices(): array {
	$choices = array( '' => __( 'The main menu (Primary)', 'zola' ) );
	foreach ( wp_get_nav_menus() as $menu ) {
		$choices[ (string) $menu->term_id ] = $menu->name;
	}
	return $choices;
}

/** The stylesheet and the few lines of script the header and navigation elements share. */
function zola_builder_register_navigation_assets(): void {
	$style = '/assets/css/builder/elements/navigation.css';
	wp_register_style( 'zola-builder-nav', ZOLA_URI . $style, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $style ) );
	wp_style_add_data( 'zola-builder-nav', 'path', ZOLA_DIR . $style );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_navigation_assets', 5 );

/**
 * A menu as a tree of links. An empty $menu means the menu in the Primary
 * place; with none there, the site's top pages.
 *
 * @param string $menu A menu id, or ''.
 * @return array<int, array{title: string, url: string, current: bool, ancestor: bool, target: string, children: array}>
 */
function zola_builder_menu_tree( string $menu ): array {
	$id = absint( $menu );
	if ( ! $id ) {
		$id = (int) ( get_nav_menu_locations()['primary'] ?? 0 );
	}
	$items = $id ? wp_get_nav_menu_items( $id, array( 'update_post_term_cache' => false ) ) : false;
	if ( ! is_array( $items ) || ! $items ) {
		$tree    = array();
		$current = get_queried_object_id();
		foreach ( get_pages( array( 'parent' => 0, 'sort_column' => 'menu_order,post_title', 'number' => 8 ) ) as $page ) {
			$tree[] = array( 'title' => get_the_title( $page ), 'url' => (string) get_permalink( $page ), 'current' => $page->ID === $current, 'ancestor' => false, 'target' => '', 'children' => array() );
		}
		return $tree;
	}
	if ( function_exists( '_wp_menu_item_classes_by_context' ) ) {
		_wp_menu_item_classes_by_context( $items ); // Marks the current item and its parents, as wp_nav_menu() does.
	}
	$nodes = array();
	foreach ( $items as $item ) {
		$classes             = (array) $item->classes;
		$nodes[ $item->ID ] = array(
			'title'    => (string) $item->title,
			'url'      => (string) $item->url,
			'current'  => in_array( 'current-menu-item', $classes, true ),
			'ancestor' => in_array( 'current-menu-ancestor', $classes, true ) || in_array( 'current-menu-parent', $classes, true ),
			'target'   => '_blank' === $item->target ? '_blank' : '',
			'parent'   => (int) $item->menu_item_parent,
			'children' => array(),
		);
	}
	// Children first, deepest last, so each lands in its parent before that parent is placed.
	foreach ( array_reverse( array_keys( $nodes ), true ) as $key ) {
		$parent = $nodes[ $key ]['parent'];
		if ( $parent && isset( $nodes[ $parent ] ) ) {
			array_unshift( $nodes[ $parent ]['children'], $nodes[ $key ] );
			unset( $nodes[ $key ] );
		}
	}
	return array_values( $nodes );
}

/** One link of a menu, marked when it is the page viewed. */
function zola_builder_menu_link( array $item, string $class ): string {
	$title = wp_kses( $item['title'], array( 'span' => array( 'class' => true ), 'strong' => array(), 'em' => array() ) );
	$url   = esc_url( $item['url'] );
	if ( '' === $url || '#' === $item['url'] ) {
		return '<span class="' . esc_attr( $class ) . '">' . $title . '</span>';
	}
	return '<a class="' . esc_attr( $class ) . '" href="' . $url . '"' . ( $item['current'] ? ' aria-current="page"' : '' ) . ( '_blank' === $item['target'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . $title . '</a>';
}

/**
 * A menu as nested lists: a bar with dropdowns (Navigation) or a plain list
 * (Menu). Dropdowns open on hover and when a link inside has the focus.
 *
 * @param array  $tree  From zola_builder_menu_tree().
 * @param int    $depth How many levels to show.
 * @param string $class Block class, such as zola-el-nav.
 */
function zola_builder_menu_list( array $tree, int $depth, string $class, int $level = 1 ): string {
	$html = '';
	foreach ( $tree as $item ) {
		$sub   = $level < $depth && $item['children'];
		$state = ( $item['current'] ? ' is-current' : '' ) . ( $item['ancestor'] ? ' is-ancestor' : '' ) . ( $sub ? ' has-children' : '' );
		$html .= '<li class="' . esc_attr( $class . '__item' . $state ) . '">' . zola_builder_menu_link( $item, $class . '__link' );
		if ( $sub ) {
			$html .= zola_icon( 'chevron-down', array( 'class' => $class . '__caret' ) );
			$html .= '<ul class="' . esc_attr( $class . '__sub' ) . '" role="list">' . zola_builder_menu_list( $item['children'], $depth, $class, $level + 1 ) . '</ul>';
		}
		$html .= '</li>';
	}
	return $html;
}

/**
 * A menu as an accordion: a parent opens and closes its links (the browser's
 * details element, no script), and its own page is the first link inside.
 * The branch of the page viewed starts open.
 */
function zola_builder_menu_accordion( array $tree, int $depth, string $class = 'zola-el-accordion-nav', int $level = 1 ): string {
	$html = '';
	foreach ( $tree as $item ) {
		$state = $item['current'] ? ' is-current' : '';
		if ( $level < $depth && $item['children'] ) {
			$own   = '' !== $item['url'] && '#' !== $item['url'] ? '<li class="' . esc_attr( $class . '__item' . $state ) . '">' . zola_builder_menu_link( $item, $class . '__link' ) . '</li>' : '';
			$html .= '<li class="' . esc_attr( $class . '__item has-children' ) . '"><details' . ( $item['ancestor'] || $item['current'] ? ' open' : '' ) . '><summary class="' . esc_attr( $class . '__summary' ) . '">' . esc_html( wp_strip_all_tags( $item['title'] ) ) . zola_icon( 'chevron-down', array( 'class' => $class . '__caret' ) ) . '</summary><ul class="' . esc_attr( $class . '__sub' ) . '" role="list">' . $own . zola_builder_menu_accordion( $item['children'], $depth, $class, $level + 1 ) . '</ul></details></li>';
		} else {
			$html .= '<li class="' . esc_attr( $class . '__item' . $state ) . '">' . zola_builder_menu_link( $item, $class . '__link' ) . '</li>';
		}
	}
	return $html;
}

/**
 * A panel that slides in from the side or drops from the top: the browser's
 * popover, so it opens and closes without a script. In the editor it shows
 * open in the page, so what is inside can be edited.
 *
 * @param string $id    Its id, named by the button's popovertarget.
 * @param string $html  What it holds.
 * @param string $label Its name, for screen readers.
 * @param string $side  left, right or top.
 * @param string $style Inline style (width, colours).
 */
function zola_builder_panel( string $id, string $html, string $label, string $side = 'left', string $style = '' ): string {
	$preview = zola_builder_is_preview();
	$close   = '<button class="zola-el-panel__close" type="button" popovertarget="' . esc_attr( $id ) . '" popovertargetaction="hide">' . zola_icon( 'x' ) . '<span class="screen-reader-text">' . esc_html__( 'Close', 'zola' ) . '</span></button>';
	return sprintf(
		'<div class="zola-el-panel zola-el-panel--%s%s" id="%s"%s role="dialog" aria-label="%s"%s>%s<div class="zola-el-panel__body">%s</div></div>',
		esc_attr( $side ),
		$preview ? ' zola-el-panel--preview' : '',
		esc_attr( $id ),
		$preview ? '' : ' popover',
		esc_attr( $label ),
		zola_builder_style_attr( $style ),
		$preview ? '' : $close,
		$html
	);
}

/** The button that opens a panel: an icon, and words shown or only read out. */
function zola_builder_panel_button( string $id, string $icon, string $label, bool $show_label, string $class, string $extra = '' ): string {
	return sprintf(
		'<button class="%s" type="button" popovertarget="%s">%s<span class="%s">%s</span>%s</button>',
		esc_attr( $class ),
		esc_attr( $id ),
		zola_icon( $icon ),
		$show_label ? 'zola-el-panel-button__label' : 'screen-reader-text',
		esc_html( $label ),
		$extra
	);
}

/**
 * A search form that sends to the site's search, or the shop's when only
 * products are searched.
 *
 * @param string $placeholder What the box says while empty.
 * @param bool   $products    Search only the shop's products.
 * @param string $button      The button's words; empty shows only the icon.
 */
function zola_builder_search_form( string $placeholder, bool $products, string $button = '' ): string {
	$id    = wp_unique_id( 'zola-search-' );
	$label = $products ? __( 'Search products', 'zola' ) : __( 'Search this site', 'zola' );
	$type  = $products && post_type_exists( 'product' ) ? '<input type="hidden" name="post_type" value="product">' : '';
	$form = sprintf(
		'<form class="zola-el-search-form__form" role="search" method="get" action="%s"><label class="screen-reader-text" for="%s">%s</label><input class="zola-el-search-form__input" id="%s" type="search" name="s" value="%s" placeholder="%s" autocomplete="off">%s<button class="zola-el-search-form__submit" type="submit">%s%s</button></form>',
		esc_url( home_url( '/' ) ),
		esc_attr( $id ),
		esc_html( $label ),
		esc_attr( $id ),
		esc_attr( get_search_query() ),
		esc_attr( '' === $placeholder ? $label . '…' : $placeholder ),
		$type,
		zola_icon( 'search' ),
		'' === $button ? '<span class="screen-reader-text">' . esc_html__( 'Search', 'zola' ) . '</span>' : '<span>' . esc_html( $button ) . '</span>'
	);
	return function_exists( 'zola_live_search_mark' ) ? zola_live_search_mark( $form, $products ? 'product' : 'any' ) : $form;
}
