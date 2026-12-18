<?php
/**
 * More Zola Builder elements: Price Table, Team Member, Countdown, Map and
 * Hotspot. Their styles and script load only on pages that use them.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The stylesheet and script these elements share. */
function zola_builder_register_extra_assets(): void {
	$style  = '/assets/css/builder-extra.css';
	$script = '/assets/js/builder-extra.js';
	wp_register_style( 'zola-builder-extra', ZOLA_URI . $style, array( 'zola-builder' ), (string) filemtime( ZOLA_DIR . $style ) );
	wp_register_script( 'zola-builder-extra', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}
add_action( 'wp_enqueue_scripts', 'zola_builder_register_extra_assets', 5 );

/** Register the elements of this file. */
function zola_builder_register_extra_elements(): void {
	$assets = array(
		'styles'  => array( 'zola-builder-extra' ),
		'scripts' => array( 'zola-builder-extra' ),
	);
	$align  = array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'default' => 'center', 'choices' => array( 'left' => __( 'Left', 'zola' ), 'center' => __( 'Center', 'zola' ) ), 'control' => 'buttons' );
	$level  = array( 'type' => 'select', 'label' => __( 'Title level', 'zola' ), 'default' => '3', 'choices' => zola_builder_choices( 'level' ) );

	zola_builder_register_element( 'zola_price_table', array(
		'title'      => __( 'Price Table', 'zola' ),
		'icon'       => 'money-alt',
		'bundles'    => array( 'colors', 'box' ),
		'var_prefix' => 'price',
		'options'    => array(
			'title'    => array( 'type' => 'text', 'label' => __( 'Plan name', 'zola' ) ),
			'level'    => $level,
			'prefix'   => array( 'type' => 'text', 'label' => __( 'Before the price (currency)', 'zola' ), 'default' => '฿' ),
			'price'    => array( 'type' => 'text', 'label' => __( 'Price', 'zola' ) ),
			'period'   => array( 'type' => 'text', 'label' => __( 'After the price', 'zola' ) ),
			'note'     => array( 'type' => 'text', 'label' => __( 'Small print under the price', 'zola' ) ),
			'featured' => array( 'type' => 'toggle', 'label' => __( 'Make this plan stand out', 'zola' ) ),
			'badge'    => array( 'type' => 'text', 'label' => __( 'Badge', 'zola' ) ),
			'button'   => array( 'type' => 'text', 'label' => __( 'Button label', 'zola' ) ),
			'link'     => array( 'type' => 'url', 'label' => __( 'Button link', 'zola' ) ),
			'new_tab'  => array( 'type' => 'toggle', 'label' => __( 'Open in a new tab', 'zola' ) ),
			'align'    => $align,
		),
		'content'    => array( 'type' => 'rich', 'label' => __( 'What is included', 'zola' ), 'target' => 'zola-el-price__features' ),
		'preset'     => array(
			'atts'    => array(
				'title'  => __( 'Business', 'zola' ),
				'price'  => '990',
				'period' => __( '/ month', 'zola' ),
				'button' => __( 'Choose this plan', 'zola' ),
				'link'   => '#',
			),
			'content' => '<ul><li>' . esc_html__( 'First thing included', 'zola' ) . '</li><li>' . esc_html__( 'Second thing included', 'zola' ) . '</li><li>' . esc_html__( 'Third thing included', 'zola' ) . '</li></ul>',
		),
		'render'     => 'zola_builder_render_price_table',
	) + $assets );

	$links = array();
	foreach ( zola_builder_team_networks() as $key => $label ) {
		/* translators: %s: a website, such as LinkedIn. */
		$links[ $key ] = array( 'type' => 'url', 'label' => sprintf( __( '%s link', 'zola' ), $label ), 'group' => 'links' );
	}
	zola_builder_register_element( 'zola_team', array(
		'title'   => __( 'Team Member', 'zola' ),
		'icon'    => 'id',
		'options' => array(
			'id'    => array( 'type' => 'image', 'label' => __( 'Photo', 'zola' ) ),
			'name'  => array( 'type' => 'text', 'label' => __( 'Name', 'zola' ) ),
			'role'  => array( 'type' => 'text', 'label' => __( 'Role', 'zola' ) ),
			'level' => $level,
			'shape' => array( 'type' => 'select', 'label' => __( 'Photo shape', 'zola' ), 'default' => 'circle', 'choices' => array( 'circle' => __( 'Circle', 'zola' ), 'rounded' => __( 'Rounded', 'zola' ), 'square' => __( 'Square', 'zola' ) ), 'control' => 'buttons' ),
			'align' => $align,
			'email' => array( 'type' => 'email', 'label' => __( 'Email', 'zola' ), 'group' => 'links' ),
		) + $links,
		'content' => array( 'type' => 'rich', 'label' => __( 'About', 'zola' ), 'target' => 'zola-el-team__bio' ),
		'preset'  => array(
			'atts'    => array( 'name' => __( 'Full name', 'zola' ), 'role' => __( 'Role', 'zola' ) ),
			'content' => '<p>' . esc_html__( 'One or two sentences about this person.', 'zola' ) . '</p>',
		),
		'render'  => 'zola_builder_render_team',
	) + $assets );

	zola_builder_register_element( 'zola_countdown', array(
		'title'   => __( 'Countdown', 'zola' ),
		'icon'    => 'clock',
		'options' => array(
			'date'    => array( 'type' => 'datetime', 'label' => __( 'Counts down to', 'zola' ) ),
			'seconds' => array( 'type' => 'toggle', 'label' => __( 'Show seconds', 'zola' ), 'default' => '1' ),
			'boxed'   => array( 'type' => 'toggle', 'label' => __( 'Numbers in boxes', 'zola' ), 'default' => '1' ),
			'align'   => $align,
		),
		'content' => array( 'type' => 'text', 'label' => __( 'Shown when the time is up', 'zola' ), 'target' => 'zola-el-countdown__done' ),
		'preset'  => array(
			'atts'    => array( 'date' => wp_date( 'Y-m-d\T18:00', time() + WEEK_IN_SECONDS ) ),
			'content' => __( 'It has started.', 'zola' ),
		),
		'render'  => 'zola_builder_render_countdown',
	) + $assets );

	zola_builder_register_element( 'zola_map', array(
		'title'   => __( 'Map', 'zola' ),
		'icon'    => 'location-alt',
		'group'   => 'media',
		'options' => array(
			'address' => array( 'type' => 'text', 'label' => __( 'Address or place', 'zola' ) ),
			'zoom'    => array( 'type' => 'number', 'label' => __( 'Zoom', 'zola' ), 'default' => '15', 'min' => 3, 'max' => 20, 'control' => 'range' ),
			'height'  => array( 'type' => 'length', 'label' => __( 'Height', 'zola' ), 'default' => '400px', 'responsive' => true ),
			'radius'  => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
			'load'    => array( 'type' => 'select', 'label' => __( 'Load the map', 'zola' ), 'default' => 'click', 'choices' => array( 'click' => __( 'When the visitor asks for it', 'zola' ), 'visible' => __( 'When it scrolls into view', 'zola' ) ) ),
		),
		'preset'  => array( 'atts' => array( 'address' => __( 'Bangkok, Thailand', 'zola' ) ) ),
		'render'  => 'zola_builder_render_map',
	) + $assets );

	zola_builder_register_element( 'zola_hotspot', array(
		'title'     => __( 'Hotspot Image', 'zola' ),
		'icon'      => 'location',
		'group'     => 'media',
		'container' => true,
		'options'   => array(
			'id'    => array( 'type' => 'image', 'label' => __( 'Image', 'zola' ) ),
			'color' => array( 'type' => 'color', 'label' => __( 'Point color', 'zola' ) ),
		),
		'children'  => array( 'zola_hotspot_point' ),
		'help'      => __( 'Drag a point on the picture to move it. Double-click the picture to add a point there.', 'zola' ),
		'preset'    => array(
			'children' => array(
				array( 'tag' => 'zola_hotspot_point', 'atts' => array( 'x' => '30', 'y' => '40', 'title' => __( 'First point', 'zola' ) ), 'content' => '<p>' . esc_html__( 'Say what is here.', 'zola' ) . '</p>' ),
				array( 'tag' => 'zola_hotspot_point', 'atts' => array( 'x' => '70', 'y' => '60', 'title' => __( 'Second point', 'zola' ) ), 'content' => '<p>' . esc_html__( 'Say what is here.', 'zola' ) . '</p>' ),
			),
		),
		'render'    => 'zola_builder_render_hotspot',
	) + $assets );

	zola_builder_register_element( 'zola_hotspot_point', array(
		'title'   => __( 'Point', 'zola' ),
		'icon'    => 'marker',
		'listed'  => false,
		'options' => array(
			'title' => array( 'type' => 'text', 'label' => __( 'Title', 'zola' ) ),
			'x'     => array( 'type' => 'number', 'label' => __( 'From the left (%)', 'zola' ), 'default' => '50', 'min' => 0, 'max' => 100, 'control' => 'range' ),
			'y'     => array( 'type' => 'number', 'label' => __( 'From the top (%)', 'zola' ), 'default' => '50', 'min' => 0, 'max' => 100, 'control' => 'range' ),
		),
		'content' => array( 'type' => 'rich', 'label' => __( 'Text', 'zola' ), 'target' => 'zola-el-hotspot__body' ),
		'parents' => array( 'zola_hotspot' ),
		'help'    => __( 'Drag the point on the picture, or move it with the arrow keys (Shift for bigger steps).', 'zola' ),
		'preset'  => array(
			'atts'    => array( 'title' => __( 'New point', 'zola' ) ),
			'content' => '<p>' . esc_html__( 'Say what is here.', 'zola' ) . '</p>',
		),
		'render'  => 'zola_builder_render_hotspot_point',
	) + $assets );
}
add_action( 'init', 'zola_builder_register_extra_elements', 9 );

/** Rich text the way the Text element prints it. */
function zola_builder_rich( string $inner ): string {
	return do_shortcode( shortcode_unautop( wpautop( wp_kses_post( $inner ) ) ) );
}

/* ---------- Price Table ---------- */

function zola_builder_render_price_table( array $atts, string $inner ): string {
	$parts = zola_builder_bundle_parts( 'zola_price_table', $atts );
	$html  = '';
	if ( '' !== $atts['badge'] ) {
		$html .= '<p class="zola-el-price__badge">' . esc_html( $atts['badge'] ) . '</p>';
	}
	if ( '' !== $atts['title'] ) {
		$html .= sprintf( '<h%1$d class="zola-el-price__title">%2$s</h%1$d>', (int) $atts['level'], esc_html( $atts['title'] ) );
	}
	if ( '' !== $atts['price'] ) {
		$html .= sprintf(
			'<p class="zola-el-price__amount"><span class="zola-el-price__value">%s%s</span>%s</p>',
			'' === $atts['prefix'] ? '' : '<span class="zola-el-price__prefix">' . esc_html( $atts['prefix'] ) . '</span>',
			esc_html( $atts['price'] ),
			'' === $atts['period'] ? '' : ' <span class="zola-el-price__period">' . esc_html( $atts['period'] ) . '</span>'
		);
	}
	if ( '' !== $atts['note'] ) {
		$html .= '<p class="zola-el-price__note">' . esc_html( $atts['note'] ) . '</p>';
	}
	$html .= '<div class="zola-el-price__features">' . zola_builder_rich( $inner ) . '</div>';
	$url   = esc_url( $atts['link'] );
	if ( '' !== $atts['button'] && '' !== $url ) {
		$html .= sprintf(
			'<a class="zola-el-price__button zola-el-button zola-el-button--%s" href="%s"%s>%s</a>',
			'' === $atts['featured'] ? 'secondary' : 'primary',
			$url,
			'' === $atts['new_tab'] ? '' : ' target="_blank" rel="noopener noreferrer"',
			esc_html( $atts['button'] )
		);
	}
	return sprintf(
		'<div class="zola-el-price zola-el-price--%s%s%s"%s>%s</div>',
		esc_attr( $atts['align'] ),
		'' === $atts['featured'] ? '' : ' is-featured',
		$parts['class'],
		zola_builder_style_attr( zola_builder_style( $parts['style'] ) ),
		$html
	);
}

/* ---------- Team Member ---------- */

/** Sites a team member can link to, key => name. */
function zola_builder_team_networks(): array {
	return array(
		'website'   => __( 'Website', 'zola' ),
		'linkedin'  => 'LinkedIn',
		'facebook'  => 'Facebook',
		'instagram' => 'Instagram',
		'x'         => 'X',
		'youtube'   => 'YouTube',
		'line'      => 'LINE',
	);
}

function zola_builder_render_team( array $atts, string $inner ): string {
	$html = '';
	$id   = absint( $atts['id'] );
	if ( $id && wp_attachment_is_image( $id ) ) {
		$html .= wp_get_attachment_image( $id, 'medium', false, array( 'class' => 'zola-el-team__photo', 'alt' => '', 'sizes' => '(max-width: 600px) 50vw, 240px' ) );
	}
	if ( '' !== $atts['name'] ) {
		$html .= sprintf( '<h%1$d class="zola-el-team__name">%2$s</h%1$d>', (int) $atts['level'], esc_html( $atts['name'] ) );
	}
	if ( '' !== $atts['role'] ) {
		$html .= '<p class="zola-el-team__role">' . esc_html( $atts['role'] ) . '</p>';
	}
	if ( '' !== trim( $inner ) ) {
		$html .= '<div class="zola-el-team__bio">' . zola_builder_rich( $inner ) . '</div>';
	}

	$links = array();
	if ( '' !== $atts['email'] ) {
		$email   = antispambot( $atts['email'] );
		$links[] = '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html__( 'Email', 'zola' ) . '</a>';
	}
	foreach ( zola_builder_team_networks() as $key => $label ) {
		$url = esc_url( $atts[ $key ] );
		if ( '' !== $url ) {
			$links[] = '<a href="' . $url . '" rel="noopener">' . esc_html( $label ) . '</a>';
		}
	}
	if ( $links ) {
		$name  = '' === $atts['name'] ? __( 'Links', 'zola' ) : $atts['name'];
		$html .= '<ul class="zola-el-team__links" aria-label="' . esc_attr( $name ) . '"><li>' . implode( '</li><li>', $links ) . '</li></ul>';
	}
	if ( '' === $html ) {
		return '';
	}
	return sprintf( '<div class="zola-el-team zola-el-team--%s zola-el-team--%s">%s</div>', esc_attr( $atts['align'] ), esc_attr( $atts['shape'] ), $html );
}

/* ---------- Countdown ---------- */

/**
 * The time left is printed when the page is made, so it shows with no script;
 * builder-extra.js keeps it ticking from the visitor's clock, which also puts
 * it right on a page served from a cache.
 */
function zola_builder_render_countdown( array $atts, string $inner ): string {
	if ( '' === $atts['date'] ) {
		return '';
	}
	$end = date_create_immutable( $atts['date'], wp_timezone() );
	if ( ! $end ) {
		return '';
	}
	$left  = max( 0, $end->getTimestamp() - time() );
	$units = array(
		'days'    => array( intdiv( $left, DAY_IN_SECONDS ), __( 'Days', 'zola' ) ),
		'hours'   => array( intdiv( $left % DAY_IN_SECONDS, HOUR_IN_SECONDS ), __( 'Hours', 'zola' ) ),
		'minutes' => array( intdiv( $left % HOUR_IN_SECONDS, MINUTE_IN_SECONDS ), __( 'Minutes', 'zola' ) ),
		'seconds' => array( $left % MINUTE_IN_SECONDS, __( 'Seconds', 'zola' ) ),
	);
	if ( '' === $atts['seconds'] ) {
		unset( $units['seconds'] );
	}
	$cells = '';
	foreach ( $units as $unit => $value ) {
		$cells .= sprintf(
			'<span class="zola-el-countdown__unit"><span class="zola-el-countdown__number" data-unit="%s">%s</span> <span class="zola-el-countdown__label">%s</span></span>',
			esc_attr( $unit ),
			esc_html( 'days' === $unit ? (string) $value[0] : str_pad( (string) $value[0], 2, '0', STR_PAD_LEFT ) ),
			esc_html( $value[1] )
		);
	}
	/* translators: %s: date and time the countdown ends. */
	$label = sprintf( __( 'Time left until %s', 'zola' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $end->getTimestamp() ) );
	return sprintf(
		'<div class="zola-el-countdown zola-el-countdown--%s%s%s" role="timer" aria-label="%s" data-end="%s"><time class="zola-el-countdown__units" datetime="%s"%s>%s</time><p class="zola-el-countdown__done"%s>%s</p></div>',
		esc_attr( $atts['align'] ),
		'' === $atts['boxed'] ? '' : ' zola-el-countdown--boxed',
		$left > 0 ? '' : ' is-done',
		esc_attr( $label ),
		esc_attr( (string) ( $end->getTimestamp() * 1000 ) ),
		esc_attr( $end->format( 'c' ) ),
		$left > 0 ? '' : ' hidden',
		$cells,
		$left > 0 ? ' hidden' : '',
		esc_html( $inner )
	);
}

/* ---------- Map ---------- */

/**
 * Nothing is fetched from the map service until the visitor asks for the
 * map, unless the editor chose to load it as it scrolls into view. With no
 * script the cover is a link that opens the place on the map service.
 */
function zola_builder_render_map( array $atts ): string {
	$place = trim( $atts['address'] );
	if ( '' === $place ) {
		return '';
	}
	$embed = add_query_arg( array( 'q' => rawurlencode( $place ), 'z' => (int) $atts['zoom'], 'output' => 'embed' ), 'https://maps.google.com/maps' );
	$open  = add_query_arg( array( 'api' => '1', 'query' => rawurlencode( $place ) ), 'https://www.google.com/maps/search/' );
	/* translators: %s: address shown on the map. */
	$title = sprintf( __( 'Map: %s', 'zola' ), $place );
	$style = zola_builder_style_attr( zola_builder_style( zola_builder_device_vars( 'map-h', $atts, 'height' ) + array( '--zb-radius' => $atts['radius'] ) ) );

	if ( 'visible' === $atts['load'] && ! zola_builder_is_preview() ) {
		$inner = sprintf( '<iframe class="zola-el-map__frame" src="%s" title="%s" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>', esc_url( $embed ), esc_attr( $title ) );
	} else {
		$inner = sprintf(
			'<a class="zola-el-map__start" href="%s" target="_blank" rel="noopener" data-embed="%s" data-title="%s"><span class="zola-el-map__pin" aria-hidden="true"></span><span class="zola-el-map__place">%s</span><span class="zola-el-map__action">%s</span></a>',
			esc_url( $open ),
			esc_url( $embed ),
			esc_attr( $title ),
			esc_html( $place ),
			esc_html__( 'Show the map', 'zola' )
		);
	}
	return '<div class="zola-el-map"' . $style . '>' . $inner . '</div>';
}

/* ---------- Hotspot ---------- */

function zola_builder_render_hotspot( array $atts, string $inner ): string {
	$id = absint( $atts['id'] );
	if ( ! $id || ! wp_attachment_is_image( $id ) ) {
		// Without an image the points have nothing to sit on; the editor still shows them.
		return zola_builder_is_preview() ? '<div class="zola-el-hotspot zola-el-hotspot--empty">' . $inner . '</div>' : '';
	}
	$image = wp_get_attachment_image( $id, 'large', false, array( 'class' => 'zola-el-hotspot__img', 'sizes' => zola_builder_image_sizes() ) );
	$style = zola_builder_style_attr( zola_builder_style( array( '--zb-point' => zola_builder_color( $atts['color'] ) ) ) );
	return '<div class="zola-el-hotspot"' . $style . '>' . $image . $inner . '</div>';
}

/** A point is a disclosure, so it opens and closes with no script; the script only closes the others. */
function zola_builder_render_hotspot_point( array $atts, string $inner ): string {
	$x     = (int) $atts['x'];
	$y     = (int) $atts['y'];
	$title = '' === $atts['title'] ? __( 'Point', 'zola' ) : $atts['title'];
	// The card opens toward the middle of the image, so it does not run off its edge.
	$class = ( $x > 60 ? ' is-left' : '' ) . ( $y > 60 ? ' is-up' : '' );
	return sprintf(
		'<details class="zola-el-hotspot__point%s" style="--zb-x:%d%%;--zb-y:%d%%"><summary class="zola-el-hotspot__dot"><span class="screen-reader-text">%s</span></summary><div class="zola-el-hotspot__card"><p class="zola-el-hotspot__title">%s</p><div class="zola-el-hotspot__body">%s</div></div></details>',
		$class,
		$x,
		$y,
		esc_html( $title ),
		esc_html( $title ),
		zola_builder_rich( $inner )
	);
}
