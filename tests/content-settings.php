<?php
/**
 * Checks for Zola > Settings (inc/admin/settings.php) and what it added to the
 * maintenance mode: roles let in and the secret link. Included by content.php.
 * The theme mods are read from and written to memory here, never the site's.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$set_was    = get_current_user_id();
$set_option = 'theme_mods_' . get_option( 'stylesheet' );
$set_mods   = array( 'zola_test_keep' => 1 ); // Never empty: WordPress deletes the option with its last theme mod.
$set_read   = static function () use ( &$set_mods ) {
	return $set_mods;
};
$set_write  = static function ( $value, $old ) use ( &$set_mods ) {
	$set_mods = $value;
	return $old;
};
add_filter( 'pre_option_' . $set_option, $set_read );
add_filter( 'pre_update_option_' . $set_option, $set_write, 10, 2 );

$set_admin = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
wp_set_current_user( (int) $set_admin[0] );

/* ---------- the defaults ---------- */

// What each feature falls back to by itself, read from its own code.
$set_code = '';
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( ZOLA_DIR . '/inc', FilesystemIterator::SKIP_DOTS ) ) as $set_file ) {
	if ( 'php' === $set_file->getExtension() && 'settings.php' !== $set_file->getFilename() && ! str_contains( $set_file->getPath(), '/customizer' ) ) {
		$set_code .= file_get_contents( $set_file->getPathname() );
	}
}
$set_all = array_map( static fn( array $item ) => $item['default'], zola_settings_fields() );
foreach ( zola_settings_modules() as $set_key => $set_module ) {
	zola_check( "settings: the module and the setting of $set_key start the same", ! isset( $set_all[ $set_key ] ) || $set_all[ $set_key ] === $set_module['default'] );
	$set_all[ $set_key ] = $set_module['default'];
	zola_check( "settings: the module $set_key has an icon and a place for its settings", zola_icon_exists( $set_module['icon'] ) && '' !== $set_module['more'] );
}
$set_wrong = array();
foreach ( $set_all as $set_key => $set_default ) {
	if ( preg_match_all( "~get_theme_mod\( '" . $set_key . "', (array\(\)|[^)]+?) \)~", $set_code, $set_found ) ) {
		if ( $set_found[1][0] !== ( array() === $set_default ? 'array()' : var_export( $set_default, true ) ) ) {
			$set_wrong[] = "$set_key: {$set_found[1][0]}";
		}
	} elseif ( ! str_starts_with( $set_key, 'zola_single_' ) && ! str_starts_with( $set_key, 'zola_code_' ) && ! str_ends_with( $set_key, '_pagination' ) ) {
		$set_wrong[] = "$set_key: not read by any feature";
	}
}
zola_check( 'settings: every default is the one the feature falls back to', array() === $set_wrong, implode( '; ', $set_wrong ) );

/* ---------- saving ---------- */

$set_start = $set_mods;
foreach ( array_keys( zola_settings_tabs() ) as $set_tab ) {
	// The tab sent back as it was shown.
	$set_sent = array();
	if ( 'modules' === $set_tab ) {
		foreach ( zola_settings_modules() as $set_key => $set_module ) {
			$set_sent[ $set_key ] = zola_settings_module_on( $set_key, $set_module ) ? '1' : '0';
		}
	} else {
		foreach ( zola_settings_fields() as $set_key => $set_field ) {
			if ( $set_tab === $set_field['tab'] ) {
				$set_value            = zola_settings_value( $set_key, $set_field );
				$set_sent[ $set_key ] = is_array( $set_value ) ? array( '' ) : ( is_bool( $set_value ) ? ( $set_value ? '1' : '0' ) : (string) $set_value );
			}
		}
	}
	zola_check( "settings: saving the tab $set_tab untouched changes nothing", 0 === zola_settings_save( $set_tab, $set_sent ) && $set_start === $set_mods, wp_json_encode( $set_mods ) );
}

zola_check( 'settings: a module is turned on and off, and off is the default again', 1 === zola_settings_save( 'modules', array( 'zola_breadcrumbs' => '1' ) ) && true === get_theme_mod( 'zola_breadcrumbs' ) && 1 === zola_settings_save( 'modules', array( 'zola_breadcrumbs' => '0' ) ) && $set_start === $set_mods );
zola_settings_save( 'maintenance', array( 'zola_maintenance' => 'maintenance' ) );
zola_check( 'settings: a module that is on keeps the way it was set up', 0 === zola_settings_save( 'modules', array( 'zola_maintenance' => '1' ) ) && 'maintenance' === zola_maintenance_mode() );
zola_check( 'settings: turned off and on again it starts with its first choice', 2 === zola_settings_save( 'modules', array( 'zola_maintenance' => '0' ) ) + zola_settings_save( 'modules', array( 'zola_maintenance' => '1' ) ) && 'coming' === zola_maintenance_mode() );
zola_check( 'settings: a value outside the choices, a setting of another tab and one not listed are left alone', 0 === zola_settings_save( 'maintenance', array( 'zola_maintenance' => 'gone', 'zola_disable_emoji' => '1', 'blogname' => 'Hacked', 'zola_maintenance_roles' => 'x' ) ) && ! isset( $set_mods['blogname'] ), wp_json_encode( $set_mods ) );

zola_settings_save( 'code', array( 'zola_code_body' => '<noscript>tag</noscript>' ) );
ob_start();
do_action( 'wp_body_open' );
zola_check( 'settings: the code for the start of the body is printed there', str_contains( (string) ob_get_clean(), '<noscript>tag</noscript>' ) );
$set_no_html = static fn( array $caps ): array => array( 'unfiltered_html' => false ) + $caps;
add_filter( 'user_has_cap', $set_no_html );
$set_kept = zola_settings_save( 'code', array( 'zola_code_body' => '<script>bad()</script>' ) );
ob_start();
zola_settings_fields_html( 'code' );
$set_html = (string) ob_get_clean();
remove_filter( 'user_has_cap', $set_no_html );
zola_check( 'settings: someone who may not post any HTML neither sees nor changes the code', 0 === $set_kept && '<noscript>tag</noscript>' === get_theme_mod( 'zola_code_body' ) && ! str_contains( $set_html, '<textarea' ) && str_contains( $set_html, 'zola-settings__note' ) );
$set_link = array( 'type' => 'link', 'default' => '' );
zola_check( 'settings: an address keeps {product} and drops a script', 'https://example.com/?about={product}' === zola_settings_clean( $set_link, 'https://example.com/?about={product}' ) && '' === zola_settings_clean( $set_link, 'javascript:alert(1)' ) );
zola_check( 'settings: a number keeps to its limits', 100 === zola_settings_clean( array( 'type' => 'number', 'min' => 1, 'max' => 100 ), '5000' ) && null === zola_settings_clean( array( 'type' => 'number', 'min' => 1, 'max' => 100 ), 'many' ) );

/* ---------- maintenance: roles and the secret link ---------- */

$set_roles = array_keys( zola_settings_visitor_roles() );
zola_check( 'maintenance: roles that see the site anyway are not offered', in_array( 'subscriber', $set_roles, true ) && ! array_intersect( array( 'administrator', 'editor', 'author', 'contributor' ), $set_roles ), implode( ',', $set_roles ) );
$set_guest             = new WP_User( 0 );
$GLOBALS['current_user'] = $set_guest; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- A signed-in subscriber, in memory only.
$set_guest->roles      = array( 'subscriber' );
$set_before            = zola_maintenance_applies();
$set_mods['zola_maintenance_roles'] = array( 'subscriber' );
$set_after             = zola_maintenance_applies();
$set_guest->roles      = array( 'customer' );
$set_other             = zola_maintenance_applies();
$set_guest->roles      = array();
zola_check( 'maintenance: a role let in sees the site, another and visitors do not', $set_before && ! $set_after && $set_other && zola_maintenance_applies() );

zola_check( 'maintenance: no secret link until one is made', '' === zola_maintenance_link() && ! zola_maintenance_has_pass() );
$_COOKIE['zola_site_pass'] = zola_maintenance_pass();
zola_check( 'maintenance: a cookie worked out without a key opens nothing', ! zola_maintenance_has_pass() && zola_maintenance_applies() );
$set_mods['zola_maintenance_key'] = 'abcdefghijklmnopqrstuvwx';
$_COOKIE['zola_site_pass']        = 'abcdefghijklmnopqrstuvwx';
$set_plain                        = zola_maintenance_has_pass();
$_COOKIE['zola_site_pass']        = zola_maintenance_pass();
$set_open                         = zola_maintenance_has_pass() && ! zola_maintenance_applies();
$set_url                          = zola_maintenance_link();
$set_mods['zola_maintenance_key'] = 'zyxwvutsrqponmlkjihgfedc';
zola_check( 'maintenance: the link has the key, its cookie opens the site and the key itself is no cookie', str_contains( $set_url, 'zola_access=abcdefghijklmnopqrstuvwx' ) && ! $set_plain && $set_open );
zola_check( 'maintenance: a new link stops the old one', ! zola_maintenance_has_pass() && zola_maintenance_applies() );
unset( $_COOKIE['zola_site_pass'] );

/* ---------- the screen ---------- */

wp_set_current_user( (int) $set_admin[0] );
$set_mods['zola_catalog_button_text'] = '"><script>x</script>';
foreach ( array_keys( zola_settings_tabs() ) as $set_tab ) {
	$_GET['tab'] = $set_tab;
	ob_start();
	zola_render_settings_page();
	$set_html = (string) ob_get_clean();
	preg_match_all( '~<(?:input(?! type="hidden")|select|textarea)[^>]*\sid="([^"]+)"~', $set_html, $set_ids );
	$set_bare = array_filter( $set_ids[1], static fn( string $id ): bool => ! str_contains( $set_html, 'for="' . $id . '"' ) );
	zola_check( "settings: the tab $set_tab shows, every control has a label, nothing unescaped", str_contains( $set_html, 'aria-current="page"' ) && $set_ids[1] && ! $set_bare && ! str_contains( $set_html, '<script>x' ), implode( ',', $set_bare ) );
}
unset( $_GET['tab'] );
wp_dequeue_script( 'zola-settings' );
wp_set_current_user( 0 );
ob_start();
zola_render_settings_page();
zola_check( 'settings: nothing for someone who may not change the theme', '' === ob_get_clean() );

remove_filter( 'pre_option_' . $set_option, $set_read );
remove_filter( 'pre_update_option_' . $set_option, $set_write, 10 );
wp_set_current_user( $set_was );
