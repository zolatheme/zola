<?php
/**
 * Zola Builder designs: words and pictures.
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
$intro = 'zola_builder_part_intro';

$h2 = static fn( string $words, array $atts = array() ): array => $el( 'heading', $atts + array( 'size' => '36px', 'size_t' => '30px', 'size_m' => '26px', 'leading' => '1.2', 'tracking' => '-0.02em', 'mb' => '16px' ), $words );

return array(
	'image-text'     => array(
		'title' => __( 'Picture on the left', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array(
				array( $el( 'image', array( 'id' => 'art:workshop', 'alt' => __( 'Tools on a wall above a workbench', 'zola' ), 'radius' => '16px' ) ) ),
				array(
					$h2( __( 'Made by people who care', 'zola' ) ),
					$text( __( 'We began in a small workshop with two benches and one rule: never send out anything we would not keep ourselves.', 'zola' ) ),
					$text( __( 'The workshop has grown. The rule has not changed.', 'zola' ) ),
					// "Read more" says nothing about where it leads, and search engines mark it down.
					$el( 'button', array( 'link' => '#' ), __( 'Read our story', 'zola' ) ),
				),
			), array( 'gap' => '64px', 'gap_m' => '32px', 'valign' => 'center' ) ),
		) ),
	),
	'text-image'     => array(
		'title' => __( 'Picture on the right, with a list', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array(
				array(
					$h2( __( 'A desk that keeps up with you', 'zola' ) ),
					$text( __( 'Everything you use every day has its place, and everything else stays out of the way.', 'zola' ) ),
					$el( 'list', array( 'icon' => 'check', 'mark' => 'circle', 'mark_bg' => 'global:accent/12', 'icon_color' => 'global:accent', 'gap' => '14px', 'mt' => '20px' ), array(
						$el( 'list_item', array(), __( 'Set up in an afternoon', 'zola' ) ),
						$el( 'list_item', array(), __( 'Works with what you already have', 'zola' ) ),
						$el( 'list_item', array(), __( 'Help from a person, every weekday', 'zola' ) ),
					) ),
				),
				array( $el( 'image', array( 'id' => 'art:desk', 'alt' => __( 'A desk with a laptop, a lamp and a plant', 'zola' ), 'radius' => '16px' ) ) ),
			), array( 'gap' => '64px', 'gap_m' => '32px', 'valign' => 'center', 'turned' => 'mobile' ) ),
		) ),
	),
	'text-two'       => array(
		'title' => __( 'Heading beside the words', 'zola' ),
		'tree'  => $el( 'section', array(), array(
			$cols( array(
				array( 'atts' => array( 'span' => '5', 'span_t' => '12' ), 'in' => array( $h2( __( 'We make plain things well', 'zola' ), array( 'size' => '44px', 'size_m' => '32px' ) ) ) ),
				array( 'atts' => array( 'span' => '7', 'span_t' => '12' ), 'in' => array(
					$text( __( 'Good design is mostly leaving things out. We start with what people come for, put it first, and take away whatever stands in front of it.', 'zola' ), array( 'size' => '20px', 'size_m' => '17px' ) ),
					$text( __( 'That takes longer than adding. It also lasts longer.', 'zola' ), array( 'size' => '20px', 'size_m' => '17px' ) ),
				) ),
			), array( 'gap' => '48px', 'gap_m' => '16px' ) ),
		) ),
	),
	'text-over'      => array(
		'title' => __( 'Words on a card, over a picture', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:ink', 'bg_image' => 'art:cafe', 'padding' => '96px', 'padding_m' => '48px' ), array(
			$el( 'row', array(), array(
				$el( 'col', array( 'span' => '5', 'span_t' => '8' ), array(
					$el( 'card', array( 'bg' => 'global:paper', 'radius' => '16px', 'padding' => '40px', 'padding_m' => '24px', 'shadow' => 'medium' ), array(
						$h2( __( 'Coffee worth the walk', 'zola' ), array( 'size' => '32px' ) ),
						$text( __( 'Beans roasted twice a week, milk from the farm down the road, and a seat by the window.', 'zola' ) ),
						$el( 'button', array( 'link' => '#' ), __( 'See the menu', 'zola' ) ),
					) ),
				) ),
			) ),
		) ),
	),
	'text-quote'     => array(
		'title' => __( 'One large sentence', 'zola' ),
		'tree'  => $el( 'section', array( 'bg' => 'global:accent/6', 'padding' => '112px', 'padding_m' => '64px' ), array(
			$el( 'icon', array( 'icon' => 'quote', 'size' => '40px', 'color' => 'global:accent', 'align' => 'center', 'mb' => '16px' ) ),
			$el( 'paragraph', array( 'align' => 'center', 'font' => 'heading', 'size' => '36px', 'size_t' => '30px', 'size_m' => '24px', 'leading' => '1.4', 'weight' => '600' ), __( 'If it is not useful we leave it out, and if it is useful we make it easy to find.', 'zola' ) ),
			$el( 'paragraph', array( 'align' => 'center', 'mt' => '20px' ), __( 'What we tell every new colleague', 'zola' ) ),
		) ),
	),
	'text-tabs'      => array(
		'title' => __( 'Tabs with pictures', 'zola' ),
		'tree'  => $el( 'section', array(), array_merge(
			$intro( __( 'How we can help', 'zola' ) ),
			array( $el( 'tabs', array( 'style' => 'pills', 'align' => 'center' ), array_map( static fn( array $tab ): array => $el( 'tab', array( 'title' => $tab[0], 'icon' => $tab[1] ), array(
				$cols( array(
					array( $h2( $tab[2], array( 'level' => '3', 'size' => '32px' ) ), $text( $tab[3] ), $el( 'button', array( 'link' => '#', 'style' => 'link' ), $tab[5] ) ),
					array( $el( 'image', array( 'id' => 'art:' . $tab[4], 'alt' => '', 'radius' => '16px', 'ratio' => '4/3' ) ) ),
				), array( 'gap' => '56px', 'gap_m' => '24px', 'valign' => 'center', 'mt' => '24px' ) ),
			) ), array(
				array( __( 'Plan', 'zola' ), 'map-2', __( 'Know where you are going', 'zola' ), __( 'One morning together, and you leave with a plan of a single page: what comes first, what it costs and who does it.', 'zola' ), 'desk', __( 'How planning works', 'zola' ) ),
				array( __( 'Build', 'zola' ), 'tools-kitchen-2', __( 'See it grow every week', 'zola' ), __( 'You see the real thing from the first week, not drawings of it, and can change your mind while that is still cheap.', 'zola' ), 'workshop', __( 'How we build', 'zola' ) ),
				array( __( 'Care', 'zola' ), 'heart-handshake', __( 'Never left on your own', 'zola' ), __( 'We answer the phone after the work is done. Small changes are part of the price for a whole year.', 'zola' ), 'cafe', __( 'What care includes', 'zola' ) ),
			) ) ) )
		) ),
	),
	'text-timeline'  => array(
		'title' => __( 'Our story, year by year', 'zola' ),
		'tree'  => $el( 'section', array( 'width' => 'content' ), array_merge(
			$intro( __( 'How we got here', 'zola' ) ),
			array_map( static fn( array $year ): array => $cols( array(
				array( 'atts' => array( 'span' => '3', 'span_t' => '3' ), 'in' => array( $el( 'heading', array( 'level' => '3', 'color' => 'global:accent', 'size' => '32px' ), $year[0] ) ) ),
				array( 'atts' => array( 'span' => '9', 'span_t' => '9' ), 'in' => array( $el( 'heading', array( 'level' => '4', 'size' => '20px', 'mb' => '6px' ), $year[1] ), $text( $year[2] ), $el( 'divider' ) ) ),
			), array( 'gap' => '16px', 'gap_m' => '4px' ) ), array(
				array( '2012', __( 'Two friends and a borrowed van', 'zola' ), __( 'We did our first jobs at weekends, for people who lived on our street.', 'zola' ) ),
				array( '2017', __( 'A door with our name on it', 'zola' ), __( 'The first shop opened, with six of us behind the counter.', 'zola' ) ),
				array( '2024', __( 'Open to the whole country', 'zola' ), __( 'We now send orders everywhere, and still pack every one by hand.', 'zola' ) ),
			) )
		) ),
	),
);
