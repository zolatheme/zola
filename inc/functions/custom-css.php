<?php
/**
 * The CSS variables the Customizer settings print for the front end and the block editor.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Build the CSS variables shared by the front end and the block editor. */
function zola_css_variables( array $typography_settings ): string {
	$accent                   = zola_get_theme_mod_color_value( 'zola_accent_color', '#2563eb' );
	$secondary                = zola_get_theme_mod_color_value( 'zola_secondary_color', '#202124' );
	$success                  = zola_get_theme_mod_color_value( 'zola_success_color', '#198754' );
	$alert                    = zola_get_theme_mod_color_value( 'zola_alert_color', '#dc3545' );
	$ink                      = zola_get_theme_mod_color_value( 'zola_ink_color', '#202124' );
	$paper                    = zola_get_theme_mod_color_value( 'zola_paper_color', '#ffffff' );
	$text                     = zola_get_theme_mod_color_value( 'zola_text_color', '#202126' );
	$headline                 = zola_get_theme_mod_color_value( 'zola_headline_color', '#202126' );
	$divider                  = zola_get_theme_mod_color_value( 'zola_divider_color', '#dcdcde' );
	$link_color               = zola_get_theme_mod_color_value( 'zola_link_color', '#2563eb' );
	$link_hover_color         = zola_get_theme_mod_color_value( 'zola_link_hover_color', '#202124' );
	$widget_link_color        = zola_get_theme_mod_color_value( 'zola_widget_link_color', 'var(--zola-link-color, var(--zola-accent))' );
	$widget_link_hover_color  = zola_get_theme_mod_color_value( 'zola_widget_link_hover_color', 'var(--zola-link-hover-color, var(--zola-ink))' );
	$tooltip_color            = zola_get_theme_mod_color_value( 'zola_tooltip_color', '#ffffff' );
	$tooltip_background_color = zola_get_theme_mod_color_value( 'zola_tooltip_background_color', '#111827' );
	$font_family = $typography_settings['disable_fonts']
		? zola_typography_font_catalog()['sans']['css']
		: zola_typography_css_family( $typography_settings['base_family'] );
	$site_width  = min( 1680, max( 960, absint( get_theme_mod( 'zola_site_width', 1320 ) ) ) );
	$content_width = min( 1100, max( 560, absint( get_theme_mod( 'zola_content_width', 780 ) ) ) );
	$button_radius = min( 20, absint( get_theme_mod( 'zola_button_radius', 3 ) ) );
	$post_columns = min( 4, max( 2, absint( get_theme_mod( 'zola_archive_columns', 3 ) ) ) );
	$portfolio_columns = min( 4, max( 2, absint( get_theme_mod( 'zola_portfolio_columns', 3 ) ) ) );
	$shop_columns = min( 4, max( 2, absint( get_theme_mod( 'zola_shop_columns', 3 ) ) ) );
	$header_width = 'full' === zola_sanitize_header_width( get_theme_mod( 'zola_header_width', 'contained' ) )
		? 'calc(100% - var(--zola-gutter) * 2)'
		: 'min(calc(100% - var(--zola-gutter) * 2), var(--zola-wrap))';
	$header_height = zola_sanitize_header_height( get_theme_mod( 'zola_header_height', 70 ) );
	$transparent_header_height = zola_sanitize_header_height( get_theme_mod( 'zola_transparent_header_height', 70 ) );
	$header_background_setting = get_theme_mod( 'zola_header_background_color', '#ffffff' );
	$header_background = is_string( $header_background_setting ) ? sanitize_hex_color( $header_background_setting ) : null;
	$top_bar_background_setting = get_theme_mod( 'zola_top_bar_background_color', '' );
	$top_bar_background = is_string( $top_bar_background_setting ) ? sanitize_hex_color( $top_bar_background_setting ) : null;
	$top_bar_height = zola_sanitize_top_bar_height( get_theme_mod( 'zola_top_bar_height', 40 ) );
	$transparent_background_setting = get_theme_mod( 'zola_transparent_header_background_color', '' );
	$transparent_background = is_string( $transparent_background_setting ) ? sanitize_hex_color( $transparent_background_setting ) : null;
	$nav_color_setting = get_theme_mod( 'zola_header_nav_color', '' );
	$nav_color = is_string( $nav_color_setting ) ? sanitize_hex_color( $nav_color_setting ) : null;
	$nav_hover_setting = get_theme_mod( 'zola_header_nav_hover_color', '' );
	$nav_hover = is_string( $nav_hover_setting ) ? sanitize_hex_color( $nav_hover_setting ) : null;
	$icon_color_setting = get_theme_mod( 'zola_header_icon_color', '' );
	$icon_color = is_string( $icon_color_setting ) ? sanitize_hex_color( $icon_color_setting ) : null;
	$icon_hover_setting = get_theme_mod( 'zola_header_icon_hover_color', '' );
	$icon_hover = is_string( $icon_hover_setting ) ? sanitize_hex_color( $icon_hover_setting ) : null;
	$nav_size_choices = array( 'xs' => 12, 's' => 14, 'default' => 16, 'm' => 18, 'l' => 20, 'xl' => 22 );
	$nav_size_setting = sanitize_key( (string) get_theme_mod( 'zola_header_nav_size', 'default' ) );
	$nav_size = isset( $nav_size_choices[ $nav_size_setting ] ) ? $nav_size_choices[ $nav_size_setting ] : 16;
	$nav_spacing_choices = array( 'xs' => 8, 's' => 12, 'default' => 20, 'm' => 24, 'l' => 32, 'xl' => 40 );
	$nav_spacing_setting = sanitize_key( (string) get_theme_mod( 'zola_header_nav_spacing', 'default' ) );
	$nav_spacing = isset( $nav_spacing_choices[ $nav_spacing_setting ] ) ? $nav_spacing_choices[ $nav_spacing_setting ] : 20;
	$nav_height = zola_sanitize_header_nav_height( get_theme_mod( 'zola_header_nav_height', 16 ) );
	$nav_push = zola_sanitize_header_nav_push( get_theme_mod( 'zola_header_nav_push', 9 ) );
	$top_bar_nav_height = zola_sanitize_header_nav_height( get_theme_mod( 'zola_top_bar_nav_height', 16 ) );
	$top_bar_nav_color_setting = get_theme_mod( 'zola_top_bar_nav_color', '' );
	$top_bar_nav_color = is_string( $top_bar_nav_color_setting ) ? sanitize_hex_color( $top_bar_nav_color_setting ) : null;
	$top_bar_nav_hover_color_setting = get_theme_mod( 'zola_top_bar_nav_hover_color', '' );
	$top_bar_nav_hover_color = is_string( $top_bar_nav_hover_color_setting ) ? sanitize_hex_color( $top_bar_nav_hover_color_setting ) : null;
	$header_bottom_height = zola_sanitize_header_bottom_height( get_theme_mod( 'zola_header_bottom_height', 10 ) );
	$header_bottom_background_setting = get_theme_mod( 'zola_header_bottom_background_color', '' );
	$header_bottom_background = is_string( $header_bottom_background_setting ) ? sanitize_hex_color( $header_bottom_background_setting ) : null;
	$bottom_nav_size_choices = array( 'xs' => 12, 's' => 14, 'default' => 16, 'm' => 18, 'l' => 20, 'xl' => 22 );
	$bottom_nav_size_setting = sanitize_key( (string) get_theme_mod( 'zola_header_bottom_nav_size', 'default' ) );
	$bottom_nav_size = isset( $bottom_nav_size_choices[ $bottom_nav_size_setting ] ) ? $bottom_nav_size_choices[ $bottom_nav_size_setting ] : 16;
	$bottom_nav_spacing_choices = array( 'xs' => 8, 's' => 12, 'default' => 20, 'm' => 24, 'l' => 32, 'xl' => 40 );
	$bottom_nav_spacing_setting = sanitize_key( (string) get_theme_mod( 'zola_header_bottom_nav_spacing', 'default' ) );
	$bottom_nav_spacing = isset( $bottom_nav_spacing_choices[ $bottom_nav_spacing_setting ] ) ? $bottom_nav_spacing_choices[ $bottom_nav_spacing_setting ] : 20;
	$bottom_nav_height = zola_sanitize_header_nav_height( get_theme_mod( 'zola_header_bottom_nav_height', 16 ) );
	$bottom_nav_base_mode = zola_sanitize_header_text_mode( get_theme_mod( 'zola_header_bottom_nav_base_color', 'dark' ) );
	$bottom_nav_base_color = 'light' === $bottom_nav_base_mode ? '#ffffff' : 'var(--zola-text)';
	$bottom_nav_color_setting = get_theme_mod( 'zola_header_bottom_nav_color', '' );
	$bottom_nav_color = is_string( $bottom_nav_color_setting ) ? sanitize_hex_color( $bottom_nav_color_setting ) : null;
	$bottom_nav_hover_setting = get_theme_mod( 'zola_header_bottom_nav_hover_color', '' );
	$bottom_nav_hover = is_string( $bottom_nav_hover_setting ) ? sanitize_hex_color( $bottom_nav_hover_setting ) : null;
	$mobile_header_height = zola_sanitize_header_height( get_theme_mod( 'zola_mobile_header_height', 70 ) );
	$sticky_header_height = zola_sanitize_header_height( get_theme_mod( 'zola_sticky_header_height', 70 ) );
	$sticky_logo_padding = zola_sanitize_logo_padding( get_theme_mod( 'zola_sticky_logo_padding', 0 ) );
	$sticky_nav_height   = zola_sanitize_sticky_nav_height( get_theme_mod( 'zola_sticky_nav_height', 50 ) );
	$dropdown_background_setting = get_theme_mod( 'zola_dropdown_background_color', '' );
	$dropdown_background = is_string( $dropdown_background_setting ) ? sanitize_hex_color( $dropdown_background_setting ) : null;
	$dropdown_border_color_setting = get_theme_mod( 'zola_dropdown_border_color', '' );
	$dropdown_border_color = is_string( $dropdown_border_color_setting ) ? sanitize_hex_color( $dropdown_border_color_setting ) : null;
	$dropdown_content_size = zola_sanitize_dropdown_content_size( get_theme_mod( 'zola_dropdown_content_size', 100 ) );
	$dropdown_width = (int) round( 220 * $dropdown_content_size / 100 );
	$dropdown_radius = absint( zola_sanitize_dropdown_radius( get_theme_mod( 'zola_dropdown_radius', '0' ) ) );
	$dropdown_border_style = wp_validate_boolean( get_theme_mod( 'zola_dropdown_add_border', true ) ) ? 'solid' : 'none';
	$dropdown_shadow = wp_validate_boolean( get_theme_mod( 'zola_dropdown_add_shadow', true ) ) ? '0 12px 28px rgba(0,0,0,.12)' : 'none';
	$dropdown_text_mode = zola_sanitize_header_text_mode( get_theme_mod( 'zola_dropdown_text_color', 'dark' ) );
	$dropdown_text_color = 'light' === $dropdown_text_mode ? '#ffffff' : 'var(--zola-text)';
	$dropdown_hover_background = 'light' === $dropdown_text_mode ? 'rgba(255,255,255,.14)' : 'rgba(0,0,0,.08)';
	$mobile_overlay_background_setting = get_theme_mod( 'zola_mobile_overlay_background_color', '#0a0a0a' );
	$mobile_overlay_background = is_string( $mobile_overlay_background_setting ) ? sanitize_hex_color( $mobile_overlay_background_setting ) : null;
	$mobile_overlay_text_mode = zola_sanitize_header_text_mode( get_theme_mod( 'zola_mobile_overlay_text_mode', 'light' ) );
	$mobile_overlay_text_color = 'light' === $mobile_overlay_text_mode ? '#ffffff' : 'var(--zola-text)';
	$inline = ':root{--zola-accent:' . $accent . ';--zola-secondary:' . $secondary . ';--zola-success:' . $success . ';--zola-alert:' . $alert . ';--zola-ink:' . $ink . ';--zola-dark-bg:' . $ink . ';--zola-paper:' . $paper . ';--zola-text:' . $text . ';--zola-headline:' . $headline . ';--zola-divider:' . $divider . ';--zola-border:' . $divider . ';--zola-link-color:' . $link_color . ';--zola-link-hover-color:' . $link_hover_color . ';--zola-widget-link-color:' . $widget_link_color . ';--zola-widget-link-hover-color:' . $widget_link_hover_color . ';--zola-tooltip-color:' . $tooltip_color . ';--zola-tooltip-background:' . $tooltip_background_color . ';--zola-wrap:' . $site_width . 'px;--zola-content-width:' . $content_width . 'px;--zola-button-radius:' . $button_radius . 'px;--zola-post-columns:' . $post_columns . ';--zola-portfolio-columns:' . $portfolio_columns . ';--zola-shop-columns:' . $shop_columns . ';--zola-font:' . $font_family . ';--zola-header-width:' . $header_width . ';--zola-header-height:' . $header_height . 'px;--zola-header-background:' . ( $header_background ? $header_background : '#ffffff' ) . ';--zola-header-nav-size:' . $nav_size . 'px;--zola-header-nav-spacing:' . $nav_spacing . 'px;--zola-header-nav-height:' . $nav_height . 'px;--zola-header-nav-push:' . $nav_push . 'px;--zola-header-nav-color:' . ( $nav_color ? $nav_color : 'inherit' ) . ';--zola-header-nav-hover-color:' . ( $nav_hover ? $nav_hover : 'var(--zola-accent)' ) . ';--zola-header-icon-color:' . ( $icon_color ? $icon_color : 'inherit' ) . ';--zola-header-icon-hover-color:' . ( $icon_hover ? $icon_hover : 'var(--zola-accent)' ) . ';--zola-transparent-header-height:' . $transparent_header_height . 'px;--zola-transparent-header-background:' . ( $transparent_background ? $transparent_background : 'transparent' ) . ';}';
	$inline .= ':root{--zola-top-bar-height:' . $top_bar_height . 'px;--zola-top-bar-background:' . ( $top_bar_background ? $top_bar_background : 'var(--zola-dark-bg)' ) . ';--zola-top-bar-nav-height:' . $top_bar_nav_height . 'px;--zola-top-bar-nav-color:' . ( $top_bar_nav_color ? $top_bar_nav_color : 'inherit' ) . ';--zola-top-bar-nav-hover-color:' . ( $top_bar_nav_hover_color ? $top_bar_nav_hover_color : 'var(--zola-accent)' ) . ';}';
	$inline .= ':root{--zola-header-bottom-height:' . $header_bottom_height . 'px;--zola-header-bottom-background:' . ( $header_bottom_background ? $header_bottom_background : 'transparent' ) . ';--zola-header-bottom-nav-size:' . $bottom_nav_size . 'px;--zola-header-bottom-nav-spacing:' . $bottom_nav_spacing . 'px;--zola-header-bottom-nav-height:' . $bottom_nav_height . 'px;--zola-header-bottom-nav-color:' . ( $bottom_nav_color ? $bottom_nav_color : $bottom_nav_base_color ) . ';--zola-header-bottom-nav-hover-color:' . ( $bottom_nav_hover ? $bottom_nav_hover : 'var(--zola-accent)' ) . ';}';
	$inline .= ':root{--zola-mobile-header-height:' . $mobile_header_height . 'px;--zola-mobile-overlay-background:' . ( $mobile_overlay_background ? $mobile_overlay_background : '#0a0a0a' ) . ';--zola-mobile-overlay-color:' . $mobile_overlay_text_color . ';}';
	$inline .= ':root{--zola-sticky-header-height:' . $sticky_header_height . 'px;--zola-sticky-logo-padding:' . $sticky_logo_padding . 'px;--zola-sticky-nav-height:' . $sticky_nav_height . 'px;}';
	$inline .= ':root{--zola-dropdown-width:' . $dropdown_width . 'px;--zola-dropdown-radius:' . $dropdown_radius . 'px;--zola-dropdown-background:' . ( $dropdown_background ? $dropdown_background : 'var(--zola-surface)' ) . ';--zola-dropdown-border-color:' . ( $dropdown_border_color ? $dropdown_border_color : 'var(--zola-border)' ) . ';--zola-dropdown-border-style:' . $dropdown_border_style . ';--zola-dropdown-shadow:' . $dropdown_shadow . ';--zola-dropdown-text-color:' . $dropdown_text_color . ';--zola-dropdown-hover-background:' . $dropdown_hover_background . ';}';
	if ( zola_is_boxed_layout() ) {
		$boxed_background = sanitize_hex_color( (string) get_theme_mod( 'zola_boxed_background', '#eef0f3' ) );
		$inline .= ':root{--zola-boxed-background:' . ( $boxed_background ? $boxed_background : '#eef0f3' ) . ';}';
	}

	return $inline;
}
