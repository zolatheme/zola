<?php
/**
 * The Customizer while it is used: what a change redraws without loading the
 * page again, the pencils on the page, the page each section is shown on, the
 * options that wait for another one, and the notes that say why something does
 * not show.
 *
 * The preview's side is assets/js/admin/customizer-preview.js, the panel's
 * assets/js/admin/customizer-controls.js.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- what a change redraws ---------- */

/**
 * Settings that only change the CSS the theme prints, and the variables that
 * show a color or a slider at once, before that CSS arrives.
 *
 * @return array<string, string[]> Theme mod => CSS variables; a slider's have "px" after their name.
 */
function zola_customize_css_settings(): array {
	return array(
		'zola_accent_color'                        => array( '--zola-accent' ),
		'zola_secondary_color'                     => array( '--zola-secondary' ),
		'zola_success_color'                       => array( '--zola-success' ),
		'zola_alert_color'                         => array( '--zola-alert' ),
		'zola_ink_color'                           => array( '--zola-ink', '--zola-dark-bg' ),
		'zola_paper_color'                         => array( '--zola-paper' ),
		'zola_text_color'                          => array( '--zola-text' ),
		'zola_headline_color'                      => array( '--zola-headline' ),
		'zola_divider_color'                       => array( '--zola-divider', '--zola-border' ),
		'zola_link_color'                          => array( '--zola-link-color' ),
		'zola_link_hover_color'                    => array( '--zola-link-hover-color' ),
		'zola_widget_link_color'                   => array( '--zola-widget-link-color' ),
		'zola_widget_link_hover_color'             => array( '--zola-widget-link-hover-color' ),
		'zola_boxed_background'                    => array( '--zola-boxed-background' ),
		'zola_site_width'                          => array(),
		'zola_content_width'                       => array(),
		'zola_button_radius'                       => array(),
		'zola_archive_columns'                     => array(),
		'zola_portfolio_columns'                   => array(),
		'zola_header_width'                        => array(),
		'zola_header_height'                       => array( '--zola-header-height px' ),
		'zola_header_background_color'             => array( '--zola-header-background' ),
		'zola_header_nav_size'                     => array(),
		'zola_header_nav_spacing'                  => array(),
		'zola_header_nav_height'                   => array( '--zola-header-nav-height px' ),
		'zola_header_nav_push'                     => array( '--zola-header-nav-push px' ),
		'zola_header_nav_color'                    => array( '--zola-header-nav-color' ),
		'zola_header_nav_hover_color'              => array( '--zola-header-nav-hover-color' ),
		'zola_header_icon_color'                   => array( '--zola-header-icon-color' ),
		'zola_header_icon_hover_color'             => array( '--zola-header-icon-hover-color' ),
		'zola_transparent_header_height'           => array( '--zola-transparent-header-height px' ),
		'zola_transparent_header_background_color' => array( '--zola-transparent-header-background' ),
		'zola_top_bar_height'                      => array( '--zola-top-bar-height px' ),
		'zola_top_bar_background_color'            => array( '--zola-top-bar-background' ),
		'zola_top_bar_nav_height'                  => array( '--zola-top-bar-nav-height px' ),
		'zola_top_bar_nav_color'                   => array( '--zola-top-bar-nav-color' ),
		'zola_top_bar_nav_hover_color'             => array( '--zola-top-bar-nav-hover-color' ),
		'zola_header_bottom_height'                => array( '--zola-header-bottom-height px' ),
		'zola_header_bottom_background_color'      => array( '--zola-header-bottom-background' ),
		'zola_header_bottom_nav_size'              => array(),
		'zola_header_bottom_nav_spacing'           => array(),
		'zola_header_bottom_nav_height'            => array( '--zola-header-bottom-nav-height px' ),
		'zola_header_bottom_nav_base_color'        => array(),
		'zola_header_bottom_nav_color'             => array( '--zola-header-bottom-nav-color' ),
		'zola_header_bottom_nav_hover_color'       => array( '--zola-header-bottom-nav-hover-color' ),
		'zola_mobile_header_height'                => array( '--zola-mobile-header-height px' ),
		'zola_mobile_overlay_background_color'     => array( '--zola-mobile-overlay-background' ),
		'zola_mobile_overlay_text_mode'            => array(),
		'zola_sticky_header_height'                => array( '--zola-sticky-header-height px' ),
		'zola_sticky_logo_padding'                 => array( '--zola-sticky-logo-padding px' ),
		'zola_sticky_nav_height'                   => array( '--zola-sticky-nav-height px' ),
		'zola_dropdown_background_color'           => array( '--zola-dropdown-background' ),
		'zola_dropdown_border_color'               => array( '--zola-dropdown-border-color' ),
		'zola_dropdown_add_border'                 => array(),
		'zola_dropdown_add_shadow'                 => array(),
		'zola_dropdown_content_size'               => array(),
		'zola_dropdown_radius'                     => array(),
		'zola_dropdown_text_color'                 => array(),
		'zola_typography_base_font_size'           => array(),
		'zola_typography_mobile_base_font_size'    => array(),
		'zola_typography_transform_breadcrumbs'    => array(),
		'zola_typography_transform_buttons'        => array(),
		'zola_typography_transform_navigation'     => array(),
		'zola_typography_transform_section_titles' => array(),
		'zola_typography_transform_widget_titles'  => array(),
	);
}

/** Settings that change what the theme's own header prints. */
function zola_customize_header_settings(): array {
	$settings = array(
		'zola_header_builder_layout', 'zola_header_text_mode', 'zola_header_shadow', 'zola_header_divider', 'zola_top_bar_enabled', 'zola_top_bar_text_mode',
		'zola_header_social_style', 'zola_header_account_style', 'zola_header_account_label', 'zola_header_cart_style', 'zola_header_cart_icon', 'zola_header_cart_total', 'zola_shop_mini_cart',
		'zola_mobile_logo_position', 'zola_mobile_menu_icon_style', 'zola_mobile_menu_show_title', 'zola_mobile_menu_overlay', 'zola_mobile_submenu_behavior', 'zola_mobile_overlay_top_content', 'zola_mobile_menu_elements', 'zola_mobile_overlay_text_mode',
		'zola_sticky_top_bar', 'zola_sticky_header_main', 'zola_sticky_header_bottom', 'zola_sticky_style', 'zola_sticky_hide_on_scroll_down', 'zola_sticky_logo_image',
		'zola_logo_show_site_info', 'zola_logo_position', 'zola_logo_light_image', 'zola_logo_darken', 'zola_logo_container_width', 'zola_logo_max_width', 'zola_logo_padding', 'zola_logo_link',
		'zola_header_cta_label', 'zola_header_cta_url', 'zola_header_button_2_text', 'zola_header_button_2_link',
		'custom_logo', 'blogname', 'blogdescription',
	);
	foreach ( array( 'zola_header_nav_', 'zola_top_bar_nav_', 'zola_header_bottom_nav_' ) as $row ) {
		array_push( $settings, $row . 'style', $row . 'uppercase', $row . 'overlay' );
	}
	foreach ( array( 1, 2 ) as $button ) {
		foreach ( array( 'case', 'target', 'rel', 'radius', 'icon', 'color', 'style', 'size', 'depth', 'depth_hover' ) as $option ) {
			$settings[] = 'zola_header_button_' . $button . '_' . $option;
		}
	}
	foreach ( array_keys( zola_header_networks() ) as $network ) {
		$settings[] = 'zola_header_social_' . $network;
	}
	foreach ( range( 1, 5 ) as $number ) {
		$settings[] = 'zola_header_custom_html_' . $number;
	}
	return $settings;
}

/** The parts of the page that are drawn again on their own when one of their settings changes. */
function zola_customize_parts(): array {
	return array(
		'zola_css'    => array(
			'selector' => '#zola-components-inline-css',
			'settings' => array_keys( zola_customize_css_settings() ),
			'render'   => static fn(): string => zola_inline_css(),
			'inside'   => true,
		),
		'zola_header' => array(
			'selector' => '.site-header--builder',
			'settings' => zola_customize_header_settings(),
			'render'   => 'zola_render_header_builder',
		),
		'zola_footer' => array(
			'selector' => '.site-footer:not(.site-footer--block)',
			'settings' => array( 'zola_footer_copyright', 'zola_footer_show_menu', 'zola_footer_show_back_to_top', 'custom_logo', 'blogname', 'blogdescription' ),
			'render'   => static function (): void {
				get_template_part( 'template-parts/footer/footer' );
			},
		),
		'zola_cookie' => array(
			'selector' => 'section.zola-cookie-notice[style]',
			'settings' => array( 'zola_cookie_notice_text', 'zola_cookie_privacy_page', 'zola_cookie_button_style', 'zola_cookie_text_color', 'zola_cookie_background_color' ),
			'render'   => 'zola_render_cookie_notice',
		),
	);
}

/** Settings that are a class on the body: the preview sets it itself. */
function zola_customize_body_classes(): array {
	return array(
		'zola_dropdown_link_style' => 'zola-dropdown-link-style--',
		'zola_dropdown_text_style' => 'zola-dropdown-text--',
		'zola_dropdown_add_arrow'  => 'zola-dropdown-has-arrow',
	);
}

/** What has a pencil on the page: selector => the setting whose option it opens. */
function zola_customize_pencils(): array {
	$header  = '.site-header--builder ';
	$pencils = array(
		$header . '.site-brand'               => 'custom_logo',
		$header . '.site-header__cta--1'      => 'zola_header_cta_label',
		$header . '.site-header__cta--2'      => 'zola_header_button_2_text',
		$header . '.site-header-social'       => 'zola_header_social_style',
		$header . '.site-header__account'     => 'zola_header_account_style',
		$header . '.zola-cart'                => 'zola_header_cart_style',
		$header . ':is(.search-form, .zola-el-search)' => 'zola_header_search_style',
		'.site-footer:not(.site-footer--block)' => 'zola_footer_copyright',
		'.site-footer--block'                 => 'zola_footer_block',
		'section.zola-cookie-notice[style]'   => 'zola_cookie_notice_text',
		'.zola-breadcrumbs'                   => 'zola_breadcrumbs',
		'.page-content > .page-intro'         => 'zola_page_show_title',
		'.archive-layout__main > .post-grid'  => 'zola_archive_layout',
		'.single-article__header'             => 'zola_single_image',
		'.single-article__share'              => 'zola_share_enabled',
	);
	foreach ( range( 1, 5 ) as $number ) {
		$pencils[ $header . '.site-header-html--' . $number ] = 'zola_header_custom_html_' . $number;
	}
	return $pencils;
}

/** Tell WordPress about the parts and the pencils, once every setting is there. */
function zola_customize_live( WP_Customize_Manager $wp_customize ): void {
	if ( ! isset( $wp_customize->selective_refresh ) ) {
		return;
	}
	$known = static fn( string $setting ): bool => null !== $wp_customize->get_setting( $setting );
	// WordPress redraws a logo where a theme prints its own markup. This theme's header has its own, drawn with the header.
	$wp_customize->selective_refresh->remove_partial( 'custom_logo' );
	foreach ( zola_customize_parts() as $id => $part ) {
		$settings = array_values( array_filter( $part['settings'], $known ) );
		$wp_customize->selective_refresh->add_partial( $id, array(
			'type'                => 'zola_part',
			'selector'            => $part['selector'],
			'settings'            => $settings,
			'render_callback'     => $part['render'],
			'container_inclusive' => empty( $part['inside'] ),
			// The notice is off or answered where it is missing: nothing to load the page again for.
			'fallback_refresh'    => 'zola_cookie' !== $id,
		) );
		foreach ( $settings as $setting ) {
			$wp_customize->get_setting( $setting )->transport = 'postMessage';
		}
	}
	foreach ( array_filter( array_keys( zola_customize_body_classes() ), $known ) as $setting ) {
		$wp_customize->get_setting( $setting )->transport = 'postMessage';
	}
	foreach ( array_filter( zola_customize_pencils(), $known ) as $selector => $setting ) {
		$wp_customize->selective_refresh->add_partial( 'zola_pencil_' . $setting, array(
			'type'             => 'zola_pencil',
			'selector'         => $selector,
			'settings'         => array( $setting ),
			'render_callback'  => '__return_empty_string',
			'fallback_refresh' => false,
		) );
	}
}
add_action( 'customize_register', 'zola_customize_live', 300 );

/* ---------- the page a section is shown on ---------- */

/** The kinds of page the sections need, and one of each on this site. */
function zola_customize_pages(): array {
	$pages = array( 'front' => home_url( '/' ) );
	$posts = 'page' === get_option( 'show_on_front' ) ? absint( get_option( 'page_for_posts' ) ) : 0;
	if ( 'page' !== get_option( 'show_on_front' ) || $posts ) {
		$pages['posts'] = $posts ? (string) get_permalink( $posts ) : home_url( '/' );
	}
	$post = get_posts( array( 'numberposts' => 1, 'has_password' => false ) );
	if ( $post ) {
		$pages['post'] = (string) get_permalink( $post[0] );
	}
	if ( ! isset( $pages['posts'] ) && $post && get_the_category( $post[0]->ID ) ) {
		$pages['posts'] = (string) get_category_link( get_the_category( $post[0]->ID )[0] );
	}
	// A page with the theme's own title band: not the front page, the blog or one with a template.
	$page = get_posts( array(
		'post_type'    => 'page',
		'numberposts'  => 1,
		'orderby'      => 'menu_order title',
		'order'        => 'ASC',
		'has_password' => false,
		'post__not_in' => array_filter( array_map( 'absint', array( get_option( 'page_on_front' ), get_option( 'page_for_posts' ), ...( function_exists( 'wc_get_page_id' ) ? array_map( 'wc_get_page_id', array( 'shop', 'cart', 'checkout', 'myaccount' ) ) : array() ) ) ) ),
		'meta_query'   => array( 'relation' => 'OR', array( 'key' => '_wp_page_template', 'compare' => 'NOT EXISTS' ), array( 'key' => '_wp_page_template', 'value' => 'default' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One page, in the Customizer only.
	) );
	if ( $page ) {
		$pages['page'] = (string) get_permalink( $page[0] );
	}
	$portfolio = zola_portfolio_post_type();
	if ( '' !== $portfolio && get_post_type_archive_link( $portfolio ) ) {
		$pages['portfolio'] = (string) get_post_type_archive_link( $portfolio );
	}
	return $pages;
}

/** What kinds of page the one viewed is. */
function zola_customize_page_kinds(): array {
	return array_keys( array_filter( array(
		'front'     => is_front_page(),
		'posts'     => is_home() || is_category() || is_tag() || is_author() || is_date() || is_search(),
		'post'      => is_singular( 'post' ),
		'page'      => is_page() && ! is_front_page() && in_array( get_page_template_slug(), array( '', 'default' ), true ),
		'portfolio' => zola_is_portfolio_archive(),
	) ) );
}

/** The kind of page a section, or a single option, is shown on. */
function zola_customize_page_of(): array {
	return array(
		'sections' => array(
			'zola_blog'      => 'posts',
			'zola_share'     => 'post',
			'zola_pages'     => 'page',
			'zola_portfolio' => 'portfolio',
		),
		'settings' => array(
			'zola_single_image'                        => 'post',
			'zola_single_meta'                         => 'post',
			'zola_single_author'                       => 'post',
			'zola_single_nav'                          => 'post',
			'zola_content_width'                       => 'post',
			'zola_breadcrumbs'                         => 'post',
			'zola_typography_transform_breadcrumbs'    => 'post',
			'zola_transparent_header'                  => 'front',
			'zola_transparent_header_height'           => 'front',
			'zola_transparent_header_background_color' => 'front',
		),
	);
}

/* ---------- options that wait for another one ---------- */

/**
 * When an option is offered: control => ways, one of which has to hold. A way
 * is setting => the value it needs, or array( 'not' => values it may not have).
 */
function zola_customize_needs(): array {
	$own_footer = array( array( 'zola_footer_block' => array( 'not' => array_values( array_filter( array_keys( zola_footer_block_choices() ) ) ) ) ) );
	$sticky     = array( array( 'zola_sticky_header_main' => true ), array( 'zola_sticky_header_bottom' => true ), array( 'zola_sticky_top_bar' => true ) );
	$logo       = array( array( 'custom_logo' => array( 'not' => array( '', 0 ) ) ) );
	$fonts      = array( array( 'zola_typography_disable_fonts' => false ) );
	$needs      = array(
		'zola_dropdown_border_color' => array( array( 'zola_dropdown_add_border' => true ) ),
		'zola_boxed_background'      => array( array( 'zola_layout_style' => 'boxed' ) ),
		'zola_archive_columns'       => array( array( 'zola_archive_layout' => 'grid' ) ),
		'zola_blog_excerpt_length'   => array( array( 'zola_blog_show_excerpt' => true ) ),
		'zola_portfolio_columns'     => array( array( 'zola_portfolio_layout' => 'grid' ) ),
		'zola_page_title_eyebrow'    => array( array( 'zola_page_show_title' => true ) ),
		'zola_side_cart_open'        => array( array( 'zola_side_cart' => true ) ),
		'zola_shop_mini_cart'        => array( array( 'zola_side_cart' => false ) ),
		'zola_badge_new_days'        => array( array( 'zola_badge_new' => true ) ),
		'zola_sticky_top_bar'        => array( array( 'zola_top_bar_enabled' => true ) ),
		'zola_header_account_label'  => array( array( 'zola_header_account_style' => array( 'not' => array( 'icon' ) ) ) ),
	);
	$needs += array_fill_keys( array( 'zola_top_bar_layout_group', 'zola_top_bar_height', 'zola_top_bar_text_mode_visual_control', 'zola_top_bar_background_color', 'zola_top_bar_navigation_group', 'zola_top_bar_nav_style_visual_control', 'zola_top_bar_nav_uppercase', 'zola_top_bar_nav_overlay', 'zola_top_bar_nav_height', 'zola_top_bar_nav_color', 'zola_top_bar_nav_hover_color' ), array( array( 'zola_top_bar_enabled' => true ) ) );
	$needs += array_fill_keys( array( 'zola_sticky_header_height', 'zola_sticky_logo_padding', 'zola_sticky_nav_height', 'zola_sticky_style', 'zola_sticky_hide_on_scroll_down', 'zola_sticky_logo_image_control' ), $sticky );
	$needs += array_fill_keys( array( 'zola_logo_show_site_info', 'zola_logo_light_image_control', 'zola_logo_darken', 'zola_logo_max_width' ), $logo );
	$needs += array_fill_keys( array( 'zola_footer_copyright', 'zola_footer_show_menu', 'zola_footer_show_back_to_top' ), $own_footer );
	$needs += array_fill_keys( array( 'zola_cookie_notice_text', 'zola_cookie_privacy_page', 'zola_cookie_button_style', 'zola_cookie_text_color_visual_control', 'zola_cookie_background_color', 'zola_cookie_notice_version' ), array( array( 'zola_cookie_notice_enabled' => true ) ) );
	$needs += array_fill_keys( array( 'zola_share_label', 'zola_share_facebook', 'zola_share_x', 'zola_share_linkedin', 'zola_share_copy_link' ), array( array( 'zola_share_enabled' => true ) ) );
	$needs += array_fill_keys( array( 'zola_typography_google_fonts_cdn', 'zola_font_family', 'zola_typography_headlines_font_family', 'zola_typography_navigation_font_family', 'zola_typography_alt_font_family' ), $fonts );
	return $needs;
}

/* ---------- what the two scripts are told ---------- */

/** The parts of the page viewed that a Block made in Zola Builder draws: part => its name and where it is edited. */
function zola_customize_drawn(): array {
	$drawn = array();
	foreach ( array_filter( array( 'header', 'footer', zola_site_template_for_request() ) ) as $slot ) {
		$block = zola_site_template_id( $slot );
		if ( $block ) {
			$drawn[ $slot ] = array(
				'title' => wp_strip_all_tags( get_the_title( $block ) ),
				'url'   => zola_builder_user_can_edit( $block ) ? zola_builder_launch_url( $block ) : '',
			);
		}
	}
	return $drawn;
}

/** A script or stylesheet of the Customizer, with its age as its version. */
function zola_customize_asset( string $file ): array {
	return array( ZOLA_URI . $file, (string) filemtime( ZOLA_DIR . $file ) );
}

/** The preview: the page in the frame. */
function zola_customize_preview_assets(): void {
	list( $script, $version ) = zola_customize_asset( '/assets/js/admin/customizer-preview.js' );
	wp_enqueue_script( 'zola-customizer-preview', $script, array( 'customize-selective-refresh' ), $version, true );
	wp_add_inline_script( 'zola-customizer-preview', 'window.zolaCustomizerPreview = ' . wp_json_encode( array(
		'vars'    => array_filter( zola_customize_css_settings() ),
		'classes' => zola_customize_body_classes(),
		'page'    => array( 'kinds' => zola_customize_page_kinds(), 'drawn' => (object) zola_customize_drawn() ),
	) ) . ';', 'before' );
	list( $style, $version ) = zola_customize_asset( '/assets/css/admin/customizer-preview.css' );
	wp_enqueue_style( 'zola-customizer-preview', $style, array( 'customize-preview' ), $version );
}
add_action( 'customize_preview_init', static function (): void {
	add_action( 'wp_enqueue_scripts', 'zola_customize_preview_assets', 20 );
} );

/** The panel: the options beside the page. */
function zola_customize_controls_assets(): void {
	list( $script, $version ) = zola_customize_asset( '/assets/js/admin/customizer-controls.js' );
	wp_enqueue_script( 'zola-customizer-controls', $script, array( 'customize-controls' ), $version, true );
	/* translators: %s: the name of a saved Block. */
	$drawn = __( 'Here the page shows “%s”, made in Zola Builder, so these options do not change it.', 'zola' );
	wp_add_inline_script( 'zola-customizer-controls', 'window.zolaCustomizer = ' . wp_json_encode( array(
		'needs'  => (object) zola_customize_needs(),
		'pages'  => (object) zola_customize_pages(),
		'pageOf' => zola_customize_page_of(),
		'fonts'  => array(
			'missing'  => array_keys( array_filter( zola_typography_font_catalog(), static fn( array $font ): bool => '' !== $font['google'] ) ),
			'controls' => array( 'zola_font_family', 'zola_typography_headlines_font_family', 'zola_typography_navigation_font_family', 'zola_typography_alt_font_family' ),
			'url'      => post_type_exists( 'wp_font_family' ) ? admin_url( 'font-library.php' ) : '',
		),
		'text'   => array(
			'drawn'       => $drawn,
			'edit'        => __( 'Edit in Zola Builder', 'zola' ),
			'fontMissing' => __( 'This font is not on your site yet, so visitors see their own. Install it, or load Google Fonts from the CDN above.', 'zola' ),
			'fontInstall' => __( 'Install or upload fonts', 'zola' ),
		),
	) ) . ';', 'before' );
}
add_action( 'customize_controls_enqueue_scripts', 'zola_customize_controls_assets' );
