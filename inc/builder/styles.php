<?php
/**
 * Site styles in Zola Builder: the Styles panel, where the colors, the fonts
 * and everything in zola_style_fields() are set, the site's own CSS is written
 * and each element gets the values it starts from.
 *
 * The panel sends what has changed. The server cleans it and gives back the CSS
 * the page would have (preview) or keeps it as theme mods (save), so the page
 * in the editor shows the same CSS that visitors get later.
 *
 * Only people who may change the Customizer (edit_theme_options) see the panel
 * or may use its route; the CSS needs edit_css as well. What is not listed here
 * is never written.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- the values elements start from ---------- */

/**
 * Whether the site can set the value an option starts from: how an element
 * looks, not what it says or when it is shown.
 */
function zola_builder_takes_default( string $key, array $field ): bool {
	return in_array( $field['type'] ?? 'text', array( 'color', 'length', 'sides', 'select', 'number', 'toggle', 'icon' ), true )
		&& ! in_array( $field['group'] ?? '', array( 'conditions', 'place' ), true )
		&& ! str_starts_with( $key, 'hide_' );
}

/**
 * Clean the values elements start from: tag => option => value, only for
 * options that take one and only values that are not the element's own.
 */
function zola_builder_clean_defaults( array $sent ): array {
	$clean = array();
	foreach ( zola_builder_get_elements() as $tag => $element ) {
		foreach ( (array) ( $sent[ $tag ] ?? array() ) as $key => $value ) {
			$field = $element['options'][ $key ] ?? null;
			if ( ! $field || ! zola_builder_takes_default( (string) $key, $field ) ) {
				continue;
			}
			$field['default'] = $field['original'] ?? $field['default'] ?? '';
			$value            = zola_builder_sanitize_value( $field, $value );
			if ( $value !== (string) $field['default'] ) {
				$clean[ $tag ][ $key ] = $value;
			}
		}
	}
	return $clean;
}

/** Give an element's options the values the site wants them to start from. The element's own stay under "original". */
function zola_builder_site_defaults( string $tag, array $options ): array {
	$set = get_theme_mod( 'zola_element_defaults', array() );
	foreach ( is_array( $set ) && is_array( $set[ $tag ] ?? null ) ? $set[ $tag ] : array() as $key => $value ) {
		if ( isset( $options[ $key ] ) && zola_builder_takes_default( $key, $options[ $key ] ) ) {
			$own                         = (string) ( $options[ $key ]['default'] ?? '' );
			$options[ $key ]['default']  = zola_builder_sanitize_value( $options[ $key ], $value );
			$options[ $key ]['original'] = $own;
		}
	}
	return $options;
}

/* ---------- what the panel gets ---------- */

/** Everything the panel shows, for someone who may change it; else nothing. */
function zola_builder_styles_for_ui(): array {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return array();
	}
	$screens = array();
	foreach ( zola_style_screens() as $name => $screen ) {
		if ( 'css' !== $name || current_user_can( 'edit_css' ) ) {
			$screens[] = array( 'name' => $name ) + $screen;
		}
	}

	$fields = array();
	$values = array();
	$now    = zola_style_values();
	foreach ( zola_style_fields() as $key => $field ) {
		foreach ( zola_style_keys( $key, $field ) as $name => $end ) {
			if ( $now[ $name ] !== (string) $field['default'] ) {
				$values[ $name ] = $now[ $name ];
			}
		}
		$choices = array();
		foreach ( $field['choices'] as $value => $label ) {
			$choices[] = array( 'value' => (string) $value, 'label' => $label );
		}
		// Shown before the server answers, where the value goes into one variable as it is.
		$live     = $field['css'][':root'] ?? array();
		$fields[] = array(
			'key'        => $key,
			'screen'     => $field['screen'],
			'type'       => $field['type'],
			'label'      => $field['label'],
			'default'    => (string) $field['default'],
			'choices'    => $choices,
			'live'       => $field['responsive'] ? array() : (array) $live,
			'needs'      => (object) $field['needs'],
		) + array_intersect_key( $field, array_flip( array( 'heading', 'help', 'placeholder', 'responsive', 'gradient', 'plain', 'unit', 'min', 'max', 'step', 'color' ) ) );
	}

	$css = array();
	foreach ( current_user_can( 'edit_css' ) ? zola_custom_css_parts() : array() as $mod => $part ) {
		$css[] = array( 'key' => $mod, 'value' => zola_sanitize_custom_css( get_theme_mod( $mod, '' ) ) ) + $part;
	}

	$palette = zola_palette();
	return array(
		'screens'    => $screens,
		'fields'     => $fields,
		'values'     => (object) $values,
		'palette'    => array(
			'dark'      => (object) $palette['dark'],
			'on'        => (object) $palette['on'],
			'custom'    => array_values( $palette['custom'] ),
			'gradients' => array_values( zola_palette_gradients() ),
		),
		'css'        => $css,
		'defaults'   => (object) zola_builder_clean_defaults( (array) get_theme_mod( 'zola_element_defaults', array() ) ),
		'colors'     => zola_builder_colors_for_ui(),
		'customizer' => admin_url( 'customize.php?autofocus[panel]=zola_style' ),
		'fonts'      => current_user_can( 'edit_theme_options' ) && post_type_exists( 'wp_font_family' ) ? admin_url( 'font-library.php' ) : '',
	);
}

/* ---------- what the panel sends ---------- */

/**
 * What was sent as the theme mods it stands for: name => value, an empty list
 * or string for one that goes. An error names the first value that cannot be used.
 *
 * @param array $sent Any of values, palette, css and defaults.
 */
function zola_builder_read_styles( array $sent ): array|WP_Error {
	$mods = array();
	if ( is_array( $sent['palette'] ?? null ) ) {
		$mods['zola_palette'] = zola_palette_ready( $sent['palette'] );
	}
	// The other values may name a color that comes with them.
	return zola_with_theme_mods( $mods, static function () use ( $mods, $sent ): array|WP_Error {
		$values = (array) ( $sent['values'] ?? array() );
		$styles = (array) get_theme_mod( 'zola_styles', array() );
		foreach ( zola_style_fields() as $key => $field ) {
			foreach ( array_intersect_key( $values, zola_style_keys( $key, $field ) ) as $name => $value ) {
				$clean = zola_style_clean( $field, $value );
				if ( null === $clean ) {
					/* translators: %s: the name of a setting. */
					return new WP_Error( 'zola_style_invalid', sprintf( __( 'This value cannot be used for “%s”.', 'zola' ), $field['label'] ), array( 'status' => 400 ) );
				}
				if ( $field['mod'] ) {
					$mods[ $name ] = 'number' === $field['type'] ? (int) $clean : $clean;
				} else {
					$styles[ $name ]     = $clean === (string) $field['default'] ? '' : $clean;
					$mods['zola_styles'] = array_filter( $styles, static fn( $one ): bool => '' !== $one );
				}
			}
		}
		if ( current_user_can( 'edit_css' ) ) {
			foreach ( array_intersect_key( (array) ( $sent['css'] ?? array() ), zola_custom_css_parts() ) as $mod => $css ) {
				$mods[ $mod ] = zola_sanitize_custom_css( $css );
				if ( '' === $mods[ $mod ] && '' !== $css ) {
					return new WP_Error( 'zola_style_invalid', __( 'The CSS cannot hold HTML tags.', 'zola' ), array( 'status' => 400 ) );
				}
			}
		}
		if ( is_array( $sent['defaults'] ?? null ) ) {
			$mods['zola_element_defaults'] = zola_builder_clean_defaults( $sent['defaults'] );
		}
		return $mods;
	} );
}

/** The style elements of the page that hold the site styles: id => CSS, as visitors get them. */
function zola_builder_styles_css(): array {
	return array(
		'zola-components-inline-css' => zola_inline_css( true ),
		'zola-site-styles'           => zola_style_css(),
	);
}

/** The route of the panel: what the page would look like, or keep it. */
function zola_builder_register_styles_route(): void {
	register_rest_route( 'zola/v1', '/builder/styles', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => static fn(): bool => current_user_can( 'edit_theme_options' ),
		'callback'            => 'zola_builder_rest_styles',
		'args'                => array(
			'styles' => array( 'type' => 'object', 'required' => true ),
			'save'   => array( 'type' => 'boolean', 'default' => false ),
		),
	) );
}
add_action( 'rest_api_init', 'zola_builder_register_styles_route' );

/** Answer with the CSS and colors the styles sent would give, and keep them when asked to. */
function zola_builder_rest_styles( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$mods = zola_builder_read_styles( $request['styles'] );
	if ( is_wp_error( $mods ) ) {
		return $mods;
	}
	$shown = static fn(): array => array(
		'css'    => zola_builder_styles_css(),
		'colors' => zola_builder_colors_for_ui(),
		'boxed'  => zola_is_boxed_layout(),
	);
	if ( ! $request['save'] ) {
		return new WP_REST_Response( zola_with_theme_mods( $mods, $shown ) );
	}
	foreach ( $mods as $name => $value ) {
		if ( '' === $value || array() === $value ) {
			remove_theme_mod( $name );
		} else {
			set_theme_mod( $name, $value );
		}
	}
	return new WP_REST_Response( $shown() + array( 'styles' => zola_builder_styles_for_ui() ) );
}
