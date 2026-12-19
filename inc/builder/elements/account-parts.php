<?php
/**
 * Stands in for the shop's `myaccount/my-account.php` while an Account element is
 * drawn: the parts placed inside the element, where the shop would draw its menu
 * and content. Loaded only through zola_builder_account_template().
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$zola_account_parts = zola_builder_account_parts();
if ( null !== $zola_account_parts ) {
	echo zola_builder_account_children( $zola_account_parts[0], $zola_account_parts[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered elements, each escaped by its own renderer.
}
