<?php
/**
 * Builder content tests: parsing, storing, cleaning and rendering.
 * Reads the site's posts but changes nothing.
 *
 * @package Zola
 */

require __DIR__ . '/bootstrap.php';

$admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $admin[0] );

// An SEO plugin may be set to change links in the content: here the theme's own markup is read.
add_filter( 'rank_math/link/add_attributes', '__return_false' );

// Everything on the site as it is now, to tell at the end that the tests changed none of it.
$stored_posts = static fn(): array => array_column( $GLOBALS['wpdb']->get_results( "SELECT ID, CONCAT( post_status, post_modified, MD5( post_content ) ) AS state FROM {$GLOBALS['wpdb']->posts}", ARRAY_A ), 'state', 'ID' );
$stored_start = $stored_posts();

$tree  = static fn( string $content ): array => zola_builder_sanitize_tree( zola_builder_parse_content( $content ) );
$store = static fn( string $content ): string => zola_builder_serialize_tree( $tree( $content ) );
$html  = static fn( string $content ): string => (string) apply_filters( 'the_content', $content );
$shape = static function ( array $nodes ) use ( &$shape ): string {
	return implode( ',', array_map( static fn( $node ) => ( $node['tag'] ? substr( $node['tag'], 5 ) : 'raw' ) . ( $node['children'] ? '(' . $shape( $node['children'] ) . ')' : '' ), $nodes ) );
};
$plain = static function ( array $nodes ) use ( &$plain ): array {
	return array_map( static function ( $node ) use ( $plain ) {
		unset( $node['id'] );
		$node['children'] = $plain( $node['children'] );
		return $node;
	}, $nodes );
};

// Nesting.
$nested = '[zola_section bg="#ffffff"][zola_row][zola_col span="6"][zola_row gap="10px"][zola_col span="4"][zola_text]<p>deep</p>[/zola_text][/zola_col][/zola_row][/zola_col][zola_col span="6"][zola_button link="#"]Go[/zola_button][/zola_col][/zola_row][/zola_section]';
$parsed = 'section(row(col(row(col(text))),col(button)))';
zola_check( 'a row nests inside a row', $parsed === $shape( $tree( $nested ) ), $shape( $tree( $nested ) ) );
$out = $html( $nested );
zola_check( 'nested content renders whole', 2 === substr_count( $out, 'zola-el-row ' ) && ! str_contains( $out, '[' ) && substr_count( $out, '<div' ) === substr_count( $out, '</div' ), $out );
zola_check( 'no placeholder or stray paragraph is left', ! str_contains( $out, 'zola-builder-slot' ) && ! preg_match( '~<p>\s*<section~', $out ), $out );
$out = $html( "[zola_section]\n\n[zola_row]\n[zola_col span=\"6\"]\n\nHello there\n\n[/zola_col]\n[/zola_row]\n\n[/zola_section]" );
zola_check( 'multi-line content keeps its structure', (bool) preg_match( '~zola-el-col[^>]*><p>Hello there</p>~', $out ), $out );
zola_check( 'an unclosed container keeps what follows', 'section(row,text)' === $shape( $tree( '[zola_section][zola_row][zola_text]x[/zola_text][/zola_section]' ) ) );
zola_check( 'an escaped [[tag]] is left alone', ! str_contains( $html( '[[zola_button link="#"]]' ), '<a' ) );
zola_check( 'tags inside block comments are left alone', str_contains( zola_builder_extract_elements( '<!-- wp:x {"a":"[zola_row]"} -->' ), '[zola_row]' ) );

// Storing.
$stored = $store( $nested );
zola_check( 'elements are stored as blocks', str_starts_with( $stored, '<!-- wp:zola/section {"bg":"#ffffff"} -->' ), $stored );
zola_check( 'storing twice changes nothing', $store( $stored ) === $stored );
zola_check( 'stored content renders the same', trim( $html( $stored ) ) === trim( $html( $nested ) ) );

// Content made elsewhere is never rewritten.
foreach ( get_posts( array( 'post_type' => array( 'page', 'post', 'wp_block' ), 'post_status' => 'any', 'numberposts' => -1 ) ) as $existing ) {
	if ( '' !== trim( $existing->post_content ) ) {
		$same = preg_replace( '/\s+/', '', $store( $existing->post_content ) ) === preg_replace( '/\s+/', '', $existing->post_content );
		zola_check( "existing content of post {$existing->ID} is kept", $same );
	}
}
$mixed = "<!-- wp:paragraph -->\n<p>Before</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:shortcode -->\n$nested\n<!-- /wp:shortcode -->\n\n<!-- wp:group {\"layout\":{\"type\":\"constrained\"}} -->\n<div class=\"wp-block-group\"><!-- wp:shortcode -->[zola_button link=\"#\"]In group[/zola_button]<!-- /wp:shortcode --></div>\n<!-- /wp:group -->";
zola_check( 'other blocks stay whole', "raw,$parsed,raw" === $shape( $tree( $mixed ) ), $shape( $tree( $mixed ) ) );
$settings = "<!-- wp:x/list {\"query\":{\"tax\":{},\"ids\":[]},\"a\":\"\\u003cb\\u003e\"} -->\n<div>In</div>\n<!-- /wp:x/list -->\n\n<!-- wp:x/void {\"o\":{}} /-->";
zola_check( 'other blocks keep their settings exactly as written', $store( $settings ) === $settings, $store( $settings ) );
$twice = $store( $mixed );
zola_check( 'mixed content round-trips', $twice === str_replace( "<!-- wp:shortcode -->\n$nested\n<!-- /wp:shortcode -->", $stored, $mixed ) && $tree( $twice ) === $tree( $mixed ), $twice );
zola_check( 'a button inside a group block renders', str_contains( $html( $mixed ), '>In group</a>' ) );
$split = "<!-- wp:shortcode -->[zola_section]<!-- /wp:shortcode -->\n\n<!-- wp:paragraph -->\n<p>Mid</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:shortcode -->[/zola_section]<!-- /wp:shortcode -->";
zola_check( 'a section split across blocks is kept', $store( $split ) === $split, $store( $split ) );
$gallery = "<!-- wp:shortcode -->\n[gallery ids=\"1\"]\n<!-- /wp:shortcode -->";
zola_check( 'other shortcodes are kept', $store( $gallery ) === $gallery );
$classic = "Line one\n\nLine two\n\n[zola_section][/zola_section]";
zola_check( 'classic content stays block-free', ! has_blocks( $store( $classic ) ) && str_starts_with( $store( $classic ), "Line one\n\nLine two" ) );

// Hostile and odd input.
$hostile = array( array(
	'id'       => 'a"><script>',
	'tag'      => 'zola_section',
	'atts'     => array( 'bg' => 'red;}', 'padding' => '1px;x:y', 'width' => 'nope', 'foo' => 'bar' ),
	'children' => array(
		array( 'tag' => 'zola_text', 'content' => '<p onclick="x()">A [x] "q" [/zola_text] <script>1</script><!-- wp:html --></p>', 'atts' => array( 'align' => 'center' ) ),
		array( 'tag' => 'zola_button', 'content' => 'a < b & "c" [d] \\ <b>', 'atts' => array( 'link' => 'https://e.com/?a=1&b=[2]', 'new_tab' => true ) ),
		array( 'tag' => 'zola_image', 'atts' => array( 'src' => 'javascript:alert(1)', 'alt' => '5" < 6 ] \\n' ) ),
		array( 'tag' => 'zola_evil' ),
		'not a node',
		array( 'tag' => '', 'content' => 'raw <!-- wp:x -->' ),
	),
) );
$clean  = zola_builder_sanitize_tree( $hostile );
$stored = zola_builder_serialize_tree( $clean );
zola_check( 'odd characters survive storing', $plain( $tree( $stored ) ) === $plain( $clean ), $stored );
zola_check( 'odd characters survive the database', $plain( $tree( wp_unslash( wp_slash( $stored ) ) ) ) === $plain( $clean ) );
$out = zola_builder_render_preview( $clean ) . $html( $stored );
zola_check( 'nothing executable gets through', ! preg_match( '~<script|onclick|javascript:~', $out ), $out );
zola_check( 'bad values and unknown elements are dropped', array() === $clean[0]['atts'] && 4 === count( $clean[0]['children'] ) && 'ascript' === $clean[0]['id'], (string) wp_json_encode( $clean ) );
zola_check( 'a label is shown literally', str_contains( $out, 'a &lt; b &amp; &quot;c&quot; [d]' ), $out );
$deep = array();
for ( $i = 0; $i < 60; $i++ ) {
	$deep = array( array( 'tag' => 'zola_section', 'children' => $deep ) );
}
zola_check( 'nesting depth is limited', substr_count( (string) wp_json_encode( zola_builder_sanitize_tree( $deep ) ), 'zola_section' ) <= ZOLA_BUILDER_MAX_DEPTH + 1 );
zola_check( 'a huge attribute does not break the parser', 1 === count( zola_builder_tokenize( '[zola_section bg="' . str_repeat( 'a/', 200000 ) . '"]' ) ) );

// Every element: its preset must render one root tag, store and come back unchanged.
foreach ( zola_builder_get_elements() as $tag => $element ) {
	$make   = static function ( array $source ) use ( &$make ): array {
		return array(
			'tag'      => $source['tag'],
			'atts'     => $source['atts'] ?? array(),
			'content'  => $source['content'] ?? '',
			'children' => array_map( $make, $source['children'] ?? array() ),
		);
	};
	$nodes  = zola_builder_sanitize_tree( array( $make( array( 'tag' => $tag ) + $element['preset'] ) ) );
	$out    = trim( zola_builder_render_node( array( 'id' => 'test1' ) + $nodes[0], true ) );
	$first  = new WP_HTML_Tag_Processor( $out );
	$is_one = $first->next_tag() && 'test1' === $first->get_attribute( 'data-zb-id' ) && str_starts_with( $out, '<' );
	zola_check( "$tag: preset renders with the node id on its root", $is_one, $out );
	zola_check( "$tag: preset round-trips", $plain( $tree( zola_builder_serialize_tree( $nodes ) ) ) === $plain( $nodes ), zola_builder_serialize_tree( $nodes ) );
}

foreach ( array( 'content-*.php' ) as $pattern ) { // More checks, one file per feature.
	foreach ( glob( __DIR__ . '/' . $pattern ) as $file ) {
		require $file;
	}
}

$stored_changed = array_keys( array_diff_assoc( $stored_start, $stored_posts() ) );
zola_check( 'nothing that was on the site has changed', ! $stored_changed, implode( ', ', $stored_changed ) );

zola_finish();
