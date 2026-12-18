<?php
/**
 * Installs the throwaway store's WordPress: php install.php <store folder>
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
define( 'WP_INSTALLING', true );
$_SERVER['HTTP_HOST'] = '127.0.0.1:8899';
require $argv[1] . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/upgrade.php';
wp_install( 'Zola Shop Test', 'admin', 'admin@example.invalid', true, '', wp_generate_password( 24 ) );
