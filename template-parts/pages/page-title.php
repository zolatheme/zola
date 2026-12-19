<?php
/**
 * The title band at the top of a page or a list: breadcrumbs, a small label
 * and the main heading.
 *
 * $args:
 * - tag          'section' (default) or 'header'.
 * - class        Extra classes, such as 'page-intro--compact'.
 * - eyebrow      The small label above the heading, plain text. Empty prints none.
 * - title        The heading, as HTML the caller has escaped.
 * - description  True prints the archive description under the heading.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$zola_intro = wp_parse_args( $args, array( 'tag' => 'section', 'class' => '', 'eyebrow' => '', 'title' => '', 'description' => false ) );
$zola_tag   = 'header' === $zola_intro['tag'] ? 'header' : 'section';
?>
<<?php echo $zola_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- One of two tag names. ?> class="<?php echo esc_attr( trim( 'page-intro ' . $zola_intro['class'] ) ); ?>"><div class="wrap"><?php zola_breadcrumbs(); ?><?php if ( $zola_intro['eyebrow'] ) : ?><p class="eyebrow" data-reveal><?php echo esc_html( $zola_intro['eyebrow'] ); ?></p><?php endif; ?><h1 data-reveal><?php echo wp_kses_post( $zola_intro['title'] ); ?></h1><?php if ( $zola_intro['description'] ) { the_archive_description( '<div class="archive-description">', '</div>' ); } ?></div></<?php echo $zola_tag; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
