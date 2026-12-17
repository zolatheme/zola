#!/bin/sh
# Builds a throwaway WooCommerce store, using this theme, SQLite and a copy of the local WordPress.
# Nothing is installed on the local site. The store goes outside the web root, in $SHOP_DIR
# (default: zola-shop in the temporary folder). Then: node shop/server.mjs
set -e
cd "$(dirname "$0")/.."
SITE="$(cd ../../../.. && pwd)"
STORE="${SHOP_DIR:-${TMPDIR:-/tmp}/zola-shop}"
rm -rf "$STORE" && mkdir -p "$STORE/wp-content/plugins" "$STORE/wp-content/themes"
cp -R "$SITE/wp-admin" "$SITE/wp-includes" "$STORE/"
for f in "$SITE"/*.php; do [ "$(basename "$f")" = wp-config.php ] || cp "$f" "$STORE/"; done
cd "$STORE/wp-content/plugins"
curl -sSL -o woo.zip https://downloads.wordpress.org/plugin/woocommerce.latest-stable.zip
curl -sSL -o sqlite.zip https://downloads.wordpress.org/plugin/sqlite-database-integration.latest-stable.zip
unzip -q woo.zip && unzip -q sqlite.zip && rm woo.zip sqlite.zip
ln -s "$SITE/wp-content/themes/zola" "$STORE/wp-content/themes/zola"
sed -e "s|{SQLITE_IMPLEMENTATION_FOLDER_PATH}|$STORE/wp-content/plugins/sqlite-database-integration|" -e "s|{SQLITE_PLUGIN}|sqlite-database-integration/load.php|" sqlite-database-integration/db.copy > "$STORE/wp-content/db.php"
cat > "$STORE/wp-config.php" <<'CONFIG'
<?php
define( 'DB_NAME', 'wp' ); define( 'DB_USER', '' ); define( 'DB_PASSWORD', '' ); define( 'DB_HOST', '' );
define( 'DB_CHARSET', 'utf8mb4' ); define( 'DB_COLLATE', '' );
define( 'DB_DIR', __DIR__ . '/wp-content/database/' ); define( 'DB_FILE', 'wp.sqlite' );
define( 'WP_HOME', 'http://127.0.0.1:8899' ); define( 'WP_SITEURL', 'http://127.0.0.1:8899' );
define( 'WP_DEBUG', true ); define( 'WP_DEBUG_LOG', true ); define( 'WP_DEBUG_DISPLAY', false );
define( 'AUTH_KEY', 'test-only-a' ); define( 'SECURE_AUTH_KEY', 'test-only-b' ); define( 'LOGGED_IN_KEY', 'test-only-c' ); define( 'NONCE_KEY', 'test-only-d' );
define( 'AUTH_SALT', 'test-only-e' ); define( 'SECURE_AUTH_SALT', 'test-only-f' ); define( 'LOGGED_IN_SALT', 'test-only-g' ); define( 'NONCE_SALT', 'test-only-h' );
$table_prefix = 'wp_';
if ( ! defined( 'ABSPATH' ) ) { define( 'ABSPATH', __DIR__ . '/' ); }
require_once ABSPATH . 'wp-settings.php';
CONFIG
cd "$OLDPWD"
php shop/install.php "$STORE" >/dev/null
php shop/products.php "$STORE" >/dev/null
php shop/products.php "$STORE"
