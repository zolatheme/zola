<?php
/**
 * Site styles: how text, headings, links, buttons, form fields, widths,
 * spacing, corners, shadows and motion look on the whole site. They are set in
 * Zola Builder's Styles panel (inc/builder/styles.php).
 *
 * One list says what can be set and which CSS each setting stands for. The page
 * prints that CSS from it, and the editor builds the same CSS from the same
 * list while a setting is changed, so what is shown there is what is printed.
 *
 * A setting with 'mod' is a theme mod of its own, which the Customizer may set
 * too. The others are kept together in the theme mod zola_styles, only while
 * they differ from their default, so a site that sets nothing prints nothing.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The screens of the Styles panel: name => label and icon. The colors, CSS and element screens are drawn by the editor. */
function zola_style_screens(): array {
	return array(
		'colors'   => array( 'label' => __( 'Colors', 'zola' ), 'icon' => 'palette' ),
		'text'     => array( 'label' => __( 'Text and fonts', 'zola' ), 'icon' => 'typography' ),
		'headings' => array( 'label' => __( 'Headings', 'zola' ), 'icon' => 'heading' ),
		'links'    => array( 'label' => __( 'Links', 'zola' ), 'icon' => 'link' ),
		'buttons'  => array( 'label' => __( 'Buttons', 'zola' ), 'icon' => 'hand-click' ),
		'forms'    => array( 'label' => __( 'Form fields', 'zola' ), 'icon' => 'forms' ),
		'layout'   => array( 'label' => __( 'Layout and spacing', 'zola' ), 'icon' => 'layout-columns' ),
		'shapes'   => array( 'label' => __( 'Corners and shadows', 'zola' ), 'icon' => 'box-multiple' ),
		'motion'   => array( 'label' => __( 'Motion', 'zola' ), 'icon' => 'player-play' ),
		'css'      => array( 'label' => __( 'CSS', 'zola' ), 'icon' => 'code' ),
		'elements' => array( 'label' => __( 'Elements', 'zola' ), 'icon' => 'components' ),
	);
}

/** The shadows of the theme, soft to strong. They are printed as variables in theme.css; these name them. */
function zola_style_shadows(): array {
	$shadows = array();
	foreach ( zola_builder_shadow_choices() as $name => $label ) {
		// "None" as a shadow that shows nothing: the CSS lists it beside others.
		$shadows[ '' === $name ? '0 0 #0000' : 'var(--zola-shadow-' . $name . ')' ] = $label;
	}
	return $shadows;
}

/**
 * Everything that can be set: key => field.
 *
 * A field has a screen, a label, a type (color, select, number, length, toggle,
 * image) and its default, and may have:
 *
 *   heading     starts a group with this name
 *   help        a line under it
 *   mod         true when it is a theme mod of its own
 *   responsive  a value per screen size, as key, key_t and key_m
 *   css         selector => the property (or properties) its value goes into
 *   unit        written after the value
 *   placeholder what the theme uses while nothing is set
 *   when        value => CSS printed while it has that value
 *   gradient    a color that may be a gradient
 *   plain       a color that is a hex and nothing else, as the Customizer keeps it
 *   letters     the field with the text color on it: without one, the text that reads best
 *   needs       field => value: only offered while that field has it
 */
function zola_style_fields(): array {
	$fields  = array();
	$default = array( '' => __( 'Default', 'zola' ) );
	$weights = $default + zola_font_weights();
	$letters = $default + zola_letter_spacings();
	$lines   = $default + zola_line_heights();
	$cases   = $default + zola_letter_cases();
	$root    = ':root';
	$fonts   = static function ( bool $base ): array {
		$choices = zola_typography_font_choices( $base );
		if ( ! wp_validate_boolean( get_theme_mod( 'zola_typography_google_fonts_cdn', false ) ) ) {
			foreach ( zola_typography_font_catalog() as $key => $font ) {
				if ( '' !== $font['google'] ) {
					/* translators: %s: the name of a font. */
					$choices[ $key ] = sprintf( __( '%s (install it first)', 'zola' ), $font['label'] );
				}
			}
		}
		return $choices;
	};

	// The palette. The other colors, the gradients and dark mode are drawn by the editor.
	foreach ( zola_palette_base() as $name => $color ) {
		$fields[ $color['mod'] ] = array( 'screen' => 'colors', 'mod' => true, 'type' => 'color', 'plain' => true, 'label' => $color['label'], 'default' => $color['default'], 'css' => array( $root => $color['vars'] ), 'color' => $name );
	}

	$fields += array(
		'zola_color_scheme'                      => array(
			'screen'  => 'colors',
			'mod'     => true,
			'type'    => 'select',
			'label'   => __( 'The site is', 'zola' ),
			'default' => 'light',
			'choices' => array(
				'light'  => __( 'Light', 'zola' ),
				'dark'   => __( 'Dark', 'zola' ),
				'auto'   => __( 'As the visitor’s device is set', 'zola' ),
				'switch' => __( 'As the device is set, with a button to change it', 'zola' ),
			),
			'heading' => __( 'Light and dark', 'zola' ),
			'help'    => __( 'On a dark page the header shows the light logo, when there is one (Customizer > Header > Logo).', 'zola' ),
		),
		'zola_scheme_corner'                     => array( 'screen' => 'colors', 'mod' => true, 'type' => 'select', 'label' => __( 'Where the button is', 'zola' ), 'default' => '1', 'choices' => array( '1' => __( 'In the corner of every page', 'zola' ), '0' => __( 'Only where I add a Dark Mode Button', 'zola' ) ), 'needs' => array( 'zola_color_scheme' => 'switch' ) ),
		// Text.
		'zola_font_family'                       => array( 'screen' => 'text', 'mod' => true, 'type' => 'select', 'label' => __( 'Text font', 'zola' ), 'default' => 'sans', 'choices' => $fonts( false ), 'heading' => __( 'Fonts', 'zola' ) ),
		'zola_typography_headlines_font_family'  => array( 'screen' => 'text', 'mod' => true, 'type' => 'select', 'label' => __( 'Heading font', 'zola' ), 'default' => 'base', 'choices' => $fonts( true ) ),
		'zola_typography_navigation_font_family' => array( 'screen' => 'text', 'mod' => true, 'type' => 'select', 'label' => __( 'Menu font', 'zola' ), 'default' => 'base', 'choices' => $fonts( true ) ),
		'zola_typography_base_font_size'         => array( 'screen' => 'text', 'mod' => true, 'type' => 'number', 'label' => __( 'Text size (%)', 'zola' ), 'default' => 100, 'min' => 75, 'max' => 150, 'heading' => __( 'Text', 'zola' ) ),
		'zola_typography_mobile_base_font_size'  => array( 'screen' => 'text', 'mod' => true, 'type' => 'number', 'label' => __( 'Text size on phones and tablets (%)', 'zola' ), 'default' => 100, 'min' => 75, 'max' => 150 ),
		'text_leading'                           => array( 'screen' => 'text', 'type' => 'select', 'label' => __( 'Line height', 'zola' ), 'choices' => $lines, 'css' => array( 'body' => 'line-height' ) ),
		'text_tracking'                          => array( 'screen' => 'text', 'type' => 'select', 'label' => __( 'Letter spacing', 'zola' ), 'choices' => $letters, 'css' => array( 'body' => 'letter-spacing' ) ),
	);

	// Headings. A size the theme gives a title of its own, such as one in a card, stays.
	$headings = 'body :is(h1,h2,h3,h4,h5,h6)';
	$fields  += array(
		'heading_weight'   => array( 'screen' => 'headings', 'type' => 'select', 'label' => __( 'Weight', 'zola' ), 'choices' => $weights, 'css' => array( ':root ' . $headings => 'font-weight' ), 'heading' => __( 'All headings', 'zola' ) ),
		'heading_leading'  => array( 'screen' => 'headings', 'type' => 'select', 'label' => __( 'Line height', 'zola' ), 'choices' => $lines, 'css' => array( ':root ' . $headings => 'line-height' ) ),
		'heading_tracking' => array( 'screen' => 'headings', 'type' => 'select', 'label' => __( 'Letter spacing', 'zola' ), 'choices' => $letters, 'css' => array( ':root ' . $headings => 'letter-spacing' ) ),
		'heading_case'     => array( 'screen' => 'headings', 'type' => 'select', 'label' => __( 'Capitals', 'zola' ), 'choices' => $cases, 'css' => array( ':root ' . $headings => 'text-transform' ) ),
	);
	foreach ( range( 1, 6 ) as $level ) {
		/* translators: %s: a heading level, such as H2. */
		$fields[ 'h' . $level . '_size' ] = array( 'screen' => 'headings', 'type' => 'length', 'responsive' => true, 'label' => sprintf( __( '%s size', 'zola' ), 'H' . $level ), 'css' => array( 1 === $level ? 'body h1,.page-intro h1,.single-article__header h1' : 'h' . $level => 'font-size' ) ) + ( 1 === $level ? array( 'heading' => __( 'Sizes', 'zola' ), 'help' => __( 'With a unit, such as 48px or 3rem. A Heading with a size of its own keeps it.', 'zola' ) ) : array() );
	}

	// Links in the text: not buttons, menus or cards.
	$links   = ':is(.site-main,.site-footer) :is(p,li,dd,td,.zola-el-text) a:not([class])';
	$fields += array(
		'zola_link_color'       => array( 'screen' => 'links', 'mod' => true, 'type' => 'color', 'plain' => true, 'label' => __( 'Link color', 'zola' ), 'default' => '#2563eb', 'css' => array( $root => '--zola-link-color' ) ),
		'zola_link_hover_color' => array( 'screen' => 'links', 'mod' => true, 'type' => 'color', 'plain' => true, 'label' => __( 'Link color when pointed at', 'zola' ), 'default' => '#202124', 'css' => array( $root => '--zola-link-hover-color' ) ),
		'link_line'             => array(
			'screen'  => 'links',
			'type'    => 'select',
			'label'   => __( 'Underline', 'zola' ),
			'choices' => $default + array( 'always' => __( 'Always', 'zola' ), 'hover' => __( 'When pointed at', 'zola' ) ),
			'when'    => array(
				'always' => $links . '{text-decoration:underline;text-underline-offset:.2em}',
				'hover'  => $links . '{text-decoration:none}' . $links . ':is(:hover,:focus-visible){text-decoration:underline;text-underline-offset:.2em}',
			),
			'help'    => __( 'An underline tells links from text for people who do not see the color.', 'zola' ),
		),
		'link_weight'           => array( 'screen' => 'links', 'type' => 'select', 'label' => __( 'Weight', 'zola' ), 'choices' => $weights, 'css' => array( $links => 'font-weight' ) ),

		// Buttons: the theme's, the shop's and the builder's read these variables.
		'zola_button_radius'               => array( 'screen' => 'buttons', 'mod' => true, 'type' => 'number', 'label' => __( 'Button corners (px)', 'zola' ), 'default' => 3, 'min' => 0, 'max' => 60, 'unit' => 'px', 'css' => array( $root => '--zola-button-radius' ), 'heading' => __( 'Shape', 'zola' ) ),
		'button_pad_y'                     => array( 'screen' => 'buttons', 'placeholder' => '9', 'type' => 'number', 'label' => __( 'Space above and below the label (px)', 'zola' ), 'min' => 2, 'max' => 40, 'unit' => 'px', 'css' => array( $root => '--zola-button-pad-y' ) ),
		'button_pad_x'                     => array( 'screen' => 'buttons', 'placeholder' => '18', 'type' => 'number', 'label' => __( 'Space beside the label (px)', 'zola' ), 'min' => 4, 'max' => 80, 'unit' => 'px', 'css' => array( $root => '--zola-button-pad-x' ) ),
		'button_size'                      => array( 'screen' => 'buttons', 'placeholder' => '15', 'type' => 'number', 'label' => __( 'Text size (px)', 'zola' ), 'min' => 11, 'max' => 32, 'unit' => 'px', 'css' => array( $root => '--zola-button-size' ), 'heading' => __( 'Label', 'zola' ) ),
		'button_weight'                    => array( 'screen' => 'buttons', 'type' => 'select', 'label' => __( 'Weight', 'zola' ), 'choices' => $weights, 'css' => array( $root => '--zola-button-weight' ) ),
		'button_tracking'                  => array( 'screen' => 'buttons', 'type' => 'select', 'label' => __( 'Letter spacing', 'zola' ), 'choices' => $letters, 'css' => array( $root => '--zola-button-tracking' ) ),
		'zola_typography_transform_buttons' => array( 'screen' => 'buttons', 'mod' => true, 'type' => 'select', 'label' => __( 'Capitals', 'zola' ), 'default' => 'normal', 'choices' => array( 'normal' => __( 'As typed', 'zola' ), 'uppercase' => __( 'ALL CAPITALS', 'zola' ) ) ),
		'button_bg'                        => array( 'screen' => 'buttons', 'type' => 'color', 'gradient' => true, 'label' => __( 'Background', 'zola' ), 'letters' => 'button_color', 'css' => array( $root => '--zola-button-bg' ), 'heading' => __( 'Main button', 'zola' ), 'help' => __( 'Without a color of its own it has the primary color, with the text that reads on it.', 'zola' ) ),
		'button_color'                     => array( 'screen' => 'buttons', 'type' => 'color', 'label' => __( 'Text color', 'zola' ), 'css' => array( $root => '--zola-button-color' ) ),
		'button_hover_bg'                  => array( 'screen' => 'buttons', 'type' => 'color', 'gradient' => true, 'label' => __( 'Background when pointed at', 'zola' ), 'letters' => 'button_hover_color', 'css' => array( $root => '--zola-button-hover-bg' ) ),
		'button_hover_color'               => array( 'screen' => 'buttons', 'type' => 'color', 'label' => __( 'Text color when pointed at', 'zola' ), 'css' => array( $root => '--zola-button-hover-color' ) ),
		'button_shadow'                    => array( 'screen' => 'buttons', 'type' => 'select', 'label' => __( 'Shadow', 'zola' ), 'default' => '0 0 #0000', 'choices' => zola_style_shadows(), 'css' => array( $root => '--zola-button-shadow' ) ),

		// Form fields.
		'field_bg'                         => array( 'screen' => 'forms', 'type' => 'color', 'label' => __( 'Background', 'zola' ), 'letters' => 'field_color', 'css' => array( $root => '--zola-field-bg' ) ),
		'field_color'                      => array( 'screen' => 'forms', 'type' => 'color', 'label' => __( 'Text color', 'zola' ), 'css' => array( $root => '--zola-field-color' ) ),
		'field_border'                     => array( 'screen' => 'forms', 'type' => 'color', 'label' => __( 'Border color', 'zola' ), 'css' => array( $root => '--zola-field-border' ) ),
		'field_focus'                      => array( 'screen' => 'forms', 'type' => 'color', 'label' => __( 'Border color while typing', 'zola' ), 'css' => array( $root => '--zola-field-focus' ) ),
		'field_border_width'               => array( 'screen' => 'forms', 'placeholder' => '1', 'type' => 'number', 'label' => __( 'Border width (px)', 'zola' ), 'min' => 0, 'max' => 6, 'unit' => 'px', 'css' => array( $root => '--zola-field-line' ) ),
		'field_radius'                     => array( 'screen' => 'forms', 'type' => 'number', 'label' => __( 'Corners (px)', 'zola' ), 'min' => 0, 'max' => 40, 'unit' => 'px', 'css' => array( $root => '--zola-field-radius' ) ),
		'field_pad'                        => array( 'screen' => 'forms', 'placeholder' => '12', 'type' => 'number', 'label' => __( 'Space inside (px)', 'zola' ), 'min' => 4, 'max' => 28, 'unit' => 'px', 'css' => array( $root => '--zola-field-pad' ) ),

		// Layout and spacing.
		'zola_site_width'                  => array( 'screen' => 'layout', 'mod' => true, 'type' => 'number', 'label' => __( 'Site width (px)', 'zola' ), 'default' => 1320, 'min' => 960, 'max' => 1680, 'step' => 40, 'unit' => 'px', 'css' => array( $root => '--zola-wrap' ), 'heading' => __( 'Widths', 'zola' ) ),
		'zola_content_width'               => array( 'screen' => 'layout', 'mod' => true, 'type' => 'number', 'label' => __( 'Reading width (px)', 'zola' ), 'default' => 780, 'min' => 560, 'max' => 1100, 'step' => 20, 'unit' => 'px', 'css' => array( $root => '--zola-content-width' ) ),
		'gutter'                           => array( 'screen' => 'layout', 'type' => 'length', 'responsive' => true, 'label' => __( 'Space at the sides of the page', 'zola' ), 'css' => array( $root => '--zola-gutter' ) ),
		'section_space'                    => array( 'screen' => 'layout', 'placeholder' => '72px', 'type' => 'length', 'responsive' => true, 'label' => __( 'Space above and below a section', 'zola' ), 'css' => array( $root => '--zola-section-space' ), 'heading' => __( 'Spacing in Zola Builder', 'zola' ), 'help' => __( 'An element with a space of its own keeps it.', 'zola' ) ),
		'row_gap'                          => array( 'screen' => 'layout', 'placeholder' => '24px', 'type' => 'length', 'responsive' => true, 'label' => __( 'Space between columns', 'zola' ), 'css' => array( $root => '--zola-row-gap' ) ),
		'stack_gap'                        => array( 'screen' => 'layout', 'placeholder' => '20px', 'type' => 'length', 'responsive' => true, 'label' => __( 'Space between elements', 'zola' ), 'css' => array( $root => '--zola-stack-gap' ) ),
		'zola_layout_style'                => array( 'screen' => 'layout', 'mod' => true, 'type' => 'select', 'label' => __( 'Site', 'zola' ), 'default' => 'full', 'choices' => array( 'full' => __( 'Full width', 'zola' ), 'boxed' => __( 'In a box', 'zola' ) ), 'heading' => __( 'Site in a box', 'zola' ) ),
		'box_width'                        => array( 'screen' => 'layout', 'type' => 'number', 'label' => __( 'Width of the box (px)', 'zola' ), 'min' => 960, 'max' => 1920, 'step' => 20, 'unit' => 'px', 'css' => array( $root => '--zola-box-width' ), 'needs' => array( 'zola_layout_style' => 'boxed' ) ),
		'box_space'                        => array( 'screen' => 'layout', 'placeholder' => '0', 'type' => 'number', 'label' => __( 'Space around the box (px)', 'zola' ), 'min' => 0, 'max' => 120, 'unit' => 'px', 'css' => array( $root => '--zola-box-space' ), 'help' => __( 'On tablets and phones the box fills the screen.', 'zola' ), 'needs' => array( 'zola_layout_style' => 'boxed' ) ),
		'box_shadow'                       => array( 'screen' => 'layout', 'type' => 'select', 'label' => __( 'Shadow', 'zola' ), 'choices' => array( '' => __( 'Default', 'zola' ) ) + zola_style_shadows(), 'css' => array( $root => '--zola-box-shadow' ), 'needs' => array( 'zola_layout_style' => 'boxed' ) ),
		'zola_boxed_background'            => array( 'screen' => 'layout', 'mod' => true, 'type' => 'color', 'plain' => true, 'label' => __( 'Background around the box', 'zola' ), 'default' => '#eef0f3', 'css' => array( $root => '--zola-boxed-background' ), 'needs' => array( 'zola_layout_style' => 'boxed' ) ),
		'box_image'                        => array( 'screen' => 'layout', 'type' => 'image', 'label' => __( 'Picture around the box', 'zola' ), 'css' => array( $root => '--zola-box-image' ), 'needs' => array( 'zola_layout_style' => 'boxed' ) ),
		'box_image_size'                   => array( 'screen' => 'layout', 'type' => 'select', 'label' => __( 'Picture size', 'zola' ), 'default' => 'cover', 'choices' => array( 'cover' => _x( 'Fill', 'size of a picture', 'zola' ), 'auto' => __( 'Repeat', 'zola' ) ), 'css' => array( $root => '--zola-box-image-size' ), 'needs' => array( 'zola_layout_style' => 'boxed' ) ),
		'box_image_scroll'                 => array( 'screen' => 'layout', 'type' => 'select', 'label' => __( 'While the page scrolls', 'zola' ), 'default' => 'fixed', 'choices' => array( 'fixed' => __( 'The picture stays still', 'zola' ), 'scroll' => __( 'The picture moves along', 'zola' ) ), 'css' => array( $root => '--zola-box-image-scroll' ), 'needs' => array( 'zola_layout_style' => 'boxed' ) ),

		// Corners and shadows.
		'radius'                           => array( 'screen' => 'shapes', 'type' => 'number', 'label' => __( 'Pictures and panels (px)', 'zola' ), 'default' => 4, 'min' => 0, 'max' => 40, 'unit' => 'px', 'css' => array( $root => '--zola-radius' ), 'heading' => __( 'Corners', 'zola' ) ),
		'card_radius'                      => array( 'screen' => 'shapes', 'type' => 'number', 'label' => __( 'Post and product cards (px)', 'zola' ), 'default' => 0, 'min' => 0, 'max' => 40, 'unit' => 'px', 'css' => array( $root => '--zola-tile-radius' ), 'heading' => __( 'Post and product cards', 'zola' ) ),
		'card_pad'                         => array( 'screen' => 'shapes', 'type' => 'number', 'label' => __( 'Space inside (px)', 'zola' ), 'default' => 0, 'min' => 0, 'max' => 40, 'unit' => 'px', 'css' => array( $root => '--zola-tile-pad' ) ),
		'card_bg'                          => array( 'screen' => 'shapes', 'type' => 'color', 'label' => __( 'Background', 'zola' ), 'css' => array( $root => '--zola-tile-bg' ) ),
		'card_border'                      => array( 'screen' => 'shapes', 'type' => 'color', 'label' => __( 'Border color', 'zola' ), 'css' => array( $root => '--zola-tile-border' ) ),
		'card_shadow'                      => array( 'screen' => 'shapes', 'type' => 'select', 'label' => __( 'Shadow', 'zola' ), 'default' => '0 0 #0000', 'choices' => zola_style_shadows(), 'css' => array( $root => '--zola-tile-shadow' ) ),
		'card_hover'                       => array( 'screen' => 'shapes', 'type' => 'select', 'label' => __( 'Shadow when pointed at', 'zola' ), 'choices' => $default + zola_style_shadows(), 'css' => array( $root => '--zola-tile-shadow-hover' ) ),

		// Motion.
		'motion_scroll'                    => array( 'screen' => 'motion', 'type' => 'select', 'label' => __( 'Elements that move into view', 'zola' ), 'choices' => array( '' => __( 'Play their animation', 'zola' ), 'off' => __( 'Just show', 'zola' ) ), 'when' => array( 'off' => '.has-motion :is(.zola-anim:not(.is-visible),[data-reveal]){opacity:1;transform:none;filter:none;transition:none;animation:none}.zola-anim-scroll,.zola-parallax{animation:none!important}' ), 'help' => __( 'People whose device asks for less motion never see them move.', 'zola' ) ),
		'motion_smooth'                    => array( 'screen' => 'motion', 'type' => 'select', 'label' => __( 'Links to a place on the same page', 'zola' ), 'choices' => array( '' => __( 'Scroll there smoothly', 'zola' ), 'off' => __( 'Jump there', 'zola' ) ), 'when' => array( 'off' => 'html{scroll-behavior:auto}' ) ),
		'motion_hover'                     => array( 'screen' => 'motion', 'type' => 'select', 'label' => __( 'Pictures of post cards when pointed at', 'zola' ), 'choices' => array( '' => __( 'Grow a little', 'zola' ), 'off' => __( 'Stay still', 'zola' ) ), 'when' => array( 'off' => '.post-card__link:hover .post-card__media img{transform:none}' ) ),
	);

	/**
	 * Filters what the Styles panel can set.
	 *
	 * @param array $fields key => field.
	 */
	return array_map(
		static fn( array $field ): array => $field + array( 'placeholder' => $default[''], 'mod' => false, 'default' => '', 'choices' => array(), 'responsive' => false, 'css' => array(), 'when' => array(), 'unit' => '', 'letters' => '', 'needs' => array() ),
		(array) apply_filters( 'zola_style_fields', $fields )
	);
}

/** The keys a field has a value under: one, or one for each screen size. Key => the end of it. */
function zola_style_keys( string $key, array $field ): array {
	return $field['responsive'] ? array( $key => '', $key . '_t' => '_t', $key . '_m' => '_m' ) : array( $key => '' );
}

/** Clean one value. Null when it cannot be used. An empty one is the default. */
function zola_style_clean( array $field, mixed $value ): ?string {
	if ( ! is_scalar( $value ) ) {
		return null;
	}
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return (string) $field['default'];
	}
	switch ( $field['type'] ) {
		case 'color':
			$clean = empty( $field['plain'] ) ? zola_builder_sanitize_color( $value ) : (string) sanitize_hex_color( $value );
			$clean = '' === $clean && ! empty( $field['gradient'] ) ? zola_builder_sanitize_gradient( $value ) : $clean;
			break;
		case 'select':
			$clean = array_key_exists( $value, $field['choices'] ) ? $value : '';
			break;
		case 'number':
			$clean = is_numeric( $value ) ? (string) max( (int) $field['min'], min( (int) $field['max'], (int) $value ) ) : '';
			break;
		case 'image':
			$clean = wp_attachment_is_image( absint( $value ) ) ? (string) absint( $value ) : '';
			break;
		default:
			$clean = zola_sanitize_css_length( $value );
	}
	return '' === $clean ? null : $clean;
}

/** Every value as it is now, stored or default: key => value. */
function zola_style_values(): array {
	$stored = (array) get_theme_mod( 'zola_styles', array() );
	$values = array();
	foreach ( zola_style_fields() as $key => $field ) {
		foreach ( zola_style_keys( $key, $field ) as $name => $end ) {
			$value           = $field['mod'] ? get_theme_mod( $name, $field['default'] ) : ( $stored[ $name ] ?? '' );
			$values[ $name ] = zola_style_clean( $field, $value ) ?? (string) $field['default'];
		}
	}
	return $values;
}

/** A clean value the way CSS writes it. */
function zola_style_css_value( array $field, string $value ): string {
	switch ( $field['type'] ) {
		case 'color':
			$gradient = zola_builder_gradient( $value );
			return '' === $gradient ? zola_builder_color( $value ) : $gradient;
		case 'image':
			return 'url("' . esc_url( (string) wp_get_attachment_image_url( (int) $value, 'full' ) ) . '")';
	}
	return $value . $field['unit'];
}

/** The CSS of the settings kept in zola_styles that differ from their default. */
function zola_style_css(): string {
	$values = (array) get_theme_mod( 'zola_styles', array() );
	if ( ! $values ) {
		return '';
	}
	$rules  = array( '' => '', '_t' => '', '_m' => '' );
	$fields = zola_style_fields();
	foreach ( $fields as $key => $field ) {
		if ( $field['mod'] ) {
			continue;
		}
		foreach ( zola_style_keys( $key, $field ) as $name => $end ) {
			$value = zola_style_clean( $field, $values[ $name ] ?? '' );
			if ( null === $value || $value === (string) $field['default'] ) {
				continue;
			}
			$rules[ $end ] .= $field['when'][ $value ] ?? '';
			if ( '' !== $field['letters'] && '' === ( $values[ $field['letters'] ] ?? '' ) ) {
				$letters        = zola_builder_letters_on( $value );
				$rules[ $end ] .= '' === $letters ? '' : ':root{' . $fields[ $field['letters'] ]['css'][':root'] . ':' . $letters . '}';
			}
			foreach ( $field['css'] as $selector => $properties ) {
				foreach ( (array) $properties as $property ) {
					$rules[ $end ] .= $selector . '{' . $property . ':' . zola_style_css_value( $field, $value ) . '}';
				}
			}
		}
	}
	return $rules['']
		. ( '' === $rules['_t'] ? '' : '@media(max-width:782px){' . $rules['_t'] . '}' )
		. ( '' === $rules['_m'] ? '' : '@media(max-width:600px){' . $rules['_m'] . '}' );
}

/**
 * Run something as if these theme mods were set, without storing them.
 *
 * @param array    $mods Name => value.
 * @param callable $run  What to do; its result is returned.
 */
function zola_with_theme_mods( array $mods, callable $run ): mixed {
	$filters = array_map( static fn( $value ): callable => static fn() => $value, $mods );
	foreach ( $filters as $name => $filter ) {
		add_filter( 'theme_mod_' . $name, $filter, 99 );
	}
	try {
		return $run();
	} finally {
		foreach ( $filters as $name => $filter ) {
			remove_filter( 'theme_mod_' . $name, $filter, 99 );
		}
	}
}

/** The site's own CSS: for every screen, for tablets and for phones. The Customizer sets the same three. */
function zola_custom_css_parts(): array {
	return array(
		'zola_custom_css'        => array( 'label' => __( 'Every screen', 'zola' ), 'media' => '' ),
		'zola_custom_tablet_css' => array( 'label' => __( 'Tablets', 'zola' ), 'media' => '(min-width:783px) and (max-width:1024px)' ),
		'zola_custom_mobile_css' => array( 'label' => __( 'Phones', 'zola' ), 'media' => '(max-width:782px)' ),
	);
}

/**
 * Print the site styles after the theme's and the elements' stylesheets, then
 * the site's own CSS, so each can change what comes before it. In the builder's
 * preview both tags are always there: the editor writes in them.
 */
function zola_print_site_styles(): void {
	$own = '';
	foreach ( zola_custom_css_parts() as $mod => $part ) {
		$css  = zola_sanitize_custom_css( get_theme_mod( $mod, '' ) );
		$own .= '' === $css || '' === $part['media'] ? $css : '@media ' . $part['media'] . '{' . $css . '}';
	}
	foreach ( array( 'zola-site-styles' => zola_style_css(), 'zola-custom-css' => $own ) as $id => $css ) {
		if ( '' !== $css || zola_builder_is_preview() ) {
			// Values are clean and the site's own CSS cannot close the tag (zola_sanitize_custom_css()).
			echo '<style id="' . esc_attr( $id ) . '">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}
}
add_action( 'wp_head', 'zola_print_site_styles', 20 );
