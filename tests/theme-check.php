<?php
/**
 * Theme Check (the theme directory's own checks) on the theme as its zip holds it, in the throwaway store.
 * Nothing is installed on the local site.
 *
 *   php theme-check.php [store folder]
 *
 * The first run downloads the Theme Check plugin into the store's plugins. The zip is `git archive HEAD`
 * (what .gitattributes leaves out stays out), unpacked as themes/zola-check, so commit before checking.
 * It prints every note; it fails when a REQUIRED note is not in ZOLA_EXPECTED below.
 */
$zola_store = $argv[1] ?? ( getenv( 'SHOP_DIR' ) ?: rtrim( sys_get_temp_dir(), '/' ) . '/zola-shop' );
if ( ! is_file( $zola_store . '/wp-load.php' ) ) {
	fwrite( STDERR, "No store in $zola_store: run sh shop/setup.sh first.\n" );
	exit( 1 );
}

// Plugin territory the theme keeps on purpose (Zola Builder lives in the theme): see STATUS.md.
const ZOLA_EXPECTED = array(
	'wp_oembed_add_discovery_links',
	'wp_oembed_add_host_js',
	'add_shortcode()',
	'register_post_type()',
	'upload_mimes',
);

$zola_plugin = $zola_store . '/wp-content/plugins/theme-check';
if ( ! is_dir( $zola_plugin ) ) {
	$zola_zip = $zola_store . '/theme-check.zip';
	copy( 'https://downloads.wordpress.org/plugin/theme-check.latest-stable.zip', $zola_zip );
	$zola_archive = new ZipArchive();
	if ( true !== $zola_archive->open( $zola_zip ) ) {
		fwrite( STDERR, "Could not download Theme Check.\n" );
		exit( 1 );
	}
	$zola_archive->extractTo( $zola_store . '/wp-content/plugins' );
	$zola_archive->close();
	unlink( $zola_zip );
}

$zola_target = $zola_store . '/wp-content/themes/zola-check';
exec( 'rm -rf ' . escapeshellarg( $zola_target ) );
$zola_zip = tempnam( sys_get_temp_dir(), 'zola' ) . '.zip';
exec( 'git -C ' . escapeshellarg( dirname( __DIR__ ) ) . ' archive HEAD --prefix=zola-check/ -o ' . escapeshellarg( $zola_zip ), $zola_out, $zola_status );
$zola_archive = new ZipArchive();
if ( 0 !== $zola_status || true !== $zola_archive->open( $zola_zip ) ) {
	fwrite( STDERR, "Could not build the zip.\n" );
	exit( 1 );
}
$zola_archive->extractTo( $zola_store . '/wp-content/themes' );
$zola_archive->close();
unlink( $zola_zip );

define( 'WP_ADMIN', true );
require $zola_store . '/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
wp_set_current_user( 1 );
require_once $zola_plugin . '/checkbase.php';
require_once $zola_plugin . '/main.php';

run_themechecks_against_theme( wp_get_theme( 'zola-check' ), 'zola-check' );
global $themechecks;
$zola_notes = array();
foreach ( $themechecks as $zola_check ) {
	if ( $zola_check instanceof themecheck ) {
		foreach ( (array) $zola_check->getError() as $zola_note ) {
			$zola_notes[] = trim( str_replace( $zola_target . '/', '', html_entity_decode( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $zola_note ) ), ENT_QUOTES ) ) );
		}
	}
}
$zola_notes = array_unique( $zola_notes );
sort( $zola_notes );
$zola_unexpected = array();
foreach ( $zola_notes as $zola_note ) {
	echo $zola_note, "\n";
	if ( str_starts_with( $zola_note, 'REQUIRED' ) ) {
		$zola_known = false;
		foreach ( ZOLA_EXPECTED as $zola_expected ) {
			$zola_known = $zola_known || str_contains( $zola_note, $zola_expected );
		}
		if ( ! $zola_known ) {
			$zola_unexpected[] = $zola_note;
		}
	}
}
exec( 'rm -rf ' . escapeshellarg( $zola_target ) );
echo "\n", $zola_unexpected ? count( $zola_unexpected ) . " REQUIRED note(s) beyond the plugin territory the theme keeps on purpose\n" : "ALL OK (only the plugin territory the theme keeps on purpose is left)\n";
exit( $zola_unexpected ? 1 : 0 );
