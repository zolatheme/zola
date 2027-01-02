<?php
/**
 * Zola Builder element: Slider and its slides.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Slider element and its slides. */
function zola_builder_register_slider_element(): void {
	$slides = array( 'effect' => array( '' ) );
	// Fading slides lie on one another: there is no next one to show and nowhere to stop between them.
	$moves  = array_replace_recursive( zola_builder_slider_motion_options(), array_fill_keys( array( 'peek', 'peek_at', 'free' ), array( 'needs' => $slides ) ) );
	zola_builder_register_element( 'zola_slider', array(
		'title'     => __( 'Slider', 'zola' ),
		'icon'      => 'slideshow',
		'group'     => 'media',
		'container' => true,
		'options'   => array(
			'effect'    => array( 'type' => 'select', 'label' => __( 'From one slide to the next', 'zola' ), 'choices' => array( '' => __( 'Slide', 'zola' ), 'fade' => __( 'Fade', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'transition-right', 'fade' => 'layers-intersect' ) ),
			'direction' => array( 'type' => 'select', 'label' => __( 'Direction', 'zola' ), 'choices' => array( '' => __( 'Sideways', 'zola' ), 'vertical' => __( 'Up and down', 'zola' ) ), 'control' => 'buttons', 'choice_icons' => array( '' => 'arrows-horizontal', 'vertical' => 'arrows-vertical' ), 'needs' => $slides ),
			'height'    => array( 'type' => 'length', 'label' => __( 'Height of the slider', 'zola' ), 'placeholder' => '420px', 'responsive' => true, 'needs' => $slides + array( 'direction' => array( 'vertical' ) ) ),
			'per_view'  => array( 'type' => 'number', 'label' => __( 'Slides at a time', 'zola' ), 'default' => '1', 'min' => 1, 'max' => 6, 'responsive' => true, 'mobile' => '1', 'needs' => $slides ),
			'gap'       => array( 'type' => 'length', 'label' => __( 'Space between slides', 'zola' ), 'default' => '24px', 'responsive' => true, 'needs' => $slides ),
			'dim'       => array( 'type' => 'toggle', 'label' => __( 'Fade the slides at the sides', 'zola' ), 'needs' => $slides ),
		) + $moves + zola_builder_slider_button_options( 'arrows' ),
		'children'  => array( 'zola_slide' ),
		'styles'    => array( 'zola-builder-slider' ),
		'scripts'   => array( 'zola-builder-slider' ),
		'starts'    => zola_builder_slider_starts(),
		'render'    => 'zola_builder_render_slider',
	) );

	zola_builder_register_element( 'zola_slide', array(
		'title'      => __( 'Slide', 'zola' ),
		'icon'       => 'photo',
		'group'      => 'media',
		'listed'     => false,
		'container'  => true,
		'bundles'    => array( 'background', 'spacing', 'box' ),
		'var_prefix' => 'slide',
		'options'    => array(
			'valign' => array( 'type' => 'select', 'label' => __( 'Vertical align', 'zola' ), 'default' => 'top', 'choices' => array( 'top' => __( 'Top', 'zola' ), 'center' => __( 'Center', 'zola' ), 'bottom' => __( 'Bottom', 'zola' ) ), 'control' => 'buttons' ),
		),
		'parents'    => array( 'zola_slider' ),
		'presets'    => array(
			'plain'  => array( 'label' => __( 'Plain', 'zola' ), 'atts' => array( 'bg' => '', 'color' => '', 'padding' => '' ) ),
			'light'  => array( 'label' => __( 'Light', 'zola' ), 'atts' => array( 'bg' => '#f5f6f8', 'color' => '', 'padding' => '32px' ) ),
			'dark'   => array( 'label' => __( 'Dark', 'zola' ), 'atts' => array( 'bg' => '#111827', 'color' => '#f9fafb', 'padding' => '32px' ) ),
			'accent' => array( 'label' => __( 'Accent', 'zola' ), 'atts' => array( 'bg' => '#1d4ed8', 'color' => '#ffffff', 'padding' => '32px' ) ),
		),
		'preset'     => array(
			'children' => array( array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ) ),
		),
		'render'     => 'zola_builder_render_slide',
	) );
}
add_action( 'init', 'zola_builder_register_slider_element', 9 );

/** What a new slider can start as. */
function zola_builder_slider_starts(): array {
	$heading = static fn( string $text, string $level = '2' ): array => array( 'tag' => 'zola_heading', 'atts' => array( 'level' => $level ), 'content' => $text );
	$text    = static fn( string $text ): array => array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html( $text ) . '</p>' );
	$slide   = static fn( array $children, array $atts = array() ): array => array( 'tag' => 'zola_slide', 'atts' => $atts, 'children' => $children );
	$write   = __( 'Write your text here.', 'zola' );
	$banner  = static fn( string $title, string $words, string $bg ): array => $slide(
		array( $heading( $title ), $text( $words ), array( 'tag' => 'zola_button', 'atts' => array( 'link' => '#' ), 'content' => __( 'See the collection', 'zola' ) ) ),
		array( 'bg' => $bg, 'color' => '#ffffff', 'padding' => '48px 64px', 'padding_m' => '32px 24px', 'min_height' => '440px', 'min_height_m' => '360px', 'valign' => 'center' )
	);
	$card    = static fn( string $title ): array => $slide( array( $heading( $title, '3' ), $text( $write ) ), array( 'padding' => '28px', 'radius' => '12px', 'border_width' => '1px', 'border_color' => 'global:divider' ) );
	$said    = static fn( string $words, string $name ): array => $slide( array( array( 'tag' => 'zola_testimonial', 'atts' => array( 'name' => $name ), 'content' => '<p>' . esc_html( $words ) . '</p>' ) ) );

	return array(
		'slides'  => array( 'label' => __( 'Slides', 'zola' ), 'icon' => 'slideshow', 'atts' => array( 'arrows_place' => 'under' ), 'children' => array( $slide( array( $heading( __( 'First slide', 'zola' ) ), $text( $write ) ) ), $slide( array( $heading( __( 'Second slide', 'zola' ) ), $text( $write ) ) ) ) ),
		'banners' => array(
			'label'    => __( 'Large banners', 'zola' ),
			'icon'     => 'photo',
			'atts'     => array( 'effect' => 'fade', 'autoplay' => '1', 'arrows_show' => 'hover', 'dots_style' => 'pill', 'dots_place' => 'over', 'dots_color' => '#ffffff', 'dots_rest' => '#ffffff/50' ),
			'children' => array(
				$banner( __( 'New in this season', 'zola' ), __( 'Say what is new and why it matters.', 'zola' ), 'linear-gradient(120deg, #111827 0%, #374151 100%)' ),
				$banner( __( 'Made to last', 'zola' ), __( 'Tell what makes it good.', 'zola' ), 'linear-gradient(120deg, #1e3a8a 0%, #2563eb 100%)' ),
				$banner( __( 'Free delivery this week', 'zola' ), __( 'Give a reason to order today.', 'zola' ), 'linear-gradient(120deg, #134e4a 0%, #0f766e 100%)' ),
			),
		),
		'cards'   => array(
			'label'    => __( 'Row of cards', 'zola' ),
			'icon'     => 'layout-columns',
			'atts'     => array( 'per_view' => '3', 'per_view_t' => '2', 'peek' => '40px', 'drag' => '1', 'loop' => '', 'arrows_place' => 'top', 'arrows_style' => 'outline', 'dots' => '' ),
			'children' => array_map( $card, array( __( 'First card', 'zola' ), __( 'Second card', 'zola' ), __( 'Third card', 'zola' ), __( 'Fourth card', 'zola' ), __( 'Fifth card', 'zola' ) ) ),
		),
		'quotes'  => array(
			'label'    => __( 'What customers say', 'zola' ),
			'icon'     => 'quote',
			'atts'     => array( 'arrows_place' => 'under', 'arrows_style' => 'plain', 'dots_style' => 'pill' ),
			'children' => array(
				$said( __( 'Everything arrived on time, and it is better than in the pictures.', 'zola' ), __( 'Name of a customer', 'zola' ) ),
				$said( __( 'They answered every question within the hour.', 'zola' ), __( 'Name of a customer', 'zola' ) ),
				$said( __( 'I have ordered three times and will again.', 'zola' ), __( 'Name of a customer', 'zola' ) ),
			),
		),
	);
}

function zola_builder_render_slider( array $atts, string $inner ): string {
	// Slides of a slider inside this one already carry their label.
	$own = static function ( callable $each ) use ( $inner ): string {
		$tags = new WP_HTML_Tag_Processor( $inner );
		while ( $tags->next_tag( array( 'class_name' => 'zola-el-slide' ) ) ) {
			if ( null === $tags->get_attribute( 'aria-roledescription' ) ) {
				$each( $tags );
			}
		}
		return $tags->get_updated_html();
	};

	$count = 0;
	$own( static function () use ( &$count ): void {
		++$count;
	} );
	$index = 0;
	$inner = $own( static function ( WP_HTML_Tag_Processor $tags ) use ( &$index, $count ): void {
		++$index;
		$tags->set_attribute( 'role', 'group' );
		$tags->set_attribute( 'aria-roledescription', __( 'slide', 'zola' ) );
		/* translators: 1: number of this slide, 2: how many slides there are. */
		$tags->set_attribute( 'aria-label', sprintf( __( '%1$d of %2$d', 'zola' ), $index, $count ) );
		if ( 1 === $index ) {
			$tags->add_class( 'is-current' );
		}
	} );

	return zola_builder_slider(
		'<div class="zola-el-slider__track" tabindex="0">' . $inner . '</div>',
		$atts,
		$count,
		'fade' === $atts['effect'] ? array() : zola_builder_device_vars( 'per', $atts, 'per_view' ) + zola_builder_device_vars( 'slider-gap', $atts, 'gap' )
	);
}

function zola_builder_render_slide( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_slide', $atts );
	return sprintf(
		'<div class="zola-el-slide zola-el-slide--v-%s%s"%s>%s<div class="zola-el-slide__inner">%s</div></div>',
		esc_attr( $atts['valign'] ),
		$parts['class'],
		zola_builder_style_attr( zola_builder_style( $parts['style'] ) ),
		$parts['media'],
		$inner
	);
}
