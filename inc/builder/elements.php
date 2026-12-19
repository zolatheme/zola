<?php
/**
 * Zola Builder elements: what they share, and the loader for their files.
 *
 * Each element has a file of its own in inc/builder/elements/ with its
 * options and its renderer. The files load in the order the editor lists
 * the elements.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Option choices used by more than one element. */
function zola_builder_choices( string $name ): array {
	switch ( $name ) {
		case 'align':
			return array( 'left' => __( 'Left', 'zola' ), 'center' => __( 'Center', 'zola' ), 'right' => __( 'Right', 'zola' ) );
		case 'align_or_default':
			return array( '' => __( 'Default', 'zola' ) ) + zola_builder_choices( 'align' );
		default: // Heading levels.
			return array( '2' => 'H2', '3' => 'H3', '4' => 'H4', '5' => 'H5', '6' => 'H6' );
	}
}

/** Wrap an element's text: a paragraph, or a div when the text has paragraphs or lists of its own. */
function zola_builder_text_wrap( string $html, string $class ): string {
	$tag = preg_match( '/<(?:p|ul|ol|div|h[1-6]|blockquote|figure|table|pre)\b/i', $html ) ? 'div' : 'p';
	return '<' . $tag . ' class="' . esc_attr( $class ) . '">' . $html . '</' . $tag . '>';
}

/** A picture from the media library, or nothing when the id is not an image. */
function zola_builder_attachment_image( string $id, string $size, array $attr ): string {
	$id = absint( $id );
	return $id && wp_attachment_is_image( $id ) ? (string) wp_get_attachment_image( $id, $size, false, $attr ) : '';
}

/** Rich text the way the Text element prints it. */
function zola_builder_rich( string $inner ): string {
	return do_shortcode( shortcode_unautop( wpautop( wp_kses_post( $inner ) ) ) );
}

/**
 * The stylesheets of the elements that have one of their own (Icon Box, List,
 * Rating …).
 * Each is small, loads only on pages that use its element, and is printed
 * inline in the head, so it costs no request of its own.
 */
function zola_builder_register_element_styles(): void {
	foreach ( array( 'icon-box', 'testimonial', 'counter', 'cta', 'list', 'icon', 'section-title', 'message-box', 'rating', 'progress', 'video-button', 'compare', 'marquee', 'popover', 'switcher', 'age-gate', 'loop', 'banner', 'cookie' ) as $name ) {
		$file = '/assets/css/builder/elements/' . $name . '.css';
		wp_register_style( 'zola-builder-' . $name, ZOLA_URI . $file, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $file ) );
		wp_style_add_data( 'zola-builder-' . $name, 'path', ZOLA_DIR . $file );
	}
	// The few lines the Image Comparer and the Age Gate need.
	$script = '/assets/js/builder/interactive.js';
	wp_register_script( 'zola-builder-interactive', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_element_styles', 5 );

/** The stylesheet and script the Price Table, Team Member, Countdown, Map, Hotspot Image and Contact Form share. */
function zola_builder_register_extra_assets(): void {
	$style  = '/assets/css/builder/extra.css';
	$script = '/assets/js/builder/extra.js';
	wp_register_style( 'zola-builder-extra', ZOLA_URI . $style, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $style ) );
	wp_register_script( 'zola-builder-extra', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_extra_assets', 5 );

/** The assets the Price Table, Team Member, Countdown, Map, Hotspot Image and Contact Form name. */
function zola_builder_extra_assets(): array {
	return array(
		'styles'  => array( 'zola-builder-extra' ),
		'scripts' => array( 'zola-builder-extra' ),
	);
}

foreach ( array(
	'section',
	'row',
	'column',
	'flex',
	'grid',
	'card',
	'spacer',
	'divider',
	'widget-area',
	'heading',
	'paragraph',
	'text',
	'list',
	'button',
	'icon',
	'icon-box',
	'section-title',
	'message-box',
	'accordion',
	'tabs',
	'testimonial',
	'rating',
	'progress-bar',
	'counter',
	'call-to-action',
	'html',
	'image',
	'banner',
	'banner-grid',
	'gallery',
	'slider',
	'video',
	'video-button',
	'image-comparer',
	'marquee',
	'lottie',
	'instagram',
	'posts',
	'products',
	'products-query',
	'product-categories',
	'product-title',
	'product-image',
	'product-gallery',
	'product-price',
	'product-rating',
	'product-review-count',
	'product-short-description',
	'product-add-to-cart',
	'product-buy-now',
	'product-view',
	'product-meta',
	'product-tabs',
	'product-accordion',
	'product-hook',
	'product-nav',
	'product-related',
	'product-upsells',
	'product-wishlist',
	'product-deal-price',
	'product-deal-tiers',
	'product-deals',
	'cart-deals',
	'free-shipping',
	'estimated-delivery',
	'payment-icons',
	'checkout-breadcrumbs',
	'cart',
	'checkout',
	'account',
	'product-filters',
	'repeater',
	'query',
	'terms-query',
	'post-title',
	'post-excerpt',
	'post-date',
	'post-date-badge',
	'post-author',
	'post-terms',
	'post-read-more',
	'post-content',
	'price-table',
	'team-member',
	'countdown',
	'popover',
	'state-switcher',
	'social-icons',
	'age-gate',
	'cookie-notice',
	'map',
	'hotspot-image',
	'form',
	'header',
	'site-logo',
	'logo',
	'navigation',
	'menu',
	'offcanvas',
	'accordion-nav',
	'nav-card',
	'page-list',
	'breadcrumbs',
	'search',
	'search-form',
	'language-switcher',
	'account-menu',
	'account-item',
	'mini-cart',
	'wishlist-nav',
	'archive-title',
) as $zola_element ) {
	require_once ZOLA_DIR . '/inc/builder/elements/' . $zola_element . '.php';
}
