<?php
/**
 * Zola Builder: the designs library. Ready-made sections, headers, footers, mega
 * menus and whole pages, each a tree of elements in the same form as an element's
 * preset, in the site's own colors and fonts. They are listed by group in
 * inc/builder/designs/<group>.php and drawn for the editor on a page of their own
 * (zola_builder_library_page()).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- writing one ---------- */

/** Shorthand for one element of a design. */
function zola_builder_part( string $name, array $atts = array(), string|array $inside = '' ): array {
	$part = array( 'tag' => 'zola_' . $name, 'atts' => $atts );
	return $part + ( is_array( $inside ) ? array( 'children' => $inside ) : array( 'content' => $inside ) );
}

/**
 * Columns side by side, of equal width unless a column says otherwise.
 *
 * @param array $columns What each holds: a list of elements, or array( 'atts' => the column's options, 'in' => its elements ).
 * @param array $row     The row's options.
 * @param array $each    Options every column has.
 */
function zola_builder_part_columns( array $columns, array $row = array(), array $each = array() ): array {
	$each += array( 'span' => (string) intdiv( 12, max( 1, count( $columns ) ) ) ) + ( count( $columns ) > 2 ? array( 'span_t' => 0 === count( $columns ) % 3 ? '12' : '6' ) : array() );
	return zola_builder_part( 'row', $row + array( 'gap' => '32px' ), array_map( static fn( array $column ): array => zola_builder_part( 'col', ( $column['atts'] ?? array() ) + $each, $column['in'] ?? $column ), $columns ) );
}

/** What a new element of a kind holds, for a design that uses it as it comes. */
function zola_builder_part_inside( string $name ): array {
	return (array) ( zola_builder_get_element( 'zola_' . $name )['preset']['children'] ?? array() );
}

/** A paragraph of a design, escaped. */
function zola_builder_part_text( string $text, array $atts = array() ): array {
	return zola_builder_part( 'text', $atts, '<p>' . esc_html( $text ) . '</p>' );
}

/**
 * The words at the top of a section: a few small ones over the heading, the
 * heading, and a line under it.
 */
function zola_builder_part_intro( string $heading, string $text = '', string $over = '', string $align = 'center' ): array {
	return array_values( array_filter( array(
		'' === $over ? null : zola_builder_part( 'paragraph', array( 'align' => $align, 'size' => '14px', 'weight' => '600', 'color' => 'global:accent', 'mb' => '8px' ), $over ),
		zola_builder_part( 'heading', array( 'align' => $align, 'size' => '40px', 'size_t' => '34px', 'size_m' => '28px', 'leading' => '1.2', 'tracking' => '-0.02em', 'mb' => '' === $text ? '40px' : '12px' ), $heading ),
		'' === $text ? null : zola_builder_part_text( $text, array( 'align' => $align, 'size' => '18px', 'size_m' => '16px', 'mb' => '40px' ) ),
	) ) );
}

/* ---------- the library ---------- */

/**
 * The groups designs are listed under, in order: label, icon, and
 *  - part:  what kind of document a whole design is for (header, footer, mega, 404, popup, product, cart …); a design
 *           without one is a section, added to any page.
 *  - needs: "shop" when it only works with WooCommerce.
 */
function zola_builder_design_groups(): array {
	return array(
		'hero'         => array( 'label' => __( 'First sections', 'zola' ), 'icon' => 'photo-scan' ),
		'text'         => array( 'label' => __( 'Text and pictures', 'zola' ), 'icon' => 'layout-list' ),
		'features'     => array( 'label' => __( 'Features', 'zola' ), 'icon' => 'layout-grid' ),
		'steps'        => array( 'label' => __( 'Steps', 'zola' ), 'icon' => 'list-numbers' ),
		'numbers'      => array( 'label' => __( 'Numbers', 'zola' ), 'icon' => '123' ),
		'testimonials' => array( 'label' => __( 'What customers say', 'zola' ), 'icon' => 'quote' ),
		'pricing'      => array( 'label' => __( 'Prices', 'zola' ), 'icon' => 'tag' ),
		'team'         => array( 'label' => __( 'People', 'zola' ), 'icon' => 'users' ),
		'gallery'      => array( 'label' => __( 'Galleries', 'zola' ), 'icon' => 'library-photo' ),
		'logos'        => array( 'label' => __( 'Partners', 'zola' ), 'icon' => 'rosette-discount-check' ),
		'faq'          => array( 'label' => __( 'Questions and answers', 'zola' ), 'icon' => 'help-circle' ),
		'cta'          => array( 'label' => __( 'Calls to action', 'zola' ), 'icon' => 'speakerphone' ),
		'contact'      => array( 'label' => __( 'Contact', 'zola' ), 'icon' => 'mail' ),
		'blog'         => array( 'label' => __( 'Blog', 'zola' ), 'icon' => 'news' ),
		'products'     => array( 'label' => __( 'Products', 'zola' ), 'icon' => 'shopping-bag', 'needs' => 'shop' ),
		'header'       => array( 'label' => __( 'Headers', 'zola' ), 'icon' => 'layout-navbar', 'part' => 'header' ),
		'footer'       => array( 'label' => __( 'Footers', 'zola' ), 'icon' => 'layout-align-bottom', 'part' => 'footer' ),
		'mega'         => array( 'label' => __( 'Mega menus', 'zola' ), 'icon' => 'layout-board', 'part' => 'mega' ),
		'popup'        => array( 'label' => __( 'Popups', 'zola' ), 'icon' => 'app-window', 'part' => 'popup' ),
		'cookie'       => array( 'label' => __( 'Cookie notices', 'zola' ), 'icon' => 'cookie', 'part' => 'cookie' ),
		'age'          => array( 'label' => __( 'Age gates', 'zola' ), 'icon' => 'user-shield', 'part' => 'age' ),
		'404'          => array( 'label' => __( 'Page not found', 'zola' ), 'icon' => 'help', 'part' => '404' ),
		'soon'         => array( 'label' => __( 'Coming soon', 'zola' ), 'icon' => 'hourglass', 'part' => 'soon' ),
		'product'      => array( 'label' => __( 'Product page', 'zola' ), 'icon' => 'layout-sidebar', 'part' => 'product', 'needs' => 'shop' ),
		'quickview'    => array( 'label' => __( 'Quick views', 'zola' ), 'icon' => 'eye', 'part' => 'quickview', 'needs' => 'shop' ),
		'cart'         => array( 'label' => __( 'Cart page', 'zola' ), 'icon' => 'shopping-cart', 'part' => 'cart', 'needs' => 'shop' ),
		'checkout'     => array( 'label' => __( 'Checkout page', 'zola' ), 'icon' => 'credit-card', 'part' => 'checkout', 'needs' => 'shop' ),
		'account'      => array( 'label' => __( 'Account page', 'zola' ), 'icon' => 'user-circle', 'part' => 'account', 'needs' => 'shop' ),
	);
}

/**
 * The designs of a group, or of every group this site can use.
 *
 * @return array<string, array{title: string, group: string, nodes: array}> nodes: the elements, one after another.
 */
function zola_builder_designs( string $group = '' ): array {
	$designs = array();
	// A function of its own, so the variables of a file do not get mixed up with those here.
	$read = static fn( string $file ): array => (array) include ZOLA_DIR . '/inc/builder/designs/' . $file . '.php';
	foreach ( zola_builder_design_groups() as $name => $about ) {
		if ( ( '' !== $group && (string) $name !== $group ) || ( 'shop' === ( $about['needs'] ?? '' ) && ! zola_builder_has_shop() ) ) {
			continue;
		}
		foreach ( $read( (string) $name ) as $key => $design ) {
			$tree            = $design['tree'];
			$designs[ $key ] = array( 'title' => $design['title'], 'group' => (string) $name, 'nodes' => isset( $tree['tag'] ) ? array( $tree ) : $tree );
		}
	}
	/**
	 * Filters the designs, those of one group or all of them.
	 *
	 * @param array  $designs name => title, group and nodes.
	 * @param string $group   The group asked for, or ''.
	 */
	return (array) apply_filters( 'zola_builder_designs', $designs, $group );
}

/** A design as the content of a new Block or page, in the site's main language. */
function zola_builder_design_content( string $name ): string {
	return zola_builder_in_language( zola_builder_site_locale(), static function () use ( $name ): string {
		return zola_builder_serialize_tree( zola_builder_sanitize_tree( zola_builder_designs()[ $name ]['nodes'] ?? array() ) );
	} );
}

/** The group of whole designs a document can take: header, footer, mega, 404, popup, product, cart …, or ''. */
function zola_builder_document_part( WP_Post $post ): string {
	$part = 'zola_popup' === $post->post_type ? 'popup' : zola_site_template_slot_of( $post->ID );
	if ( '' === $part && 'wp_block' === $post->post_type ) {
		$part = (int) get_theme_mod( 'zola_maintenance_block', 0 ) === $post->ID ? 'soon' : ( zola_mega_is_one( $post->ID ) ? 'mega' : '' );
	}
	if ( '' === $part && 'page' === $post->post_type && function_exists( 'wc_get_page_id' ) ) {
		$part = (string) array_search( $post->ID, array( 'cart' => wc_get_page_id( 'cart' ), 'checkout' => wc_get_page_id( 'checkout' ), 'account' => wc_get_page_id( 'myaccount' ) ), true );
	}
	return in_array( $part, array_column( zola_builder_design_groups(), 'part' ), true ) ? $part : '';
}

/**
 * The groups offered while a document is edited: its own whole designs first,
 * then the sections. A header takes headers only, and a Block that is not used
 * for a part of the site yet can become any of them.
 */
function zola_builder_design_groups_for( WP_Post $post ): array {
	$part   = zola_builder_document_part( $post );
	$groups = array_filter( zola_builder_design_groups(), static fn( array $group ): bool => 'shop' !== ( $group['needs'] ?? '' ) || zola_builder_has_shop() );
	$own    = array_filter( $groups, static fn( array $group ): bool => '' !== $part && $part === ( $group['part'] ?? '' ) );
	if ( 'header' === $part ) {
		return $own;
	}
	$any = 'wp_block' === $post->post_type && '' === $part;
	return $own + array_filter( $groups, static fn( array $group ): bool => $any || ! isset( $group['part'] ) );
}

/* ---------- the page that draws them ---------- */

/**
 * The designs of one group, drawn small on a page of their own, which the
 * editor shows in its library: ?zola_builder_library=<group>&for=<what is
 * edited>. The words are in the language of what is edited.
 */
function zola_builder_library_page(): void {
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- A read-only view, gated by capability.
	if ( ! isset( $_GET['zola_builder_library'] ) ) {
		return;
	}
	$group = sanitize_key( wp_unslash( $_GET['zola_builder_library'] ) );
	$id    = isset( $_GET['for'] ) ? absint( wp_unslash( $_GET['for'] ) ) : 0;
	// phpcs:enable
	$about = $id && zola_builder_user_can_edit( $id ) ? zola_builder_design_groups_for( get_post( $id ) )[ $group ] ?? null : null;
	if ( ! $about ) {
		wp_die( esc_html__( 'You are not allowed to see these designs.', 'zola' ), '', array( 'response' => 403 ) );
	}
	defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
	nocache_headers();
	header( 'X-Frame-Options: SAMEORIGIN' );
	show_admin_bar( false );
	add_action( 'wp_enqueue_scripts', static function (): void {
		$style = '/assets/css/builder/library.css';
		array_map( 'zola_builder_enqueue_element', zola_builder_get_elements() );
		wp_enqueue_style( 'zola-builder-slider' );
		wp_enqueue_style( 'zola-builder-library', ZOLA_URI . $style, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $style ) );
		// Nothing here is a page: no movement, no menu to open.
		wp_dequeue_script( 'zola-theme' );
	}, 20 );

	// Around the designs the page is as empty as the editor's own preview: no popups, notices or code of the site's.
	$editing = &zola_builder_rendering_for_editor();
	$titles  = array_column( zola_builder_designs( $group ), 'title' );
	$editing = true;
	ob_start();
	wp_head();
	$head    = ob_get_clean();
	$editing = false;
	// Parts of the shop's own pages have nothing to show outside them, so they are drawn as in the editor.
	$draw    = isset( $about['needs'], $about['part'] ) ? 'zola_builder_render_preview' : static fn( array $nodes ): string => implode( '', array_map( 'zola_builder_render_node', $nodes ) );
	$designs = zola_builder_in_language( zola_builder_content_locale( $id ), static fn(): array => array_map(
		static fn( array $design ): string => $draw( zola_builder_sanitize_tree( $design['nodes'] ) ),
		zola_builder_designs( $group )
	) );
	// What the site has around the design, whose styles reach into it. A header has nothing around it, a mega menu is in one.
	$around  = array(
		'header' => '',
		'footer' => 'site-footer site-footer--block',
		'mega'   => 'entry-content entry-content--builder',
	)[ $about['part'] ?? '' ] ?? 'site-main entry-content entry-content--builder';
	$editing = true;
	ob_start();
	wp_footer();
	$foot    = ob_get_clean();
	$editing = false;

	// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- Printed by WordPress, and by elements that escape their own output.
	?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php echo $head; ?>
</head>
<body <?php body_class( 'zola-library zola-library--' . ( $about['part'] ?? 'sections' ) ); ?>>
	<?php foreach ( array_keys( $designs ) as $at => $name ) : ?>
		<div class="zola-library__card">
			<div class="zola-library__page <?php echo esc_attr( $around ); ?>" inert><?php echo $designs[ $name ]; ?></div>
			<button type="button" class="zola-library__use" data-design="<?php echo esc_attr( (string) $name ); ?>"><span><?php echo esc_html( $titles[ $at ] ); ?></span></button>
		</div>
	<?php endforeach; ?>
	<?php echo $foot; ?>
</body>
</html>
	<?php
	// phpcs:enable
	exit;
}
// Before WordPress makes room for the admin bar, which this page has not.
add_action( 'template_redirect', 'zola_builder_library_page', -1 );
