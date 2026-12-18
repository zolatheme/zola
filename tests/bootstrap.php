<?php
/**
 * Loads WordPress for the command-line tests. Never runs over HTTP.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

define( 'WP_USE_THEMES', false );
require dirname( __DIR__, 4 ) . '/wp-load.php';

/** Tests create and delete users and posts, so they only run on this computer. */
function zola_tests_require_local_site(): void {
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	if ( ! in_array( gethostbyname( $host ), array( '127.0.0.1', '::1' ), true ) && 'localhost' !== $host ) {
		fwrite( STDERR, "Refusing to run: $host is not a local site.\n" );
		exit( 1 );
	}
}
zola_tests_require_local_site();

/** Count and print one check. */
function zola_check( string $name, bool $passed, string $detail = '' ): void {
	global $zola_failures;
	echo ( $passed ? 'ok    ' : 'FAIL  ' ) . $name . "\n";
	if ( ! $passed ) {
		++$zola_failures;
		echo '      ' . substr( $detail, 0, 1500 ) . "\n";
	}
}

/** Print the total and leave with a matching exit code. */
function zola_finish(): never {
	global $zola_failures;
	echo $zola_failures ? "\n$zola_failures FAILED\n" : "\nALL OK\n";
	exit( $zola_failures ? 1 : 0 );
}
