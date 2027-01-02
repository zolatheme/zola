<?php
/**
 * Zola Builder element: Header — one row of a header template: elements side
 * by side across the site's width, loose or in Header Columns. A header can
 * have several, one above another; each says whether it stays at the top of the
 * screen while the page scrolls, and how it looks then.
 *
 * On a page whose header lies over its content (inc/structure/page-header.php)
 * the row is see-through, with the text color that reads on the first section,
 * until the page is scrolled.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Header element and its Header Column. */
function zola_builder_register_header_element(): void {
	$stays = array( 'sticky' => array( '1' ) );
	$later = static fn( array $field ): array => $field + array( 'group' => 'scrolled', 'needs' => $stays );
	zola_builder_register_element( 'zola_header', array(
		'title'      => __( 'Header', 'zola' ),
		'icon'       => 'layout-navbar',
		'group'      => 'navigation',
		'container'  => true,
		'bundles'    => array( 'colors', 'spacing' ),
		'var_prefix' => 'header',
		'styles'     => array( 'zola-builder-nav' ),
		'scripts'    => array( 'zola-builder-header' ),
		'help'       => __( 'One row of the header. For a top bar or a second row, add another Header above or below it.', 'zola' ),
		'options'    => array(
			'width'       => array( 'type' => 'select', 'label' => __( 'Width', 'zola' ), 'default' => 'wrap', 'choices' => array( 'wrap' => __( 'The site\'s width', 'zola' ), 'full' => __( 'The whole screen', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'wrap' => 'viewport-narrow', 'full' => 'viewport-wide' ) ),
			'justify'     => array( 'type' => 'select', 'label' => __( 'Spread', 'zola' ), 'default' => 'space-between', 'choices' => zola_builder_flex_choices( 'justify' ), 'responsive' => true ),
			'gap'         => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '24px', 'responsive' => true ),
			'border'      => array( 'type' => 'toggle', 'label' => __( 'A line under it', 'zola' ), 'default' => '1' ),
			'clear'       => array( 'type' => 'toggle', 'label' => __( 'See-through on pages whose header lies over the content', 'zola' ), 'default' => '1' ),
			'padding'     => array( 'type' => 'sides', 'label' => __( 'Padding', 'zola' ), 'default' => '16px 0px', 'responsive' => true ),
			'sticky'      => array( 'type' => 'toggle', 'label' => __( 'Stay at the top while scrolling', 'zola' ), 'group' => 'scrolled' ),
			'stick'       => $later( array( 'type' => 'select', 'label' => __( 'How', 'zola' ), 'choices' => array( '' => __( 'It stays in place', 'zola' ), 'shrink' => __( 'It gets lower', 'zola' ), 'slide' => __( 'It slides down once scrolled past', 'zola' ), 'fade' => __( 'It fades in once scrolled past', 'zola' ) ) ) ),
			'stuck_hide'  => $later( array( 'type' => 'toggle', 'label' => __( 'Hide it while scrolling down', 'zola' ) ) ),
			'stuck_bg'    => $later( array( 'type' => 'color', 'label' => __( 'Background once scrolled', 'zola' ) ) ),
			'stuck_color' => $later( array( 'type' => 'color', 'label' => __( 'Text color once scrolled', 'zola' ) ) ),
			'stuck_pad'   => $later( array( 'type' => 'length', 'label' => __( 'Room above and below once scrolled', 'zola' ) ) ),
			'shadow'      => $later( array( 'type' => 'toggle', 'label' => __( 'A shadow once scrolled', 'zola' ) ) ),
		),
		'preset'     => array(
			'atts'     => array( 'bg' => 'global:paper' ),
			'children' => array(
				array( 'tag' => 'zola_site_logo' ),
				array( 'tag' => 'zola_navigation' ),
				array( 'tag' => 'zola_search' ),
			),
		),
		'render'     => 'zola_builder_render_header',
	) );

	zola_builder_register_element( 'zola_header_col', array(
		'title'     => __( 'Header Column', 'zola' ),
		'icon'      => 'layout-columns',
		'group'     => 'navigation',
		'container' => true,
		'parents'   => array( 'zola_header' ),
		'styles'    => array( 'zola-builder-nav' ),
		'options'   => array(
			'grow'    => array( 'type' => 'select', 'label' => __( 'Width', 'zola' ), 'choices' => array( '' => __( 'An equal share', 'zola' ), 'fit' => __( 'What is in it', 'zola' ), 'more' => __( 'All that is left', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'columns-3', 'fit' => 'arrow-autofit-content', 'more' => 'arrow-autofit-width' ) ),
			'justify' => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'flex-start', 'choices' => array( 'flex-start' => __( 'Left', 'zola' ), 'center' => __( 'Center', 'zola' ), 'flex-end' => __( 'Right', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( 'flex-start' => 'align-left', 'center' => 'align-center', 'flex-end' => 'align-right' ), 'responsive' => true ),
			'gap'     => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '16px', 'responsive' => true ),
		),
		'render'    => 'zola_builder_render_header_col',
	) );
}
add_action( 'init', 'zola_builder_register_header_element', 9 );

function zola_builder_render_header( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_header', $atts );
	$class = 'zola-el-header zola-el-header--' . $atts['width'] . $parts['class'];
	foreach ( array( 'sticky' => $atts['sticky'], 'border' => $atts['border'], 'clear' => $atts['clear'] ) as $name => $on ) {
		$class .= '' === $on ? '' : ' zola-el-header--' . $name;
	}
	// The row's colors are variables, so it can be see-through over a page and change once scrolled.
	$colors = array( '--zb-header-bg' => 'background-color', '--zb-header-image' => 'background-image', '--zb-header-color' => 'color' );
	$style  = array_map( static fn( string $key ): string => (string) ( $parts['style'][ $key ] ?? '' ), $colors ) + array_diff_key( $parts['style'], array_flip( $colors ) ) + zola_builder_device_vars( 'header-justify', $atts, 'justify' ) + zola_builder_device_vars( 'header-gap', $atts, 'gap' );
	if ( '' !== $atts['sticky'] ) {
		$class .= '' === $atts['stick'] ? '' : ' zola-el-header--' . $atts['stick'];
		$class .= '' === $atts['stuck_hide'] ? '' : ' zola-el-header--hides';
		$class .= '' === $atts['shadow'] ? '' : ' zola-el-header--shadow';
		$style += array(
			'--zb-stuck-bg'    => zola_builder_color( $atts['stuck_bg'] ),
			'--zb-stuck-color' => '' === $atts['stuck_color'] ? zola_builder_letters_on( $atts['stuck_bg'] ) : zola_builder_color( $atts['stuck_color'] ),
			'--zb-stuck-pad'   => $atts['stuck_pad'],
		);
	}
	return '<div class="' . esc_attr( $class ) . '"' . zola_builder_style_attr( zola_builder_style( $style ) ) . '><div class="zola-el-header__inner">' . $inner . '</div></div>';
}

function zola_builder_render_header_col( array $atts, string $inner ): string {
	$style = zola_builder_style( zola_builder_device_vars( 'hcol-justify', $atts, 'justify' ) + zola_builder_device_vars( 'hcol-gap', $atts, 'gap' ) );
	return '<div class="zola-el-header-col' . ( '' === $atts['grow'] ? '' : ' zola-el-header-col--' . esc_attr( $atts['grow'] ) ) . '"' . zola_builder_style_attr( $style ) . '>' . $inner . '</div>';
}
