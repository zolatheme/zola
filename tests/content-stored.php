<?php
/**
 * Checks for the way elements are stored: as nested block markup with their
 * options in the comment and their words as HTML, read back without a loss,
 * and shown the same as the older shortcodes.
 * Included by content.php, which defines $html, $tree, $store and $shape.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$stored_user = get_current_user_id();
wp_set_current_user( (int) get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] );
$kept   = static fn( array $nodes ): array => $tree( zola_builder_serialize_tree( zola_builder_sanitize_tree( $nodes ) ) );
$same   = static fn( array $nodes ): bool => zola_builder_sanitize_tree( $nodes ) === $kept( $nodes );
$leaf   = static fn( string $tag, string $content = '', array $atts = array() ): array => zola_builder_node( $tag, $atts, $content );
$holder = static fn( array ...$children ): array => array( zola_builder_node( 'zola_section', array(), '', array( zola_builder_node( 'zola_row', array(), '', array( zola_builder_node( 'zola_col', array(), '', $children ) ) ) ) ) );
$words  = static fn( array $nodes ): string => $nodes[0]['children'][0]['children'][0]['children'][0]['content'] ?? '(none)';
$bare   = static fn( string $out ): string => trim( (string) preg_replace( array( '/(?<=[a-z]-)\d+/', '/\s+/' ), array( 'N', ' ' ), $out ) );

$old = '[zola_section bg="#ffffff" pad_top="10px" pad_top_m="4px"][zola_heading level="3"]Hi [there] &amp; "you"[/zola_heading][zola_row][zola_col span="4" span_t="6" span_m="12"][zola_text]<p>One</p>' . "\n" . '<p>Two</p>[/zola_text][/zola_col][zola_col span="8"][/zola_col][/zola_row][zola_button link="https://example.com/?a=1&amp;b=2" new_tab="1"]Go[/zola_button][zola_gallery ids="1,2"][/zola_gallery][zola_spacer][/zola_spacer][/zola_section]';
$new = zola_builder_get_element( 'zola_section' )['options'];
$old = isset( $new['pad_top_m'] ) ? $old : str_replace( array( ' pad_top="10px"', ' pad_top_m="4px"' ), array( ' mt="10px"', ' mt_m="4px"' ), $old );
$pad = isset( $new['pad_top_m'] ) ? 'padTop' : 'mt';
$new = <<<HTML
<!-- wp:zola/section {"bg":"#ffffff","$pad":{"lg":"10px","sm":"4px"}} -->
	<!-- wp:zola/heading {"level":3} -->
	<h3>Hi &#91;there&#93; &amp; "you"</h3>
	<!-- /wp:zola/heading -->
	<!-- wp:zola/row -->
		<!-- wp:zola/col {"span":{"lg":4,"md":6,"sm":12}} -->
			<!-- wp:zola/text -->
			<p>One</p>
			<p>Two</p>
			<!-- /wp:zola/text -->
		<!-- /wp:zola/col -->
		<!-- wp:zola/col {"span":8} /-->
	<!-- /wp:zola/row -->
	<!-- wp:zola/button {"newTab":true} -->
	<a href="https://example.com/?a=1&amp;b=2">Go</a>
	<!-- /wp:zola/button -->
	<!-- wp:zola/gallery {"ids":[1,2]} /-->
	<!-- wp:zola/spacer /-->
<!-- /wp:zola/section -->
HTML;
zola_check( 'stored: nested blocks, options in the comment, words as HTML, each level indented', $new === $store( $old ), $store( $old ) );
zola_check( 'stored: read back the same, and written the same again', $tree( $old ) === $tree( $new ) && $new === $store( $new ) );
zola_check( 'stored: both forms show the same page', $bare( $html( $old ) ) === $bare( $html( $new ) ) && str_contains( $html( $new ), 'Hi [there]' ), $html( $new ) );
zola_check( 'stored: and the same outside page content', $bare( do_shortcode( $old ) ) === $bare( do_blocks( $new ) ) && $bare( zola_builder_render_html( $old ) ) === $bare( zola_builder_render_html( $new ) ), do_blocks( $new ) );
zola_check( 'stored: WordPress reads it as one block and writes it back untouched', 1 === count( parse_blocks( $new ) ) && $new === serialize_blocks( parse_blocks( $new ) ) );

// Every element with every option, on every screen.
$sample = static function ( array $field ) {
	$choices = array_map( 'strval', array_keys( $field['choices'] ?? array() ) );
	$values  = array( 'toggle' => empty( $field['default'] ) ? '1' : '', 'number' => (string) max( 7, (int) ( $field['min'] ?? 0 ) ), 'select' => end( $choices ), 'color' => 'global:accent/40', 'length' => '1.5rem', 'sides' => '1px 2px', 'offset' => '-1.5rem', 'conditions' => 'visitor in and role is editor or date from 2027-01-02T03:04', 'image' => '12', 'block' => '12', 'images' => '12,7', 'url' => 'https://example.com/ก?a=1&b=2', 'icon' => 'heart', 'class' => 'a b--c', 'anchor' => 'ที่-นี่', 'datetime' => '2027-01-02T03:04', 'email' => 'a@example.com', 'textarea' => "หนึ่ง | 1\n\nสอง -- <b> \"2\" & \\", 'text' => 'ไทย -- --> <i> &amp; &lt; "q" \'s\' [zola_row] {"a":1} \\' );
	return $values[ $field['type'] ?? 'text' ] ?? null;
};
$lost  = array();
$names = array();
foreach ( zola_builder_get_elements() as $tag => $element ) {
	$name    = zola_builder_block_name( $tag );
	$names[] = $name;
	$keys    = array_keys( array_filter( $element['options'], static fn( array $field ): bool => ! isset( $field['device'] ) ) );
	$node    = zola_builder_node( $tag, array_filter( array_map( $sample, $element['options'] ), 'is_string' ), 'word <b>x</b>' );
	$clean   = zola_builder_sanitize_tree( array( $node ) );
	if ( ! preg_match( '~^zola/[a-z][a-z0-9-]*$~', $name ) || $tag !== zola_builder_block_tag( $name ) || count( array_unique( array_map( 'zola_builder_option_name', $keys ) ) ) !== count( $keys ) || count( array_filter( $element['options'], static fn( array $field ): bool => null === $sample( $field ) ) ) || ! $same( array( $node ) ) || ! $same( array( zola_builder_node( $tag ) ) ) ) {
		$lost[] = $tag;
	}
	if ( $clean !== zola_builder_sanitize_tree( zola_builder_read_blocks( serialize_blocks( parse_blocks( zola_builder_serialize_tree( $clean ) ) ) ) ) ) {
		$lost[] = $tag . ' (written by WordPress)';
	}
}
zola_check( 'stored: every element with every option on every screen is read back the same', count( $names ) > 100 && ! $lost, implode( ', ', $lost ) );

// Values that could end a comment, a string or a shortcode early.
foreach ( array( '-->', '--', '<!-- /wp:zola/section -->', '"', '\\', 'a\\', '\\"', '&amp;', '&lt;', 'a < b > c', '&#91;', '[/zola_heading]', '}} -->', "it's", 'ก ข', '1', '0', 'true', 'null', '😀' ) as $text ) {
	$node = $holder( $leaf( 'zola_heading', $text, array( 'anchor' => 'x', 'layer' => $text ) ), $leaf( 'zola_paragraph', 'After' ) );
	zola_check( "stored: $text comes back as it was", $same( $node ) && 'After' === $kept( $node )[0]['children'][0]['children'][0]['children'][1]['content'], zola_builder_serialize_tree( zola_builder_sanitize_tree( $node ) ) );
}
zola_check( 'stored: a list of lines stays on lines', "One | 1\n\nTwo" === ( $kept( array( zola_builder_node( 'zola_repeater', array( 'items' => "One | 1\n\nTwo" ) ) ) )[0]['atts']['items'] ?? '' ) );

// People who may not post any HTML: WordPress cleans the blocks as they are saved.
$cleaned = wp_unslash( wp_filter_post_kses( wp_slash( $new ) ) );
zola_check( 'stored: cleaned by WordPress it is still the same', $tree( $new ) === $tree( $cleaned ), $cleaned );
$node    = $holder( $leaf( 'zola_heading', 'A & b < c', array( 'layer' => 'x & y < z &amp; "q" \\' ) ), $leaf( 'zola_button', 'Go', array( 'link' => '/?a=1&b=2#ก' ) ) );
$cleaned = wp_unslash( wp_filter_post_kses( wp_slash( zola_builder_serialize_tree( zola_builder_sanitize_tree( $node ) ) ) ) );
zola_check( 'stored: and so are signs in the options and the words', zola_builder_sanitize_tree( $node ) === $tree( $cleaned ), $cleaned );

// Several lines of HTML.
foreach ( array( "<ul>\n\t<li>One</li>\n\n\t<li>Two</li>\n</ul>\n<p>x</p>", "<pre>a\n\tb\n\n\t\t\tc\n</pre>\n<p>x</p>", "<p>a</p>\n\n\n<p>b</p>" ) as $lines ) {
	$node = $holder( $leaf( 'zola_text', $lines ) );
	zola_check( 'stored: the lines of a text come back as they were', $lines === $words( $kept( $node ) ), $words( $kept( $node ) ) );
}
$code = "<div class=\"x\">\n  <pre>1\n\n\n   2</pre>\n\t\t\t</div>\n<script>\nvar a = 1 < 2;\n\n// b\n</script>";
$node = $holder( $leaf( 'zola_html', $code ) );
zola_check( 'stored: code of one’s own comes back to the letter', $code === $words( $kept( $node ) ), $words( $kept( $node ) ) );
// What the block editor makes of a block it does not know: no empty lines, no indentation in front.
$saved = (string) preg_replace( '/\n+/', "\n", zola_builder_serialize_tree( zola_builder_sanitize_tree( $node ) ) );
zola_check( 'stored: also after the block editor wrote it', $code === $words( $tree( $saved ) ), $saved );
$hand = "<!-- wp:zola/section --><!-- wp:zola/row --><!-- wp:zola/col {\"span\":\"6\"} --><!-- wp:zola/text -->\n<p>One\ntwo</p>\n<!-- /wp:zola/text --><!-- wp:zola/button --><a class=\"b\" href=\"/x\">Go <b>on</b></a><!-- /wp:zola/button --><!-- /wp:zola/col --><!-- /wp:zola/row --><!-- /wp:zola/section -->";
zola_check( 'stored: written by hand on one line it works as well', 'section(row(col(text,button)))' === $shape( $tree( $hand ) ) && "<p>One\ntwo</p>" === $words( $tree( $hand ) ) && array( 'link' => '/x' ) === $tree( $hand )[0]['children'][0]['children'][0]['children'][1]['atts'] && 'Go on' === $tree( $hand )[0]['children'][0]['children'][0]['children'][1]['content'], wp_json_encode( $tree( $hand ) ) );
zola_check( 'stored: options that are not real ones are dropped', array( 'span' => '6' ) === $tree( '<!-- wp:zola/col {"span":{"lg":6,"xl":3},"nope":1,"bg":{"a":[1]},"align":["x"]} /-->' )[0]['atts'], wp_json_encode( $tree( '<!-- wp:zola/col {"span":{"lg":6,"xl":3},"nope":1,"bg":{"a":[1]},"align":["x"]} /-->' ) ) );
zola_check( 'stored: broken options leave the element with none', array() === $tree( '<!-- wp:zola/col {"span":} /-->' )[0]['atts'] );

// Beside and inside other blocks.
$beside = "<!-- wp:paragraph -->\n<p>First</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:zola/heading -->\n<h2>Ours</h2>\n<!-- /wp:zola/heading -->\n\nLoose\n\nwords\n\n<!-- wp:zola/unknown {\"a\":1} -->\n<p>Later</p>\n<!-- /wp:zola/unknown -->";
$stays  = str_replace( "Loose\n\nwords", "<!-- wp:html -->\nLoose\n\nwords\n<!-- /wp:html -->", $beside );
zola_check( 'stored: other blocks, loose words and elements that are gone are kept', $stays === $store( $beside ) && $stays === $store( $stays ), $store( $beside ) );
zola_check( 'stored: loose words beside blocks get no paragraphs, before and after', $bare( $html( $beside ) ) === $bare( $html( $stays ) ) && ! str_contains( $html( $beside ), '<p>Loose' ), $html( $beside ) );
$inside = "<!-- wp:zola/section -->\n\t<!-- wp:group -->\n<div class=\"wp-block-group\"><!-- wp:zola/button -->\n<a href=\"#in\">In</a>\n<!-- /wp:zola/button --></div>\n<!-- /wp:group -->\n\tLoose\n\t<!-- wp:shortcode -->[zola_heading]Old[/zola_heading]<!-- /wp:shortcode -->\n<!-- /wp:zola/section -->";
zola_check( 'stored: a block of WordPress inside an element stays one', 'section(raw,raw,heading)' === $shape( $tree( $inside ) ) && $tree( $inside ) === $tree( $store( $inside ) ) && str_contains( $store( $inside ), '<!-- wp:group -->' ), $store( $inside ) );
zola_check( 'stored: and shows, with the element in it', (bool) preg_match( '~<section.*wp-block-group.*zola-el-button.*href="#in".*<p>Loose</p>.*zola-el-heading.*</section>~s', $html( $inside ) ) && ! preg_match( '/slot|<!--/', $html( $inside ) ), $html( $inside ) );
$group = "<!-- wp:group -->\n<div class=\"wp-block-group\">\n<!-- wp:zola/heading -->\n<h2>\"In\" [gallery]</h2>\n<!-- /wp:zola/heading -->\n</div>\n<!-- /wp:group -->";
zola_check( 'stored: an element inside a group shows as it is', str_contains( $html( $group ), '>&quot;In&quot; [gallery]</h2>' ) && 1 === substr_count( $html( $group ), '<h2' ), $html( $group ) );
foreach ( array( '<!-- wp:paragraph --><p>x</p>', '<!-- /wp:zola/section --><p>x</p>', 'a<!-- wp:more /-->b', '<!-- x' ) as $raw ) {
	$out = zola_builder_serialize_tree( zola_builder_sanitize_tree( array( zola_builder_node( 'zola_section', array(), '', array( $leaf( '', $raw ), $leaf( 'zola_heading', 'After' ) ) ), $leaf( 'zola_spacer' ) ) ) );
	zola_check( "stored: $raw inside an element cannot end it", 'section(raw,heading),spacer' === $shape( $tree( $out ) ) || ( '<!-- x' === $raw && 'section(heading),spacer' === $shape( $tree( $out ) ) ), $out );
}
$open = $tree( '<!-- wp:zola/section --><!-- wp:zola/heading --><h2>A</h2><!-- /wp:zola/heading --><!-- wp:zola/spacer /-->' );
zola_check( 'stored: a section that is not closed holds what follows', 'section(heading,spacer)' === $shape( $open ), $shape( $open ) );
zola_check( 'stored: a closing shortcode on its own leaves the page as it is', 'raw' === $shape( $tree( '<!-- wp:zola/section -->[/zola_row]<!-- /wp:zola/section -->' ) ) && str_contains( $html( '<!-- wp:zola/section -->[/zola_row]<!-- /wp:zola/section -->' ), '<section' ) );

// Posts without blocks keep their automatic paragraphs.
$classic = "Words\n\nmore words\n\n[zola_button link=\"#\"]Go[/zola_button]";
zola_check( 'stored: a post without blocks keeps shortcodes', $classic === $store( $classic ) && str_contains( $html( $classic ), '<p>more words</p>' ), $store( $classic ) );

// What reads the stored words.
zola_check( 'stored: the words of a page, without its options', 'Hi [there] & "you" One Two Go' === zola_builder_plain_text( $new ) && zola_builder_plain_text( $old ) === zola_builder_plain_text( $new ), zola_builder_plain_text( $new ) );
$used = zola_builder_used_elements( $new );
sort( $used );
$was = zola_builder_used_elements( $old );
sort( $was );
zola_check( 'stored: the elements a page uses are found in both forms', $used === $was && 9 === count( $used ) && ! zola_builder_used_elements( "<!-- wp:paragraph --><p>zola/row</p><!-- /wp:paragraph -->" ), implode( ' ', $used ) );
zola_check( 'stored: SEO plugins and the page header recognise it', zola_seo_has_builder_content( $new ) && ! zola_seo_has_builder_content( '<!-- wp:paragraph --><p>x</p><!-- /wp:paragraph -->' ) );

$many  = "<!-- wp:zola/section -->\n" . str_repeat( "<!-- wp:zola/row -->\n<!-- wp:zola/col {\"span\":6} -->\n<!-- wp:zola/heading {\"level\":3} -->\n<h3>x</h3>\n<!-- /wp:zola/heading -->\n<!-- /wp:zola/col -->\n<!-- /wp:zola/row -->\n", 2000 ) . '<!-- /wp:zola/section -->';
$began = microtime( true );
$count = count( $tree( $many )[0]['children'] );
$took  = microtime( true ) - $began;
zola_check( 'stored: a very long page is read quickly', 2000 === $count && $took < 1.5, round( $took, 2 ) . 's' );
wp_set_current_user( $stored_user );
