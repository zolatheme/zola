<?php
/**
 * Zola Builder element: Tabs and each tab.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The stylesheet and the script of tabs, which the Product Tabs use too. */
function zola_builder_register_tabs_assets(): void {
	$script = '/assets/js/builder/tabs.js';
	wp_register_script( 'zola-builder-tabs', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_tabs_assets', 5 );

/** Register the Tabs element and each tab. */
function zola_builder_register_tabs_element(): void {
	$top  = array( 'layout' => array( '' ) );
	$side = array( 'layout' => array( 'side' ) );
	zola_builder_register_element( 'zola_tabs', array(
		'title'     => __( 'Tabs', 'zola' ),
		'icon'      => 'tabs',
		'group'     => 'interactive',
		'container' => true,
		'options'   => array(
			'style'     => array( 'type' => 'select', 'label' => __( 'Style', 'zola' ), 'choices' => array( '' => __( 'Underlined', 'zola' ), 'plain' => __( 'Only the words', 'zola' ), 'outline' => __( 'Outlined', 'zola' ), 'folder' => __( 'Folder tabs', 'zola' ), 'pills' => __( 'Pills', 'zola' ), 'switch' => __( 'Switch', 'zola' ) ) ),
			'layout'    => array( 'type' => 'select', 'label' => __( 'The titles are', 'zola' ), 'choices' => array( '' => __( 'Above', 'zola' ), 'side' => __( 'At the side', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'layout-navbar', 'side' => 'layout-sidebar' ) ),
			'width'     => array( 'type' => 'length', 'label' => __( 'Width of the titles', 'zola' ), 'placeholder' => '240px', 'needs' => $side ),
			'align'     => array( 'type' => 'select', 'label' => __( 'Align the tabs', 'zola' ), 'default' => 'left', 'choices' => zola_builder_choices( 'align' ), 'control' => 'buttons', 'needs' => $top ),
			'stretch'   => array( 'type' => 'toggle', 'label' => __( 'Fill the whole width', 'zola' ), 'needs' => $top ),
			'phone'     => array( 'type' => 'select', 'label' => __( 'On a phone, more titles than fit', 'zola' ), 'choices' => array( '' => __( 'Go on below', 'zola' ), 'scroll' => __( 'Stay in one line to swipe', 'zola' ) ) ),
			'icon_at'   => array( 'type' => 'select', 'label' => __( 'Icons of the tabs', 'zola' ), 'choices' => array( '' => __( 'Before the title', 'zola' ), 'top' => __( 'Above the title', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'arrow-bar-to-left', 'top' => 'arrow-bar-to-up' ) ),
			'gap'       => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'placeholder' => '4px' ),
			'size'      => array( 'type' => 'length', 'label' => __( 'Text size of the titles', 'zola' ) ),
			'on_color'  => array( 'type' => 'color', 'label' => __( 'Color of the open tab', 'zola' ) ),
			'on_text'   => array( 'type' => 'color', 'label' => __( 'Text color of the open tab', 'zola' ) ),
		),
		'children'  => array( 'zola_tab' ),
		'styles'    => array( 'zola-builder-tabs' ),
		'scripts'   => array( 'zola-builder-tabs' ),
		'starts'    => zola_builder_tabs_starts(),
		'render'    => 'zola_builder_render_tabs',
	) );

	zola_builder_register_element( 'zola_tab', array(
		'title'     => __( 'Tab', 'zola' ),
		'icon'      => 'app-window',
		'group'     => 'interactive',
		'listed'    => false,
		'container' => true,
		'options'   => array(
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
			'icon'  => array( 'type' => 'icon', 'label' => __( 'Icon', 'zola' ) ),
			'badge' => array( 'type' => 'text', 'label' => __( 'Badge after the title, such as New or 3', 'zola' ) ),
		),
		'parents'   => array( 'zola_tabs' ),
		'preset'    => array(
			'atts'     => array( 'title' => __( 'New tab', 'zola' ) ),
			'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ) ),
		),
		'render'    => 'zola_builder_render_tab',
	) );
}
add_action( 'init', 'zola_builder_register_tabs_element', 9 );

/** What new tabs can start as. */
function zola_builder_tabs_starts(): array {
	$tab  = static fn( string $title, array $atts = array() ): array => array( 'tag' => 'zola_tab', 'atts' => array( 'title' => $title ) + $atts, 'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ) ) );
	$some = array( $tab( __( 'First tab', 'zola' ) ), $tab( __( 'Second tab', 'zola' ) ) );
	return array(
		'tabs'   => array( 'label' => __( 'Tabs', 'zola' ), 'icon' => 'layout-navbar', 'children' => $some ),
		'side'   => array( 'label' => __( 'Titles at the side', 'zola' ), 'icon' => 'layout-sidebar', 'atts' => array( 'layout' => 'side', 'style' => 'pills' ), 'children' => array( $tab( __( 'Delivery', 'zola' ), array( 'icon' => 'truck-delivery' ) ), $tab( __( 'Returns', 'zola' ), array( 'icon' => 'refresh' ) ), $tab( __( 'Payment', 'zola' ), array( 'icon' => 'credit-card' ) ) ) ),
		'pills'  => array( 'label' => __( 'Pills', 'zola' ), 'icon' => 'tags', 'atts' => array( 'style' => 'pills', 'align' => 'center' ), 'children' => array_merge( $some, array( $tab( __( 'Third tab', 'zola' ) ) ) ) ),
		'switch' => array( 'label' => __( 'Switch between two', 'zola' ), 'icon' => 'switch-horizontal', 'atts' => array( 'style' => 'switch', 'align' => 'center' ), 'children' => array( $tab( __( 'Monthly', 'zola' ) ), $tab( __( 'Yearly', 'zola' ), array( 'badge' => __( 'Save 20%', 'zola' ) ) ) ) ),
	);
}

/**
 * The buttons are printed here so nothing moves when the script starts; the
 * script (assets/js/builder/tabs.js) adds the behavior and the ARIA roles.
 * Without it, every panel shows with its title.
 */
function zola_builder_render_tabs( array $atts, string $inner, string $tag, array $node ): string {
	$buttons = '';
	foreach ( $node['children'] as $child ) {
		// A tab its conditions leave out has no title either.
		if ( ! zola_builder_is_preview() && ! zola_builder_conditions_met( $child['atts'] ) ) {
			continue;
		}
		$badge    = (string) ( $child['atts']['badge'] ?? '' );
		$buttons .= sprintf(
			'<button type="button" class="zola-el-tabs__button%s">%s%s%s</button>',
			'' === $buttons ? ' is-active' : '',
			zola_icon( (string) ( $child['atts']['icon'] ?? '' ), array( 'class' => 'zola-el-tabs__icon' ) ),
			esc_html( $child['atts']['title'] ?? '' ),
			'' === $badge ? '' : ' <span class="zola-el-tabs__badge">' . esc_html( $badge ) . '</span>'
		);
	}
	$class = 'zola-el-tabs';
	foreach ( array( $atts['style'], $atts['layout'], '' === $atts['stretch'] ? '' : 'stretch', $atts['phone'], '' === $atts['icon_at'] ? '' : 'icon-top' ) as $part ) {
		$class .= '' === $part ? '' : ' zola-el-tabs--' . $part;
	}
	// The open tab's text reads on its color, unless one was chosen for it.
	$filled = in_array( $atts['style'], array( 'pills', 'switch' ), true );
	$style  = zola_builder_style( array(
		'--zb-tabs-width' => $atts['width'],
		'--zb-tabs-gap'   => $atts['gap'],
		'--zb-tabs-size'  => $atts['size'],
		'--zb-tabs-on'    => zola_builder_color( $atts['on_color'] ),
		'--zb-tabs-text'  => '' === $atts['on_text'] && $filled ? zola_builder_letters_on( $atts['on_color'] ) : zola_builder_color( $atts['on_text'] ),
	) );
	return sprintf( '<div class="%s"%s><div class="zola-el-tabs__list zola-el-tabs__list--%s">%s</div>%s</div>', esc_attr( $class ), zola_builder_style_attr( $style ), esc_attr( $atts['align'] ), $buttons, $inner );
}

function zola_builder_render_tab( array $atts, string $inner ): string {
	return '<div class="zola-el-tab"><p class="zola-el-tab__title">' . esc_html( $atts['title'] ) . '</p>' . $inner . '</div>';
}
