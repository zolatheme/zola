<?php
/**
 * Zola Builder elements: Share Icons (share the page being read) and Follow
 * Icons (links to the site's own profiles), drawn with the brand marks of
 * the theme's icon set.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Networks, key => name, icon and brand colour. */
function zola_builder_social_networks(): array {
	return array(
		'facebook'  => array( 'Facebook', 'brand-facebook', '#1877f2' ),
		'instagram' => array( 'Instagram', 'brand-instagram', '#e4405f' ),
		'x'         => array( 'X', 'brand-x', '#000000' ),
		'tiktok'    => array( 'TikTok', 'brand-tiktok', '#000000' ),
		'youtube'   => array( 'YouTube', 'brand-youtube', '#ff0000' ),
		'line'      => array( 'LINE', 'brand-line', '#06c755' ),
		'linkedin'  => array( 'LinkedIn', 'brand-linkedin', '#0a66c2' ),
		'whatsapp'  => array( 'WhatsApp', 'brand-whatsapp', '#25d366' ),
		'telegram'  => array( 'Telegram', 'brand-telegram', '#26a5e4' ),
		'pinterest' => array( 'Pinterest', 'brand-pinterest', '#bd081c' ),
		'threads'   => array( 'Threads', 'brand-threads', '#000000' ),
		'shopee'    => array( 'Shopee', 'brand-shopee', '#ee4d2d' ),
		'github'    => array( 'GitHub', 'brand-github', '#181717' ),
		'discord'   => array( 'Discord', 'brand-discord', '#5865f2' ),
		'email'     => array( __( 'Email', 'zola' ), 'mail', '#4b5563' ),
		'website'   => array( __( 'Website', 'zola' ), 'world-www', '#4b5563' ),
		'copy'      => array( __( 'Copy link', 'zola' ), 'link', '#4b5563' ),
	);
}

/** The options Share Icons and Follow Icons share: how the icons look. */
function zola_builder_social_look_options(): array {
	return array(
		'names'  => array( 'type' => 'toggle', 'label' => __( 'Show the names next to the icons', 'zola' ) ),
		'shape'  => array( 'type' => 'select', 'label' => __( 'Shape', 'zola' ), 'default' => 'circle', 'choices' => array( 'circle' => __( 'Circle', 'zola' ), 'square' => __( 'Rounded square', 'zola' ), 'plain' => __( 'Icon only', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'circle' => 'circle', 'square' => 'square-rounded', 'plain' => 'icons' ) ),
		'colors' => array( 'type' => 'select', 'label' => __( 'Colors', 'zola' ), 'default' => 'mono', 'choices' => array( 'mono' => __( 'Text color', 'zola' ), 'brand' => __( 'Each brand\'s own', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'mono' => 'letter-t', 'brand' => 'palette' ) ),
		'size'   => array( 'type' => 'length', 'label' => __( 'Size', 'zola' ), 'default' => '40px' ),
		'align'  => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons' ),
	);
}

/** Register Share Icons and Follow Icons. */
function zola_builder_register_social_icons_elements(): void {
	$networks = zola_builder_social_networks();
	$share    = array();
	foreach ( array( 'facebook', 'x', 'line', 'linkedin', 'whatsapp', 'telegram', 'pinterest', 'email', 'copy' ) as $key ) {
		$share[ 'share_' . $key ] = array( 'type' => 'toggle', 'label' => $networks[ $key ][0], 'default' => in_array( $key, array( 'facebook', 'x', 'line', 'copy' ), true ) ? '1' : '', 'group' => 'networks' );
	}
	zola_builder_register_element( 'zola_share', array(
		'title'   => __( 'Share Icons', 'zola' ),
		'icon'    => 'share',
		'group'   => 'interactive',
		'options' => array( 'label' => array( 'type' => 'text', 'label' => __( 'Text before the icons, such as "Share:"', 'zola' ) ) ) + zola_builder_social_look_options() + $share,
		'styles'  => array( 'zola-builder-social' ),
		'render'  => 'zola_builder_render_share',
	) );

	$follow = array();
	foreach ( $networks as $key => $network ) {
		if ( 'copy' !== $key ) {
			/* translators: %s: a website, such as Instagram. */
			$follow[ 'url_' . $key ] = array( 'type' => 'email' === $key ? 'email' : 'url', 'label' => sprintf( __( '%s link', 'zola' ), $network[0] ), 'group' => 'networks' );
		}
	}
	zola_builder_register_element( 'zola_follow', array(
		'title'   => __( 'Follow Icons', 'zola' ),
		'icon'    => 'heart-handshake',
		'group'   => 'interactive',
		'options' => array( 'label' => array( 'type' => 'text', 'label' => __( 'Text before the icons, such as "Follow us:"', 'zola' ) ) ) + zola_builder_social_look_options() + $follow,
		'styles'  => array( 'zola-builder-social' ),
		'preset'  => array( 'atts' => array( 'url_facebook' => 'https://www.facebook.com/', 'url_instagram' => 'https://www.instagram.com/', 'url_line' => 'https://line.me/' ) ),
		'render'  => 'zola_builder_render_follow',
	) );
}
add_action( 'init', 'zola_builder_register_social_icons_elements', 9 );

/** The small script behind the copy button of Share Icons. */
function zola_builder_register_social_assets(): void {
	$style  = '/assets/css/builder/elements/social.css';
	$script = '/assets/js/builder/social.js';
	wp_register_style( 'zola-builder-social', ZOLA_URI . $style, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $style ) );
	wp_style_add_data( 'zola-builder-social', 'path', ZOLA_DIR . $style );
	wp_register_script( 'zola-builder-social', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script( 'zola-builder-social', 'zolaSocial', array( 'copied' => __( 'Link copied', 'zola' ) ) );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_social_assets', 5 );

/** The address and title of the page being read, for sharing. */
function zola_builder_share_target(): array {
	if ( is_singular() ) {
		$url = (string) get_permalink( get_queried_object_id() );
	} elseif ( function_exists( 'zola_listing_url' ) && '' !== (string) zola_listing_url() ) {
		$url = (string) zola_listing_url();
	} else {
		$url = home_url( '/' );
	}
	return array( 'url' => $url, 'title' => html_entity_decode( wp_get_document_title(), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
}

/** A list of icon links in the look the element's options set. Each link: key, href, name, and whether it opens elsewhere. */
function zola_builder_social_list( string $kind, array $atts, array $links ): string {
	if ( ! $links ) {
		return '';
	}
	$networks = zola_builder_social_networks();
	$names    = '' !== $atts['names'];
	$items    = '';
	foreach ( $links as $link ) {
		$network = $networks[ $link['key'] ];
		$inside  = zola_icon( $network[1], array( 'class' => 'zola-el-social__icon' ) ) . ( $names ? '<span class="zola-el-social__name">' . esc_html( $network[0] ) . '</span>' : '' );
		$named   = $names ? '' : ' aria-label="' . esc_attr( $link['name'] ) . '"';
		$brand   = ' style="--zb-brand:' . esc_attr( $network[2] ) . '"';
		if ( 'copy' === $link['key'] ) {
			$items .= '<li><button type="button" class="zola-el-social__link zola-el-social__copy" data-zola-copy="' . esc_url( $link['href'] ) . '"' . $named . $brand . '>' . $inside . '</button></li>';
			continue;
		}
		$away   = empty( $link['away'] ) ? '' : ' target="_blank" rel="noopener noreferrer"';
		// An email address arrives already scrambled against spam robots, so it is escaped as text, not as an address.
		$href   = str_starts_with( $link['href'], 'mailto:' ) ? esc_attr( $link['href'] ) : esc_url( $link['href'] );
		$items .= '<li><a class="zola-el-social__link" href="' . $href . '"' . $named . $away . $brand . '>' . $inside . '</a></li>';
	}
	$class = sprintf( 'zola-el-social zola-el-social--%s zola-el-social--%s zola-el-social--%s zola-el-social--%s%s', $kind, $atts['shape'], $atts['colors'], $atts['align'], $names ? ' zola-el-social--named' : '' );
	$label = '' === $atts['label'] ? '' : '<span class="zola-el-social__label">' . esc_html( $atts['label'] ) . '</span>';
	$list  = '<ul class="zola-el-social__list" role="list"' . ( '' === $atts['label'] ? '' : ' aria-label="' . esc_attr( $atts['label'] ) . '"' ) . '>' . $items . '</ul>';
	$live  = 'share' === $kind ? '<span class="zola-el-social__status screen-reader-text" aria-live="polite"></span>' : '';
	return '<div class="' . esc_attr( $class ) . '"' . zola_builder_style_attr( zola_builder_style( array( '--zb-social-size' => zola_sanitize_css_length( $atts['size'] ) ) ) ) . '>' . $label . $list . $live . '</div>';
}

function zola_builder_render_share( array $atts ): string {
	$page   = zola_builder_share_target();
	$url    = rawurlencode( $page['url'] );
	$title  = rawurlencode( $page['title'] );
	$places = array(
		'facebook'  => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
		'x'         => 'https://twitter.com/intent/tweet?text=' . $title . '&url=' . $url,
		'line'      => 'https://social-plugins.line.me/lineit/share?url=' . $url,
		'linkedin'  => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
		'whatsapp'  => 'https://wa.me/?text=' . $title . '%20' . $url,
		'telegram'  => 'https://t.me/share/url?url=' . $url . '&text=' . $title,
		'pinterest' => 'https://pinterest.com/pin/create/button/?url=' . $url . '&description=' . $title,
		'email'     => 'mailto:?subject=' . $title . '&body=' . $url,
		'copy'      => $page['url'],
	);
	$networks = zola_builder_social_networks();
	$links    = array();
	foreach ( $places as $key => $href ) {
		if ( '' !== $atts[ 'share_' . $key ] ) {
			/* translators: %s: a website, such as Facebook. */
			$name    = 'copy' === $key ? __( 'Copy the link to this page', 'zola' ) : ( 'email' === $key ? __( 'Share by email', 'zola' ) : sprintf( __( 'Share on %s', 'zola' ), $networks[ $key ][0] ) );
			$links[] = array( 'key' => $key, 'href' => $href, 'name' => $name, 'away' => 'email' !== $key );
		}
	}
	if ( $links && '' !== $atts['share_copy'] && ! zola_builder_is_preview() ) {
		wp_enqueue_script( 'zola-builder-social' );
	}
	return zola_builder_social_list( 'share', $atts, $links );
}

function zola_builder_render_follow( array $atts ): string {
	$links = array();
	foreach ( zola_builder_social_networks() as $key => $network ) {
		$value = $atts[ 'url_' . $key ] ?? '';
		if ( '' === $value ) {
			continue;
		}
		$href = 'email' === $key ? 'mailto:' . antispambot( $value ) : $value;
		/* translators: %s: a website, such as Instagram. */
		$name    = 'email' === $key ? __( 'Email us', 'zola' ) : ( 'website' === $key ? __( 'Our website', 'zola' ) : sprintf( __( 'Follow us on %s', 'zola' ), $network[0] ) );
		$links[] = array( 'key' => $key, 'href' => $href, 'name' => $name, 'away' => ! in_array( $key, array( 'email', 'website' ), true ) );
	}
	return zola_builder_social_list( 'follow', $atts, $links );
}
