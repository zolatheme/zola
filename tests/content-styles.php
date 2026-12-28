<?php
/**
 * Checks for the site styles: the settings and the CSS they stand for
 * (inc/functions/site-styles.php, palette.php) and the panel's data and route
 * (inc/builder/styles.php). Included by content.php. Nothing is stored: saving
 * is caught before the theme mods are written, and the users are switched in
 * memory only.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$st_was    = get_current_user_id();
$st_option = 'theme_mods_' . get_option( 'stylesheet' );
$st_wrote  = null;
// Keep the stored mods as they are, and gather what would have been written (one mod a write): what differs from those stored.
$st_catch = static function ( $value, $old ) use ( &$st_wrote ) {
	$st_wrote = array_merge( (array) $st_wrote, array_udiff_assoc( (array) $value, (array) $old, static fn( $a, $b ): int => $a === $b ? 0 : 1 ) );
	return $old;
};
add_filter( 'pre_update_option_' . $st_option, $st_catch, 10, 2 );

$st_ask = static function ( array $styles, bool $save = true ): WP_REST_Response {
	$request = new WP_REST_Request( 'POST', '/zola/v1/builder/styles' );
	$request->set_header( 'Content-Type', 'application/json' );
	$request->set_body( wp_json_encode( array( 'styles' => (object) $styles, 'save' => $save ) ) );
	return rest_do_request( $request );
};
// The site as if nothing had been set in the panel.
$st_empty = array( 'zola_styles' => array(), 'zola_palette' => array(), 'zola_element_defaults' => array(), 'zola_custom_css' => '', 'zola_custom_tablet_css' => '', 'zola_custom_mobile_css' => '', 'zola_color_scheme' => 'light' );
$st_with  = static fn( array $mods, callable $run ): mixed => zola_with_theme_mods( $mods + $st_empty, $run );
$st_css   = static fn( array $values ): string => $st_with( array( 'zola_styles' => $values ), 'zola_style_css' );

/* ---------- the settings and their CSS ---------- */

zola_check( 'styles: nothing set prints nothing', '' === $st_css( array() ) );
zola_check( 'styles: a setting goes into its variable with its unit', ':root{--zola-button-pad-x:30px}' === $st_css( array( 'button_pad_x' => '30' ) ), $st_css( array( 'button_pad_x' => '30' ) ) );
zola_check( 'styles: a size for tablets and one for phones', 'h2{font-size:40px}@media(max-width:782px){h2{font-size:32px}}@media(max-width:600px){h2{font-size:26px}}' === $st_css( array( 'h2_size' => '40px', 'h2_size_t' => '32px', 'h2_size_m' => '26px' ) ) );
zola_check( 'styles: a value that cannot be used, or an unknown key, prints nothing', '' === $st_css( array( 'h2_size' => '40px}body{display:none', 'card_bg' => 'red;', 'link_line' => 'nope', 'made_up' => '1' ) ) );
zola_check( 'styles: a number stays inside its limits', ':root{--zola-tile-radius:40px}' === $st_css( array( 'card_radius' => '900' ) ) );
$st_out = $st_css( array( 'button_bg' => '#ffee00' ) );
zola_check( 'styles: a button color without a text color gets the text that reads on it', str_contains( $st_out, '--zola-button-color:' . ZOLA_DARK_LETTERS ) && str_contains( $st_out, '--zola-button-bg:#ffee00' ), $st_out );
zola_check( 'styles: a text color of one\'s own is left alone', ! str_contains( $st_css( array( 'button_bg' => '#ffee00', 'button_color' => '#aa0000' ) ), ZOLA_DARK_LETTERS ) );
zola_check( 'styles: a button can have a gradient', str_contains( $st_css( array( 'button_bg' => 'linear-gradient(90deg, global:accent 0%, #000000 100%)' ) ), '--zola-button-bg:linear-gradient(90deg,var(--zola-accent,' ) );
zola_check( 'styles: a mod kept by the Customizer too is not printed twice', '' === $st_with( array( 'zola_button_radius' => 40 ), 'zola_style_css' ) && str_contains( $st_with( array( 'zola_button_radius' => 40 ), 'zola_inline_css' ), '--zola-button-radius:40px' ) );
zola_check( 'styles: trying mods out leaves no trace', ! has_filter( 'theme_mod_zola_styles' ) && ! has_filter( 'theme_mod_zola_palette' ) );

$st_print = static function ( array $mods ) use ( $st_with ): string {
	ob_start();
	$st_with( $mods, 'zola_print_site_styles' );
	return (string) ob_get_clean();
};
zola_check( 'css: the site\'s own CSS, that for smaller screens inside its media query', "<style id=\"zola-custom-css\">.a{top:0}@media (max-width:782px){.b{top:1px}}</style>\n" === $st_print( array( 'zola_custom_css' => '.a{top:0}', 'zola_custom_mobile_css' => '.b{top:1px}' ) ) );
zola_check( 'css: no tag at all without any', '' === $st_print( array() ) );
zola_check( 'css: it cannot close its own tag', '' === $st_print( array( 'zola_custom_css' => '</style><script>1</script>' ) ) );

/* ---------- the palette ---------- */

zola_check( 'palette: white on a dark color, dark letters on a light one', '#ffffff' === zola_color_on( '#1e3a8a' ) && ZOLA_DARK_LETTERS === zola_color_on( '#fde68a' ) && zola_color_contrast( '#000000', '#ffffff' ) > 20.9 );
zola_check( 'palette: a color made lighter reads on a dark page', zola_color_contrast( zola_color_lighten( '#1e3a8a', '#121419' ), '#121419' ) >= 4.5 );
$st_palette = zola_palette_ready( array(
	'custom'    => array(
		array( 'slug' => 'custom-mint', 'label' => 'Mint <b>', 'value' => '#00ffaa', 'dark' => '' ),
		array( 'slug' => 'custom-mint', 'label' => 'Twice', 'value' => '#000000' ),
		array( 'slug' => 'x;}', 'label' => 'Bad', 'value' => '#000000' ),
		array( 'slug' => 'custom-bad', 'label' => 'Bad', 'value' => 'red' ),
	),
	'dark'      => array( 'accent' => '#88aaff', 'made-up' => '#000000', 'text' => 'white' ),
	'on'        => array( 'accent' => '#000000', 'custom-mint' => '#112233' ),
	'gradients' => array(
		array( 'slug' => 'sunset', 'label' => 'Sunset', 'value' => 'linear-gradient(135deg, global:custom-mint 0%, global:accent 100%)' ),
		array( 'slug' => 'broken', 'label' => 'Broken', 'value' => 'linear-gradient(1deg, url(x), red)' ),
	),
	'other'     => 'x',
) );
zola_check( 'palette: only clean colors, names and gradients are kept, a gradient may name a new color', array( 'custom-mint' ) === array_column( $st_palette['custom'], 'slug' ) && 'Mint' === $st_palette['custom'][0]['label'] && array( 'accent' => '#88aaff' ) === $st_palette['dark'] && array( 'accent' => '#000000', 'custom-mint' => '#112233' ) === $st_palette['on'] && array( 'sunset' ) === array_column( $st_palette['gradients'], 'slug' ) && ! isset( $st_palette['other'] ), (string) wp_json_encode( $st_palette ) );
zola_check( 'palette: an empty one is nothing', array() === zola_palette_ready( array( 'custom' => array(), 'dark' => array(), 'on' => array(), 'gradients' => array() ) ) );
$st_out = $st_with( array( 'zola_palette' => $st_palette ), static fn(): string => zola_colors_css() );
zola_check( 'palette: the new color, its gradient and the text on it are variables', str_contains( $st_out, '--zola-custom-mint:#00ffaa;--zola-on-custom-mint:#112233;' ) && str_contains( $st_out, '--zola-gradient-sunset:linear-gradient(135deg,var(--zola-custom-mint,#00ffaa) 0%,' ), $st_out );
zola_check( 'palette: elements can name both', $st_with( array( 'zola_palette' => $st_palette ), static fn(): bool => 'global:custom-mint/40' === zola_builder_sanitize_color( 'global:custom-mint/40' ) && 'gradient:sunset' === zola_builder_sanitize_gradient( 'gradient:sunset' ) && str_starts_with( zola_builder_gradient( 'gradient:sunset' ), 'var(--zola-gradient-sunset,linear-gradient(' ) ) );
zola_check( 'palette: once removed, they are no color', '' === $st_with( array(), static fn(): string => zola_builder_color( 'global:custom-mint' ) . zola_builder_gradient( 'gradient:sunset' ) ) );

/* ---------- light and dark ---------- */

zola_check( 'dark: a light site prints nothing for it', ! str_contains( $st_with( array(), static fn(): string => zola_colors_css() ), 'dark' ) );
$st_out = $st_with( array( 'zola_color_scheme' => 'auto', 'zola_palette' => array( 'dark' => array( 'accent' => '#88aaff' ) ) ), static fn(): string => zola_colors_css() );
zola_check( 'dark: as the device is set, with the dark value chosen', str_contains( $st_out, '@media(prefers-color-scheme:dark){:root:not([data-zola-scheme]){color-scheme:dark;' ) && str_contains( $st_out, '--zola-accent:#88aaff;' ), $st_out );
zola_check( 'dark: an unknown choice is a light site', 'light' === $st_with( array( 'zola_color_scheme' => 'blue' ), 'zola_color_scheme' ) );
zola_check( 'dark: a site that is always dark says so on the page', str_contains( $st_with( array( 'zola_color_scheme' => 'dark' ), static fn(): string => zola_color_scheme_attribute( 'lang="en"' ) ), 'data-zola-scheme="dark"' ) );
$st_button = static fn( string $scheme ): string => trim( $st_with( array( 'zola_color_scheme' => $scheme ), static fn(): string => zola_builder_render_node( zola_builder_parse_content( '[zola_scheme_switch][/zola_scheme_switch]' )[0] ) ) );
zola_check( 'dark: the Dark Mode Button shows only while visitors can choose', '' === $st_button( 'auto' ) && str_contains( $st_button( 'switch' ), 'data-zola-scheme-switch' ) );
wp_dequeue_script( 'zola-scheme' );

/* ---------- the values elements start from ---------- */

$st_defaults = zola_builder_clean_defaults( array(
	'zola_button'  => array( 'size' => 'large', 'style' => 'primary', 'radius' => 'x', 'bg' => 'global:ink', 'link' => 'https://example.com/', 'show_if' => 'visitor in', 'hide_mobile' => '1' ),
	'zola_unknown' => array( 'size' => 'large' ),
) );
zola_check( 'defaults: only looks that differ from the element\'s own are kept', array( 'zola_button' => array( 'size', 'bg' ) ) === array_map( static fn( array $set ): array => array_values( array_intersect( array( 'size', 'bg', 'style', 'radius', 'link', 'show_if', 'hide_mobile' ), array_keys( $set ) ) ), $st_defaults ), (string) wp_json_encode( $st_defaults ) );
$st_shown = static fn( string $content ): string => $st_with( array( 'zola_element_defaults' => array( 'zola_button' => array( 'size' => 'large', 'style' => 'soft' ) ) ), static fn(): string => zola_builder_registered_again( static function () use ( $content ): string {
	$tree = zola_builder_sanitize_tree( zola_builder_parse_content( $content ) );
	return zola_builder_render_node( $tree[0] ) . zola_builder_serialize_tree( $tree );
} ) );
$st_out = $st_shown( '[zola_button link="#"]Go[/zola_button]' );
zola_check( 'defaults: an element takes them, and its content stays as it was', str_contains( $st_out, 'zola-el-button--soft zola-el-button--large' ) && ! str_contains( $st_out, '"size"' ), $st_out );
$st_out = $st_shown( '[zola_button link="#" style="primary" size=""]Go[/zola_button]' );
zola_check( 'defaults: a value of the element\'s own wins, the plain one too, and is stored', str_contains( $st_out, 'zola-el-button--primary"' ) && str_contains( $st_out, '"style":"primary"' ) && str_contains( $st_out, '"size":""' ), $st_out );
zola_check( 'defaults: gone again afterwards', '' === (string) ( zola_builder_get_element( 'zola_button' )['options']['size']['default'] ?? '' ) );

/* ---------- the panel and its route ---------- */

wp_set_current_user( 0 );
zola_check( 'styles: nothing for a visitor in the editor data', array() === zola_builder_styles_for_ui() );
zola_check( 'styles: a visitor cannot save', 401 === $st_ask( array( 'values' => array( 'zola_accent_color' => '#ff0000' ) ) )->get_status() );
$st_editor = get_users( array( 'role' => 'editor', 'number' => 1, 'fields' => 'ID' ) );
if ( $st_editor ) {
	wp_set_current_user( (int) $st_editor[0] );
	zola_check( 'styles: an editor cannot change the site\'s styles, nor try them out', 403 === $st_ask( array( 'values' => array( 'zola_accent_color' => '#ff0000' ) ), false )->get_status() && array() === zola_builder_styles_for_ui() );
}

$st_admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( $st_admin ) {
	wp_set_current_user( (int) $st_admin[0] );
	$st_ui   = $st_with( array( 'zola_styles' => array( 'gutter_t' => '30px' ) ), 'zola_builder_styles_for_ui' );
	$st_keys = array_column( $st_ui['fields'], null, 'key' );
	zola_check( 'styles: every screen has something to set', ! array_diff( array_column( $st_ui['screens'], 'name' ), array( 'css', 'elements' ), array_unique( array_column( $st_ui['fields'], 'screen' ) ) ) );
	zola_check( 'styles: the nine theme colors are offered, each shown through its variable', 9 === count( array_filter( array_column( $st_ui['fields'], 'color' ) ) ) && array( '--zola-accent' ) === $st_keys['zola_accent_color']['live'] );
	zola_check( 'styles: only what differs from its default is sent, a value per screen by its own key', '30px' === ( (array) $st_ui['values'] )['gutter_t'] && ! isset( ( (array) $st_ui['values'] )['gutter'] ) );

	$st_wrote = null;
	$st_res   = $st_ask( array( 'values' => array( 'zola_accent_color' => '#AA3300', 'zola_site_width' => '5000', 'zola_font_family' => 'prompt', 'card_pad' => '12', 'blogname' => 'Hacked', 'zola_unknown' => 'x' ), 'css' => array( 'zola_custom_css' => 'b{color:red}', 'zola_code_head' => '<script>' ) ) );
	zola_check( 'styles: saved, a width kept inside its limits', 200 === $st_res->get_status() && is_array( $st_wrote ) && '#AA3300' === strtoupper( $st_wrote['zola_accent_color'] ?? '' ) && 1680 === ( $st_wrote['zola_site_width'] ?? 0 ) && 'prompt' === ( $st_wrote['zola_font_family'] ?? '' ) && '12' === ( $st_wrote['zola_styles']['card_pad'] ?? '' ) && 'b{color:red}' === ( $st_wrote['zola_custom_css'] ?? '' ), wp_json_encode( $st_wrote ) );
	zola_check( 'styles: keys outside the panel are never written', is_array( $st_wrote ) && ! array_intersect( array( 'blogname', 'zola_unknown', 'zola_code_head' ), array_keys( $st_wrote ) ) && 'Hacked' !== get_option( 'blogname' ) );
	$st_wrote = null;
	$st_res   = $st_ask( array( 'values' => array( 'button_bg' => 'global:custom-new', 'zola_layout_style' => 'boxed' ), 'palette' => array( 'custom' => array( array( 'slug' => 'custom-new', 'label' => 'New', 'value' => '#abcdef' ) ) ) ), false )->get_data();
	zola_check( 'styles: trying out writes nothing and answers with the CSS, the colors and the box', null === $st_wrote && str_contains( $st_res['css']['zola-site-styles'], '--zola-button-bg:var(--zola-custom-new,#abcdef)' ) && str_contains( $st_res['css']['zola-components-inline-css'], ':root[data-zola-scheme=dark]' ) && 'custom-new' === end( $st_res['colors'] )['name'] && true === $st_res['boxed'], (string) wp_json_encode( $st_res['css']['zola-site-styles'] ?? '' ) );
	zola_check( 'styles: a value that cannot be used is refused, nothing written', 400 === $st_ask( array( 'values' => array( 'zola_accent_color' => 'red;}' ) ) )->get_status() && null === $st_wrote );
	zola_check( 'styles: a font outside the list is refused', 400 === $st_ask( array( 'values' => array( 'zola_font_family' => 'Comic' ) ) )->get_status() );
	zola_check( 'styles: CSS with a tag in it is refused', 400 === $st_ask( array( 'css' => array( 'zola_custom_css' => '</style><b>' ) ) )->get_status() && null === $st_wrote );
	$st_no = static fn( array $caps, array $asked, array $args ): array => 'edit_css' === $args[0] ? array_diff_key( $caps, array_flip( $asked ) ) : $caps;
	add_filter( 'user_has_cap', $st_no, 10, 3 );
	$st_ask( array( 'css' => array( 'zola_custom_css' => 'b{color:red}' ) ) );
	zola_check( 'styles: without the right to edit CSS there is no such screen and none is saved', null === $st_wrote && ! in_array( 'css', array_column( zola_builder_styles_for_ui()['screens'], 'name' ), true ) );
	remove_filter( 'user_has_cap', $st_no, 10 );
}

remove_filter( 'pre_update_option_' . $st_option, $st_catch, 10 );
wp_set_current_user( $st_was );
