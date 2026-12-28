<?php
/**
 * Zola Builder designs: the first section of a page.
 * Read by zola_builder_designs() (inc/builder/designs.php) each time, so the
 * words are in the language asked for.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$el    = 'zola_builder_part';
$cols  = 'zola_builder_part_columns';
$text  = 'zola_builder_part_text';

$buttons = static fn( string $first, string $second, string $align = 'center', array $other = array() ): array => $el( 'flex', array( 'justify' => 'center' === $align ? 'center' : 'flex-start', 'gap' => '12px' ), array(
	$el( 'button', array( 'link' => '#', 'size' => 'large' ), $first ),
	$el( 'button', $other + array( 'link' => '#', 'size' => 'large', 'style' => 'soft' ), $second ),
) );
$title   = static fn( string $words, array $atts = array() ): array => $el( 'heading', $atts + array( 'level' => '1', 'size' => '60px', 'size_t' => '46px', 'size_m' => '36px', 'leading' => '1.1', 'tracking' => '-0.02em', 'mb' => '20px' ), $words );
$lead    = static fn( string $words, array $atts = array() ): array => $text( $words, $atts + array( 'size' => '20px', 'size_m' => '17px', 'mb' => '28px' ) );

return array(
	'hero'          => array(
		'title' => __( 'Picture behind, words in the middle', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'color' => '#ffffff', 'bg_image' => 'art:hills', 'overlay' => 'global:ink', 'overlay_opacity' => '60', 'padding' => '150px', 'padding_m' => '88px', 'width' => 'content' ), array(
			$title( __( 'Good work, done with care', 'zola' ), array( 'align' => 'center' ) ),
			$lead( __( 'We plan it, build it and look after it, so you can get on with everything else.', 'zola' ), array( 'align' => 'center' ) ),
			$buttons( __( 'See our services', 'zola' ), __( 'Talk to us', 'zola' ) ),
		) ),
	),
	'hero-split'    => array(
		'title' => __( 'Words beside a picture', 'zola' ),
		'tree'  => $el( 'section', array( 'padding' => '96px', 'padding_m' => '56px' ), array(
			$cols( array(
				array(
					$el( 'badge', array( 'look' => 'soft', 'mb' => '16px' ), __( 'New this season', 'zola' ) ),
					$title( __( 'A better home for your ideas', 'zola' ) ),
					$lead( __( 'Start with one page and grow at your own pace. Nothing to install, nothing to learn twice.', 'zola' ) ),
					$buttons( __( 'Get started today', 'zola' ), __( 'See how it works', 'zola' ), 'left' ),
					$el( 'rating', array( 'score' => '5', 'size' => '18px', 'text' => __( 'Loved by more than 2,000 customers', 'zola' ), 'mt' => '28px' ) ),
				),
				array( $el( 'image', array( 'id' => 'art:room', 'alt' => __( 'A bright room with a sofa and plants', 'zola' ), 'radius' => '20px' ) ) ),
			), array( 'gap' => '64px', 'gap_m' => '36px', 'valign' => 'center' ) ),
		) ),
	),
	'hero-screen'   => array(
		'title' => __( 'Words over a large picture', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:accent/6', 'padding' => '96px 72px', 'padding_m' => '56px 48px' ), array(
			$el( 'badge', array( 'look' => 'outline', 'align' => 'center', 'mb' => '20px' ), __( 'Now with reports', 'zola' ) ),
			$title( __( 'See your whole business in one place', 'zola' ), array( 'align' => 'center' ) ),
			$lead( __( 'Orders, customers and money, up to date and easy to read.', 'zola' ), array( 'align' => 'center' ) ),
			$buttons( __( 'Try it free', 'zola' ), __( 'Book a demo', 'zola' ) ),
			$el( 'image', array( 'id' => 'art:screen', 'alt' => __( 'A screen with charts and a list of orders', 'zola' ), 'align' => 'center', 'width' => '1040px', 'radius' => '16px', 'shadow' => 'medium', 'mt' => '56px' ) ),
		) ),
	),
	'hero-form'     => array(
		'title' => __( 'Words beside a form', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'pattern' => 'dots', 'padding' => '96px', 'padding_m' => '56px' ), array(
			$cols( array(
				array( 'atts' => array( 'span' => '7', 'span_t' => '12' ), 'in' => array(
					$title( __( 'Tell us what you need. We will take it from there.', 'zola' ) ),
					$lead( __( 'A real person answers within one working day, with a price and a plan.', 'zola' ) ),
					$el( 'list', array( 'icon' => 'circle-check', 'icon_color' => '#ffffff', 'gap' => '12px' ), array(
						$el( 'list_item', array(), __( 'A free first talk', 'zola' ) ),
						$el( 'list_item', array(), __( 'A fixed price, agreed before we start', 'zola' ) ),
						$el( 'list_item', array(), __( 'No contract that holds you', 'zola' ) ),
					) ),
				) ),
				array( 'atts' => array( 'span' => '5', 'span_t' => '12' ), 'in' => array(
					$el( 'card', array( 'bg' => 'global:paper', 'radius' => '16px', 'padding' => '32px', 'padding_m' => '20px', 'shadow' => 'medium' ), array(
						$el( 'heading', array( 'level' => '2', 'size' => '24px', 'mb' => '16px' ), __( 'Ask for a price', 'zola' ) ),
						$el( 'form', array( 'title' => __( 'Price request', 'zola' ), 'columns' => 'stack', 'phone' => '1', 'button' => __( 'Send my request', 'zola' ) ) ),
					) ),
				) ),
			), array( 'gap' => '64px', 'gap_m' => '36px', 'valign' => 'center' ) ),
		) ),
	),
	'hero-tall'     => array(
		'title' => __( 'Whole screen, words at the bottom', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'color' => '#ffffff', 'bg_image' => 'art:sea', 'overlay' => 'linear-gradient(0deg, #000000/75 0%, #000000/5 70%)', 'overlay_opacity' => '100', 'min_height' => '88vh', 'padding' => '64px', 'min_height_m' => '80vh' ), array(
			$cols( array(
				array( 'atts' => array( 'span' => '8', 'span_t' => '12' ), 'in' => array(
					$title( __( 'Slow days by the sea', 'zola' ), array( 'size' => '76px' ) ),
					$lead( __( 'Twelve rooms, one long beach, and breakfast until noon.', 'zola' ), array( 'mb' => '0px' ) ),
				) ),
				array( 'atts' => array( 'span' => '4', 'span_t' => '12' ), 'in' => array(
					$el( 'flex', array( 'justify' => 'flex-end', 'justify_t' => 'flex-start' ), array( $el( 'button', array( 'link' => '#', 'size' => 'xlarge', 'bg' => '#ffffff', 'icon' => 'arrow-right', 'icon_at' => 'after' ), __( 'Find a room', 'zola' ) ) ) ),
				) ),
			), array( 'valign' => 'bottom', 'mt' => '40vh' ) ),
		) ),
	),
	'hero-gradient' => array(
		'title' => __( 'Color blend, with partners below', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'linear-gradient(135deg, global:ink 0%, global:accent 100%)', 'color' => '#ffffff', 'padding' => '120px 56px', 'padding_m' => '72px 40px' ), array(
			$title( __( 'The quiet way to run a busy team', 'zola' ), array( 'align' => 'center' ) ),
			$lead( __( 'One list for the day, one place for every file, and fewer meetings.', 'zola' ), array( 'align' => 'center' ) ),
			$el( 'button', array( 'link' => '#', 'align' => 'center', 'size' => 'xlarge', 'bg' => '#ffffff', 'radius' => '999px' ), __( 'Start your free month', 'zola' ) ),
			$el( 'paragraph', array( 'align' => 'center', 'size' => '14px', 'mt' => '72px', 'mb' => '20px' ), __( 'Trusted by teams at', 'zola' ) ),
			$el( 'flex', array( 'justify' => 'center', 'gap' => '40px', 'gap_m' => '24px' ), array_map( static fn( int $n ): array => $el( 'logo', array( 'image' => 'art:mark-' . $n, 'height' => '32px', 'name' => '' ) ), range( 1, 5 ) ) ),
		) ),
	),
	'hero-slides'   => array(
		'title' => __( 'Slides that fade', 'zola' ),
		'tree'  => $el( 'section', array( 'width' => 'full', 'padding' => '0px' ), array( $el( 'slider', array( 'effect' => 'fade', 'autoplay' => '1', 'interval' => '6', 'dots_place' => 'over', 'dots_color' => '#ffffff', 'arrows_show' => 'hover' ), array_map( static fn( array $slide ): array => $el( 'slide', array( 'bg' => 'global:ink', 'color' => '#ffffff', 'bg_image' => 'art:' . $slide[0], 'overlay' => '#000000', 'overlay_opacity' => '45', 'min_height' => '620px', 'min_height_m' => '480px', 'padding' => '64px', 'padding_m' => '32px 24px', 'valign' => 'center' ), array(
			$title( $slide[1], array( 'level' => $slide[3], 'align' => 'center' ) ),
			$lead( $slide[2], array( 'align' => 'center' ) ),
			$el( 'button', array( 'link' => '#', 'align' => 'center', 'size' => 'large' ), $slide[4] ),
		) ), array(
			array( 'room', __( 'Rooms people stay in', 'zola' ), __( 'Furniture made by hand from local wood.', 'zola' ), '1', __( 'See the living room', 'zola' ) ),
			array( 'plants', __( 'A little green goes a long way', 'zola' ), __( 'Pots and plants that are easy to keep.', 'zola' ), '2', __( 'See the plants', 'zola' ) ),
		) ) ) ) ),
	),
	'hero-video'    => array(
		'title' => __( 'Words and a video', 'zola' ),
		'tree'  => $el( 'section', array( 'padding' => '96px', 'padding_m' => '56px' ), array(
			$cols( array(
				array( 'atts' => array( 'span' => '5', 'span_t' => '12' ), 'in' => array(
					$title( __( 'Two minutes that explain it all', 'zola' ), array( 'size' => '48px' ) ),
					$lead( __( 'Watch how a small workshop took its first order online the same afternoon.', 'zola' ) ),
					$el( 'button', array( 'link' => '#', 'size' => 'large' ), __( 'Open your own', 'zola' ) ),
				) ),
				array( 'atts' => array( 'span' => '7', 'span_t' => '12' ), 'in' => array(
					$el( 'video', array( 'url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ', 'poster' => 'art:workshop', 'label' => __( 'A day in the workshop', 'zola' ), 'radius' => '20px' ) ),
				) ),
			), array( 'gap' => '56px', 'gap_m' => '32px', 'valign' => 'center' ) ),
		) ),
	),
	'hero-title'    => array(
		'title' => __( 'A quiet band with the page’s name', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink/4', 'padding' => '72px', 'padding_m' => '48px', 'width' => 'content' ), array(
			$title( __( 'What we do', 'zola' ), array( 'align' => 'center', 'size' => '48px', 'size_t' => '40px', 'size_m' => '32px', 'mb' => '12px' ) ),
			$text( __( 'From the first drawing to the last screw, by the same people.', 'zola' ), array( 'align' => 'center', 'size' => '18px', 'size_m' => '16px' ) ),
		) ),
	),
);
