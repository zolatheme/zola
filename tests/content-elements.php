<?php
/**
 * Checks for the parts the builder draws itself that were once blocks: the
 * background picture and overlay, the Icon Box, Testimonial, Counter and Call
 * to Action. Included by content.php, which defines $html.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$theme_blocks = array_filter( array_keys( WP_Block_Type_Registry::get_instance()->get_all_registered() ), static fn( string $name ): bool => str_starts_with( $name, 'zola/' ) );
zola_check( 'elements: the theme registers no blocks; its page parts are builder elements', ! $theme_blocks, implode( ', ', $theme_blocks ) );

// Their stylesheets: one small file each, printed inline on the pages that use it.
zola_builder_register_element_styles();
foreach ( array( 'zola_icon_box' => 'zola-icon-box', 'zola_testimonial' => 'zola-testimonial', 'zola_counter' => 'zola-counter', 'zola_cta' => 'zola-cta' ) as $tag => $class ) {
	$handle = zola_builder_get_element( $tag )['styles'][0] ?? '';
	$path   = (string) wp_styles()->get_data( $handle, 'path' );
	zola_check( "$tag: its stylesheet is registered to be inlined", is_readable( $path ) && str_contains( (string) file_get_contents( $path ), ".$class {" ), "$handle $path" );
	wp_dequeue_style( $handle );
	$html( "[$tag title=\"x\" name=\"x\" number=\"1\" heading=\"x\"][/$tag]" );
	zola_check( "$tag: its stylesheet is queued where it is used", in_array( $handle, wp_styles()->queue, true ) );
}

// Backgrounds: the picture and overlay of the background options.
$image = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) );
if ( $image ) {
	$out = $html( '[zola_section bg_image="' . $image[0] . '" overlay="global:accent" overlay_opacity="40"][/zola_section]' );
	zola_check( 'background: picture and overlay behind the content, hidden from screen readers', str_contains( $out, '<div class="zola-el-bg" aria-hidden="true"><img' ) && str_contains( $out, 'class="zola-el-bg__image"' ) && str_contains( $out, 'zola-el-section zola-el-media ' ), $out );
	zola_check( 'background: a theme color for the overlay follows the Customizer', str_contains( $out, '<span class="zola-el-bg__overlay" style="background-color:var(--zola-accent,' ) && str_contains( $out, 'opacity:0.4;' ), $out );
	$out = $html( '[zola_section bg_image="' . $image[0] . '"][/zola_section]' );
	zola_check( 'background: no overlay unless it has a strength', str_contains( $out, 'zola-el-bg__image' ) && ! str_contains( $out, 'zola-el-bg__overlay' ), $out );
}
$out = $html( '[zola_section overlay="#ff0000" overlay_opacity="50"][/zola_section]' );
zola_check( 'background: an overlay with no picture draws nothing', ! str_contains( $out, 'zola-el-bg' ) && ! str_contains( $out, 'zola-el-media' ), $out );

// Icon Box.
$out = $html( '[zola_icon_box title="A & B" level="4" layout="left" align="left" icon_width="96px"]<p>Words</p><script>x</script>[/zola_icon_box]' );
zola_check( 'icon box: title at its level, text kept, no script', str_contains( $out, '<h4 class="zola-icon-box__title">A &amp; B</h4>' ) && str_contains( $out, '<div class="zola-icon-box__text"><p>Words</p>' ) && ! str_contains( $out, '<script' ), $out );
zola_check( 'icon box: layout, alignment and width on its root', str_contains( $out, 'class="zola-icon-box zola-icon-box--left zola-icon-box--align-left"' ) && str_contains( $out, '--zola-icon-w:96px' ), $out );
zola_check( 'icon box: no block wrapper class', ! str_contains( $out, 'wp-block-' ), $out );
$out = $html( '[zola_icon_box title="x"]Plain[/zola_icon_box]' );
zola_check( 'icon box: plain text becomes a paragraph', str_contains( $out, '<p class="zola-icon-box__text">Plain</p>' ), $out );
$out = $html( '[zola_icon_box circle="1" circle_color="global:accent" title="x"][/zola_icon_box]' );
zola_check( 'icon box: a theme color for the circle follows the Customizer', str_contains( $out, 'zola-icon-box--circle' ) && str_contains( $out, '--zola-icon-bg:var(--zola-accent,' ), $out );
$out = $html( '[zola_icon_box circle_color="#ff0000" title="x"][/zola_icon_box]' );
zola_check( 'icon box: no circle color without a circle', ! str_contains( $out, '--zola-icon-bg' ), $out );
zola_check( 'icon box: nothing at all when it is empty', '' === trim( $html( '[zola_icon_box id="999999999"][/zola_icon_box]' ) ) );

// Testimonial.
$out = $html( '[zola_testimonial name="Ann &amp; Co" role="CEO" rating="4" align="center" card="1"]<p>Kind words</p>[/zola_testimonial]' );
zola_check( 'testimonial: stars say the rating', str_contains( $out, 'aria-label="' . esc_attr( sprintf( __( 'Rated %d out of 5', 'zola' ), 4 ) ) . '">★★★★☆</div>' ), $out );
zola_check( 'testimonial: quote, name and role', str_contains( $out, '<blockquote class="zola-testimonial__quote"><p>Kind words</p></blockquote>' ) && str_contains( $out, '<cite class="zola-testimonial__name">Ann &amp; Co</cite>' ) && str_contains( $out, '<span class="zola-testimonial__role">CEO</span>' ), $out );
zola_check( 'testimonial: card and alignment', str_contains( $out, 'class="zola-testimonial zola-testimonial--align-center zola-testimonial--card"' ), $out );
zola_check( 'testimonial: nothing at all when it is empty', '' === trim( $html( '[zola_testimonial][/zola_testimonial]' ) ) );

// Counter.
$out = $html( '[zola_counter number="1,200" prefix="&lt;b&gt;" suffix="+" align="right"]Happy clients[/zola_counter]' );
zola_check( 'counter: counts up to the number, shown as written', str_contains( $out, 'data-count="1200" data-display="1,200">1,200</span>' ), $out );
zola_check( 'counter: prefix and suffix are text', ! str_contains( $out, '<b>' ) && str_contains( $out, '<span class="zola-counter__suffix">+</span>' ), $out );
zola_check( 'counter: label and alignment', str_contains( $out, '<div class="zola-counter__label">Happy clients</div>' ) && str_contains( $out, 'zola-counter--align-right' ), $out );
$out = $html( '[zola_counter number="many"]x[/zola_counter]' );
zola_check( 'counter: a word is shown, not counted', str_contains( $out, '>many</span>' ) && ! str_contains( $out, 'data-count' ), $out );

// Call to Action.
$out = $html( '[zola_cta heading="Ready?" level="3" primary="Call us" primary_link="https://example.com/?a=1&b=2" secondary="Read the plans" secondary_link="javascript:alert(1)" new_tab="1" layout="stacked" bg="#000000" color="#ffffff"]<p>Text</p>[/zola_cta]' );
zola_check( 'cta: heading at its level and the text', str_contains( $out, '<h3 class="zola-cta__heading">Ready?</h3>' ) && str_contains( $out, '<div class="zola-cta__description"><p>Text</p></div>' ), $out );
zola_check( 'cta: a button needs a safe link', 1 === substr_count( $out, 'class="zola-el-button ' ) && ! str_contains( $out, 'javascript' ) && str_contains( $out, 'href="https://example.com/?a=1&#038;b=2" target="_blank" rel="noopener noreferrer">Call us</a>' ), $out );
zola_check( 'cta: colors on its root', str_contains( $out, 'class="zola-cta zola-cta--stacked zola-el-colored"' ) && str_contains( $out, 'background-color:#000000;color:#ffffff;' ), $out );
$out = $html( '[zola_cta heading="x" bg="global:accent"][/zola_cta]' );
zola_check( 'cta: a theme color as background, with the text that reads on it', str_contains( $out, 'background-color:var(--zola-accent,' ) && str_contains( $out, ';color:var(--zola-on-accent,' ), $out );
zola_check( 'cta: nothing at all when it is empty', '' === trim( $html( '[zola_cta primary="No link"][/zola_cta]' ) ) );
