<?php
/**
 * Zola Builder — a live drag-and-drop page builder.
 *
 * The element engine. Each element registers a render callback and an options
 * schema; builder content is stored in post_content as nested block markup
 * (see markup.php) and rendered on the front end without the editor being
 * loaded. Every element is a shortcode as well.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The element registry, returned by reference so register can mutate it. */
function &zola_builder_elements_store(): array {
	static $elements = array();
	return $elements;
}

/**
 * The theme colors every color option may point at instead of a fixed value.
 *
 * Storing "global:accent" instead of a hex keeps the element tied to the
 * Customizer, so changing the theme's primary color moves every element that
 * named it. The names match the CSS variables the theme prints, so the value
 * never has to be looked up again on the front end.
 *
 * @return array<string, array{label: string, value: string}>
 */
function zola_builder_global_colors(): array {
	$colors = array(
		'accent'    => array( __( 'Primary', 'zola' ), 'zola_accent_color', '#2563eb' ),
		'secondary' => array( __( 'Secondary', 'zola' ), 'zola_secondary_color', '#202124' ),
		'text'      => array( __( 'Text', 'zola' ), 'zola_text_color', '#202126' ),
		'headline'  => array( __( 'Headline', 'zola' ), 'zola_headline_color', '#202126' ),
		'ink'       => array( __( 'Dark surface', 'zola' ), 'zola_ink_color', '#202124' ),
		'paper'     => array( __( 'Page background', 'zola' ), 'zola_paper_color', '#ffffff' ),
		'divider'   => array( __( 'Divider', 'zola' ), 'zola_divider_color', '#dcdcde' ),
		'success'   => array( __( 'Success', 'zola' ), 'zola_success_color', '#198754' ),
		'alert'     => array( __( 'Alert', 'zola' ), 'zola_alert_color', '#dc3545' ),
	);
	return array_map(
		static fn( array $color ): array => array(
			'label' => $color[0],
			'value' => zola_get_theme_mod_color_value( $color[1], $color[2] ),
		),
		$colors
	);
}

/**
 * A stored color option in its two parts: the color itself (a hex, or "global:"
 * and a theme color's name) and how opaque it is, in percent. "#112233/40" is
 * that color at 40%; a color with nothing behind it is solid.
 *
 * @return array{0: string, 1: int}
 */
function zola_builder_color_parts( string $value ): array {
	return 1 === preg_match( '#^([^/]+)/(\d{1,3})$#D', $value, $parts )
		? array( $parts[1], min( 100, (int) $parts[2] ) )
		: array( $value, 100 );
}

/** The theme color a stored option names, or an empty string when it holds a plain color. */
function zola_builder_global_color_name( string $value ): string {
	list( $color ) = zola_builder_color_parts( $value );
	$name = str_starts_with( $color, 'global:' ) ? substr( $color, 7 ) : '';
	return isset( zola_builder_global_colors()[ $name ] ) ? $name : '';
}

/**
 * Clean a color option as it is stored: one of the theme's own colors by name,
 * or a hex color, either with its opacity behind it. Empty when it is neither.
 *
 * @param string $value The option as it was sent.
 * @param bool   $alpha Whether this option may be see-through.
 */
function zola_builder_sanitize_color( string $value, bool $alpha = true ): string {
	list( $color, $opacity ) = zola_builder_color_parts( $value );
	$clean = '' === zola_builder_global_color_name( $color ) ? (string) sanitize_hex_color( $color ) : $color;
	return '' === $clean || 100 === $opacity || ! $alpha ? $clean : $clean . '/' . $opacity;
}

/**
 * A stored color option as a CSS value.
 *
 * A theme color becomes its variable, so the page follows the Customizer, with
 * the color it holds right now written behind it for anywhere the theme's own
 * variables are not in scope, such as the options panel. Anything else has to
 * be a plain color, here as well as where it was stored, because these values
 * are written straight into a style attribute. A see-through color is mixed
 * with nothing by that much, so a theme color stays tied to its variable.
 */
function zola_builder_color( string $value ): string {
	list( $color, $opacity ) = zola_builder_color_parts( $value );
	$name = zola_builder_global_color_name( $color );
	$css  = '' === $name
		? (string) sanitize_hex_color( $color )
		: 'var(--zola-' . $name . ',' . zola_builder_global_colors()[ $name ]['value'] . ')';
	return '' === $css || 100 === $opacity ? $css : 'color-mix(in srgb,' . $css . ' ' . $opacity . '%,transparent)';
}

/**
 * The plain color behind a stored option, for the few places that cannot hold a
 * variable. A see-through one is given as it looks over the page's background.
 */
function zola_builder_color_hex( string $value ): string {
	list( $color, $opacity ) = zola_builder_color_parts( $value );
	$name = zola_builder_global_color_name( $color );
	$hex  = '' === $name ? (string) sanitize_hex_color( $color ) : zola_builder_global_colors()[ $name ]['value'];
	if ( '' === $hex || 100 === $opacity ) {
		return $hex;
	}
	$channels = static function ( string $one ): array {
		$one = ltrim( $one, '#' );
		return array_map( 'hexdec', str_split( 3 === strlen( $one ) ? $one[0] . $one[0] . $one[1] . $one[1] . $one[2] . $one[2] : $one, 2 ) );
	};
	$over  = $channels( zola_builder_global_colors()['paper']['value'] );
	$mixed = '#';
	foreach ( $channels( $hex ) as $i => $channel ) {
		$mixed .= sprintf( '%02x', (int) round( ( $channel * $opacity + $over[ $i ] * ( 100 - $opacity ) ) / 100 ) );
	}
	return $mixed;
}

/** The ways an element can come into view, for the animation every element has. */
function zola_builder_animation_choices(): array {
	return array(
		''      => __( 'None', 'zola' ),
		'fade'  => __( 'Fade in', 'zola' ),
		'up'    => __( 'Rise', 'zola' ),
		'down'  => __( 'Drop', 'zola' ),
		'left'  => __( 'From the left', 'zola' ),
		'right' => __( 'From the right', 'zola' ),
		'zoom'  => __( 'Zoom in', 'zola' ),
	);
}

/** The shapes an edge can be cut into, for the shapes bundle. */
function zola_builder_shape_choices(): array {
	return array(
		''         => __( 'None', 'zola' ),
		'tilt'     => __( 'Tilt', 'zola' ),
		'curve'    => __( 'Curve', 'zola' ),
		'wave'     => __( 'Wave', 'zola' ),
		'triangle' => __( 'Triangle', 'zola' ),
		'notch'    => __( 'Notch', 'zola' ),
	);
}

/**
 * The shape drawn at one edge, or nothing.
 *
 * Each path has its mass along the bottom of the box, and the shape at the top
 * is the same path turned over, so one set of paths serves both edges.
 *
 * @param array  $atts  The element's clean options.
 * @param string $where top or bottom.
 */
function zola_builder_shape( array $atts, string $where ): string {
	$paths = array(
		'tilt'     => 'M0,120 L1200,0 L1200,120 Z',
		'curve'    => 'M0,120 C300,0 900,0 1200,120 Z',
		'wave'     => 'M0,70 C200,120 400,20 600,70 C800,120 1000,20 1200,70 L1200,120 L0,120 Z',
		'triangle' => 'M0,120 L600,0 L1200,120 Z',
		'notch'    => 'M0,120 L0,24 L492,24 L600,104 L708,24 L1200,24 L1200,120 Z',
	);
	$shape = (string) ( $atts[ 'shape_' . $where ] ?? '' );
	if ( ! isset( $paths[ $shape ] ) ) {
		return '';
	}
	// The path is filled with currentColor, so one colour on the holder paints it.
	$style = zola_builder_style( zola_builder_device_vars( 'shape-h', $atts, 'shape_height' ) + array(
		'color' => '' === $atts['shape_color'] ? '#ffffff' : zola_builder_color( $atts['shape_color'] ),
	) );
	return sprintf(
		'<span class="zola-el-shape zola-el-shape--%s" aria-hidden="true"%s><svg viewBox="0 0 1200 120" preserveAspectRatio="none" focusable="false"><path d="%s" fill="currentColor"></path></svg></span>',
		esc_attr( $where ),
		zola_builder_style_attr( $style ),
		esc_attr( $paths[ $shape ] )
	);
}

/** The style of the tile that stands for a ready-made look in the options panel. */
function zola_builder_preset_style( array $atts ): string {
	return zola_builder_style( array(
		'background-color' => zola_builder_color( (string) ( $atts['bg'] ?? '' ) ),
		'color'            => zola_builder_color( (string) ( $atts['color'] ?? '' ) ),
		'border-radius'    => zola_sanitize_css_length( (string) ( $atts['radius'] ?? '' ) ),
		'border-style'     => empty( $atts['border_width'] ) ? '' : 'solid',
		'border-width'     => zola_sanitize_css_length( (string) ( $atts['border_width'] ?? '' ) ),
		'border-color'     => zola_builder_color( (string) ( $atts['border_color'] ?? '' ) ),
	) );
}

/**
 * Register one builder element.
 *
 * @param string $tag  Shortcode tag, e.g. "zola_section". Lowercase letters, numbers and underscores, with a letter
 *                     first after "zola_".
 * @param array  $args {
 *     @type string   $title      Name shown in the editor.
 *     @type string   $icon       An icon from the theme's set (inc/icons), or a Dashicon name without its prefix.
 *     @type string   $group      Heading it is listed under in the editor: layout, content, media, interactive,
 *                                navigation, dynamic or shop.
 *     @type bool     $listed     Whether the editor lists it. Off for parts such as a single tab.
 *     @type string   $needs      What the element cannot work without, when that is missing it is not listed:
 *                                "shop" (WooCommerce). The Add panel then shows it greyed out, with a note
 *                                saying what to turn on, so the site owner knows it exists.
 *     @type bool     $container  Whether it holds other elements.
 *     @type callable $render     Receives ( array $atts, string $inner, string $tag, array $node ) and escapes its
 *                                output. The values in $atts are already clean. Returns one root tag.
 *     @type array    $options    Option key => field: type, label, default, choices (value => label), min, max, and
 *                                "responsive" for a value per device, stored as key, key_t (tablet) and key_m
 *                                (mobile). "mobile" is the value phones use when none is set. Types: text, url,
 *                                color, length, sides (one to four lengths, as CSS writes padding), select,
 *                                number, toggle, image, images, class, anchor, email, textarea (plain text on
 *                                several lines), datetime (a local date
 *                                and time, YYYY-MM-DDTHH:MM, in the site's time zone), icon (a name from the
 *                                theme's icon set, see inc/icons/icons.php). Three keys change how the panel
 *                                draws the field: "control" => "buttons" shows a select as buttons in a row and
 *                                "range" shows a number as a slider; "library" on a url field adds a button that
 *                                picks a file of that kind ("video", "audio", "any", …) from the media library;
 *                                "group" puts the field in one of zola_builder_option_groups() instead of the
 *                                main list.
 *     @type array    $bundles    Names of the shared field sets this element reuses, from
 *                                zola_builder_option_bundles(). Their options come after the element's own ones,
 *                                and zola_builder_bundle_parts() turns the saved values into styles, classes and
 *                                background markup, so the renderer does not repeat them. An option of the same
 *                                key in $options overrides parts of the bundle's field, such as its default.
 *     @type string   $var_prefix Goes in front of the CSS variables those bundles emit, so a nested element does
 *                                not read an ancestor's value: "slide" gives --zb-slide-pad. Empty for bare names.
 *     @type array    $content    For leaf elements with inner content: type ("rich", "text", or "html" for markup
 *                                kept as typed by people who may post unfiltered HTML), label, target, the class
 *                                of the tag that holds it when that is not the root tag, and link, the option
 *                                whose address the words lead to when they are a link.
 *     @type array    $styles     Extra stylesheet handles the element needs.
 *     @type array    $scripts    Script handles the element needs on the page. Loaded only where it is used.
 *     @type array    $parents    Tags it may sit in; '' is the page itself. Empty means anywhere.
 *     @type array    $children   Tags it accepts. Empty means any.
 *     @type array    $preset     Starting atts, content and children for a newly added element.
 *     @type string   $help       A line shown at the top of the element's options, for what the options cannot say,
 *                                such as editing it on the page.
 *     @type bool     $drop_hint  Whether the editor frames the container as a place to drop into while it has no
 *                                children. Turn it off for one that shows enough on its own, like a form.
 *     @type bool     $loop       A container that repeats its children (Repeater, Posts Query …): the engine does not
 *                                render them, the renderer does, once per item, with zola_builder_render_items().
 *     @type callable $share      For a container that lays its children side by side (Banner Grid): gets its clean
 *                                atts and returns how many children share a row per screen (desktop, tablet,
 *                                mobile), so pictures inside are fetched for the width of one.
 *     @type array    $presets    Ready-made looks, name => array( label, atts ). The options panel shows one tile
 *                                each, drawn from the options the look sets, and a click applies them in one step.
 *                                Name the same keys in every look of an element, so switching between them leaves
 *                                nothing behind.
 * }
 */
function zola_builder_register_element( string $tag, array $args ): void {
	$args = wp_parse_args( $args, array(
		'title'      => $tag,
		'icon'       => 'block-default',
		'group'      => 'content',
		'listed'     => true,
		'needs'      => '',
		'container'  => false,
		'render'     => '__return_empty_string',
		'options'    => array(),
		'bundles'    => array(),
		'var_prefix' => '',
		'content'    => array(),
		'styles'     => array(),
		'scripts'    => array(),
		'parents'    => array(),
		'children'   => array(),
		'preset'     => array(),
		'presets'    => array(),
		'help'       => '',
		'drop_hint'  => true,
		'loop'       => false,
		'share'      => null,
	) );

	// A bundle field the element also lists is merged with that list's entry, so an element can change
	// one part of it, such as a default, without writing the whole field out again.
	$own    = $args['options'];
	$shared = zola_builder_bundle_options( $args['bundles'] );
	foreach ( $shared as $key => $field ) {
		if ( isset( $own[ $key ] ) ) {
			$shared[ $key ] = $own[ $key ] + $field;
			unset( $own[ $key ] );
		}
	}

	$options = array();
	foreach ( $own + $shared + zola_builder_common_options() as $key => $field ) {
		$options[ $key ] = $field;
		if ( ! empty( $field['responsive'] ) ) {
			foreach ( array( '_t', '_m' ) as $suffix ) {
				$options[ $key . $suffix ] = array_diff_key( $field, array( 'responsive' => 1, 'mobile' => 1 ) ) + array( 'device' => $suffix );
				$options[ $key . $suffix ]['default'] = '';
			}
		}
	}
	$args['options'] = $options;

	$store =& zola_builder_elements_store();
	$store[ $tag ] = $args;
}

/** Options every element has. They are applied to its root tag by zola_builder_apply_common(). */
function zola_builder_common_options(): array {
	$common = array(
		'mt'           => array( 'type' => 'length', 'label' => __( 'Space above', 'zola' ), 'responsive' => true ),
		'mb'           => array( 'type' => 'length', 'label' => __( 'Space below', 'zola' ), 'responsive' => true ),
		'animation'       => array( 'type' => 'select', 'label' => __( 'Animation when it scrolls into view', 'zola' ), 'choices' => zola_builder_animation_choices(), 'group' => 'motion' ),
		'animation_time'  => array( 'type' => 'number', 'label' => __( 'How long it takes (ms)', 'zola' ), 'default' => '500', 'min' => 100, 'max' => 2000, 'control' => 'range', 'group' => 'motion' ),
		'animation_delay' => array( 'type' => 'number', 'label' => __( 'Wait before it starts (ms)', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 2000, 'control' => 'range', 'group' => 'motion' ),
		'hide_desktop' => array( 'type' => 'toggle', 'label' => __( 'Hide on desktop', 'zola' ) ),
		'hide_tablet'  => array( 'type' => 'toggle', 'label' => __( 'Hide on tablet', 'zola' ) ),
		'hide_mobile'  => array( 'type' => 'toggle', 'label' => __( 'Hide on mobile', 'zola' ) ),
		'anchor'       => array( 'type' => 'anchor', 'label' => __( 'Anchor for links (#name)', 'zola' ) ),
		'class'        => array( 'type' => 'class', 'label' => __( 'CSS classes', 'zola' ) ),
		// Only the editor reads it: the element's name in the layers list.
		'layer'        => array( 'type' => 'text', 'label' => __( 'Name in the layers list', 'zola' ) ),
	);
	return array_map( static fn( array $field ): array => $field + array( 'default' => '', 'group' => 'advanced' ), $common + zola_builder_condition_options() );
}

/**
 * The options that say when an element is shown, in the "Display conditions" group.
 *
 * Read by zola_builder_conditions_met(): an element whose conditions are not met is
 * left out of the page, so nothing of it reaches the visitor. The editor always shows it.
 */
function zola_builder_condition_options(): array {
	static $options = null;
	if ( null !== $options ) {
		return $options;
	}
	$roles = array( '' => __( 'Any role', 'zola' ) );
	foreach ( wp_roles()->get_names() as $role => $name ) {
		$roles[ $role ] = translate_user_role( $name );
	}
	$options = array(
		'show_to'    => array( 'type' => 'select', 'label' => __( 'Show to', 'zola' ), 'choices' => array(
			''    => __( 'Everyone', 'zola' ),
			'in'  => __( 'Signed-in visitors', 'zola' ),
			'out' => __( 'Visitors who are not signed in', 'zola' ),
		) ),
		'show_role'  => array( 'type' => 'select', 'label' => __( 'Only this role', 'zola' ), 'choices' => $roles ),
		'show_from'  => array( 'type' => 'datetime', 'label' => __( 'Show from', 'zola' ) ),
		'show_until' => array( 'type' => 'datetime', 'label' => __( 'Show until', 'zola' ) ),
	);
	$languages = zola_builder_condition_languages();
	if ( $languages ) {
		$options['show_lang'] = array( 'type' => 'select', 'label' => __( 'Only in this language', 'zola' ), 'choices' => array( '' => __( 'Every language', 'zola' ) ) + $languages );
	}
	$options = array_map( static fn( array $field ): array => $field + array( 'group' => 'conditions' ), $options );
	return $options;
}

/** The site's languages (code => name) when a translation plugin offers them, else an empty list. */
function zola_builder_condition_languages(): array {
	if ( ! function_exists( 'pll_languages_list' ) ) {
		return array();
	}
	$codes = (array) pll_languages_list( array( 'fields' => 'slug' ) );
	$names = (array) pll_languages_list( array( 'fields' => 'name' ) );
	return count( $codes ) === count( $names ) ? array_combine( array_map( 'strval', $codes ), array_map( 'strval', $names ) ) : array();
}

/** The keys of the display conditions, which the editor marks in the layers list. */
function zola_builder_condition_keys(): array {
	return array( 'show_to', 'show_role', 'show_from', 'show_until', 'show_lang' );
}

/**
 * Whether an element's display conditions allow it on this request.
 *
 * Dates are the site's time, compared as written (YYYY-MM-DDTHH:MM), so "until" ends the
 * minute it names. A role implies a signed-in visitor. Filter zola_builder_conditions_met
 * to add conditions of your own.
 *
 * @param array $atts The element's clean atts.
 */
function zola_builder_conditions_met( array $atts ): bool {
	$to   = (string) ( $atts['show_to'] ?? '' );
	$role = (string) ( $atts['show_role'] ?? '' );
	$from = (string) ( $atts['show_from'] ?? '' );
	$end  = (string) ( $atts['show_until'] ?? '' );
	$lang = (string) ( $atts['show_lang'] ?? '' );
	$met  = true;

	if ( ( 'in' === $to || '' !== $role ) && ! is_user_logged_in() ) {
		$met = false;
	} elseif ( 'out' === $to && is_user_logged_in() ) {
		$met = false;
	} elseif ( '' !== $role && ! in_array( $role, (array) wp_get_current_user()->roles, true ) ) {
		$met = false;
	}
	if ( $met && ( '' !== $from || '' !== $end ) ) {
		$now = current_datetime()->format( 'Y-m-d\TH:i' );
		$met = ( '' === $from || $now >= $from ) && ( '' === $end || $now < $end );
	}
	if ( $met && '' !== $lang && function_exists( 'pll_current_language' ) ) {
		$met = pll_current_language( 'slug' ) === $lang;
	}

	/**
	 * Filters whether an element is shown on this request.
	 *
	 * @param bool  $met  Whether the element's own conditions are met.
	 * @param array $atts The element's clean atts.
	 */
	return (bool) apply_filters( 'zola_builder_conditions_met', $met, $atts );
}

/**
 * The shared field sets an element can reuse by naming them in "bundles".
 *
 * Each set is a group of options that several elements need in the same shape:
 * naming it gives the element the fields, their cleaning, and the styles and
 * markup they stand for, instead of every renderer writing them out again.
 */
function zola_builder_option_bundles(): array {
	$colors = array(
		'bg'    => array( 'type' => 'color', 'label' => __( 'Background', 'zola' ) ),
		'color' => array( 'type' => 'color', 'label' => __( 'Text color', 'zola' ) ),
	);
	$behind = array( 'group' => 'background' );
	return array(
		// A background colour and text colour.
		'colors'     => $colors,
		// The same, plus an image behind the content with a colour over it.
		'background' => $colors + array(
			'bg_image'        => array( 'type' => 'image', 'label' => __( 'Background image', 'zola' ) ) + $behind,
			// The overlay's opacity is an option of its own, below.
			'overlay'         => array( 'type' => 'color', 'alpha' => false, 'label' => __( 'Overlay color', 'zola' ) ) + $behind,
			'overlay_opacity' => array( 'type' => 'number', 'label' => __( 'Overlay opacity (0-100)', 'zola' ), 'default' => '0', 'min' => 0, 'max' => 100, 'control' => 'range' ) + $behind,
		),
		// Room inside the element and how short it may get.
		'spacing'    => array(
			'padding'    => array( 'type' => 'sides', 'label' => __( 'Padding', 'zola' ), 'responsive' => true ),
			'min_height' => array( 'type' => 'length', 'label' => __( 'Minimum height', 'zola' ), 'responsive' => true ),
		),
		// Corners and a border around the element.
		'box'        => array(
			'radius'       => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ), 'group' => 'border' ),
			'border_width' => array( 'type' => 'length', 'label' => __( 'Border width', 'zola' ), 'group' => 'border' ),
			'border_color' => array( 'type' => 'color', 'label' => __( 'Border color', 'zola' ), 'group' => 'border' ),
		),
		// A shape cut into the top or bottom edge.
		'shapes'     => array(
			'shape_top'    => array( 'type' => 'select', 'label' => __( 'Shape at the top', 'zola' ), 'choices' => zola_builder_shape_choices(), 'group' => 'shape' ),
			'shape_bottom' => array( 'type' => 'select', 'label' => __( 'Shape at the bottom', 'zola' ), 'choices' => zola_builder_shape_choices(), 'group' => 'shape' ),
			'shape_color'  => array( 'type' => 'color', 'label' => __( 'Shape color', 'zola' ), 'group' => 'shape' ),
			'shape_height' => array( 'type' => 'length', 'label' => __( 'Shape height', 'zola' ), 'responsive' => true, 'group' => 'shape' ),
		),
		// How the element's own text is set.
		'typography' => array(
			'align' => array( 'type' => 'select', 'label' => __( 'Align', 'zola' ), 'choices' => zola_builder_choices( 'align_or_default' ), 'responsive' => true, 'control' => 'buttons' ),
			'size'  => array( 'type' => 'length', 'label' => __( 'Text size', 'zola' ), 'responsive' => true ),
			'color' => $colors['color'],
		),
	);
}

/**
 * The headings the options panel puts its collapsible groups under.
 *
 * A field with 'group' => <name> is shown inside that group instead of the
 * main list. Groups appear in the order given here, after the ungrouped
 * fields, and a group with no fields is not shown at all.
 */
function zola_builder_option_groups(): array {
	return array(
		'background' => __( 'Background image', 'zola' ),
		'shape'      => __( 'Shape at the edges', 'zola' ),
		'motion'     => __( 'Animation', 'zola' ),
		'border'     => __( 'Border and corners', 'zola' ),
		'links'      => __( 'Links', 'zola' ),
		'networks'   => __( 'Networks', 'zola' ),
		'advanced'   => __( 'Spacing, visibility and more', 'zola' ),
		'conditions' => __( 'Display conditions', 'zola' ),
	);
}

/** The options of the named bundles, in the order the bundles are named. Unknown names are ignored. */
function zola_builder_bundle_options( array $names ): array {
	$bundles = zola_builder_option_bundles();
	$options = array();
	foreach ( $names as $name ) {
		$options += $bundles[ $name ] ?? array();
	}
	return $options;
}

/**
 * What an element's bundles put on its root tag.
 *
 * Returns the style pairs for zola_builder_style(), the classes to add to the
 * root tag, and the background markup that goes first inside it. A renderer
 * adds its own pairs and classes to these.
 *
 * @param string $tag  The element's shortcode tag.
 * @param array  $atts Its clean options.
 * @return array{style: array, class: string, media: string}
 */
function zola_builder_bundle_parts( string $tag, array $atts ): array {
	$element = zola_builder_get_element( $tag );
	$prefix  = '' === (string) ( $element['var_prefix'] ?? '' ) ? '' : $element['var_prefix'] . '-';
	$parts   = array( 'style' => array(), 'class' => '', 'media' => '' );

	foreach ( (array) ( $element['bundles'] ?? array() ) as $name ) {
		switch ( $name ) {
			case 'colors':
			case 'background':
				$parts['style'] += array(
					'background-color' => zola_builder_color( $atts['bg'] ),
					'color'            => zola_builder_color( $atts['color'] ),
				);
				if ( '' !== $atts['color'] ) {
					$parts['class'] .= ' zola-el-colored';
				}
				if ( 'background' === $name ) {
					$parts['media'] = zola_builder_background( $atts['bg_image'], $atts['overlay'], $atts['overlay_opacity'] );
					if ( '' !== $parts['media'] ) {
						// Section becomes zola-el-section--media, slide zola-el-slide--media.
						$parts['class'] .= ' zola-el-' . str_replace( '_', '-', substr( $tag, 5 ) ) . '--media';
					}
				}
				break;
			case 'shapes':
				$shapes = zola_builder_shape( $atts, 'top' ) . zola_builder_shape( $atts, 'bottom' );
				if ( '' !== $shapes ) {
					$parts['media'] .= $shapes;
					// Section becomes zola-el-section--shaped, so it can hold the shapes in place.
					$parts['class'] .= ' zola-el-' . str_replace( '_', '-', substr( $tag, 5 ) ) . '--shaped';
				}
				break;
			case 'spacing':
				$parts['style'] += zola_builder_device_vars( $prefix . 'pad', $atts, 'padding' )
					+ zola_builder_device_vars( $prefix . 'min', $atts, 'min_height' );
				break;
			case 'box':
				$parts['style'] += array(
					'border-radius' => $atts['radius'],
					'border-style'  => '' === $atts['border_width'] ? '' : 'solid',
					'border-width'  => $atts['border_width'],
					'border-color'  => zola_builder_color( $atts['border_color'] ),
				);
				break;
			case 'typography':
				$parts['style'] += zola_builder_device_vars( 'align', $atts, 'align' )
					+ zola_builder_device_vars( 'size', $atts, 'size' )
					+ array( 'color' => zola_builder_color( $atts['color'] ) );
				// A class per device that has its own text size; the others keep the theme's.
				foreach ( array( '', '_t', '_m' ) as $suffix ) {
					$parts['class'] .= '' === $atts[ 'size' . $suffix ] ? '' : ' zola-size' . str_replace( '_', '-', $suffix );
				}
				if ( '' !== $atts['color'] ) {
					$parts['class'] .= ' zola-el-colored';
				}
				break;
		}
	}
	return $parts;
}

/** All registered elements. */
function zola_builder_get_elements(): array {
	return zola_builder_elements_store();
}

/** One element definition, or null. */
function zola_builder_get_element( string $tag ): ?array {
	$store = zola_builder_elements_store();
	return $store[ $tag ] ?? null;
}

/** Fill defaults from the schema, keep only known keys and clean every value. */
function zola_builder_parse_atts( array $options, $atts ): array {
	$parsed = array();
	foreach ( $options as $key => $field ) {
		$parsed[ $key ] = is_array( $atts ) && isset( $atts[ $key ] )
			? zola_builder_sanitize_value( $field, $atts[ $key ] )
			: (string) ( $field['default'] ?? '' );
	}
	return $parsed;
}

/**
 * Render a registered element from its shortcode.
 *
 * Page content is rendered by zola_builder_extract_elements(); this covers
 * builder shortcodes used anywhere else that runs do_shortcode().
 */
function zola_builder_render_element( $atts, $content, $tag ): string {
	$tag     = (string) $tag;
	$content = (string) $content;
	$element = zola_builder_get_element( $tag );
	if ( ! $element ) {
		return '';
	}
	$node = zola_builder_node( $tag, zola_builder_decode_atts( $atts ) );
	if ( $element['container'] ) {
		$node['children'] = zola_builder_drop_blank_nodes( zola_builder_parse_shortcodes( $content ) );
	} else {
		$node['content'] = zola_builder_decode_content( $tag, $content );
	}
	return zola_builder_render_node( $node );
}

/** Bind every registered element to its shortcode. */
function zola_builder_register_shortcodes(): void {
	foreach ( array_keys( zola_builder_get_elements() ) as $tag ) {
		add_shortcode( $tag, 'zola_builder_render_element' );
	}
}
add_action( 'init', 'zola_builder_register_shortcodes', 20 );

/**
 * Register the front-end styles, and load them in the head on pages that use
 * builder elements. Elements rendered anywhere else load them on demand.
 */
function zola_builder_enqueue_styles(): void {
	$file = '/assets/css/builder/content.css';
	wp_register_style( 'zola-builder', ZOLA_URI . $file, array( 'zola-components' ), (string) filemtime( ZOLA_DIR . $file ) );
	if ( is_singular() ) {
		zola_builder_enqueue_used( (string) get_queried_object()->post_content );
	}
	$footer = function_exists( 'zola_footer_block_id' ) ? zola_footer_block_id() : 0;
	if ( $footer ) {
		zola_builder_enqueue_used( (string) get_post_field( 'post_content', $footer ) );
	}
}
add_action( 'wp_enqueue_scripts', 'zola_builder_enqueue_styles' );

/** Enqueue what the elements in this content need. */
function zola_builder_enqueue_used( string $content ): void {
	foreach ( array_unique( zola_builder_used_elements( $content ) ) as $tag ) {
		zola_builder_enqueue_element( zola_builder_get_element( $tag ) );
	}
}

/** Enqueue the styles of one element. */
function zola_builder_enqueue_element( array $element ): void {
	wp_enqueue_style( 'zola-builder' );
	foreach ( $element['styles'] as $handle ) {
		wp_enqueue_style( $handle );
	}
	foreach ( $element['scripts'] ?? array() as $handle ) {
		wp_enqueue_script( $handle );
	}
}

/** The "--zb-name" variables for a per-device option, for zola_builder_style(). */
function zola_builder_device_vars( string $name, array $atts, string $key ): array {
	return array(
		'--zb-' . $name        => $atts[ $key ],
		'--zb-' . $name . '-t' => $atts[ $key . '_t' ],
		'--zb-' . $name . '-m' => $atts[ $key . '_m' ],
	);
}

/** Build an inline style string from "prop => value" pairs, skipping empties. */
function zola_builder_style( array $pairs ): string {
	$style = '';
	foreach ( $pairs as $prop => $value ) {
		if ( '' !== $value && null !== $value ) {
			$style .= $prop . ':' . $value . ';';
		}
	}
	return $style;
}

/** Wrap an inline style string as an attribute, or return nothing. */
function zola_builder_style_attr( string $style ): string {
	return '' === $style ? '' : ' style="' . esc_attr( $style ) . '"';
}

/**
 * The picture behind an element with the background bundle, and the overlay
 * on top of it. Nothing without a picture: an overlay alone is just a color.
 */
function zola_builder_background( string $image_id, string $overlay, string $opacity ): string {
	$id    = absint( $image_id );
	$image = $id && wp_attachment_is_image( $id ) ? (string) wp_get_attachment_image( $id, 'full', false, array(
		'class' => 'zola-el-bg__image',
		'alt'   => '',
		'sizes' => '100vw',
	) ) : '';
	if ( '' === $image ) {
		return '';
	}
	$opacity = min( 100, max( 0, (int) $opacity ) );
	if ( $opacity ) {
		$color  = zola_builder_color( $overlay );
		$image .= '<span class="zola-el-bg__overlay"' . zola_builder_style_attr( zola_builder_style( array(
			'background-color' => '' === $color ? '#000000' : $color,
			'opacity'          => (string) ( $opacity / 100 ),
		) ) ) . '></span>';
	}
	return '<div class="zola-el-bg" aria-hidden="true">' . $image . '</div>';
}

/** Accept a single non-negative CSS length, or return an empty string. */
function zola_sanitize_css_length( mixed $value ): string {
	$value = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
	if ( '0' === $value ) {
		return '0px';
	}
	return 1 === preg_match( '/^\d{1,4}(?:\.\d{1,3})?(?:px|em|rem|%|vw|vh|svh)$/D', $value ) ? $value : '';
}

/**
 * Clean one to four CSS lengths given as one value, the way padding is written:
 * "16px", "16px 24px", or all four sides in the order top right bottom left.
 * Anything that is not a length makes the whole value invalid.
 */
function zola_sanitize_css_sides( mixed $value ): string {
	$parts = preg_split( '/\s+/', is_scalar( $value ) ? trim( (string) $value ) : '', -1, PREG_SPLIT_NO_EMPTY );
	if ( ! $parts || count( $parts ) > 4 ) {
		return '';
	}
	foreach ( $parts as $i => $part ) {
		$parts[ $i ] = zola_sanitize_css_length( $part );
		if ( '' === $parts[ $i ] ) {
			return '';
		}
	}
	return implode( ' ', $parts );
}

require_once ZOLA_DIR . '/inc/builder/language.php';
require_once ZOLA_DIR . '/inc/builder/markup.php';
require_once ZOLA_DIR . '/inc/builder/content.php';
require_once ZOLA_DIR . '/inc/builder/dynamic.php';
require_once ZOLA_DIR . '/inc/builder/site-templates.php';
require_once ZOLA_DIR . '/inc/builder/navigation.php';
require_once ZOLA_DIR . '/inc/builder/shop.php';
require_once ZOLA_DIR . '/inc/builder/elements.php';
require_once ZOLA_DIR . '/inc/builder/messages.php';
require_once ZOLA_DIR . '/inc/builder/templates.php';
require_once ZOLA_DIR . '/inc/builder/styles.php';
require_once ZOLA_DIR . '/inc/builder/admin.php';
require_once ZOLA_DIR . '/inc/builder/rest.php';
