<?php
/**
 * Checks for popups (inc/extensions/popups/popups.php): settings cleaned, where
 * and for whom one shows, its markup, and the builder editing one like a saved
 * Block. Included by content.php. Makes one draft popup and deletes it; the
 * popups shown on pages are checked in the throwaway store (shop.mjs).
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$pop_clean = zola_popup_clean( array( 'trigger' => 'never', 'delay' => '999', 'scroll' => '-4', 'days' => '0', 'pages' => '12, x, 12, 7', 'size' => 'huge', 'position' => 'bar' ) );
zola_check( 'popups: settings outside the choices fall back, numbers stay in range', 'load' === $pop_clean['trigger'] && 120 === $pop_clean['delay'] && 5 === $pop_clean['scroll'] && 1 === $pop_clean['days'] && array( 12, 7 ) === $pop_clean['pages'] && 'medium' === $pop_clean['size'] && 'bar' === $pop_clean['position'], wp_json_encode( $pop_clean ) );
zola_check( 'popups: by default after 5 seconds, on every page, for everyone, once a week', array( 'load', 5, 'all', 'all', 'days', 7 ) === array( zola_popup_clean( array() )['trigger'], zola_popup_clean( array() )['delay'], zola_popup_clean( array() )['where'], zola_popup_clean( array() )['who'], zola_popup_clean( array() )['frequency'], zola_popup_clean( array() )['days'] ) );

$pop_user = get_current_user_id();
wp_set_current_user( 0 );
zola_check( 'popups: who sees one', zola_popup_applies( zola_popup_clean( array( 'who' => 'guests' ) ) ) && ! zola_popup_applies( zola_popup_clean( array( 'who' => 'members' ) ) ) );
zola_check( 'popups: chosen pages only, never on a page left out', ! zola_popup_applies( zola_popup_clean( array( 'where' => 'pages', 'pages' => '1' ) ) ) && zola_popup_applies( zola_popup_clean( array( 'where' => 'all', 'exclude' => '99999' ) ) ) );
wp_set_current_user( $pop_user );

// A draft popup of its own: its markup, and the builder opening it like a saved Block.
$pop_id = wp_insert_post( array( 'post_type' => 'zola_popup', 'post_status' => 'draft', 'post_title' => 'Spring <b>sale</b>', 'post_content' => '[zola_heading level="h2"]Ten percent off[/zola_heading][zola_text]<p>This week only.</p>[/zola_text]' ) );
register_shutdown_function( static function () use ( $pop_id ): void {
	wp_delete_post( $pop_id, true );
} );
$pop_html = zola_popup_html( $pop_id, zola_popup_clean( array( 'position' => 'center', 'trigger' => 'scroll', 'scroll' => 40 ) ) );
zola_check( 'popups: a dialog named by its title, with a close button and its content', str_starts_with( $pop_html, '<dialog class="zola-popup zola-popup--medium zola-popup--center" id="zola-popup-' . $pop_id . '" aria-label="Spring sale"' ) && str_contains( $pop_html, 'class="zola-popup__close" type="button"' ) && str_contains( $pop_html, 'Ten percent off' ) && ! str_contains( $pop_html, '[zola_' ), $pop_html );
zola_check( 'popups: the script is told only what it needs', str_contains( $pop_html, 'data-zola-popup="{&quot;trigger&quot;:&quot;scroll&quot;,&quot;delay&quot;:5,&quot;scroll&quot;:40,&quot;frequency&quot;:&quot;days&quot;,&quot;days&quot;:7,&quot;modal&quot;:true}"' ), $pop_html );
zola_check( 'popups: a draft is never on a page', ! isset( zola_popups_for_request()[ $pop_id ] ) );
$pop_admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) ( $pop_admins[0] ?? 0 ) );
$pop_docs = wp_list_pluck( zola_builder_documents_for_ui( get_post( $pop_id ) ), 'name' );
$_GET['zola_builder_block'] = (string) $pop_id;
zola_check( 'popups: the builder shows one on a preview page of its own', $pop_id === zola_builder_preview_block_id() );
unset( $_GET['zola_builder_block'] );
zola_check( 'popups: the builder opens one like a saved Block and lists them in its document menu', zola_builder_user_can_edit( $pop_id ) && in_array( 'zola_popup', zola_builder_canvas_types(), true ) && in_array( 'popups', $pop_docs, true ), implode( ',', $pop_docs ) );
wp_set_current_user( 0 );
zola_check( 'popups: only those who manage the site’s look may edit one', ! zola_builder_user_can_edit( $pop_id ) && ! current_user_can( 'edit_post', $pop_id ) );
wp_set_current_user( $pop_user );
zola_check( 'popups: no page of its own for visitors', ! is_post_type_viewable( 'zola_popup' ) );
