<?php
/**
 * What an AI app can do around the pages: the site itself, its pictures, menus,
 * styles, settings, templates and shop rules.
 *
 * Kept from apps, whatever a connection may do: code printed in every page,
 * tokens, where a form's messages are sent, the messages themselves, orders,
 * customers and users.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The tools for the site. See zola_ai_tools(). */
function zola_ai_site_tools(): array {
	$object = static fn( string $text ): array => array( 'type' => 'object', 'description' => $text );
	$tools  = array(
		'get_site'        => array(
			'scope' => 'read',
			'title' => __( 'Look at the site', 'zola' ),
			'text'  => 'Start here: the site’s name, languages, homepage, colors, whether it has a shop, and what the person may do.',
			'can'   => 'edit_posts',
			'in'    => array(),
			'run'   => 'zola_ai_get_site',
		),
		'list_media'      => array(
			'scope' => 'read',
			'title' => __( 'Find pictures', 'zola' ),
			'text'  => 'Pictures and other files of the media library, the newest first, and the drawn samples that can be used in place of a picture.',
			'can'   => 'upload_files',
			'in'    => array(
				'search' => array( 'type' => 'string', 'maxLength' => 100, 'description' => 'Words in the title, the caption or the name of the file.' ),
				'kind'   => array( 'type' => 'string', 'enum' => array( 'image', 'video', 'audio', 'application' ), 'default' => 'image' ),
				'from'   => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0, 'description' => 'How many to skip.' ),
			),
			'run'   => 'zola_ai_list_media',
		),
		'list_terms'      => array(
			'scope' => 'read',
			'title' => __( 'See the categories', 'zola' ),
			'text'  => 'Categories, tags, and with the shop on product categories, tags and brands: number, name, how many it holds and the one above it.',
			'can'   => 'edit_posts',
			'in'    => array(
				'taxonomy' => array( 'type' => 'string', 'enum' => array( 'category', 'post_tag', 'product_cat', 'product_tag', 'product_brand', 'product_shipping_class' ), 'default' => 'category' ),
				'search'   => array( 'type' => 'string', 'maxLength' => 100 ),
			),
			'run'   => 'zola_ai_list_terms',
		),
		'list_menus'      => array(
			'scope' => 'read',
			'title' => __( 'Read the menus', 'zola' ),
			'text'  => 'The menus with their items, and the places of the theme a menu can be in.',
			'can'   => 'edit_theme_options',
			'in'    => array(),
			'run'   => 'zola_ai_list_menus',
		),
		'get_styles'      => array(
			'scope' => 'read',
			'title' => __( 'Read the styles', 'zola' ),
			'text'  => 'How the whole site looks: every style that can be set with its choices and its value now, the colors and gradients, the CSS of the site, and what elements start from.',
			'can'   => 'edit_theme_options',
			'in'    => array(),
			'run'   => 'zola_ai_get_styles',
		),
		'get_settings'    => array(
			'scope' => 'read',
			'title' => __( 'Read the settings', 'zola' ),
			'text'  => 'The theme’s features, on or off, and its settings with their choices and values.',
			'can'   => 'edit_theme_options',
			'in'    => array(),
			'run'   => 'zola_ai_get_settings',
		),
		'list_templates'  => array(
			'scope' => 'read',
			'title' => __( 'See the templates', 'zola' ),
			'text'  => 'The parts of the site a Block can stand in for (header, footer, single post, page not found, product page …) and which Block does now. Only a published Block is shown to visitors.',
			'can'   => 'edit_theme_options',
			'in'    => array(),
			'run'   => 'zola_ai_list_templates',
		),
		'set_homepage'    => array(
			'scope' => 'write',
			'title' => __( 'Choose the homepage', 'zola' ),
			'text'  => 'Make a published page the homepage, or the page that lists the blog posts, or both.',
			'can'   => 'manage_options',
			'in'    => array(
				'page'       => array( 'type' => 'integer', 'minimum' => 1, 'description' => 'The homepage.' ),
				'posts_page' => array( 'type' => 'integer', 'minimum' => 0, 'description' => 'The page that lists the posts; 0 for none.' ),
			),
			'run'   => 'zola_ai_set_homepage',
		),
		'set_template'    => array(
			'scope' => 'write',
			'title' => __( 'Choose a template', 'zola' ),
			'text'  => 'Put a Block in the place of a part of the site, or go back to the theme’s own with block 0. Make the Block first with create_content (type block, status publish).',
			'can'   => 'edit_theme_options',
			'in'    => array(
				'slot'   => array( 'type' => 'string', 'description' => 'From list_templates, such as header.' ),
				'block'  => array( 'type' => 'integer', 'minimum' => 0 ),
				'target' => array( 'type' => 'string', 'default' => '', 'description' => 'Only for one category (term-12) or one post, page or product (item-45); else for all.' ),
			),
			'needs' => array( 'slot', 'block' ),
			'run'   => 'zola_ai_set_template',
		),
		'update_menu'     => array(
			'scope' => 'write',
			'title' => __( 'Change a menu', 'zola' ),
			'text'  => 'Change a menu or make one. Items that are not named stay as they are.',
			'can'   => 'edit_theme_options',
			'in'    => array(
				'menu'   => array( 'type' => 'integer', 'minimum' => 0, 'default' => 0, 'description' => 'From list_menus; 0 makes a new one.' ),
				'name'   => array( 'type' => 'string', 'maxLength' => 100, 'description' => 'Its name. Needed for a new one.' ),
				'items'  => array(
					'type'        => 'array',
					'items'       => array( 'type' => 'object' ),
					'description' => 'Items to add, or with an id to change: {"id", "title", one of "page" (number of a page, post or product), "term" (number from list_terms) or "url", "parent" (id of the item it is under, 0 for none), "position" (1 is first), "new_tab", "tag" (a short word such as New), "tag_color", "icon", "mega" (number of a Block that opens as a wide panel, only at the top level), "children": […]}.',
				),
				'remove' => array( 'type' => 'array', 'items' => array( 'type' => 'integer' ), 'description' => 'Ids of items to take out.' ),
				'places' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Places of the theme to put the menu in, from list_menus.' ),
			),
			'run'   => 'zola_ai_update_menu',
		),
		'update_styles'   => array(
			'scope' => 'write',
			'title' => __( 'Change the styles', 'zola' ),
			'text'  => 'Change how the whole site looks. Only what is named changes; an empty value goes back to the default.',
			'can'   => 'edit_theme_options',
			'in'    => array(
				'values'           => $object( 'Style => value, with the keys of get_styles.' ),
				'dark'             => $object( 'For dark mode: name of a color => #rrggbb.' ),
				'text_on'          => $object( 'The text on a color, when the automatic one is not wanted: name of a color => #rrggbb.' ),
				'colors'           => array( 'type' => 'array', 'items' => array( 'type' => 'object' ), 'description' => 'Colors of its own, to add or change: {"name": "custom-…" (small letters and digits), "label", "value": "#rrggbb", "dark": "#rrggbb"}.' ),
				'gradients'        => array( 'type' => 'array', 'items' => array( 'type' => 'object' ), 'description' => 'To add or change: {"name" (small letters and digits), "label", "value": "linear-gradient(…)"}.' ),
				'css'              => $object( 'CSS for all screens and per device, with the keys of get_styles.' ),
				'element_defaults' => $object( 'What elements start from: element => {option: value}. Every element that did not choose for itself follows.' ),
			),
			'run'   => 'zola_ai_update_styles',
		),
		'update_settings' => array(
			'scope' => 'write',
			'title' => __( 'Change the settings', 'zola' ),
			'text'  => 'Turn features on and off and change settings, with the keys of get_settings.',
			'can'   => 'edit_theme_options',
			'in'    => array( 'settings' => $object( 'Key => value.' ) ),
			'needs' => array( 'settings' ),
			'run'   => 'zola_ai_update_settings',
		),
		'upload_media'    => array(
			'scope' => 'write',
			'title' => __( 'Add a picture', 'zola' ),
			'text'  => 'Add a file to the media library, from an https address or as base64. Use only pictures the person gave you or may use.',
			'can'   => 'upload_files',
			'in'    => array(
				'url'   => array( 'type' => 'string', 'maxLength' => 2000 ),
				'data'  => array( 'type' => 'string', 'description' => 'The file as base64, when there is no address.' ),
				'name'  => array( 'type' => 'string', 'maxLength' => 100, 'description' => 'Name of the file with its ending, such as shop-front.jpg. Needed with data.' ),
				'title' => array( 'type' => 'string', 'maxLength' => 200 ),
				'alt'   => array( 'type' => 'string', 'maxLength' => 300, 'description' => 'What the picture shows, for people who cannot see it.' ),
			),
			'run'   => 'zola_ai_upload_media',
		),
	);
	return class_exists( 'WooCommerce' ) ? $tools + zola_ai_shop_tools() : $tools;
}

/** The tools for the rules of the shop. */
function zola_ai_shop_tools(): array {
	$kind = array( 'type' => 'string', 'enum' => array_keys( zola_rule_kinds() ) );
	$id   = array( 'type' => 'string', 'description' => 'From get_shop_rules.' );
	return array(
		'get_shop_rules'   => array(
			'scope' => 'read',
			'title' => __( 'Read the shop rules', 'zola' ),
			'text'  => 'Automatic discounts, order quantities, delivery times and badges, in the order they are asked, with what each does now.',
			'can'   => ZOLA_RULES_CAPABILITY,
			'in'    => array(),
			'run'   => 'zola_ai_get_shop_rules',
		),
		'update_shop_rule' => array(
			'scope' => 'write',
			'title' => __( 'Change a shop rule', 'zola' ),
			'text'  => 'Add a rule, or with an id change one. A new rule is off unless on is true. Prices change at once for a rule that is on, so say first what it will do.',
			'can'   => ZOLA_RULES_CAPABILITY,
			'in'    => array(
				'kind' => $kind,
				'id'   => $id,
				'rule' => array( 'type' => 'object', 'description' => 'All kinds: on, name, in and out (products it is for and not for: {"product": [ids], "product_cat": [ids], "product_tag": [ids], "product_brand": [ids]}; an empty in means every product), from and until (YYYY-MM-DDTHH:MM), days (0 is Sunday). deals: type sale with off {"type": "percent", "amount" or "price", "value": 20}; type tiers with tiers [{"from": 3, "type": "percent", "value": 10}], together (count all products of the rule as one), show, combine; type gift with buy {"by": "count" or "spend", "amount": 2}, get {"count": 1, "of": "cheapest" or "product", "product": id, "auto": true}, off (percent 100 is free), repeat, max; also text (what customers read) and skip_sale. quantities: min, max, step. delivery: min and max days. badges: text, color.' ),
			),
			'needs' => array( 'kind', 'rule' ),
			'run'   => 'zola_ai_update_shop_rule',
		),
		'delete_shop_rule' => array(
			'scope' => 'delete',
			'title' => __( 'Delete a shop rule', 'zola' ),
			'text'  => 'Delete a rule for good. To stop one for now, turn it off with update_shop_rule.',
			'can'   => ZOLA_RULES_CAPABILITY,
			'in'    => array( 'kind' => $kind, 'id' => $id ),
			'needs' => array( 'kind', 'id' ),
			'run'   => 'zola_ai_delete_shop_rule',
		),
	);
}

/* ---------- looking ---------- */

function zola_ai_get_site(): array {
	$page = static fn( int $id ): ?array => $id > 0 && get_post( $id ) ? array( 'id' => $id, 'title' => zola_ai_words( get_the_title( $id ) ), 'address' => (string) get_permalink( $id ) ) : null;
	$shop = null;
	if ( class_exists( 'WooCommerce' ) ) {
		$shop = array( 'currency' => get_woocommerce_currency() ) + array_filter( array_map( $page, array( 'shop' => wc_get_page_id( 'shop' ), 'cart' => wc_get_page_id( 'cart' ), 'checkout' => wc_get_page_id( 'checkout' ), 'account' => wc_get_page_id( 'myaccount' ) ) ) );
	}
	return array(
		'name'          => zola_ai_words( get_bloginfo( 'name' ) ),
		'tagline'       => zola_ai_words( get_bloginfo( 'description' ) ),
		'address'       => home_url( '/' ),
		'time'          => current_time( 'Y-m-d H:i' ),
		'main_language' => zola_ai_locale( '' ),
		'languages'     => (object) zola_ai_languages(),
		'homepage'      => 'page' === get_option( 'show_on_front' ) ? $page( (int) get_option( 'page_on_front' ) ) : 'The latest posts.',
		'posts_page'    => $page( (int) get_option( 'page_for_posts' ) ),
		'shop'          => $shop,
		'colors'        => array_map( static fn( array $color ): string => $color['value'], zola_palette_colors() ),
		'person'        => array( 'name' => wp_get_current_user()->display_name, 'may_publish_pages' => current_user_can( 'publish_pages' ), 'may_change_the_whole_site' => current_user_can( 'edit_theme_options' ) ),
		'theme'         => 'Zola ' . ZOLA_VERSION,
	);
}

function zola_ai_list_media( array $in ): array {
	$query = new WP_Query( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_mime_type' => $in['kind'] ?? 'image', 's' => $in['search'] ?? '', 'posts_per_page' => 40, 'offset' => $in['from'] ?? 0, 'lang' => '' ) );
	$items = array_map( 'zola_ai_file', $query->posts );
	$drawn = array_map( static fn( array $size ): string => $size[0] . '×' . $size[1], ZOLA_BUILDER_SAMPLES );
	return array( 'found' => $query->found_posts, 'items' => $items ) + ( 'image' === ( $in['kind'] ?? 'image' ) ? array( 'samples' => array_combine( array_map( static fn( string $name ): string => 'art:' . $name, array_keys( $drawn ) ), $drawn ) ) : array() );
}

/** A file of the media library in a few words. */
function zola_ai_file( WP_Post $file ): array {
	$about = wp_get_attachment_metadata( $file->ID );
	return array_filter( array(
		'id'     => $file->ID,
		'title'  => zola_ai_words( $file->post_title ),
		'alt'    => (string) get_post_meta( $file->ID, '_wp_attachment_image_alt', true ),
		'type'   => $file->post_mime_type,
		'width'  => (int) ( $about['width'] ?? 0 ),
		'height' => (int) ( $about['height'] ?? 0 ),
		'url'    => (string) wp_get_attachment_url( $file->ID ),
	) );
}

function zola_ai_list_terms( array $in ): array|WP_Error {
	$taxonomy = $in['taxonomy'] ?? 'category';
	$terms    = taxonomy_exists( $taxonomy ) ? get_terms( array( 'taxonomy' => $taxonomy, 'search' => $in['search'] ?? '', 'hide_empty' => false, 'number' => 300, 'lang' => '' ) ) : null;
	if ( ! is_array( $terms ) ) {
		return zola_ai_problem( 'This site does not have these.' );
	}
	return array( 'items' => array_map( static fn( WP_Term $term ): array => array( 'id' => $term->term_id, 'name' => zola_ai_words( $term->name ), 'slug' => $term->slug, 'count' => $term->count ) + ( $term->parent ? array( 'parent' => $term->parent ) : array() ), $terms ) );
}

/* ---------- menus ---------- */

function zola_ai_list_menus(): array {
	$places = get_nav_menu_locations();
	return array(
		'menus'  => array_map( static fn( WP_Term $menu ): array => zola_ai_menu( $menu->term_id ), wp_get_nav_menus() ),
		'places' => array_map( static fn( string $place, string $label ): array => array( 'place' => $place, 'title' => $label, 'menu' => (int) ( $places[ $place ] ?? 0 ) ), array_keys( get_registered_nav_menus() ), get_registered_nav_menus() ),
	);
}

/** A menu with its items, in their order. */
function zola_ai_menu( int $id ): array {
	$items = array();
	foreach ( (array) wp_get_nav_menu_items( $id, array( 'post_status' => 'any' ) ) as $item ) {
		$extras  = zola_menu_item_extras( $item->ID );
		$items[] = array_filter( array(
			'id'        => $item->ID,
			'title'     => zola_ai_words( $item->title ),
			'parent'    => (int) $item->menu_item_parent,
			'position'  => (int) $item->menu_order,
			'url'       => $item->url,
			'page'      => 'post_type' === $item->type ? (int) $item->object_id : 0,
			'term'      => 'taxonomy' === $item->type ? (int) $item->object_id : 0,
			'new_tab'   => '_blank' === $item->target,
			'tag'       => $extras['tag'],
			'tag_color' => $extras['color'],
			'icon'      => $extras['icon'],
			'mega'      => $extras['mega'],
		) );
	}
	$menu = wp_get_nav_menu_object( $id );
	return array( 'id' => $id, 'title' => $menu ? zola_ai_words( $menu->name ) : '', 'items' => $items );
}

function zola_ai_update_menu( array $in ): array|WP_Error {
	$id   = $in['menu'] ?? 0;
	$menu = $id ? wp_get_nav_menu_object( $id ) : null;
	$name = sanitize_text_field( $in['name'] ?? '' );
	if ( $id ? ! $menu : '' === $name ) {
		return zola_ai_problem( $id ? 'There is no menu with the number ' . $id . '.' : 'A new menu needs a name.' );
	}
	$own    = $id ? wp_list_pluck( (array) wp_get_nav_menu_items( $id, array( 'post_status' => 'any' ) ), 'ID' ) : array();
	$places = array_keys( get_registered_nav_menus() );
	$wrong  = zola_ai_menu_problem( $in['items'] ?? array(), $own );
	if ( '' === $wrong && array_diff( $in['remove'] ?? array(), $own ) ) {
		$wrong = 'An item to remove is not in this menu.';
	}
	if ( '' === $wrong && array_diff( $in['places'] ?? array(), $places ) ) {
		$wrong = 'The places are: ' . implode( ', ', $places ) . '.';
	}
	if ( '' !== $wrong ) {
		return zola_ai_problem( 'Nothing was changed. ' . $wrong );
	}
	if ( ! $id || ( '' !== $name && $name !== $menu->name ) ) {
		$id = wp_update_nav_menu_object( $id, array( 'menu-name' => wp_slash( $name ) ) );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
	}
	zola_ai_put_items( $id, $in['items'] ?? array(), 0 );
	foreach ( $in['remove'] ?? array() as $item ) {
		wp_delete_post( $item, true );
	}
	if ( isset( $in['places'] ) ) {
		set_theme_mod( 'nav_menu_locations', array_fill_keys( $in['places'], $id ) + get_nav_menu_locations() );
	}
	zola_settings_changed();
	return zola_ai_menu( $id );
}

/** What is wrong with the items an app sent, or ''. Asked before anything is changed. */
function zola_ai_menu_problem( array $items, array $own ): string {
	foreach ( $items as $item ) {
		$item = is_array( $item ) ? $item : array();
		$ids  = array_filter( array( absint( $item['id'] ?? 0 ), absint( $item['parent'] ?? 0 ) ) );
		if ( array_diff( $ids, $own ) ) {
			return 'An id or parent is not an item of this menu.';
		}
		if ( ! empty( $item['page'] ) && ! get_post( absint( $item['page'] ) ) ) {
			return 'There is no page with the number ' . absint( $item['page'] ) . '.';
		}
		if ( ! empty( $item['term'] ) && ! get_term( absint( $item['term'] ) ) instanceof WP_Term ) {
			return 'There is no category with the number ' . absint( $item['term'] ) . '.';
		}
		if ( empty( $item['id'] ) && empty( $item['page'] ) && empty( $item['term'] ) && ( ! is_string( $item['title'] ?? null ) || '' === trim( $item['title'] ) ) ) {
			return 'A new item needs a title, or a page or term to take it from.';
		}
		$wrong = is_array( $item['children'] ?? null ) ? zola_ai_menu_problem( $item['children'], $own ) : '';
		if ( '' !== $wrong ) {
			return $wrong;
		}
	}
	return '';
}

/** Add items to a menu, or change the ones with an id. */
function zola_ai_put_items( int $menu, array $items, int $parent ): void {
	foreach ( $items as $item ) {
		$id  = absint( $item['id'] ?? 0 );
		$old = $id ? wp_setup_nav_menu_item( get_post( $id ) ) : null;
		// WordPress writes every part of an item each time, so what is not named is given back as it was.
		$data = array(
			'menu-item-title'       => $old ? $old->post_title : '',
			'menu-item-description' => $old ? $old->post_content : '',
			'menu-item-attr-title'  => $old ? $old->post_excerpt : '',
			'menu-item-type'        => $old ? $old->type : 'custom',
			'menu-item-object'      => $old ? $old->object : '',
			'menu-item-object-id'   => $old ? (int) $old->object_id : 0,
			'menu-item-url'         => $old && 'custom' === $old->type ? $old->url : '',
			'menu-item-parent-id'   => $old ? (int) $old->menu_item_parent : $parent,
			'menu-item-position'    => $old ? (int) $old->menu_order : 0,
			'menu-item-target'      => $old ? $old->target : '',
			'menu-item-classes'     => $old ? implode( ' ', (array) $old->classes ) : '',
			'menu-item-xfn'         => $old ? $old->xfn : '',
			'menu-item-status'      => $old ? $old->post_status : 'publish',
		);
		if ( is_string( $item['title'] ?? null ) ) {
			$data['menu-item-title'] = sanitize_text_field( $item['title'] );
		}
		if ( ! empty( $item['page'] ) ) {
			$data = array( 'menu-item-type' => 'post_type', 'menu-item-object' => get_post_type( absint( $item['page'] ) ), 'menu-item-object-id' => absint( $item['page'] ), 'menu-item-url' => '' ) + $data;
		} elseif ( ! empty( $item['term'] ) ) {
			$data = array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => get_term( absint( $item['term'] ) )->taxonomy, 'menu-item-object-id' => absint( $item['term'] ), 'menu-item-url' => '' ) + $data;
		} elseif ( is_string( $item['url'] ?? null ) ) {
			$data = array( 'menu-item-type' => 'custom', 'menu-item-object' => 'custom', 'menu-item-object-id' => 0, 'menu-item-url' => esc_url_raw( $item['url'] ) ) + $data;
		}
		foreach ( array( 'parent' => 'menu-item-parent-id', 'position' => 'menu-item-position' ) as $key => $name ) {
			if ( isset( $item[ $key ] ) ) {
				$data[ $name ] = absint( $item[ $key ] );
			}
		}
		if ( isset( $item['new_tab'] ) ) {
			$data['menu-item-target'] = $item['new_tab'] ? '_blank' : '';
		}
		$id = wp_update_nav_menu_item( $menu, $id, wp_slash( $data ) );
		if ( is_wp_error( $id ) ) {
			continue;
		}
		$extras = array_intersect_key( $item, array( 'tag' => 1, 'icon' => 1, 'mega' => 1 ) ) + ( isset( $item['tag_color'] ) ? array( 'color' => $item['tag_color'] ) : array() );
		zola_menu_item_store( $id, array_filter( $extras, 'is_scalar' ) );
		if ( is_array( $item['children'] ?? null ) ) {
			zola_ai_put_items( $menu, $item['children'], $id );
		}
	}
}

/* ---------- styles ---------- */

function zola_ai_get_styles(): array {
	return zola_ai_in_english( static function (): array {
		$now    = zola_builder_styles_for_ui();
		$values = (array) $now['values'];
		$list   = array();
		foreach ( $now['fields'] as $field ) {
			$told = array( 'title' => $field['label'], 'type' => $field['type'], 'default' => $field['default'] );
			foreach ( array( '', '_t', '_m' ) as $suffix ) {
				if ( isset( $values[ $field['key'] . $suffix ] ) ) {
					$told[ array( '' => 'now', '_t' => 'now_on_tablet', '_m' => 'now_on_mobile' )[ $suffix ] ] = $values[ $field['key'] . $suffix ];
				}
			}
			if ( ! empty( $field['responsive'] ) ) {
				$told['per_device'] = 'Also with _t (tablet) and _m (mobile) after the key.';
			}
			if ( $field['choices'] ) {
				$told['choices'] = (object) array_column( $field['choices'], 'label', 'value' );
			}
			$list[ $field['screen'] ][ $field['key'] ] = $told;
		}
		$named = static fn( array $items ): array => array_map( static fn( array $item ): array => array( 'name' => $item['slug'] ) + array_diff_key( $item, array( 'slug' => 1 ) ), $items );
		return array(
			'values'           => $list,
			'color_names'      => array_map( static fn( array $color ): string => $color['label'], zola_palette_colors() ),
			'dark'             => $now['palette']['dark'],
			'text_on'          => $now['palette']['on'],
			'colors'           => $named( $now['palette']['custom'] ),
			'gradients'        => $named( $now['palette']['gradients'] ),
			'css'              => (object) array_column( $now['css'], 'value', 'key' ),
			'element_defaults' => (object) array_combine( array_map( static fn( string $tag ): string => substr( $tag, 5 ), array_keys( (array) $now['defaults'] ) ), (array) $now['defaults'] ),
		);
	} );
}

function zola_ai_update_styles( array $in ): array|WP_Error {
	$sent = array_intersect_key( $in, array( 'values' => 1, 'css' => 1 ) );
	$keys = array();
	foreach ( zola_style_fields() as $key => $field ) {
		$keys += zola_style_keys( $key, $field );
	}
	$wrong = array_keys( array_diff_key( $in['values'] ?? array(), $keys ) + array_diff_key( $in['css'] ?? array(), zola_custom_css_parts() ) );

	if ( array_intersect_key( $in, array( 'dark' => 1, 'text_on' => 1, 'colors' => 1, 'gradients' => 1 ) ) ) {
		$now  = zola_palette();
		$list = static function ( array $items, array $more ): array {
			foreach ( $more as $item ) {
				$name = is_array( $item ) && is_string( $item['name'] ?? null ) ? $item['name'] : '';
				if ( '' !== $name ) {
					$items[ $name ] = array( 'slug' => $name ) + array_diff_key( $item, array( 'name' => 1 ) ) + ( $items[ $name ] ?? array() );
				}
			}
			return array_values( $items );
		};
		$sent['palette'] = array(
			'dark'      => array_merge( $now['dark'], $in['dark'] ?? array() ),
			'on'        => array_merge( $now['on'], $in['text_on'] ?? array() ),
			'custom'    => $list( $now['custom'], $in['colors'] ?? array() ),
			'gradients' => $list( zola_palette_gradients(), $in['gradients'] ?? array() ),
		);
	}
	if ( isset( $in['element_defaults'] ) ) {
		$sent['defaults'] = zola_builder_clean_defaults( (array) get_theme_mod( 'zola_element_defaults', array() ) );
		foreach ( $in['element_defaults'] as $name => $options ) {
			$tag    = zola_ai_tag( (string) $name );
			$fields = zola_builder_get_element( $tag )['options'] ?? array();
			foreach ( is_array( $options ) ? $options : array() as $key => $value ) {
				if ( ! isset( $fields[ $key ] ) || ! zola_builder_takes_default( (string) $key, $fields[ $key ] ) ) {
					$wrong[] = $name . '.' . $key;
				}
				$sent['defaults'][ $tag ][ $key ] = is_bool( $value ) ? ( $value ? '1' : '' ) : $value;
			}
		}
	}
	if ( ! $sent ) {
		return zola_ai_problem( 'Say what to change: values, dark, text_on, colors, gradients, css or element_defaults.' );
	}
	$answer = zola_ai_ask( '/builder/styles', array( 'styles' => $sent, 'save' => true ) );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	zola_settings_changed();
	return array( 'saved' => true ) + ( $wrong ? array( 'not_used' => array( 'There is nothing to set with the name: ' . implode( ', ', $wrong ) . '.' ) ) : array() ) + array( 'now' => zola_ai_get_styles() );
}

/* ---------- settings ---------- */

/** The settings an app may see and change: not code, tokens, or where messages are sent, and not the switch for AI itself. */
function zola_ai_open_settings(): array {
	return array_filter( zola_settings_fields(), static fn( array $field ): bool => ! in_array( $field['type'], array( 'code', 'token', 'email' ), true ) && current_user_can( $field['capability'] ?? 'edit_theme_options' ) );
}

function zola_ai_get_settings(): array {
	return zola_ai_in_english( static function (): array {
		$features = $settings = array();
		foreach ( array_diff_key( zola_settings_modules(), array( 'zola_ai' => 1 ) ) as $key => $module ) {
			$features[ $key ] = array( 'title' => $module['title'], 'what' => $module['text'], 'on' => zola_settings_module_on( $key, $module ) );
		}
		$tabs = zola_settings_tabs();
		foreach ( zola_ai_open_settings() as $key => $field ) {
			$settings[ $tabs[ $field['tab'] ] ?? $field['tab'] ][ $key ] = array( 'title' => $field['label'], 'now' => zola_settings_value( $key, $field ) ) + array_filter( array(
				'help'    => $field['help'] ?? '',
				'choices' => isset( $field['choices'] ) ? (object) $field['choices'] : '',
				'min'     => $field['min'] ?? '',
				'max'     => $field['max'] ?? '',
			), static fn( $part ): bool => '' !== $part );
		}
		return array( 'features' => $features, 'settings' => $settings, 'not_shown' => 'Code in every page, tokens and the address messages are sent to are changed by a person, in Zola > Settings.' );
	} );
}

function zola_ai_update_settings( array $in ): array|WP_Error {
	$fields  = zola_ai_open_settings();
	$modules = array_diff_key( zola_settings_modules(), array( 'zola_ai' => 1 ) );
	$notes   = array();
	$changed = 0;
	foreach ( $in['settings'] as $key => $value ) {
		if ( isset( $fields[ $key ] ) && ! ( is_bool( $value ) && isset( $modules[ $key ] ) ) ) {
			if ( null === zola_settings_clean( $fields[ $key ], $value ) ) {
				$notes[] = $key . ': this value cannot be used.';
				continue;
			}
			$changed += zola_settings_save( $fields[ $key ]['tab'], array( $key => $value ) );
		} elseif ( isset( $modules[ $key ] ) ) {
			$changed += zola_settings_save( 'modules', array( $key => wp_validate_boolean( $value ) ) );
		} else {
			$notes[] = $key . ': there is no such setting, or only a person can change it.';
		}
	}
	if ( $changed ) {
		zola_settings_changed();
	}
	return array( 'changed' => $changed ) + ( $notes ? array( 'not_used' => $notes ) : array() );
}

/* ---------- the homepage and templates ---------- */

function zola_ai_set_homepage( array $in ): array|WP_Error {
	if ( ! isset( $in['page'] ) && ! isset( $in['posts_page'] ) ) {
		return zola_ai_problem( 'Name a page, a posts_page, or both.' );
	}
	$list = $in['posts_page'] ?? 0;
	if ( $list && ( 'page' !== get_post_type( $list ) || 'publish' !== get_post_status( $list ) || ( $in['page'] ?? (int) get_option( 'page_on_front' ) ) === $list ) ) {
		return zola_ai_problem( 'The page that lists the posts has to be a published page, and not the homepage.' );
	}
	if ( isset( $in['page'] ) ) {
		if ( 'page' !== get_post_type( $in['page'] ) ) {
			return zola_ai_problem( 'There is no page with the number ' . $in['page'] . '.' );
		}
		$answer = zola_ai_ask( '/builder/' . $in['page'] . '/front', array() );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
	}
	if ( isset( $in['posts_page'] ) ) {
		update_option( 'page_for_posts', $list );
		zola_site_templates_changed();
	}
	$site = zola_ai_get_site();
	return array( 'homepage' => $site['homepage'], 'posts_page' => $site['posts_page'] );
}

function zola_ai_list_templates(): array {
	return zola_ai_in_english( static function (): array {
		$block = static fn( int $id ): ?array => $id && get_post( $id ) ? array( 'id' => $id, 'title' => zola_ai_words( get_the_title( $id ) ), 'status' => get_post_status( $id ) ) : null;
		$list  = array();
		foreach ( zola_site_template_slots() as $slot => $about ) {
			$list[ $slot ] = array(
				'title' => $about['label'],
				'where' => $about['where'],
				'block' => $block( absint( get_theme_mod( zola_site_template_setting( (string) $slot ), 0 ) ) ),
				'only_for' => (object) array_map( $block, zola_site_template_rules( (string) $slot ) ),
			) + ( isset( $about['terms'] ) || isset( $about['items'] ) ? array( 'can_be_for' => array_filter( array( 'term-<number>' => $about['terms'] ?? '', 'item-<number>' => $about['items'] ?? '' ) ) ) : array() );
		}
		return array( 'slots' => $list );
	} );
}

function zola_ai_set_template( array $in ): array|WP_Error {
	$answer = zola_ai_ask( '/builder/templates', array( 'do' => $in['block'] ? 'use' : 'stop', 'slot' => $in['slot'], 'target' => $in['target'] ?? '', 'block' => $in['block'] ) );
	if ( is_wp_error( $answer ) ) {
		return $answer;
	}
	$slot = zola_ai_list_templates()['slots'][ $in['slot'] ];
	return array( 'slot' => $in['slot'] ) + $slot + ( $in['block'] && 'publish' !== get_post_status( $in['block'] ) ? array( 'note' => 'This Block is not published, so visitors still see the theme’s own.' ) : array() );
}

/* ---------- files ---------- */

function zola_ai_upload_media( array $in ): array|WP_Error {
	$most = wp_max_upload_size();
	$name = sanitize_file_name( $in['name'] ?? '' );
	if ( ! empty( $in['url'] ) ) {
		if ( 'https' !== wp_parse_url( $in['url'], PHP_URL_SCHEME ) ) {
			return zola_ai_problem( 'The address has to begin with https://.' );
		}
		$answer = wp_safe_remote_get( $in['url'], array( 'timeout' => 30, 'limit_response_size' => $most + 1, 'user-agent' => 'WordPress' ) );
		if ( is_wp_error( $answer ) || 200 !== wp_remote_retrieve_response_code( $answer ) ) {
			return zola_ai_problem( 'The file could not be fetched from there.' );
		}
		$bits = wp_remote_retrieve_body( $answer );
		$name = '' === $name ? sanitize_file_name( rawurldecode( wp_basename( (string) wp_parse_url( $in['url'], PHP_URL_PATH ) ) ) ) : $name;
		if ( ! wp_check_filetype( $name )['ext'] ) {
			// An address without an ending: the kind of file is what the other site says it is.
			$ending = array_search( strtok( (string) wp_remote_retrieve_header( $answer, 'content-type' ), ';' ), get_allowed_mime_types(), true );
			$name  .= $ending ? '.' . strtok( $ending, '|' ) : '';
		}
	} else {
		$bits = base64_decode( (string) preg_replace( '~^data:[^,]*,~', '', $in['data'] ?? '' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- A file sent as text.
	}
	if ( ! $bits || strlen( $bits ) > $most ) {
		return zola_ai_problem( 'Send a url or data, of at most ' . size_format( $most ) . '.' );
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$file = wp_upload_bits( $name, null, $bits );
	if ( $file['error'] ) {
		return zola_ai_problem( $file['error'] );
	}
	// The name says one thing; look at what is in it too.
	$kind = wp_check_filetype_and_ext( $file['file'], wp_basename( $file['file'] ) );
	if ( ! $kind['type'] || $kind['proper_filename'] ) {
		wp_delete_file( $file['file'] );
		return zola_ai_problem( 'What is in the file is not what its name says, or the site does not take such files.' );
	}
	$title = sanitize_text_field( $in['title'] ?? '' );
	$id    = wp_insert_attachment( wp_slash( array( 'post_mime_type' => $kind['type'], 'post_title' => '' === $title ? pathinfo( $file['file'], PATHINFO_FILENAME ) : $title, 'post_status' => 'inherit' ) ), $file['file'], 0, true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file['file'] ) );
	if ( isset( $in['alt'] ) ) {
		update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( sanitize_text_field( $in['alt'] ) ) );
	}
	return zola_ai_file( get_post( $id ) );
}

/* ---------- the shop ---------- */

/** A rule with what it does and whether it runs, in words. */
function zola_ai_rule( string $kind, array $rule ): array {
	return $rule + array( 'does' => zola_shop_rule_does( $kind, $rule ), 'for' => zola_shop_rule_for_words( $rule ), 'state' => zola_shop_rule_status( $rule )[1] );
}

function zola_ai_get_shop_rules(): array {
	return zola_ai_in_english( static function (): array {
		$list = array();
		foreach ( array_keys( zola_rule_kinds() ) as $kind ) {
			$list[ $kind ] = array_map( static fn( array $rule ): array => zola_ai_rule( $kind, $rule ), zola_rules( $kind ) );
		}
		return array( 'rules' => $list, 'currency' => get_woocommerce_currency(), 'time' => current_time( 'Y-m-d\TH:i' ) );
	} );
}

function zola_ai_update_shop_rule( array $in ): array|WP_Error {
	$id  = $in['id'] ?? '';
	$old = array_column( zola_rules( $in['kind'] ), null, 'id' );
	if ( '' !== $id && ! isset( $old[ $id ] ) ) {
		return zola_ai_problem( 'There is no rule with this id.' );
	}
	$rule = zola_rule_clean( $in['kind'], array( 'id' => $id ) + $in['rule'] + ( $old[ $id ] ?? array() ) );
	zola_rules_store( $in['kind'], zola_shop_rules_with( zola_rules( $in['kind'] ), $rule ) );
	return zola_ai_in_english( static fn(): array => array( 'rule' => zola_ai_rule( $in['kind'], $rule ) ) );
}

function zola_ai_delete_shop_rule( array $in ): array|WP_Error {
	if ( ! in_array( $in['id'], array_column( zola_rules( $in['kind'] ), 'id' ), true ) ) {
		return zola_ai_problem( 'There is no rule with this id.' );
	}
	zola_rules_store( $in['kind'], zola_shop_rules_changed( $in['kind'], 'delete', $in['id'] ) );
	return array( 'deleted' => $in['id'] );
}
