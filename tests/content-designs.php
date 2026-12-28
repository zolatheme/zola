<?php
/**
 * The designs library: every design is made of elements the site has, with
 * options they take, stores and reads back whole, and can be told apart.
 * Read by content.php.
 *
 * @package Zola
 */

$designs = zola_builder_designs();
$groups  = zola_builder_design_groups();

/** What a design asks for that the cleaning would not keep: an unknown element, a wrong option or value, a child in the wrong place. */
$lost = static function ( array $nodes, ?array $parent = null ) use ( &$lost ): array {
	$found = array();
	foreach ( $nodes as $node ) {
		$element = zola_builder_get_element( $node['tag'] );
		if ( ! $element ) {
			$found[] = $node['tag'] . ' is not an element';
			continue;
		}
		if ( ( $element['parents'] && ! in_array( $parent['tag'] ?? '', $element['parents'], true ) ) || ( ! empty( $parent['children'] ) && ! in_array( $node['tag'], $parent['children'], true ) ) ) {
			$found[] = $node['tag'] . ' cannot be in ' . ( $parent['tag'] ?? 'the page' );
		}
		foreach ( $node['atts'] ?? array() as $key => $value ) {
			$field = $element['options'][ $key ] ?? null;
			if ( ! $field || (string) $value !== zola_builder_sanitize_value( $field, (string) $value ) ) {
				$found[] = $node['tag'] . ' ' . $key . '=' . $value;
			}
		}
		array_push( $found, ...$lost( $node['children'] ?? array(), array( 'tag' => $node['tag'], 'children' => $element['children'] ) ) );
	}
	return $found;
};
$wrong = $unstored = $alike = $broken = array();
foreach ( $designs as $name => $design ) {
	array_push( $wrong, ...array_map( static fn( string $what ): string => "$name: $what", $lost( $design['nodes'] ) ) );
	$text = zola_builder_serialize_tree( zola_builder_sanitize_tree( $design['nodes'] ) );
	if ( $text !== zola_builder_serialize_tree( zola_builder_sanitize_tree( zola_builder_parse_content( $text ) ) ) ) {
		$unstored[] = $name;
	}
	$alike[ $text ][] = $name;
	if ( ! isset( $groups[ $design['group'] ]['part'] ) && ( 1 !== count( $design['nodes'] ) || 'zola_section' !== $design['nodes'][0]['tag'] ) ) {
		$broken[] = $name;
	}
}
$wrong = array_unique( $wrong );
zola_check( 'designs: ' . count( $designs ) . ' of them, and every option is one its element takes', count( $designs ) > 70 && ! $wrong, implode( "\n", $wrong ) );
zola_check( 'designs: each is stored and read back whole', ! $unstored, implode( ', ', $unstored ) );
zola_check( 'designs: no two are the same', count( $alike ) === count( $designs ), implode( ', ', array_map( static fn( array $names ): string => implode( ' = ', $names ), array_filter( $alike, static fn( array $names ): bool => count( $names ) > 1 ) ) ) );
zola_check( 'designs: one for a page is one Section', ! $broken, implode( ', ', $broken ) );

// Which designs a document is offered: a page its sections, a header only headers.
$design_doc  = static fn( string $type ): WP_Post => new WP_Post( (object) array( 'ID' => 0, 'post_type' => $type, 'filter' => 'raw' ) );
$design_page = array_keys( zola_builder_design_groups_for( $design_doc( 'page' ) ) );
zola_check( 'designs: a page is offered sections only, a popup its own first', ! array_intersect( array( 'header', 'footer', 'mega', 'popup', '404' ), $design_page ) && 'hero' === $design_page[0] && 'popup' === array_key_first( zola_builder_design_groups_for( $design_doc( 'zola_popup' ) ) ), implode( ', ', $design_page ) );
zola_check( 'designs: a design as the content of something new, and nothing for one that does not exist', str_starts_with( zola_builder_design_content( 'header-classic' ), '<!-- wp:zola/header' ) && '' === zola_builder_design_content( 'nope' ) );

// Their pictures: drawn for the theme, each a file with its size known, never something else.
$design_files = array_map( static fn( string $file ): string => basename( $file, '.svg' ), (array) glob( ZOLA_DIR . '/assets/img/samples/*.svg' ) );
sort( $design_files );
$design_names = array_keys( ZOLA_BUILDER_SAMPLES );
sort( $design_names );
zola_check( 'pictures: every sample has its file and every file is a sample', $design_files === $design_names, implode( ', ', array_merge( array_diff( $design_files, $design_names ), array_diff( $design_names, $design_files ) ) ) );
zola_check( 'pictures: one is drawn with its size, and a name that is none draws nothing', 1 === preg_match( '~<img[^>]+samples/cafe\.svg[^>]*>~', zola_builder_picture( 'art:cafe', 'large', array() ) ) && str_contains( zola_builder_picture( 'art:cafe', 'large', array() ), 'width="' ) && '' === zola_builder_picture( 'art:../../../style', 'large', array() ), zola_builder_picture( 'art:cafe', 'large', array() ) );
