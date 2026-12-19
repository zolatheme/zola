<?php
/**
 * Checks for the icon set: the icons themselves, the icon option type, and
 * the Icon Box, Button and Team Member output that uses them.
 * Included by content.php, which defines $html.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

// The set.
$set     = zola_icon_set();
$grouped = array_merge( ...array_values( $set['groups'] ) );
zola_check( 'icons: every group has a name in the picker, and every name in a group is an icon', array_keys( $set['groups'] ) === array_keys( zola_icon_groups() ) && ! array_diff( $grouped, array_keys( $set['icons'] ) ) && ! array_diff( array_keys( $set['icons'] ), $grouped ) && count( $grouped ) === count( array_unique( $grouped ) ) );
$broken = array();
foreach ( $set['icons'] as $name => $inside ) {
	// Only plain shapes, each closed, with numbers and paint names for values: nothing that could run or load.
	$shapes = preg_replace( '~<(?:path|circle|rect|line|polyline|polygon|ellipse)(?: [a-z-]+="[0-9A-Za-z .,-]+")+/>~', '', $inside );
	if ( ! preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $name ) || '' === $inside || '' !== $shapes ) {
		$broken[] = $name;
	}
}
zola_check( 'icons: every icon is plain shapes only', ! $broken, implode( ', ', $broken ) );
$license = (string) file_get_contents( ZOLA_DIR . '/inc/icons/LICENSE.txt' );
zola_check( 'icons: the icons\' license travels with them', str_contains( $license, 'MIT License' ) && str_contains( $license, 'Paweł Kuna' ) && str_contains( (string) file_get_contents( ZOLA_DIR . '/inc/icons/set.php' ), 'Tabler Icons' ) );

// One icon.
$out = zola_icon( 'phone' );
zola_check( 'icons: an icon is inline SVG hidden from screen readers, in the text colour', str_starts_with( $out, '<svg class="zola-icon" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor"' ) && str_contains( $out, ' aria-hidden="true" focusable="false">' ) && str_ends_with( $out, '</svg>' ), $out );
$out = zola_icon( 'star-filled', array( 'label' => 'Rated "5" <b>', 'class' => 'a" onload="x' ) );
zola_check( 'icons: a filled icon is filled; a label names it and is escaped, and so are its classes', str_contains( $out, ' fill="currentColor" role="img" aria-label="Rated &quot;5&quot; &lt;b&gt;"' ) && ! str_contains( $out, 'stroke=' ) && str_contains( $out, 'class="zola-icon a&quot; onload=&quot;x"' ), $out );
zola_check( 'icons: a name the set does not have draws nothing', '' === zola_icon( 'nope' ) . zola_icon( '' ) . zola_icon_css_url( 'nope' ) && ! zola_icon_exists( '../set' ) );
$out = zola_icon_css_url( 'check' );
zola_check( 'icons: an icon as a CSS image is one quoted data address with nothing left unencoded', (bool) preg_match( '#^url\("data:image/svg\+xml,[A-Za-z0-9%._~-]+"\)$#', $out ), $out );

// The option type.
$field = array( 'type' => 'icon', 'default' => '' );
zola_check( 'icons: the icon option keeps a name from the set and drops anything else', 'mail' === zola_builder_sanitize_value( $field, ' mail ' ) && '' === zola_builder_sanitize_value( $field, 'mail" onclick="x' ) && '' === zola_builder_sanitize_value( $field, array( 'mail' ) ) && 'bolt' === zola_builder_sanitize_value( array( 'type' => 'icon', 'default' => 'bolt' ), 'nope' ) );
$picker = zola_icon_picker_data();
zola_check( 'icons: the editor gets every group, in order, and every icon', count( zola_icon_groups() ) === count( $picker['groups'] ) && 'general' === $picker['groups'][0]['key'] && $set['icons'] === $picker['svg'] );

// Button.
$out = $html( '[zola_button link="#" icon="arrow-right" icon_at="after"]Go to the shop[/zola_button]' );
zola_check( 'icons: a button shows its icon after the label, painted by CSS, so the link holds only its label', str_contains( $out, 'zola-el-button--icon-after' ) && str_contains( $out, 'style="--zb-icon:url(&quot;data:image/svg+xml,' ) && str_contains( $out, '>Go to the shop</a>' ), $out );
$out = $html( '[zola_button link="#" icon="check"]Done[/zola_button]' );
zola_check( 'icons: a button shows its icon before the label by default', str_contains( $out, 'zola-el-button zola-el-button--primary zola-el-button--icon"' ), $out );
$out = $html( '[zola_button link="#" icon="nope"]Plain[/zola_button]' );
zola_check( 'icons: a button with no icon, or one the set lacks, is as it was', str_contains( $out, '<a class="zola-el-button zola-el-button--primary" href="#">Plain</a>' ), $out );
$out = $html( '[zola_button link="#" icon="check" mt="20px"]Done[/zola_button]' );
zola_check( 'icons: the icon and the spacing options share one style attribute', 1 === substr_count( $out, 'style="' ) && str_contains( $out, '--zb-mt:20px' ) && str_contains( $out, '--zb-icon:url(' ), $out );

// Icon Box.
$out = $html( '[zola_icon_box icon="bolt" icon_color="global:accent" title="Fast"][/zola_icon_box]' );
zola_check( 'icons: an icon box shows its icon as a decoration, in the colour chosen', str_contains( $out, '<div class="zola-icon-box__icon"><svg class="zola-icon zola-icon-box__svg"' ) && str_contains( $out, 'aria-hidden="true"' ) && str_contains( $out, '--zola-icon-color:var(--zola-accent,' ), $out );
$out = $html( '[zola_icon_box icon="bolt" icon_color="red;background:url(x)" title="Fast"][/zola_icon_box]' );
zola_check( 'icons: an icon colour that is not a colour is dropped', ! str_contains( $out, '--zola-icon-color' ) && ! str_contains( $out, 'url(x)' ), $out );
$picture = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) );
if ( $picture ) {
	$out = $html( '[zola_icon_box icon="bolt" id="' . $picture[0] . '" title="Fast"][/zola_icon_box]' );
	zola_check( 'icons: an icon box with a picture of its own shows the picture, not the icon', str_contains( $out, 'zola-icon-box__img' ) && ! str_contains( $out, '<svg' ), $out );
}
$sections = zola_builder_ready_sections();
$features = wp_json_encode( $sections['features'] ?? array() );
zola_check( 'icons: the ready-made features section has an icon in each box', 3 === substr_count( (string) $features, '"tag":"zola_icon_box","atts":{"icon":"' ), (string) $features );

// Team Member.
$team = '[zola_team name="Ann" email="ann@example.com" linkedin="https://www.linkedin.com/in/ann" line="https://line.me/ti/p/ann"%s][/zola_team]';
$out  = $html( sprintf( $team, '' ) );
zola_check( 'icons: team links stay names unless set to icons', ! str_contains( $out, '<svg' ) && str_contains( $out, '>LinkedIn</a>' ), $out );
$out = $html( sprintf( $team, ' link_style="icons"' ) );
zola_check( 'icons: team links as icons are named for screen readers and show each site\'s mark', 3 === substr_count( $out, '<svg class="zola-icon"' ) && str_contains( $out, 'aria-label="LinkedIn" title="LinkedIn"><svg' ) && str_contains( $out, 'aria-label="LINE"' ) && str_contains( $out, 'aria-label="' . esc_attr__( 'Email', 'zola' ) . '"' ) && str_contains( $out, 'zola-el-team__links--icons' ) && ! str_contains( $out, '>LinkedIn</a>' ), $out );
$icons = zola_builder_team_icons();
zola_check( 'icons: every team link has an icon in the set', ! array_diff( array_merge( array( 'email' ), array_keys( zola_builder_team_networks() ) ), array_keys( $icons ) ) && count( $icons ) === count( array_filter( $icons, 'zola_icon_exists' ) ) );
