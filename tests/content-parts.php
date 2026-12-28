<?php
/**
 * Checks for what the elements that hold others can look like: sliders, lists
 * shown as sliders, tabs, accordions, lists, badges, images and Synced Blocks.
 * Included by content.php, which defines $html, $tree and $store. The Blocks it
 * makes are deleted at the end.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$parts_pics = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 3, 'fields' => 'ids' ) );
$parts_live = static fn( string $content ): string => zola_builder_render_node( $tree( $content )[0] );

/* ---------- what a new one can start as ---------- */

$parts_bad = array();
foreach ( zola_builder_get_elements() as $tag => $element ) {
	foreach ( $element['starts'] as $name => $start ) {
		$node  = array( 'tag' => $tag, 'atts' => $start['atts'] ?? array(), 'children' => $start['children'] ?? array(), 'content' => $start['content'] ?? '' );
		$clean = zola_builder_sanitize_tree( array( $node ) )[0];
		if ( '' === ( $start['label'] ?? '' ) || ! zola_icon_exists( $start['icon'] ?? '' ) || array_diff_key( $node['atts'], $clean['atts'] ) || '' === zola_builder_render_node( $clean, true ) ) {
			$parts_bad[] = "$tag: $name";
		}
	}
	if ( $element['starts'] && ( $element['preset']['children'] ?? array() ) !== ( reset( $element['starts'] )['children'] ?? array() ) ) {
		$parts_bad[] = "$tag: does not start as the first";
	}
}
zola_check( 'starts: each has a name, an icon, only options its element has, and shows', ! $parts_bad, implode( ', ', $parts_bad ) );
zola_check( 'starts: for sliders, tabs, accordions and lists', 4 === count( array_filter( array( 'slider', 'tabs', 'accordion', 'list' ), static fn( string $tag ): bool => count( zola_builder_get_element( 'zola_' . $tag )['starts'] ) >= 3 ) ) );
$parts_wrong = array();
foreach ( zola_builder_get_elements() as $tag => $element ) {
	foreach ( $element['options'] as $key => $field ) {
		foreach ( $field['needs'] ?? array() as $other => $values ) {
			$known = $element['options'][ $other ] ?? null;
			$can   = 'toggle' === ( $known['type'] ?? '' ) ? array( '', '1' ) : array_map( 'strval', array_keys( $known['choices'] ?? array() ) );
			if ( ! $known || array_diff( $values, $can ) ) {
				$parts_wrong[] = "$tag: $key needs $other";
			}
		}
	}
}
zola_check( 'options: one that needs another names an option and values that are there', ! $parts_wrong, implode( ', ', $parts_wrong ) );

/* ---------- sliders ---------- */

$parts_slides = '[zola_slide]<p>A</p>[/zola_slide][zola_slide]<p>B</p>[/zola_slide]';
$out          = $html( '[zola_slider effect="fade" peek="40px" direction="vertical" dim="1" free="1"]' . $parts_slides . '[/zola_slider]' );
zola_check( 'slider: fading, what only means something on a strip is left out', str_contains( $out, 'zola-el-slider--fade' ) && ! preg_match( '/slider--(?:peek|vertical|dim|free)|40px/', $out ), $out );
$out = $html( '[zola_slider direction="vertical" height="300px" arrows_place="corner" arrows_style="square" arrows_icon="narrow" arrows_bg="#111827" dots_style="numbers" dots_place="over" drag="1" loop=""]' . $parts_slides . '[/zola_slider]' );
zola_check( 'slider: upright, with its arrows and dots as chosen', str_contains( $out, 'zola-el-slider--vertical' ) && str_contains( $out, 'zola-el-slider--arrows-corner zola-el-slider--arrows-square' ) && str_contains( $out, 'zola-el-slider--dots-numbers zola-el-slider--dots-over' ) && str_contains( $out, '300px' ) && str_contains( $out, '--zb-arrow-bg:#111827' ) && str_contains( $out, 'data-drag="1"' ) && ! str_contains( $out, 'data-loop' ), $out );
zola_check( 'slider: without arrows none of their options are written', ! preg_match( '/slider--arrows|__arrow|--zb-arrow/', $html( '[zola_slider arrows="" arrows_style="bar" arrows_color="#ffffff"]' . $parts_slides . '[/zola_slider]' ) ) );
zola_check( 'slider: one slide needs neither arrows nor dots', ! str_contains( $html( '[zola_slider][zola_slide]A[/zola_slide][/zola_slider]' ), '<button' ) );
if ( $parts_pics ) {
	$parts_ids = implode( ',', $parts_pics );
	$out       = $html( '[zola_gallery ids="' . $parts_ids . '" columns="2" slides="1"]' );
	zola_check( 'slider: a gallery shown as one, its columns are how many show at a time', str_contains( $out, 'zola-el-slider--list' ) && str_contains( $out, 'zola-el-slider__track' ) && str_contains( $out, '--zb-per:2' ), $out );
	zola_check( 'slider: a gallery that is none has nothing of it', ! str_contains( $html( '[zola_gallery ids="' . $parts_ids . '" columns="2" arrows_place="top"]' ), 'slider' ) );
}
zola_check( 'slider: every list of the theme can be shown as one', ! array_filter( array( 'gallery', 'posts', 'products', 'instagram', 'query', 'terms_query', 'repeater', 'products_query', 'product_categories' ), static fn( string $tag ): bool => zola_builder_get_element( 'zola_' . $tag ) && ! isset( zola_builder_get_element( 'zola_' . $tag )['options']['slides'] ) ) );
$out = $html( '[zola_query post_type="post" count="1" pagination="numbers" slides="1"][zola_post_title][/zola_query]' );
zola_check( 'slider: a list shown as one has no page numbers', ! str_contains( $out, '__nav' ), $out );
$parts_queue = static function ( string $content ): bool {
	wp_dequeue_style( 'zola-builder-slider' );
	zola_builder_enqueue_used( $content );
	$there = wp_style_is( 'zola-builder-slider' );
	wp_dequeue_style( 'zola-builder-slider' );
	return $there;
};
zola_builder_register_slider_assets();
zola_check( 'slider: its styles are in the head when a list is shown as one, in either form of storing', $parts_queue( '<!-- wp:zola/gallery {"ids":[1],"slides":true} /-->' ) && $parts_queue( '[zola_gallery ids="1" slides="1"]' ) && ! $parts_queue( '<!-- wp:zola/gallery {"ids":[1]} /-->' ) );

/* ---------- tabs ---------- */

$out = $html( '[zola_tabs style="pills" layout="side" width="200px" on_color="#ffee00"][zola_tab title="A & B" icon="heart" badge="3"]One[/zola_tab][zola_tab title="C"]Two[/zola_tab][/zola_tabs]' );
zola_check( 'tabs: a style, titles at the side, an icon and a badge', str_contains( $out, 'zola-el-tabs--pills zola-el-tabs--side' ) && str_contains( $out, '--zb-tabs-width:200px' ) && 1 === substr_count( $out, 'zola-el-tabs__icon' ) && str_contains( $out, 'A &amp; B <span class="zola-el-tabs__badge">3</span>' ), $out );
zola_check( 'tabs: the words of the open one read on its color', str_contains( $out, '--zb-tabs-text:' . zola_builder_letters_on( '#ffee00' ) ), $out );
$parts_was = get_current_user_id();
wp_set_current_user( 0 );
$out = $html( '[zola_tabs][zola_tab title="Members" show_if="visitor in"]One[/zola_tab][zola_tab title="Everyone"]Two[/zola_tab][/zola_tabs]' );
zola_check( 'tabs: one that conditions leave out has no title either, and the next is the open one', ! str_contains( $out, 'Members' ) && 1 === substr_count( $out, 'zola-el-tabs__button is-active">Everyone' ), $out );

/* ---------- accordions ---------- */

$out = $html( '[zola_accordion look="filled" mark="plus" mark_at="start" bg="#111827"][zola_accordion_item title="Q" icon="heart"]A[/zola_accordion_item][/zola_accordion]' );
zola_check( 'accordion: filled boxes with a plus before the title, words that read on the background', str_contains( $out, 'zola-el-accordion--filled' ) && str_contains( $out, 'zola-el-accordion--plus zola-el-accordion--start' ) && str_contains( $out, '--zb-acc-text:' . zola_builder_letters_on( '#111827' ) ) && str_contains( $out, '<svg' ), $out );
$parts_faq = static fn( string $content ): array => zola_builder_accordion_questions( $tree( $content )[0]['children'] );
zola_check( 'accordion: only what has a question and an answer is told to search engines, and nothing kept from visitors', array( 'How long?' => 'Two days.' ) === $parts_faq( '[zola_accordion faq="1"][zola_accordion_item title="How long?"][zola_text]<p>Two <b>days</b>.</p>[/zola_text][/zola_accordion_item][zola_accordion_item title="Empty"][/zola_accordion_item][zola_accordion_item title="Members" show_if="visitor in"]Secret[/zola_accordion_item][/zola_accordion]' ) );
$html( '[zola_accordion faq="1"][zola_accordion_item title="A </script> question"]An answer[/zola_accordion_item][/zola_accordion][zola_accordion faq="1"][zola_accordion_item title="Another"]One more[/zola_accordion_item][/zola_accordion]' );
ob_start();
zola_builder_print_faq();
$out = (string) ob_get_clean();
zola_check( 'accordion: all of the page\'s questions in one piece of data, which nothing in them can end', 1 === substr_count( $out, '</script>' ) && str_contains( $out, 'An answer' ) && str_contains( $out, 'One more' ) && 1 === substr_count( $out, 'FAQPage' ), $out );
remove_action( 'wp_footer', 'zola_builder_print_faq' );
wp_set_current_user( $parts_was );

/* ---------- lists and badges ---------- */

$out = $html( '[zola_list type="number" number="thai" after="bracket" start="4" mark="circle"][zola_list_item]One[/zola_list_item][/zola_list]' );
zola_check( 'list: numbered, from the number chosen, for the reader and the screen reader', str_contains( $out, '<ol class="zola-el-list' ) && str_contains( $out, 'start="4"' ) && str_contains( $out, 'counter-reset:zola-list 3' ) && str_contains( $out, '--zb-list-number:thai' ) && str_contains( $out, 'zola-el-list--in-circle' ), $out );
$out = $html( '[zola_list type="bullet" bullet="ring" number="thai" mark="circle" columns="2"][zola_list_item]One[/zola_list_item][/zola_list]' );
zola_check( 'list: bullets in columns, without what only numbers have', str_contains( $out, '<ul class="zola-el-list' ) && str_contains( $out, 'zola-el-list--ring' ) && str_contains( $out, 'zola-el-list--columns' ) && ! str_contains( $out, 'thai' ) && ! str_contains( $out, 'in-circle' ), $out );
$out = $html( '[zola_badge look="soft" shape="square" size="large" icon="heart" link="https://example.com/"]New &amp; more[/zola_badge]' );
zola_check( 'badge: a link when it leads somewhere, its words shown literally', str_contains( $out, '<a href="https://example.com/" class="zola-el-badge zola-el-badge--soft zola-el-badge--square zola-el-badge--large' ) && str_contains( $out, 'New &amp; more' ), $out );
zola_check( 'badge: words that read on its color, and nothing at all when it is empty', str_contains( $html( '[zola_badge bg="#ffee00"]Sale[/zola_badge]' ), '--zb-badge-text:' . zola_builder_letters_on( '#ffee00' ) ) && '' === trim( $html( '[zola_badge][/zola_badge]' ) ) );

/* ---------- images ---------- */

if ( count( $parts_pics ) > 1 ) {
	list( $parts_a, $parts_b ) = $parts_pics;
	$out = $html( '[zola_image id="' . $parts_a . '" id_m="' . $parts_b . '" caption="below" caption_text="Line one&#10;<b>two</b>"]' );
	zola_check( 'image: another picture on phones, in the browser\'s own way', str_contains( $out, '<picture><source media="(max-width: 600px)" srcset="' ) && 1 === substr_count( $out, '<source' ) && 1 === substr_count( $out, '<img' ), $out );
	zola_check( 'image: a caption of its own, its lines kept and its tags left out', str_contains( $out, '<figcaption class="zola-el-image__caption">Line one<br>' ) && str_contains( $out, "<br>\ntwo</figcaption>" ), $out );
	$out = $html( '[zola_image id="' . $parts_a . '" effect="swap" swap="' . $parts_b . '" caption="hover" caption_text="Over it" shadow="m" ratio="1/1" focus="top-left"]' );
	zola_check( 'image: another picture under the pointer is only for the eye', str_contains( $out, 'zola-el-image--swap' ) && (bool) preg_match( '/<img[^>]*zola-el-image__other[^>]*alt=""|<img[^>]*alt=""[^>]*zola-el-image__other/', $out ) && str_contains( $out, 'zola-el-image--caption-hover' ) && str_contains( $out, '--zb-focus:left top' ), $out );
	zola_check( 'image: without the other picture there is no such effect', ! str_contains( $html( '[zola_image id="' . $parts_a . '" effect="swap"]' ), '--swap' ) );
	zola_check( 'image: as it was, it has no box, caption or picture tag', ! preg_match( '/__box|figcaption|<picture/', $html( '[zola_image id="' . $parts_a . '"]' ) ) );
}

/* ---------- Synced Blocks ---------- */

wp_set_current_user( (int) $admin[0] );
$parts_block = static fn( string $title, string $content, string $status = 'publish' ): int => wp_insert_post( wp_slash( array( 'post_type' => 'wp_block', 'post_status' => $status, 'post_title' => 'Zola parts test ' . $title, 'post_content' => $content ) ) );
$parts_line  = $parts_block( 'line', $store( '[zola_heading]Kept in step[/zola_heading][zola_posts count="1"]' ) );
$parts_wide  = $parts_block( 'wide', $store( '[zola_section][zola_badge]Across[/zola_badge][/zola_section]' ) );
$parts_draft = $parts_block( 'draft', $store( '[zola_heading]Not yet[/zola_heading]' ), 'draft' );
$parts_loop  = $parts_block( 'loop', '' );
wp_update_post( wp_slash( array( 'ID' => $parts_loop, 'post_content' => $store( '[zola_heading]Round[/zola_heading][zola_synced block="' . $parts_loop . '"]' ) ) ) );
$parts_show = static fn( int $block ): string => '[zola_synced block="' . $block . '"]';

$out = $store( $parts_show( $parts_line ) );
zola_check( 'synced: a page keeps only which Block it is', '<!-- wp:zola/synced {"block":' . $parts_line . '} /-->' === $out, $out );
$out = $html( $out );
zola_check( 'synced: and shows what the Block holds', str_contains( $out, '<div class="zola-el-synced"><h2' ) && str_contains( $out, 'Kept in step' ), $out );
zola_check( 'synced: one with sections of its own is as wide as they are', str_contains( $html( $parts_show( $parts_wide ) ), 'class="zola-el-synced alignfull"' ) );
zola_check( 'synced: a draft, and one that is gone, show nothing to visitors', '' === trim( $html( $parts_show( $parts_draft ) . $parts_show( 987654321 ) . '[zola_synced]' ) ) );
$out = zola_builder_render_preview( $tree( $parts_show( $parts_line ) . $parts_show( $parts_draft ) ) );
zola_check( 'synced: in the editor what it holds is one element, and a draft says why it does not show', 2 === substr_count( $out, 'data-zb-id' ) && ! str_contains( $out, 'data-zb-inline' ) && str_contains( $out, 'zola-el-dyn-empty' ), $out );
$out = $html( $parts_show( $parts_loop ) );
zola_check( 'synced: a Block that shows itself ends', substr_count( $out, 'Round' ) <= 2 && 1 <= substr_count( $out, 'Round' ), $out );
$parts_page = $store( '[zola_synced block="' . $parts_line . '" mt="10px"][zola_posts count="2"]' . $parts_show( $parts_loop ) );
zola_check( 'synced: what a page holds counts what its Blocks hold, in the page\'s order', array( 'zola_synced', 'zola_heading', 'zola_posts', 'zola_posts', 'zola_synced', 'zola_heading', 'zola_synced' ) === zola_builder_used_elements( $parts_page ), implode( ', ', zola_builder_used_elements( $parts_page ) ) );
zola_check( 'synced: and so do its words for search engines', str_contains( zola_builder_plain_text( $parts_page ), 'Kept in step' ) );
$parts_post = new WP_Post( (object) array( 'ID' => 0, 'post_content' => $parts_page ) );
zola_check( 'synced: Load more finds the list by its place, also in a Block', '1' === ( zola_builder_list_node( $parts_post, 'zola_posts', 1 )['atts']['count'] ?? '' ) && '2' === ( zola_builder_list_node( $parts_post, 'zola_posts', 2 )['atts']['count'] ?? '' ) );

$parts_ask  = static fn( string $route, array $body = array() ): WP_REST_Response => rest_do_request( ( static function () use ( $route, $body ): WP_REST_Request {
	$request = new WP_REST_Request( 'POST', '/zola/v1/builder/blocks' . $route );
	$request->set_body_params( $body );
	return $request;
} )() );
$parts_edit = get_post( $parts_wide );
$parts_list = array_column( zola_builder_blocks_for_ui( $parts_edit ), null, 'id' );
zola_check( 'synced: the editor lists the Blocks, not the one being edited', isset( $parts_list[ $parts_line ], $parts_list[ $parts_draft ] ) && ! isset( $parts_list[ $parts_wide ] ) && $parts_list[ $parts_draft ]['draft'] && ! $parts_list[ $parts_line ]['wide'] );
$parts_use = static fn(): int => $parts_line;
add_filter( 'theme_mod_zola_template_404', $parts_use );
zola_check( 'synced: nor one that is a part of the site', ! isset( array_column( zola_builder_blocks_for_ui( $parts_edit ), null, 'id' )[ $parts_line ] ) );
remove_filter( 'theme_mod_zola_template_404', $parts_use );
$parts_new = $parts_ask( '', array( 'title' => 'Zola parts test <b>made</b>', 'node' => $tree( '[zola_section][zola_heading]Made[/zola_heading][/zola_section]' )[0] ) );
$parts_id  = (int) ( $parts_new->get_data()['id'] ?? 0 );
zola_check( 'synced: an element is kept as a published Block', 201 === $parts_new->get_status() && 'publish' === get_post_status( $parts_id ) && 'Zola parts test made' === $parts_new->get_data()['title'] && $parts_new->get_data()['wide'] && str_contains( get_post( $parts_id )->post_content, 'wp:zola/section' ) );
zola_check( 'synced: something without a name or that is no element is refused', 400 === $parts_ask( '', array( 'title' => ' ', 'node' => $tree( '[zola_heading]x[/zola_heading]' )[0] ) )->get_status() && 400 === $parts_ask( '', array( 'title' => 'x', 'node' => array( 'tag' => 'zola_evil' ) ) )->get_status() );
zola_check( 'synced: detaching gets its elements', 'heading,posts' === $shape( $parts_ask( "/$parts_line/tree" )->get_data()['tree'] ?? array() ) );
$parts_page_id = get_posts( array( 'post_type' => 'page', 'numberposts' => 1, 'fields' => 'ids' ) )[0] ?? 0;
zola_check( 'synced: only of a Block', 403 === $parts_ask( "/$parts_page_id/tree" )->get_status() );
wp_set_current_user( 0 );
zola_check( 'synced: nothing for a visitor', 401 === $parts_ask( '', array( 'title' => 'x', 'node' => array( 'tag' => 'zola_heading' ) ) )->get_status() && 401 === $parts_ask( "/$parts_draft/tree" )->get_status() );
wp_set_current_user( $parts_was );
foreach ( array( $parts_line, $parts_wide, $parts_draft, $parts_loop, $parts_id ) as $parts_one ) {
	if ( $parts_one ) {
		wp_delete_post( $parts_one, true );
	}
}
