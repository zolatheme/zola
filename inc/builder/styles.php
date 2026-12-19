<?php
/**
 * Site styles in Zola Builder: the theme's colors, fonts, widths and button
 * corners, changed from the editor's side panel with the page showing the
 * result as they change, and saved as the same theme mods the Customizer sets.
 *
 * Only people who may change the Customizer (edit_theme_options) see the panel
 * or may save it, through POST zola/v1/builder/styles. Every value is cleaned
 * as the Customizer cleans it; keys not listed here are never written.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings the panel offers, in order: key => field.
 *
 * A field has a label, a group (colors, text, shape), a type (color, select,
 * number), its default, choices or limits, and either the CSS variables the page
 * shows it with while it is changed (vars, with unit) or reload => true for one the
 * page can only show once saved (the fonts).
 */
function zola_builder_style_fields(): array {
	$fields = array();
	$vars   = array(
		'accent'    => array( '--zola-accent' ),
		'secondary' => array( '--zola-secondary' ),
		'text'      => array( '--zola-text' ),
		'headline'  => array( '--zola-headline' ),
		'ink'       => array( '--zola-ink', '--zola-dark-bg' ),
		'paper'     => array( '--zola-paper' ),
		'divider'   => array( '--zola-divider', '--zola-border' ),
		'success'   => array( '--zola-success' ),
		'alert'     => array( '--zola-alert' ),
	);
	$colors = array(
		'accent'    => array( 'zola_accent_color', '#2563eb' ),
		'secondary' => array( 'zola_secondary_color', '#202124' ),
		'text'      => array( 'zola_text_color', '#202126' ),
		'headline'  => array( 'zola_headline_color', '#202126' ),
		'ink'       => array( 'zola_ink_color', '#202124' ),
		'paper'     => array( 'zola_paper_color', '#ffffff' ),
		'divider'   => array( 'zola_divider_color', '#dcdcde' ),
		'success'   => array( 'zola_success_color', '#198754' ),
		'alert'     => array( 'zola_alert_color', '#dc3545' ),
	);
	$labels = zola_builder_global_colors();
	foreach ( $colors as $name => $color ) {
		$fields[ $color[0] ] = array(
			'label'   => $labels[ $name ]['label'],
			'group'   => 'colors',
			'type'    => 'color',
			'default' => $color[1],
			'vars'    => $vars[ $name ],
			'color'   => $name,
		);
	}
	$fonts = zola_typography_font_choices();
	$fields['zola_font_family'] = array(
		'label'   => __( 'Text font', 'zola' ),
		'group'   => 'text',
		'type'    => 'select',
		'default' => 'sans',
		'choices' => $fonts,
		'reload'  => true,
	);
	$fields['zola_typography_headlines_font_family'] = array(
		'label'   => __( 'Heading font', 'zola' ),
		'group'   => 'text',
		'type'    => 'select',
		'default' => 'base',
		'choices' => zola_typography_font_choices( true ),
		'reload'  => true,
	);
	$fields['zola_typography_base_font_size'] = array(
		'label'   => __( 'Text size (%)', 'zola' ),
		'group'   => 'text',
		'type'    => 'number',
		'default' => 100,
		'min'     => 75,
		'max'     => 150,
		'reload'  => true,
	);
	$fields['zola_button_radius'] = array(
		'label'   => __( 'Button corners (px)', 'zola' ),
		'group'   => 'shape',
		'type'    => 'number',
		'default' => 3,
		'min'     => 0,
		'max'     => 20,
		'vars'    => array( '--zola-button-radius' ),
		'unit'    => 'px',
	);
	$fields['zola_site_width'] = array(
		'label'   => __( 'Site width (px)', 'zola' ),
		'group'   => 'shape',
		'type'    => 'number',
		'default' => 1320,
		'min'     => 960,
		'max'     => 1680,
		'step'    => 40,
		'vars'    => array( '--zola-wrap' ),
		'unit'    => 'px',
	);
	$fields['zola_content_width'] = array(
		'label'   => __( 'Reading width (px)', 'zola' ),
		'group'   => 'shape',
		'type'    => 'number',
		'default' => 780,
		'min'     => 560,
		'max'     => 1100,
		'step'    => 20,
		'vars'    => array( '--zola-content-width' ),
		'unit'    => 'px',
	);

	/**
	 * Filters the site styles the editor offers. Each key must be a theme mod.
	 *
	 * @param array $fields key => field.
	 */
	return (array) apply_filters( 'zola_builder_style_fields', $fields );
}

/**
 * Clean one value as the Customizer would. Null for a value that cannot be kept.
 *
 * @param array $field The field.
 * @param mixed $value What was sent.
 */
function zola_builder_style_clean( array $field, $value ): string|int|null {
	if ( ! is_scalar( $value ) ) {
		return null;
	}
	$value = trim( (string) $value );
	switch ( $field['type'] ) {
		case 'color':
			$color = sanitize_hex_color( $value );
			return $color ? $color : null;
		case 'select':
			return array_key_exists( $value, $field['choices'] ) ? $value : null;
		case 'number':
			return is_numeric( $value ) ? max( (int) $field['min'], min( (int) $field['max'], (int) $value ) ) : null;
	}
	return null;
}

/** The fields with their stored values, for the editor. */
function zola_builder_styles_for_ui(): array {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return array();
	}
	$groups = array(
		'colors' => __( 'Colors', 'zola' ),
		'text'   => __( 'Text', 'zola' ),
		'shape'  => __( 'Widths and corners', 'zola' ),
	);
	$fields = array();
	foreach ( zola_builder_style_fields() as $key => $field ) {
		$stored  = zola_builder_style_clean( $field, get_theme_mod( $key, $field['default'] ) );
		$choices = array();
		foreach ( (array) ( $field['choices'] ?? array() ) as $value => $label ) {
			$choices[] = array( 'value' => (string) $value, 'label' => $label );
		}
		$fields[] = array(
			'key'     => $key,
			'label'   => $field['label'],
			'group'   => $field['group'],
			'type'    => $field['type'],
			'value'   => (string) ( null === $stored ? $field['default'] : $stored ),
			'default' => (string) $field['default'],
			'choices' => $choices,
			'min'     => $field['min'] ?? null,
			'max'     => $field['max'] ?? null,
			'step'    => $field['step'] ?? 1,
			'vars'    => $field['vars'] ?? array(),
			'unit'    => $field['unit'] ?? '',
			'reload'  => ! empty( $field['reload'] ),
			'color'   => $field['color'] ?? '',
		);
	}
	return array(
		'fields'     => $fields,
		'groups'     => $groups,
		'customizer' => admin_url( 'customize.php?autofocus[panel]=zola_style' ),
	);
}

/** The route that saves the site styles. */
function zola_builder_register_styles_route(): void {
	register_rest_route( 'zola/v1', '/builder/styles', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => static fn(): bool => current_user_can( 'edit_theme_options' ),
		'callback'            => 'zola_builder_save_styles',
		'args'                => array(
			'values' => array(
				'type'     => 'object',
				'required' => true,
			),
		),
	) );
}
add_action( 'rest_api_init', 'zola_builder_register_styles_route' );

/**
 * Save the values sent for known fields; anything else is ignored. Gives back every value as stored.
 *
 * @param WP_REST_Request $request The request.
 */
function zola_builder_save_styles( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$sent   = (array) $request['values'];
	$fields = zola_builder_style_fields();
	$fonts  = false;
	foreach ( $sent as $key => $value ) {
		if ( ! isset( $fields[ $key ] ) ) {
			continue;
		}
		$clean = zola_builder_style_clean( $fields[ $key ], $value );
		if ( null === $clean ) {
			/* translators: %s: the name of a setting. */
			return new WP_Error( 'zola_style_invalid', sprintf( __( 'This value cannot be used for “%s”.', 'zola' ), $fields[ $key ]['label'] ), array( 'status' => 400 ) );
		}
		if ( (string) get_theme_mod( $key, $fields[ $key ]['default'] ) !== (string) $clean ) {
			set_theme_mod( $key, $clean );
			$fonts = $fonts || ! empty( $fields[ $key ]['reload'] );
		}
	}
	if ( $fonts ) {
		// The fonts' CSS is kept for a day: make it again.
		delete_transient( 'zola_typography_inline_css' );
	}
	$values = array();
	foreach ( zola_builder_styles_for_ui()['fields'] ?? array() as $field ) {
		$values[ $field['key'] ] = $field['value'];
	}
	return new WP_REST_Response( array( 'values' => $values ) );
}
