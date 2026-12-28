<?php
/**
 * Checks for how elements look beyond a plain color (inc/builder/looks.php and
 * colors.php): gradients, text that reads on them, backgrounds, letters, hover
 * and the styles of a Button. Included by content.php.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

/* ---------- gradients ---------- */

$lk_gradient = 'linear-gradient(135deg, #1e3a8a 0%, #7c3aed/80 100%)';
zola_check( 'gradient: stored as written, its colors clean', $lk_gradient === zola_builder_sanitize_gradient( $lk_gradient ) && 'radial-gradient(#ffffff, #000000)' === zola_builder_sanitize_gradient( 'radial-gradient(#ffffff,#000000)' ) );
zola_check( 'gradient: anything else is dropped', '' === implode( '', array_map( 'zola_builder_sanitize_gradient', array( 'linear-gradient(1deg, red, blue)', 'linear-gradient(1deg, #000000)', 'linear-gradient(1deg, #000000, #ffffff), url(x)', 'conic-gradient(#000000, #ffffff)', 'gradient:nope', 'linear-gradient(135deg, #000000 0%, #ffffff 100%);}body{' ) ) ) );
$out = $html( '[zola_section bg="' . $lk_gradient . '"][/zola_section]' );
zola_check( 'gradient: behind a section, with white text on dark colors', str_contains( $out, 'background-image:linear-gradient(135deg,#1e3a8a 0%,color-mix(in srgb,#7c3aed 80%,transparent) 100%);color:#ffffff;' ) && str_contains( $out, 'zola-el-colored' ), $out );
$out = $html( '[zola_heading color="linear-gradient(90deg, #ff0000 0%, #0000ff 100%)"]Words[/zola_heading]' );
zola_check( 'gradient: in the letters of a heading, around the words only', str_contains( $out, '<span class="zola-el-gradient-text" style="--zb-text-fill:linear-gradient(90deg,#ff0000 0%,#0000ff 100%)">Words</span>' ), $out );
$out = $html( '[zola_icon icon="star" color="linear-gradient(90deg, #ff0000, #0000ff)"][/zola_icon]' );
zola_check( 'gradient: not where only a color fits', ! str_contains( $out, 'gradient' ), $out );

/* ---------- text that reads ---------- */

zola_check( 'letters: light on dark, dark on light, a site color brings its own', '#ffffff' === zola_builder_letters_on( '#111827' ) && ZOLA_DARK_LETTERS === zola_builder_letters_on( '#fde68a' ) && str_starts_with( zola_builder_letters_on( 'global:accent' ), 'var(--zola-on-accent,' ) );
zola_check( 'letters: nothing for a background one sees through', '' === zola_builder_letters_on( '#111827/20' ) && '' === zola_builder_letters_on( '' ) );
$out = $html( '[zola_section bg="#111827"][zola_row][zola_col bg="#ffffff"][/zola_col][zola_col bg="#1f2937"][/zola_col][/zola_row][/zola_section]' );
zola_check( 'letters: a light column in a dark section has the page\'s own text back', 1 === substr_count( $out, 'zola-on-light' ), $out );

/* ---------- behind the content ---------- */

$out = $html( '[zola_section pattern="dots" pattern_color="global:accent/30" pattern_size="40"][/zola_section]' );
zola_check( 'background: a pattern in its color and size', str_contains( $out, 'zola-el-bg__pattern--dots' ) && str_contains( $out, '--zb-pattern-size:40px;' ) && str_contains( $out, 'color-mix(in srgb,var(--zola-accent' ), $out );
$out = $html( '[zola_section bg_video="https://example.com/a.mp4" overlay="' . $lk_gradient . '" overlay_opacity="50"][/zola_section]' );
zola_check( 'background: a silent video that waits for the script, a way to pause it and a gradient over it', str_contains( $out, 'src="https://example.com/a.mp4" muted loop playsinline preload="none"' ) && str_contains( $out, 'zola-el-bg__pause' ) && str_contains( $out, 'zola-el-bg__overlay" style="background-image:linear-gradient(' ), $out );
$out = $html( '[zola_section bg_video="javascript:alert(1)"][/zola_section]' );
zola_check( 'background: no video from an address that is not one', ! str_contains( $out, '<video' ), $out );

/* ---------- letters ---------- */

$out = $html( '[zola_heading font="heading" weight="700" leading="1.2" tracking="0.05em" case="uppercase"]Hi[/zola_heading]' );
zola_check( 'letters: font, weight and capitals on the element', str_contains( $out, 'font-family:var(--zola-headings-font,var(--zola-font));font-weight:700;' ) && str_contains( $out, 'text-transform:uppercase;' ), $out );
$lk_used = zola_fonts_used();
zola_builder_enqueue_used( '<!-- wp:zola/heading {"font":"prompt"} --><h2>Hi</h2><!-- /wp:zola/heading -->' );
zola_check( 'letters: a font the page names is known before its words are drawn', in_array( 'prompt', zola_fonts_used()['use'], true ) );
$lk_now =& zola_fonts_used();
$lk_now = $lk_used;

/* ---------- hover ---------- */

$out = $html( '[zola_button link="#" hover_bg="#111827" hover_move="-4" hover_scale="105"]Go[/zola_button]' );
zola_check( 'hover: what changes is named by classes, its values are variables, the text follows', str_contains( $out, 'zola-hover zola-hover--self zola-hover-bg zola-hover-color zola-hover-move' ) && str_contains( $out, '--zb-hover-bg:#111827;--zb-hover-color:#ffffff;--zb-hover-y:-4px;--zb-hover-scale:1.05;' ), $out );
zola_check( 'hover: nothing on an element without it', ! str_contains( $html( '[zola_button link="#"]Go[/zola_button]' ), 'hover' ) );

/* ---------- buttons ---------- */

foreach ( array( 'primary' => '--zb-btn-bg:#ffee00;--zb-btn-color:' . ZOLA_DARK_LETTERS . ';', 'soft' => '--zb-btn-base:#ffee00;', 'underline' => '--zb-btn-base:#ffee00;', 'link' => '--zb-btn-color:#ffee00;' ) as $lk_style => $lk_css ) {
	$out = $html( '[zola_button link="#" style="' . $lk_style . '" bg="#ffee00"]Go[/zola_button]' );
	zola_check( "button: $lk_style takes its color where it belongs", str_contains( $out, 'zola-el-button--' . $lk_style ) && str_contains( $out, 'style="' . $lk_css . '"' ), $out );
}
