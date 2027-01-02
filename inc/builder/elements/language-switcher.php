<?php
/**
 * Zola Builder element: Language Switcher — the site's languages from
 * Polylang, as links side by side or a drop-down list, each leading to the
 * page viewed in that language.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Language Switcher element. */
function zola_builder_register_language_switcher_element(): void {
	zola_builder_register_element( 'zola_languages', array(
		'title'   => __( 'Language Switcher', 'zola' ),
		'icon'    => 'world',
		'group'   => 'navigation',
		'styles'  => array( 'zola-builder-nav' ),
		'help'    => __( 'Needs the Polylang plugin.', 'zola' ),
		'options' => array(
			'look'  => array( 'type' => 'select', 'label' => __( 'Look', 'zola' ), 'default' => 'list', 'choices' => array( 'list' => __( 'Side by side', 'zola' ), 'dropdown' => __( 'A drop-down list', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'list' => 'layout-columns', 'dropdown' => 'select' ) ),
			'names' => array( 'type' => 'select', 'label' => __( 'Names', 'zola' ), 'default' => 'code', 'choices' => array( 'code' => __( 'Short (EN)', 'zola' ), 'name' => __( 'Full (English)', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'code' => 'abc', 'name' => 'language' ) ),
			'flags' => array( 'type' => 'toggle', 'label' => __( 'Show flags', 'zola' ) ),
			'hide'  => array( 'type' => 'toggle', 'label' => __( 'Hide languages the page has no translation in', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_language_switcher',
	) );
}
add_action( 'init', 'zola_builder_register_language_switcher_element', 9 );

function zola_builder_render_language_switcher( array $atts ): string {
	$languages = function_exists( 'pll_the_languages' ) ? pll_the_languages( array( 'raw' => 1, 'hide_if_no_translation' => '' === $atts['hide'] ? 0 : 1, 'hide_if_empty' => 0 ) ) : array();
	if ( ! is_array( $languages ) || count( $languages ) < 2 ) {
		return zola_builder_dynamic_placeholder( 'zola-el-languages', __( 'Languages (Polylang)', 'zola' ) );
	}
	$items   = '';
	$current = '';
	foreach ( $languages as $language ) {
		$code  = strtoupper( (string) ( $language['slug'] ?? '' ) );
		$name  = 'name' === $atts['names'] ? (string) ( $language['name'] ?? $code ) : $code;
		$flag  = '' !== $atts['flags'] && ! empty( $language['flag'] ) ? '<img class="zola-el-languages__flag" src="' . esc_url( set_url_scheme( (string) $language['flag'] ) ) . '" alt="" width="16" height="11">' : '';
		$label = $flag . '<span>' . esc_html( $name ) . '</span>';
		if ( ! empty( $language['current_lang'] ) ) {
			$current = $label;
			$items  .= '<li class="zola-el-languages__item is-current"><span class="zola-el-languages__link" aria-current="true" lang="' . esc_attr( str_replace( '_', '-', (string) ( $language['locale'] ?? '' ) ) ) . '">' . $label . '</span></li>';
		} else {
			$items .= '<li class="zola-el-languages__item"><a class="zola-el-languages__link" href="' . esc_url( (string) $language['url'] ) . '" hreflang="' . esc_attr( (string) ( $language['slug'] ?? '' ) ) . '" lang="' . esc_attr( str_replace( '_', '-', (string) ( $language['locale'] ?? '' ) ) ) . '"' . ( 'code' === $atts['names'] ? ' aria-label="' . esc_attr( (string) ( $language['name'] ?? $code ) ) . '"' : '' ) . '>' . $label . '</a></li>';
		}
	}
	$list = '<ul class="zola-el-languages__list" role="list">' . $items . '</ul>';
	if ( 'dropdown' === $atts['look'] ) {
		$list = '<details class="zola-el-languages__menu"><summary class="zola-el-languages__current">' . zola_icon( 'world' ) . $current . '<span class="screen-reader-text"> ' . esc_html__( 'Choose a language', 'zola' ) . '</span>' . zola_icon( 'chevron-down' ) . '</summary>' . $list . '</details>';
	}
	return '<nav class="zola-el-languages zola-el-languages--' . esc_attr( $atts['look'] ) . '" aria-label="' . esc_attr__( 'Languages', 'zola' ) . '">' . $list . '</nav>';
}
