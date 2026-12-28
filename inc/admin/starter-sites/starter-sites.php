<?php
/**
 * Starter sites: Zola > Starter sites adds a whole site in one step: pages, posts
 * and products with words of their own, a header, a footer, a menu with a mega
 * menu, colors and fonts.
 *
 * Each site is a file in sites/ that puts designs of the builder's library
 * together (inc/builder/designs/) and gives them its words, pictures and links.
 * This file reads them, adds one to the site and takes it away again; preview.php
 * draws one before it is there, and screen.php is the dashboard screen.
 *
 * Nothing of the site's own is replaced: what is added carries the post meta
 * `_zola_starter`, and the option `zola_starter_import` remembers it, with the
 * settings as they were. An import that fails takes back all it had added.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the sites ---------- */

/**
 * The starter sites: key => what its file gives.
 *  - title, description, and needs ("shop" when it only works with WooCommerce)
 *  - look:     theme mods: colors, fonts, corners
 *  - parts:    header, footer, 404 => a design
 *  - menu:     its items, one after another: array( page, 'title' =>, 'tag' =>, 'mega' => a design, 'children' => items )
 *  - pages:    key => title, sections (designs), front or posts when it is the home page or the blog, and
 *              header => solid for a home page whose header stands above it
 *  - posts:    names of posts in posts.php
 *  - products: title, category, picture, price, sale, text
 * A design is array( its name, 'words' =>, 'pictures' => … ), as zola_starter_nodes() reads it.
 */
function zola_starter_sites(): array {
	$files = glob( ZOLA_DIR . '/inc/admin/starter-sites/sites/*.php' );
	$read  = static fn( string $file ): array => (array) include ZOLA_DIR . '/inc/admin/starter-sites/sites/' . $file . '.php';
	$posts = (array) include ZOLA_DIR . '/inc/admin/starter-sites/posts.php';
	// The order of the list; a file added to the folder comes after these.
	$names = array_unique( array_merge( array( 'business', 'studio', 'shop', 'cafe', 'app', 'blog' ), array_map( static fn( string $file ): string => basename( $file, '.php' ), $files ? $files : array() ) ) );
	$sites = array();
	foreach ( $names as $name ) {
		$site           = $read( $name ) + array( 'needs' => '', 'look' => array(), 'parts' => array(), 'menu' => array(), 'posts' => array(), 'products' => array() );
		$site['posts']  = array_map( static fn( string $post ): array => $posts[ $post ], $site['posts'] );
		$sites[ $name ] = $site;
	}

	/** Filters the starter sites. */
	return (array) apply_filters( 'zola_starter_sites', $sites );
}

/** One of them, in the language the site is written in, or null. */
function zola_starter_site( string $key ): ?array {
	return zola_builder_in_language( zola_builder_site_locale(), static fn(): ?array => zola_starter_sites()[ $key ] ?? null );
}

/** Whether this site has what a starter site needs. */
function zola_starter_site_ready( array $site ): bool {
	return 'shop' !== $site['needs'] || zola_builder_has_shop();
}

/** What is in place: the site and everything that was added and changed, or an empty array. */
function zola_starter_current(): array {
	$current = get_option( 'zola_starter_import', array() );
	return is_array( $current ) && ! empty( $current['site'] ) ? $current : array();
}

/* ---------- a design with words of its own ---------- */

/**
 * Designs as elements, with a starter site's own words, pictures and links.
 *
 * @param array    $uses    Each array( the design's name, and any of
 *                          'words'    => the texts to put in, in the order they come (null keeps one, a list becomes a bulleted list),
 *                          'pictures' => names of sample pictures, and 'icons' => names of icons, in the same way,
 *                          'links'    => where its links lead, in the same way: a page's key, or '' for nowhere; the rest lead to the contact page,
 *                          'set'      => options by element: array( 'posts' => array( 'skip' => '3' ) ) ).
 * @param callable $address A page's key => its address, or '' when there is none.
 */
function zola_starter_nodes( array $uses, callable $address ): array {
	$designs = zola_builder_designs();
	$nodes   = array();
	foreach ( $uses as $use ) {
		$use += array( 'words' => array(), 'pictures' => array(), 'icons' => array(), 'links' => array(), 'set' => array() );
		array_push( $nodes, ...zola_starter_fill( $designs[ $use[0] ]['nodes'] ?? array(), $use, $address ) );
	}
	return $nodes;
}

/**
 * Put the words, pictures, icons and links into elements, taking them off the lists.
 *
 * @param array    $nodes   The elements.
 * @param array    $lists   What is still to use.
 * @param callable $address A page's key => its address.
 */
function zola_starter_fill( array $nodes, array &$lists, callable $address ): array {
	$filled  = array();
	$is_word = static fn( string $text ): bool => 1 === preg_match( '/\p{L}/u', wp_strip_all_tags( $text ) );
	foreach ( $nodes as $node ) {
		$options      = zola_builder_get_element( $node['tag'] )['options'] ?? array();
		$node['atts'] = ( $lists['set'][ substr( $node['tag'], 5 ) ] ?? array() ) + $node['atts'];
		$leads        = true;
		foreach ( $node['atts'] as $key => $value ) {
			$type = $options[ $key ]['type'] ?? '';
			if ( '#' === $value && 'url' === $type ) {
				$to                   = array_shift( $lists['links'] ) ?? 'contact';
				$node['atts'][ $key ] = '' === $to ? '' : $address( $to );
				$leads                = '' !== $node['atts'][ $key ];
			} elseif ( str_starts_with( (string) $value, 'art:' ) ) {
				$node['atts'][ $key ] = implode( ',', array_map( static function ( string $one ) use ( &$lists ): string {
					$name = array_shift( $lists['pictures'] );
					return null === $name ? $one : 'art:' . $name;
				}, explode( ',', $value ) ) );
			} elseif ( 'icon' === $type && '' !== $value ) {
				$node['atts'][ $key ] = array_shift( $lists['icons'] ) ?? $value;
			} elseif ( in_array( $type, array( 'text', 'textarea' ), true ) && $is_word( (string) $value ) ) {
				$node['atts'][ $key ] = array_shift( $lists['words'] ) ?? $value;
			}
		}
		$text  = (string) ( $node['content'] ?? '' );
		$words = $is_word( $text ) ? array_shift( $lists['words'] ) : null;
		if ( is_array( $words ) ) {
			$node['content'] = '<ul><li>' . implode( '</li><li>', array_map( 'esc_html', $words ) ) . '</li></ul>';
		} elseif ( null !== $words ) {
			$node['content'] = str_starts_with( $text, '<p>' ) ? '<p>' . esc_html( $words ) . '</p>' : $words;
		}
		if ( ! empty( $node['children'] ) ) {
			$node['children'] = zola_starter_fill( $node['children'], $lists, $address );
			$leads            = $node['children'] || 'zola_menu' !== $node['tag'];
		}
		// A link in a list that leads nowhere goes, and so does a list with no links left.
		if ( $leads || ! in_array( $node['tag'], array( 'zola_menu', 'zola_menu_link' ), true ) ) {
			$filled[] = $node;
		}
	}
	return $filled;
}

/* ---------- adding one ---------- */

/** The settings a starter site's look stands for, with the colors chosen for it; none when the site keeps its own look. */
function zola_starter_look( array $site, array $choices ): array {
	if ( empty( $choices['look'] ) ) {
		return array();
	}
	$look = array_filter( array(
		'zola_accent_color'    => (string) sanitize_hex_color( (string) ( $choices['accent'] ?? '' ) ),
		'zola_secondary_color' => (string) sanitize_hex_color( (string) ( $choices['secondary'] ?? '' ) ),
	) ) + $site['look'];
	// Links wear the main color.
	return $look + array( 'zola_link_color' => $look['zola_accent_color'] );
}

/**
 * Add a starter site.
 *
 * @param string $key     The site.
 * @param array  $choices front (its home page becomes the site's), parts (its header, menu and footer), look (its colors
 *                        and fonts), samples (its posts and products): each on or off; accent and secondary: colors to use
 *                        in place of its own; logo: a picture's number.
 * @return array|WP_Error What was added and changed, as kept in `zola_starter_import`.
 */
function zola_starter_import( string $key, array $choices = array() ): array|WP_Error {
	$site = zola_starter_site( $key );
	if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'publish_pages' ) ) {
		return new WP_Error( 'zola_starter_denied', __( 'You are not allowed to add a starter site.', 'zola' ) );
	}
	if ( ! $site ) {
		return new WP_Error( 'zola_starter_unknown', __( 'That starter site does not exist.', 'zola' ) );
	}
	if ( ! zola_starter_site_ready( $site ) ) {
		return new WP_Error( 'zola_starter_needs', __( 'This starter site needs WooCommerce. Turn it on first.', 'zola' ) );
	}
	if ( zola_starter_current() ) {
		return new WP_Error( 'zola_starter_there', __( 'A starter site is already in place. Remove it first.', 'zola' ) );
	}
	$record = array( 'site' => $key, 'done' => false, 'pages' => array(), 'posts' => array(), 'files' => array(), 'terms' => array(), 'menus' => array(), 'mods' => array(), 'options' => array() );
	try {
		zola_builder_in_language( zola_builder_site_locale(), static function () use ( $site, $choices, &$record ): void {
			zola_starter_build( $site, $choices, $record );
		} );
	} catch ( Throwable $error ) {
		zola_starter_undo( $record, true );
		/* translators: %s: what went wrong. */
		return new WP_Error( 'zola_starter_failed', sprintf( __( 'The starter site could not be added, and nothing of it was left behind. The reason: %s', 'zola' ), $error->getMessage() ) );
	}
	$record['done'] = true;
	update_option( 'zola_starter_import', $record, false );
	return $record;
}

/** Remember something that was added, at once: were the import cut off, "Remove" still finds it. */
function zola_starter_keep( array &$record, string $list, int|WP_Error $id ): int {
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped where it is shown.
	}
	$record[ $list ][] = $id;
	update_option( 'zola_starter_import', $record, false );
	return $id;
}

/** Change a theme mod or an option, remembering what it was: null when it was not set. */
function zola_starter_change( array &$record, string $list, string $name, mixed $value ): void {
	$was                      = 'mods' === $list ? get_theme_mods()[ $name ] ?? null : get_option( $name, null );
	$record[ $list ][ $name ] = array( 'was' => $was, 'set' => $value );
	update_option( 'zola_starter_import', $record, false );
	'mods' === $list ? set_theme_mod( $name, $value ) : update_option( $name, $value );
}

/** Add a post of any kind, marked as the starter site's and in the site's main language. */
function zola_starter_add( array &$record, string $list, array $post ): int {
	$post['meta_input'] = array( '_zola_starter' => $record['site'] ) + ( $post['meta_input'] ?? array() );
	$id                 = zola_starter_keep( $record, $list, wp_insert_post( wp_slash( $post + array( 'post_status' => 'publish' ) ), true ) );
	if ( function_exists( 'pll_set_post_language' ) && pll_is_translated_post_type( get_post_type( $id ) ) ) {
		pll_set_post_language( $id, (string) pll_default_language() );
	}
	return $id;
}

/** Do it: everything the site is made of, in the order it needs. */
function zola_starter_build( array $site, array $choices, array &$record ): void {
	// First the pages, empty, so links have somewhere to lead.
	$pages = array();
	foreach ( $site['pages'] as $key => $page ) {
		$pages[ $key ] = zola_starter_add( $record, 'pages', array(
			'post_type'  => 'page',
			'post_title' => $page['title'],
			'menu_order' => count( $pages ),
			'meta_input' => empty( $page['posts'] ) ? array( '_wp_page_template' => 'templates/template-full-width.php' ) : array(),
		) );
	}
	$terms   = empty( $choices['samples'] ) ? array() : zola_starter_samples( $site, $record );
	$address = static function ( string $to ) use ( $pages, $terms ): string {
		if ( isset( $pages[ $to ] ) ) {
			return (string) get_permalink( $pages[ $to ] );
		}
		$link = isset( $terms[ $to ] ) ? get_term_link( $terms[ $to ] ) : '';
		return is_string( $link ) && '' !== $link ? $link : zola_starter_shop_address( $to );
	};
	$stored = static fn( array $uses ): string => zola_builder_serialize_tree( zola_builder_sanitize_tree( zola_starter_nodes( $uses, $address ) ) );
	foreach ( $pages as $key => $id ) {
		if ( ! empty( $site['pages'][ $key ]['sections'] ) ) {
			wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $stored( $site['pages'][ $key ]['sections'] ) ) ) );
			zola_page_header_store( $id, $site['pages'][ $key ]['header'] ?? '', '' );
		}
	}

	if ( ! empty( $choices['parts'] ) ) {
		zola_starter_parts( $site, $record, $pages, $address, $stored );
	}
	foreach ( zola_starter_look( $site, $choices ) as $name => $value ) {
		zola_starter_change( $record, 'mods', $name, $value );
	}
	// The site's own logo stays when the starter site goes.
	$logo = absint( $choices['logo'] ?? 0 );
	if ( $logo && wp_attachment_is_image( $logo ) ) {
		set_theme_mod( 'custom_logo', $logo );
	}
	if ( ! empty( $choices['front'] ) && current_user_can( 'manage_options' ) ) {
		$home = array_key_first( array_filter( $site['pages'], static fn( array $page ): bool => ! empty( $page['front'] ) ) );
		$blog = array_key_first( array_filter( $site['pages'], static fn( array $page ): bool => ! empty( $page['posts'] ) ) );
		zola_starter_change( $record, 'options', 'page_on_front', $pages[ $home ] );
		if ( null !== $blog ) {
			zola_starter_change( $record, 'options', 'page_for_posts', $pages[ $blog ] );
		}
		zola_starter_change( $record, 'options', 'show_on_front', 'page' );
	}
}

/** The address of a page the shop has, by its name (shop, cart, myaccount), or ''. */
function zola_starter_shop_address( string $name ): string {
	$id = in_array( $name, array( 'shop', 'cart', 'myaccount' ), true ) && function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( $name ) : 0;
	return $id > 0 && 'publish' === get_post_status( $id ) ? (string) get_permalink( $id ) : '';
}

/** Its header, footer and page-not-found page as Blocks in use, and its menu in the header. */
function zola_starter_parts( array $site, array &$record, array $pages, callable $address, callable $stored ): void {
	$block = static function ( string $name, array $use ) use ( &$record, $site, $stored ): int {
		return zola_starter_add( $record, 'posts', array( 'post_type' => 'wp_block', 'post_title' => $site['title'] . ': ' . $name, 'post_content' => $stored( array( $use ) ) ) );
	};
	foreach ( $site['parts'] as $slot => $use ) {
		zola_starter_change( $record, 'mods', zola_site_template_setting( (string) $slot ), $block( zola_site_template_slots()[ $slot ]['label'], $use ) );
	}

	$name = $site['title'];
	for ( $i = 2; wp_get_nav_menu_object( $name ); $i++ ) {
		$name = $site['title'] . ' ' . $i;
	}
	$menu = zola_starter_keep( $record, 'menus', wp_create_nav_menu( $name ) );
	$add  = static function ( array $items, int $parent ) use ( &$add, &$record, $site, $menu, $pages, $address, $block ): void {
		foreach ( $items as $item ) {
			$title = $item['title'] ?? $site['pages'][ $item[0] ]['title'] ?? '';
			$url   = $address( $item[0] );
			if ( '' === $url && '' !== $item[0] ) {
				continue; // A page this site has not got.
			}
			$id = wp_update_nav_menu_item( $menu, 0, array( 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent, 'menu-item-title' => $title ) + ( isset( $pages[ $item[0] ] )
				? array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => $pages[ $item[0] ] )
				: array( 'menu-item-type' => 'custom', 'menu-item-url' => '' === $url ? '#' : $url ) ) );
			if ( is_wp_error( $id ) ) {
				throw new RuntimeException( $id->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped where it is shown.
			}
			zola_menu_item_store( $id, array(
				'tag'  => $item['tag'] ?? '',
				/* translators: %s: the words of a menu item. */
				'mega' => isset( $item['mega'] ) ? $block( sprintf( __( 'Mega menu: %s', 'zola' ), $title ), $item['mega'] ) : 0,
			) );
			$add( $item['children'] ?? array(), $id );
		}
	};
	$add( $site['menu'], 0 );
	zola_starter_change( $record, 'mods', 'nav_menu_locations', array( 'primary' => $menu ) + (array) get_theme_mod( 'nav_menu_locations', array() ) );
}

/**
 * Its posts and products, with their categories and pictures.
 *
 * @return array<string, WP_Term> The categories by the name links use for them: "category:Chairs".
 */
function zola_starter_samples( array $site, array &$record ): array {
	$terms = $files = array();
	$term  = static function ( string $name, string $taxonomy ) use ( &$terms, &$record ): int {
		if ( ! isset( $terms[ 'category:' . $name ] ) ) {
			$there = get_term_by( 'name', $name, $taxonomy );
			if ( ! $there ) {
				$new = wp_insert_term( $name, $taxonomy );
				$id  = zola_starter_keep( $record, 'terms', is_wp_error( $new ) ? $new : (int) $new['term_id'] );
				if ( function_exists( 'pll_set_term_language' ) && pll_is_translated_taxonomy( $taxonomy ) ) {
					pll_set_term_language( $id, (string) pll_default_language() );
				}
				$there = get_term( $id, $taxonomy );
			}
			$terms[ 'category:' . $name ] = $there;
		}
		return $terms[ 'category:' . $name ]->term_id;
	};
	$picture = static function ( string $name ) use ( &$files, &$record ): int {
		return $files[ $name ] = $files[ $name ] ?? zola_starter_file( $name, $record );
	};

	foreach ( $site['posts'] as $at => $post ) {
		zola_starter_add( $record, 'posts', array(
			'post_type'     => 'post',
			'post_title'    => $post['title'],
			'post_date'     => wp_date( 'Y-m-d H:i:s', time() - $at * 5 * DAY_IN_SECONDS ),
			'post_category' => array( $term( $post['category'], 'category' ) ),
			'post_content'  => implode( "\n\n", array_map( static fn( string $text ): string => "<!-- wp:paragraph -->\n<p>" . esc_html( $text ) . "</p>\n<!-- /wp:paragraph -->", $post['text'] ) ),
			'meta_input'    => array( '_thumbnail_id' => $picture( $post['picture'] ) ),
		) );
	}
	foreach ( zola_builder_has_shop() ? $site['products'] : array() as $product ) {
		$new = new WC_Product_Simple();
		$new->set_name( $product['title'] );
		$new->set_regular_price( (string) $product['price'] );
		$new->set_sale_price( (string) ( $product['sale'] ?? '' ) );
		$new->set_short_description( $product['text'] );
		$new->set_category_ids( array( $term( $product['category'], 'product_cat' ) ) );
		$new->set_image_id( $picture( $product['picture'] ) );
		$new->update_meta_data( '_zola_starter', $record['site'] );
		$id = zola_starter_keep( $record, 'posts', $new->save() );
		if ( function_exists( 'pll_set_post_language' ) && pll_is_translated_post_type( 'product' ) ) {
			pll_set_post_language( $id, (string) pll_default_language() );
		}
		// A category without a picture takes its first product's.
		$category = $new->get_category_ids()[0];
		if ( ! get_term_meta( $category, 'thumbnail_id', true ) && in_array( $category, $record['terms'], true ) ) {
			update_term_meta( $category, 'thumbnail_id', $new->get_image_id() );
		}
	}
	return $terms;
}

/** Copy one of the theme's sample pictures into the media library, for what needs one of its own there. */
function zola_starter_file( string $name, array &$record ): int {
	$folder = wp_upload_dir();
	$file   = $folder['error'] ? '' : trailingslashit( $folder['path'] ) . wp_unique_filename( $folder['path'], 'sample-' . $name . '.svg' );
	if ( '' === $file || ! copy( ZOLA_DIR . '/assets/img/samples/' . $name . '.svg', $file ) ) {
		throw new RuntimeException( $folder['error'] ? $folder['error'] : __( 'The uploads folder cannot be written to.', 'zola' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Escaped where it is shown.
	}
	$id = wp_insert_attachment( array( 'post_title' => ucfirst( $name ), 'post_mime_type' => 'image/svg+xml', 'meta_input' => array( '_zola_starter' => $record['site'] ) ), $file, 0, true );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $file );
	}
	zola_starter_keep( $record, 'files', $id );
	list( $width, $height ) = ZOLA_BUILDER_SAMPLES[ $name ];
	wp_update_attachment_metadata( $id, array( 'width' => $width, 'height' => $height, 'file' => _wp_relative_upload_path( $file ), 'sizes' => array() ) );
	return $id;
}

/* ---------- taking it away ---------- */

/** Take the starter site away: what it added goes to the trash, and the settings it changed are as they were. */
function zola_starter_remove(): int|WP_Error {
	if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'delete_pages' ) ) {
		return new WP_Error( 'zola_starter_denied', __( 'You are not allowed to remove the starter site.', 'zola' ) );
	}
	$record = zola_starter_current();
	if ( ! $record ) {
		return new WP_Error( 'zola_starter_none', __( 'There is no starter site to remove.', 'zola' ) );
	}
	return zola_starter_undo( $record, false );
}

/**
 * Undo what a record says was done.
 *
 * @param array $record What was added and changed.
 * @param bool  $wholly Delete at once, for an import that failed, instead of moving to the trash.
 * @return int How many pages and posts went.
 */
function zola_starter_undo( array $record, bool $wholly ): int {
	// A setting that was changed since stays as it is now.
	foreach ( $record['mods'] as $name => $change ) {
		if ( 'nav_menu_locations' === $name ) {
			$places = (array) ( get_theme_mods()[ $name ] ?? array() );
			if ( ( $places['primary'] ?? 0 ) === $change['set']['primary'] ) {
				set_theme_mod( $name, array_filter( array( 'primary' => $change['was']['primary'] ?? 0 ) + $places ) );
			}
		} elseif ( get_theme_mod( $name ) === $change['set'] ) {
			null === $change['was'] ? remove_theme_mod( $name ) : set_theme_mod( $name, $change['was'] );
		}
	}
	foreach ( $record['options'] as $name => $change ) {
		if ( (string) get_option( $name ) === (string) $change['set'] ) {
			null === $change['was'] ? delete_option( $name ) : update_option( $name, $change['was'] );
		}
	}
	array_map( 'wp_delete_nav_menu', $record['menus'] );

	// Only what still carries the mark goes.
	$marked = static fn( int $id ): bool => $record['site'] === get_post_meta( $id, '_zola_starter', true );
	$gone   = 0;
	foreach ( array_filter( array_merge( $record['pages'], $record['posts'] ), $marked ) as $id ) {
		$gone += ( $wholly ? wp_delete_post( $id, true ) : wp_trash_post( $id ) ) ? 1 : 0;
	}
	foreach ( array_filter( $record['terms'], static fn( int $id ): bool => 0 === (int) ( get_term( $id )->count ?? 1 ) ) as $id ) {
		wp_delete_term( $id, get_term( $id )->taxonomy );
	}
	foreach ( array_filter( $record['files'], $marked ) as $id ) {
		wp_delete_attachment( $id, true );
	}
	delete_option( 'zola_starter_import' );
	zola_site_templates_changed();
	return $gone;
}
