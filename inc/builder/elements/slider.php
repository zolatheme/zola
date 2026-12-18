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
	zola_builder_register_element( 'zola_slider', array(
		'title'     => __( 'Slider', 'zola' ),
		'icon'      => 'images-alt2',
		'group'     => 'media',
		'container' => true,
		'options'   => array(
			'per_view' => array( 'type' => 'number', 'label' => __( 'Slides at a time', 'zola' ), 'default' => '1', 'min' => 1, 'max' => 6, 'responsive' => true, 'mobile' => '1' ),
			'gap'      => array( 'type' => 'length', 'label' => __( 'Space between slides', 'zola' ), 'default' => '24px', 'responsive' => true ),
			'arrows'   => array( 'type' => 'toggle', 'label' => __( 'Show the arrows', 'zola' ), 'default' => '1' ),
			'dots'     => array( 'type' => 'toggle', 'label' => __( 'Show the dots', 'zola' ), 'default' => '1' ),
			'loop'     => array( 'type' => 'toggle', 'label' => __( 'Start again after the last slide', 'zola' ), 'default' => '1' ),
			'autoplay' => array( 'type' => 'toggle', 'label' => __( 'Move on its own', 'zola' ) ),
			'interval' => array( 'type' => 'number', 'label' => __( 'Seconds between slides', 'zola' ), 'default' => '5', 'min' => 2, 'max' => 30, 'control' => 'range' ),
		),
		'children'  => array( 'zola_slide' ),
		'preset'    => array(
			'children' => array(
				array(
					'tag'      => 'zola_slide',
					'children' => array(
						array( 'tag' => 'zola_heading', 'content' => __( 'First slide', 'zola' ) ),
						array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ),
					),
				),
				array(
					'tag'      => 'zola_slide',
					'children' => array(
						array( 'tag' => 'zola_heading', 'content' => __( 'Second slide', 'zola' ) ),
						array( 'tag' => 'zola_text', 'content' => '<p>' . esc_html__( 'Write your text here.', 'zola' ) . '</p>' ),
					),
				),
			),
		),
		'render'    => 'zola_builder_render_slider',
	) );

	zola_builder_register_element( 'zola_slide', array(
		'title'      => __( 'Slide', 'zola' ),
		'icon'       => 'format-image',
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

/**
 * A slider is a strip of slides that snaps as it scrolls, so swiping and
 * scrolling work with no script at all. The script in theme.js adds the
 * arrows, the dots and moving on its own; CSS hides those until it runs.
 */
function zola_builder_render_slider( array $atts, string $inner ): string {
	$count = zola_builder_slider_count( $inner );
	if ( $count > 0 ) {
		$tags  = new WP_HTML_Tag_Processor( $inner );
		$index = 0;
		while ( $tags->next_tag( array( 'class_name' => 'zola-el-slide' ) ) ) {
			// Slides of a slider inside this one already carry their label.
			if ( null !== $tags->get_attribute( 'aria-roledescription' ) ) {
				continue;
			}
			++$index;
			$tags->set_attribute( 'role', 'group' );
			$tags->set_attribute( 'aria-roledescription', __( 'slide', 'zola' ) );
			/* translators: 1: number of this slide, 2: how many slides there are. */
			$tags->set_attribute( 'aria-label', sprintf( __( '%1$d of %2$d', 'zola' ), $index, $count ) );
		}
		$inner = $tags->get_updated_html();
	}

	$style = zola_builder_style( zola_builder_device_vars( 'per', $atts, 'per_view' ) + zola_builder_device_vars( 'slider-gap', $atts, 'gap' ) );
	$data  = '' === $atts['loop'] ? '' : ' data-loop="1"';
	if ( '' !== $atts['autoplay'] ) {
		$data .= ' data-interval="' . max( 2, (int) $atts['interval'] ) . '"';
	}

	return sprintf(
		'<div class="zola-el-slider%s" role="group" aria-roledescription="%s" aria-label="%s"%s%s><div class="zola-el-slider__track" tabindex="0">%s</div>%s</div>',
		'' === $atts['autoplay'] ? '' : ' zola-el-slider--autoplay',
		esc_attr__( 'carousel', 'zola' ),
		esc_attr__( 'Slider', 'zola' ),
		$data,
		zola_builder_style_attr( $style ),
		$inner,
		$count > 1 ? zola_builder_slider_controls( $atts, $count ) : ''
	);
}

/** How many slides this slider has of its own, leaving out those of a slider inside it. */
function zola_builder_slider_count( string $inner ): int {
	$count = 0;
	$tags  = new WP_HTML_Tag_Processor( $inner );
	while ( $tags->next_tag( array( 'class_name' => 'zola-el-slide' ) ) ) {
		if ( null === $tags->get_attribute( 'aria-roledescription' ) ) {
			++$count;
		}
	}
	return $count;
}

/** The arrows, the dots and the pause button. They stay hidden until the script runs. */
function zola_builder_slider_controls( array $atts, int $count ): string {
	$html = '';
	if ( '' !== $atts['arrows'] ) {
		foreach ( array( 'prev' => __( 'Previous slide', 'zola' ), 'next' => __( 'Next slide', 'zola' ) ) as $way => $label ) {
			$html .= sprintf(
				'<button type="button" class="zola-el-slider__arrow zola-el-slider__arrow--%s" aria-label="%s"></button>',
				esc_attr( $way ),
				esc_attr( $label )
			);
		}
	}

	$row = '';
	if ( '' !== $atts['dots'] ) {
		$dots = '';
		for ( $i = 1; $i <= $count; $i++ ) {
			/* translators: %d: number of the slide the button goes to. */
			$label = sprintf( __( 'Go to slide %d', 'zola' ), $i );
			$dots .= sprintf(
				'<button type="button" class="zola-el-slider__dot%s" aria-label="%s"%s></button>',
				1 === $i ? ' is-active' : '',
				esc_attr( $label ),
				1 === $i ? ' aria-current="true"' : ''
			);
		}
		$row .= '<div class="zola-el-slider__dots">' . $dots . '</div>';
	}
	if ( '' !== $atts['autoplay'] ) {
		$row .= sprintf(
			'<button type="button" class="zola-el-slider__pause" aria-label="%1$s" aria-pressed="false" data-pause="%1$s" data-play="%2$s"></button>',
			esc_attr__( 'Pause the slider', 'zola' ),
			esc_attr__( 'Start the slider', 'zola' )
		);
	}

	return '' === $row ? $html : $html . '<div class="zola-el-slider__controls">' . $row . '</div>';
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
