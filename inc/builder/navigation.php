<?php
/**
 * Zola Builder: what the header and navigation elements share — the items of
 * a menu as the editor changes them, a menu read as a tree, printed as a list,
 * a bar with dropdowns or an accordion, the panel that slides in from the
 * side, and the search form.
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

/** The stylesheet the header and navigation elements share, and the script behind submenus, a header that stays and the Announcement Bar. */
function zola_builder_register_navigation_assets(): void {
	$style  = '/assets/css/builder/elements/navigation.css';
	$script = '/assets/js/builder/header.js';
	wp_register_style( 'zola-builder-nav', ZOLA_URI . $style, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $style ) );
	wp_style_add_data( 'zola-builder-nav', 'path', ZOLA_DIR . $style );
	wp_register_script( 'zola-builder-header', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_navigation_assets', 5 );

/* ---------- the items of a menu, in the options of a Navigation ---------- */

/** The options of a menu's item, as the editor draws options. What they are kept in is in inc/structure/menu-items.php. */
function zola_builder_menu_item_fields(): array {
	$megas = array();
	foreach ( zola_mega_choices() as $block => $label ) {
		$megas[] = array( 'value' => $block ? (string) $block : '', 'label' => $label );
	}
	foreach ( zola_builder_user_can_create( 'wp_block' ) ? zola_mega_starts() : array() as $start => $title ) {
		/* translators: %s: the name of a design. */
		$megas[] = array( 'value' => 'new:' . $start, 'label' => sprintf( __( 'Make a new one: %s', 'zola' ), $title ) );
	}
	$widths = array();
	foreach ( zola_mega_widths() as $value => $label ) {
		$widths[] = array( 'value' => $value, 'label' => $label );
	}
	return array(
		array( 'key' => 'tag', 'type' => 'text', 'label' => __( 'Tag beside it, such as New or Sale', 'zola' ) ),
		array( 'key' => 'color', 'type' => 'color', 'label' => __( 'Color of the tag', 'zola' ), 'empty' => __( 'Accent', 'zola' ), 'needs' => array( 'tag' ) ),
		array( 'key' => 'icon', 'type' => 'icon', 'label' => __( 'Icon', 'zola' ) ),
		array( 'key' => 'mega', 'type' => 'select', 'label' => __( 'Mega menu', 'zola' ), 'choices' => $megas, 'top' => true ),
		array( 'key' => 'width', 'type' => 'select', 'label' => __( 'Width of the mega menu', 'zola' ), 'choices' => $widths, 'needs' => array( 'mega' ), 'top' => true ),
	);
}

/** A menu and what its items have, for the editor. 0 is the menu in the Primary place. */
function zola_builder_menu_for_ui( int $menu ): array {
	$menu  = $menu ? $menu : (int) ( get_nav_menu_locations()['primary'] ?? 0 );
	$list  = $menu ? wp_get_nav_menu_items( $menu ) : false;
	$items = $depths = array();
	foreach ( is_array( $list ) ? $list : array() as $item ) {
		$extras              = zola_menu_item_extras( (int) $item->ID );
		$depths[ $item->ID ] = $item->menu_item_parent ? ( $depths[ $item->menu_item_parent ] ?? 0 ) + 1 : 0;
		$items[]             = array(
			'id'     => (int) $item->ID,
			'title'  => html_entity_decode( wp_strip_all_tags( $item->title ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
			'depth'  => $depths[ $item->ID ],
			'extras' => array_filter( array_map( 'strval', $extras ) ),
			'url'    => $extras['mega'] && zola_builder_user_can_edit( $extras['mega'] ) ? zola_builder_launch_url( $extras['mega'] ) : '',
			'draft'  => $extras['mega'] && ! zola_mega_block( (int) $item->ID ),
		);
	}
	return array(
		'items'  => $items,
		'fields' => zola_builder_menu_item_fields(),
		'url'    => admin_url( 'nav-menus.php' . ( $items ? '?action=edit&menu=' . $menu : '' ) ),
	);
}

/** Change what an item of a menu has, when one is named, and answer with the menu as it is then. */
function zola_builder_rest_menu( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$item = (int) $request['item'];
	if ( $item ) {
		if ( ! is_nav_menu_item( $item ) ) {
			return new WP_Error( 'zola_builder_menu', __( 'This menu item is not there any more.', 'zola' ), array( 'status' => 404 ) );
		}
		$extras = array_filter( (array) $request['extras'], 'is_scalar' );
		$mega   = (string) ( $extras['mega'] ?? '' );
		if ( str_starts_with( $mega, 'new:' ) ) {
			$extras['mega'] = zola_mega_make( $item, substr( $mega, 4 ) );
			if ( ! $extras['mega'] ) {
				return new WP_Error( 'zola_builder_menu', __( 'You are not allowed to make Blocks.', 'zola' ), array( 'status' => 403 ) );
			}
		}
		zola_menu_item_store( $item, $extras );
	}
	return new WP_REST_Response( zola_builder_menu_for_ui( (int) $request['menu'] ) );
}

/** The route for it. */
function zola_builder_register_menu_route(): void {
	$id = array( 'type' => 'integer', 'default' => 0, 'minimum' => 0 );
	register_rest_route( 'zola/v1', '/builder/menu', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'callback'            => 'zola_builder_rest_menu',
		'permission_callback' => static fn(): bool => current_user_can( 'edit_theme_options' ),
		'args'                => array(
			'menu'   => $id,
			'item'   => $id,
			'extras' => array( 'type' => 'object', 'default' => array() ),
		),
	) );
}
add_action( 'rest_api_init', 'zola_builder_register_menu_route' );

/* ---------- a menu on the page ---------- */

/**
 * A menu as a tree of links. An empty $menu means the menu in the Primary
 * place; with none there, the site's top pages.
 *
 * @param string $menu A menu id, or ''.
 * @return array<int, array{title: string, url: string, current: bool, ancestor: bool, target: string, extras: array, children: array}>
 */
function zola_builder_menu_tree( string $menu ): array {
	/** Filters the menu shown, before the site's is read: a tree as this function gives it, or null. */
	$tree = apply_filters( 'zola_builder_menu_tree', null, $menu );
	if ( is_array( $tree ) ) {
		return $tree;
	}
	$id = absint( $menu );
	if ( ! $id ) {
		$id = (int) ( get_nav_menu_locations()['primary'] ?? 0 );
	}
	$items = $id ? wp_get_nav_menu_items( $id, array( 'update_post_term_cache' => false ) ) : false;
	if ( ! is_array( $items ) || ! $items ) {
		$tree    = array();
		$current = get_queried_object_id();
		foreach ( get_pages( array( 'parent' => 0, 'sort_column' => 'menu_order,post_title', 'number' => 8 ) ) as $page ) {
			$tree[] = array( 'title' => get_the_title( $page ), 'url' => (string) get_permalink( $page ), 'current' => $page->ID === $current, 'ancestor' => false, 'target' => '', 'extras' => zola_menu_item_extras( 0 ), 'children' => array() );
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
			'extras'   => array( 'mega' => $item->menu_item_parent ? 0 : zola_mega_block( (int) $item->ID ) ) + zola_menu_item_extras( (int) $item->ID ),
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

/** The words of a menu's item, with its icon and its tag. */
function zola_builder_menu_words( array $item ): string {
	return ( '' === $item['extras']['icon'] ? '' : zola_icon( $item['extras']['icon'], array( 'class' => 'zola-menu-icon' ) ) )
		. wp_kses( $item['title'], array( 'span' => array( 'class' => true ), 'strong' => array(), 'em' => array() ) )
		. zola_menu_tag_html( $item['extras'] );
}

/** One link of a menu, marked when it is the page viewed. */
function zola_builder_menu_link( array $item, string $class ): string {
	$title = zola_builder_menu_words( $item );
	$url   = esc_url( $item['url'] );
	if ( '' === $url || '#' === $item['url'] ) {
		return '<span class="' . esc_attr( $class ) . '">' . $title . '</span>';
	}
	return '<a class="' . esc_attr( $class ) . '" href="' . $url . '"' . ( $item['current'] ? ' aria-current="page"' : '' ) . ( '_blank' === $item['target'] ? ' target="_blank" rel="noopener"' : '' ) . '>' . $title . '</a>';
}

/**
 * A menu as nested lists: a bar with dropdowns (Navigation) or a plain list
 * (Menu). A dropdown opens when pointed at, or with the button beside its
 * parent; without a script, when its parent has the focus.
 *
 * @param array  $tree  From zola_builder_menu_tree().
 * @param int    $depth How many levels to show.
 * @param string $class Block class, such as zola-el-nav.
 * @param bool   $opens Whether what is under an item opens and closes. A plain list shows it all.
 */
function zola_builder_menu_list( array $tree, int $depth, string $class, bool $opens = true, int $level = 1 ): string {
	$html = '';
	foreach ( $tree as $item ) {
		$mega  = $opens && 1 === $level && $depth > 1 ? $item['extras']['mega'] : 0;
		$sub   = $mega || ( $level < $depth && $item['children'] );
		$state = ( $item['current'] ? ' is-current' : '' ) . ( $item['ancestor'] ? ' is-ancestor' : '' ) . ( $sub ? ' has-children' : '' ) . ( $mega ? ' has-mega' . ( 'fit' === $item['extras']['width'] ? ' has-mega--fit' : '' ) : '' );
		$link  = zola_builder_menu_link( $item, $class . '__link' );
		if ( $sub && $opens ) {
			$name = wp_strip_all_tags( $item['title'] );
			$mark = zola_icon( 'chevron-down', array( 'class' => $class . '__caret' ) );
			if ( str_starts_with( $link, '<span' ) ) {
				// Words that lead nowhere are the button themselves.
				$link = '<button class="' . esc_attr( $class . '__link ' . $class . '__open' ) . '" type="button" aria-expanded="false">' . zola_builder_menu_words( $item ) . $mark . '</button>';
			} else {
				/* translators: %s: the words of a menu item. */
				$link .= '<button class="' . esc_attr( $class . '__open' ) . '" type="button" aria-expanded="false" aria-label="' . esc_attr( sprintf( __( 'More under %s', 'zola' ), $name ) ) . '">' . $mark . '</button>';
			}
		}
		$html .= '<li class="' . esc_attr( $class . '__item' . $state ) . '">' . $link;
		if ( $mega ) {
			$html .= zola_mega_html( $mega, $class . '__sub ' . $class . '__mega' );
		} elseif ( $sub ) {
			$html .= '<ul class="' . esc_attr( $class . '__sub' ) . '" role="list">' . zola_builder_menu_list( $item['children'], $depth, $class, $opens, $level + 1 ) . '</ul>';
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
		$mega  = 1 === $level && $depth > 1 ? $item['extras']['mega'] : 0;
		if ( $mega || ( $level < $depth && $item['children'] ) ) {
			$own    = '' !== $item['url'] && '#' !== $item['url'] ? '<li class="' . esc_attr( $class . '__item' . $state ) . '">' . zola_builder_menu_link( array( 'extras' => array( 'tag' => '', 'icon' => '' ) + $item['extras'] ) + $item, $class . '__link' ) . '</li>' : '';
			$inside = $mega
				? '<li class="' . esc_attr( $class . '__item' ) . '">' . zola_mega_html( $mega, $class . '__mega' ) . '</li>'
				: zola_builder_menu_accordion( $item['children'], $depth, $class, $level + 1 );
			$html  .= '<li class="' . esc_attr( $class . '__item has-children' ) . '"><details' . ( $item['ancestor'] || $item['current'] ? ' open' : '' ) . '><summary class="' . esc_attr( $class . '__summary' ) . '"><span>' . zola_builder_menu_words( $item ) . '</span>' . zola_icon( 'chevron-down', array( 'class' => $class . '__caret' ) ) . '</summary><ul class="' . esc_attr( $class . '__sub' ) . '" role="list">' . $own . $inside . '</ul></details></li>';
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
