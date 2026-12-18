<?php
/**
 * Zola functions and definitions.
 *
 * The theme's code lives in inc/; inc/init.php loads it.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZOLA_VERSION', '1.0.0' );
define( 'ZOLA_DIR', get_template_directory() );
define( 'ZOLA_URI', get_template_directory_uri() );

require_once ZOLA_DIR . '/inc/init.php';
