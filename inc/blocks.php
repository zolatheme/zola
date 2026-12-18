<?php
/** Zola blocks and block editor integration. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Colors offered in the block editor, taken from the Customizer. */
function zola_editor_colors(): array {
	return array(
		'zola-accent'    => array( __( 'Accent', 'zola' ), zola_get_theme_mod_color_value( 'zola_accent_color', '#2563eb' ) ),
		'zola-secondary' => array( __( 'Secondary', 'zola' ), zola_get_theme_mod_color_value( 'zola_secondary_color', '#202124' ) ),
		'zola-ink'       => array( __( 'Dark background', 'zola' ), zola_get_theme_mod_color_value( 'zola_ink_color', '#202124' ) ),
		'zola-text'      => array( __( 'Text', 'zola' ), zola_get_theme_mod_color_value( 'zola_text_color', '#202126' ) ),
		'zola-paper'     => array( __( 'Page background', 'zola' ), zola_get_theme_mod_color_value( 'zola_paper_color', '#ffffff' ) ),
		'zola-soft'      => array( __( 'Soft background', 'zola' ), '#f5f6f7' ),
		'zola-white'     => array( __( 'White', 'zola' ), '#ffffff' ),
	);
}

/** Enable wide blocks, the theme palette and editor styles. */
function zola_block_editor_setup(): void {
	add_theme_support( 'align-wide' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/css/editor.css' );

	$palette = array();
	foreach ( zola_editor_colors() as $slug => $color ) {
		$palette[] = array(
			'slug'  => $slug,
			'name'  => $color[0],
			'color' => $color[1],
		);
	}
	add_theme_support( 'editor-color-palette', $palette );
}
add_action( 'after_setup_theme', 'zola_block_editor_setup', 20 );

/** Build the classes used by palette colors saved in block content. */
function zola_palette_css(): string {
	$css = '';
	foreach ( zola_editor_colors() as $slug => $color ) {
		$css .= sprintf(
			'.has-%1$s-color{color:%2$s!important}.has-%1$s-background-color{background-color:%2$s!important}.has-%1$s-border-color{border-color:%2$s!important}',
			$slug,
			$color[1]
		);
	}
	return $css;
}

/** Load shared block styles on the front end and inside the editor canvas. */
function zola_enqueue_block_styles(): void {
	$file = '/assets/css/blocks.css';
	wp_enqueue_style( 'zola-blocks', ZOLA_URI . $file, is_admin() ? array() : array( 'zola-components' ), (string) filemtime( ZOLA_DIR . $file ) );
	// A couple of kilobytes: WordPress puts it into the page instead of making the browser wait for another file.
	wp_style_add_data( 'zola-blocks', 'path', ZOLA_DIR . $file );

	$css = zola_palette_css();
	if ( is_admin() ) {
		$typography = zola_get_typography_settings();
		zola_enqueue_google_fonts( $typography );
		// Only variables and canvas-scoped rules: this stylesheet also loads in the admin page around the canvas.
		$css .= zola_css_variables( $typography ) . zola_typography_css_variables( $typography );
		$css .= ':root{--zola-gutter:clamp(20px,4vw,48px);}@media(max-width:782px){:root{--zola-gutter:22px;}}';
		$heading_weight = zola_typography_weight_value( $typography['headings_weight'] );
		if ( $heading_weight ) {
			$css .= '.editor-styles-wrapper :is(h1,h2,h3,h4,h5,h6){font-weight:' . $heading_weight . ';}';
		}
	}
	wp_add_inline_style( 'zola-blocks', $css );
}
add_action( 'enqueue_block_assets', 'zola_enqueue_block_styles' );

/** Group the theme blocks under their own inserter category. */
function zola_block_category( array $categories ): array {
	array_unshift( $categories, array(
		'slug'  => 'zola',
		'title' => __( 'Zola', 'zola' ),
	) );
	return $categories;
}
add_filter( 'block_categories_all', 'zola_block_category' );

/** Register the blocks shipped with the theme. */
function zola_register_blocks(): void {
	$script = '/assets/js/blocks-editor.js';
	wp_register_script(
		'zola-blocks-editor',
		ZOLA_URI . $script,
		array( 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-data', 'wp-editor', 'wp-element', 'wp-i18n' ),
		(string) filemtime( ZOLA_DIR . $script ),
		true
	);
	wp_set_script_translations( 'zola-blocks-editor', 'zola', ZOLA_DIR . '/languages' );

	foreach ( array( 'section', 'icon-box', 'testimonial', 'call-to-action', 'counter' ) as $zola_block ) {
		register_block_type( ZOLA_DIR . '/blocks/' . $zola_block );
	}
}
add_action( 'init', 'zola_register_blocks' );

/** Wrap a block's text: a paragraph, or a div when the text has paragraphs or lists of its own. */
function zola_block_text( string $html, string $class ): string {
	$tag = preg_match( '/<(?:p|ul|ol|div|h[1-6]|blockquote|figure|table|pre)\b/i', $html ) ? 'div' : 'p';
	return "<$tag class=\"" . esc_attr( $class ) . "\">$html</$tag>";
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

/**
 * Turn per-device values into CSS variables.
 *
 * Desktop uses --name, tablet --name-t and mobile --name-m. Devices without a
 * value are skipped so the stylesheet falls back to the next larger device.
 */
function zola_block_responsive_vars( string $name, mixed $values ): string {
	$values = is_array( $values ) ? $values : array();
	$css    = '';
	foreach ( array( 'desktop' => '', 'tablet' => '-t', 'mobile' => '-m' ) as $device => $suffix ) {
		$length = zola_sanitize_css_length( $values[ $device ] ?? '' );
		if ( '' !== $length ) {
			$css .= '--' . $name . $suffix . ':' . $length . ';';
		}
	}
	return $css;
}

/** Build the padding variables for the four sides of a block. */
function zola_block_padding_vars( mixed $padding ): string {
	$padding = is_array( $padding ) ? $padding : array();
	$css     = '';
	foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
		$values = array();
		foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) {
			$values[ $device ] = isset( $padding[ $device ] ) && is_array( $padding[ $device ] ) ? ( $padding[ $device ][ $side ] ?? '' ) : '';
		}
		$css .= zola_block_responsive_vars( 'zola-p' . $side[0], $values );
	}
	return $css;
}

/** Render a block's background image and overlay. */
function zola_block_background( array $attributes ): string {
	$html     = '';
	$image_id = absint( $attributes['mediaId'] ?? 0 );
	$url      = esc_url( is_string( $attributes['mediaUrl'] ?? null ) ? $attributes['mediaUrl'] : '' );
	$focal    = isset( $attributes['focalPoint'] ) && is_array( $attributes['focalPoint'] ) ? $attributes['focalPoint'] : array();
	$position = array();
	foreach ( array( 'x', 'y' ) as $axis ) {
		$point      = isset( $focal[ $axis ] ) && is_numeric( $focal[ $axis ] ) ? (float) $focal[ $axis ] : .5;
		$position[] = round( min( 1, max( 0, $point ) ) * 100, 2 ) . '%';
	}
	$style = 'object-position:' . implode( ' ', $position );

	if ( $image_id && wp_attachment_is_image( $image_id ) ) {
		$html .= wp_get_attachment_image( $image_id, 'full', false, array(
			'class' => 'zola-block-bg__image',
			'alt'   => '',
			'sizes' => '100vw',
			'style' => $style,
		) );
	} elseif ( $url ) {
		$html .= '<img class="zola-block-bg__image" src="' . $url . '" alt="" style="' . esc_attr( $style ) . '" decoding="async">';
	}

	$opacity = min( 100, max( 0, absint( $attributes['overlayOpacity'] ?? 0 ) ) );
	if ( $opacity && '' !== $html ) {
		$color = sanitize_hex_color( is_string( $attributes['overlayColor'] ?? null ) ? $attributes['overlayColor'] : '' );
		$html .= '<span class="zola-block-bg__overlay" style="' . esc_attr( 'background-color:' . ( $color ? $color : '#000000' ) . ';opacity:' . $opacity / 100 ) . '"></span>';
	}

	return '' === $html ? '' : '<div class="zola-block-bg" aria-hidden="true">' . $html . '</div>';
}

/** Rename the saved-block labels so the admin reads "Blocks", like a page builder's block library. */
function zola_blocks_post_type_menu( array $args, string $post_type ): array {
	if ( 'wp_block' !== $post_type ) {
		return $args;
	}
	$labels = isset( $args['labels'] ) && is_array( $args['labels'] ) ? $args['labels'] : array();
	$args['labels']        = array_merge( $labels, array(
		'name'          => esc_html__( 'Blocks', 'zola' ),
		'menu_name'     => esc_html__( 'Blocks', 'zola' ),
		'all_items'     => esc_html__( 'Blocks', 'zola' ),
		'singular_name' => esc_html__( 'Block', 'zola' ),
		'add_new'       => esc_html__( 'Add New Block', 'zola' ),
		'add_new_item'  => esc_html__( 'Add New Block', 'zola' ),
		'new_item'      => esc_html__( 'New Block', 'zola' ),
		'edit_item'     => esc_html__( 'Edit Block', 'zola' ),
		'view_item'     => esc_html__( 'View Block', 'zola' ),
		'search_items'  => esc_html__( 'Search Blocks', 'zola' ),
	) );
	return $args;
}
add_filter( 'register_post_type_args', 'zola_blocks_post_type_menu', 10, 2 );

/** Add a top-level Blocks menu that lists, creates and categorizes saved Blocks. */
function zola_blocks_admin_menu(): void {
	$list_slug = 'edit.php?post_type=wp_block';
	add_menu_page( esc_html__( 'Blocks', 'zola' ), esc_html__( 'Blocks', 'zola' ), 'edit_posts', $list_slug, '', 'dashicons-layout', 28 );
	add_submenu_page( $list_slug, esc_html__( 'Blocks', 'zola' ), esc_html__( 'Blocks', 'zola' ), 'edit_posts', $list_slug );
	add_submenu_page( $list_slug, esc_html__( 'Add New Block', 'zola' ), esc_html__( 'Add New Block', 'zola' ), 'edit_posts', 'post-new.php?post_type=wp_block' );
	add_submenu_page( $list_slug, esc_html__( 'Block Categories', 'zola' ), esc_html__( 'Block Categories', 'zola' ), 'manage_categories', 'edit-tags.php?taxonomy=wp_pattern_category&post_type=wp_block' );
}
add_action( 'admin_menu', 'zola_blocks_admin_menu' );

/** Highlight the Blocks menu while editing a saved Block or its categories. */
function zola_blocks_parent_file( string $parent_file ): string {
	$screen = get_current_screen();
	if ( $screen && 'wp_block' === $screen->post_type ) {
		return 'edit.php?post_type=wp_block';
	}
	return $parent_file;
}
add_filter( 'parent_file', 'zola_blocks_parent_file' );

/** Keep the Block Categories submenu highlighted on its screen. */
function zola_blocks_submenu_file( $submenu_file ) {
	$screen = get_current_screen();
	if ( $screen && 'edit-wp_pattern_category' === $screen->id ) {
		return 'edit-tags.php?taxonomy=wp_pattern_category&post_type=wp_block';
	}
	return $submenu_file;
}
add_filter( 'submenu_file', 'zola_blocks_submenu_file' );

/** Add a Shortcode column to the saved Blocks list. */
function zola_blocks_columns( array $columns ): array {
	$ordered = array();
	foreach ( $columns as $key => $label ) {
		$ordered[ $key ] = $label;
		if ( 'title' === $key ) {
			$ordered['zola_shortcode'] = esc_html__( 'Shortcode', 'zola' );
		}
	}
	return $ordered;
}
add_filter( 'manage_wp_block_posts_columns', 'zola_blocks_columns' );

/** Print the copy-ready shortcode for one saved Block. */
function zola_blocks_column( string $column, int $post_id ): void {
	if ( 'zola_shortcode' !== $column ) {
		return;
	}
	$post      = get_post( $post_id );
	$reference = $post && $post->post_name ? $post->post_name : (string) $post_id;
	printf(
		'<input type="text" readonly value="%s" onfocus="this.select()" class="code" style="width:100%%;max-width:280px" />',
		esc_attr( '[zola_block id="' . $reference . '"]' )
	);
}
add_action( 'manage_wp_block_posts_custom_column', 'zola_blocks_column', 10, 2 );

/** Resolve a saved Block by ID or slug to a published post ID for the current language. */
function zola_resolve_block_id( string $reference ): int {
	$reference = trim( $reference );
	if ( '' === $reference ) {
		return 0;
	}
	if ( ctype_digit( $reference ) ) {
		$block_id = absint( $reference );
	} else {
		$block    = get_page_by_path( sanitize_title( $reference ), OBJECT, 'wp_block' );
		$block_id = $block ? (int) $block->ID : 0;
	}
	if ( ! $block_id ) {
		return 0;
	}
	$block = get_post( $block_id );
	if ( ! $block || 'wp_block' !== $block->post_type || 'publish' !== $block->post_status ) {
		return 0;
	}
	return zola_get_translated_post_id( $block_id );
}

/** Render a saved Block anywhere a shortcode is accepted: [zola_block id="slug"]. */
function zola_block_shortcode( $atts ): string {
	$atts     = shortcode_atts( array( 'id' => '' ), $atts, 'zola_block' );
	$block_id = zola_resolve_block_id( (string) $atts['id'] );
	if ( ! $block_id ) {
		return '';
	}
	return do_blocks( '<!-- wp:block {"ref":' . $block_id . '} /-->' );
}

/** Register the saved-block shortcodes once the post type exists. */
function zola_register_block_shortcodes(): void {
	add_shortcode( 'zola_block', 'zola_block_shortcode' );
	if ( ! shortcode_exists( 'block' ) ) {
		add_shortcode( 'block', 'zola_block_shortcode' );
	}
}
add_action( 'init', 'zola_register_block_shortcodes' );

/** Return the saved Block chosen as the site footer, or 0 for the theme footer. */
function zola_footer_block_id(): int {
	$block_id = absint( get_theme_mod( 'zola_footer_block', 0 ) );
	if ( ! $block_id ) {
		return 0;
	}
	$block_id = zola_get_translated_post_id( $block_id );
	$block    = get_post( $block_id );
	return $block && 'wp_block' === $block->post_type && 'publish' === $block->post_status ? $block_id : 0;
}

/** Render the selected footer Block in place of the theme footer. */
function zola_render_footer_block(): bool {
	$block_id = zola_footer_block_id();
	if ( ! $block_id ) {
		return false;
	}
	echo '<footer class="site-footer site-footer--block" role="contentinfo">';
	echo do_blocks( '<!-- wp:block {"ref":' . $block_id . '} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block output is rendered and escaped by WordPress.
	echo '</footer>';
	return true;
}

/** List published saved Blocks for the Customizer footer control. */
function zola_footer_block_choices(): array {
	$choices = array( 0 => esc_html__( 'Use the theme footer', 'zola' ) );
	if ( ! post_type_exists( 'wp_block' ) ) {
		return $choices;
	}
	$blocks = get_posts( array(
		'post_type'        => 'wp_block',
		'post_status'      => 'publish',
		'numberposts'      => 100,
		'orderby'          => 'title',
		'order'            => 'ASC',
		'suppress_filters' => false,
	) );
	foreach ( $blocks as $block ) {
		$choices[ $block->ID ] = $block->post_title ? $block->post_title : sprintf( esc_html__( 'Block #%d', 'zola' ), $block->ID );
	}
	return $choices;
}
