<?php
/**
 * Builds the files WordPress loads from each languages/<locale>.po:
 * <locale>.mo, <locale>.l10n.php (faster to load) and the JSON files for the
 * theme's scripts.
 *
 *     php tests/translations.php            all .po files
 *     php tests/translations.php th         one locale
 *
 * Refresh a .po from the template first:
 *     msgmerge --no-fuzzy-matching --no-wrap -U languages/th.po languages/zola.pot
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

require __DIR__ . '/bootstrap.php';
require_once ABSPATH . WPINC . '/pomo/po.php';

$dir     = dirname( __DIR__ ) . '/languages';
$locales = array_slice( $argv, 1 );
if ( ! $locales ) {
	$locales = array_map( static fn( $file ) => basename( $file, '.po' ), glob( $dir . '/*.po' ) );
}

foreach ( $locales as $locale ) {
	$po = new PO();
	if ( ! $po->import_from_file( "$dir/$locale.po" ) ) {
		fwrite( STDERR, "Cannot read $locale.po\n" );
		exit( 1 );
	}

	$mo = new MO();
	$mo->set_headers( $po->headers );
	$scripts = array();
	$done    = 0;
	foreach ( $po->entries as $entry ) {
		if ( ! array_filter( $entry->translations, 'strlen' ) || in_array( 'fuzzy', $entry->flags, true ) ) {
			continue;
		}
		$mo->add_entry( $entry );
		++$done;
		foreach ( $entry->references as $reference ) {
			$file = preg_replace( '/:\d+$/', '', $reference );
			if ( str_starts_with( $file, 'assets/js/' ) ) {
				$scripts[ $file ][ $entry->key() ] = $entry->translations;
			}
		}
	}
	$mo->export_to_file( "$dir/$locale.mo" );

	$php = WP_Translation_File::transform( "$dir/$locale.mo", 'php' );
	if ( false === $php ) {
		fwrite( STDERR, "Cannot convert $locale.mo\n" );
		exit( 1 );
	}
	file_put_contents( "$dir/$locale.l10n.php", $php );

	foreach ( glob( "$dir/zola-$locale-*.json" ) as $old ) {
		unlink( $old );
	}
	$plural = $po->headers['Plural-Forms'] ?? 'nplurals=2; plural=(n != 1);';
	foreach ( $scripts as $file => $messages ) {
		ksort( $messages );
		$json = array(
			'domain'      => 'messages',
			'locale_data' => array(
				'messages' => array( '' => array( 'domain' => 'messages', 'lang' => $locale, 'plural-forms' => $plural ) ) + $messages,
			),
		);
		file_put_contents( "$dir/zola-$locale-" . md5( $file ) . '.json', wp_json_encode( $json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
	}

	printf( "%s: %d of %d strings translated, %d script files\n", $locale, $done, count( $po->entries ), count( $scripts ) );
}
