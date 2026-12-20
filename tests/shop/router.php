<?php
/**
 * Router for PHP's own server (shop/server.mjs): a file or folder that exists is served as it is,
 * anything else goes to WordPress, as a real server's rewrite rules do. Without it, PHP 8.2's server
 * answers a missing address with a dot in it (robots.txt, wp-sitemap.xml) with its own 404.
 */
$zola_path = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
if ( file_exists( $_SERVER['DOCUMENT_ROOT'] . $zola_path ) ) {
	return false;
}
$_SERVER['SCRIPT_NAME']     = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $_SERVER['DOCUMENT_ROOT'] . '/index.php';
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
