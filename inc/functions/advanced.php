<?php
/**
 * Code added to every page, a maintenance or coming-soon page for visitors, and
 * switches for WordPress scripts a site may not need. Set in Zola > Settings
 * (inc/admin/settings.php).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- code in every page ---------- */

/**
 * Print one of the code settings, never in the builder's preview (analytics would count the editor).
 *
 * @param string $setting "zola_code_head", "zola_code_body" or "zola_code_footer".
 */
function zola_print_page_code( string $setting ): void {
	$code = (string) get_theme_mod( $setting, '' );
	if ( '' === trim( $code ) || ( function_exists( 'zola_builder_is_preview' ) && zola_builder_is_preview() ) ) {
		return;
	}
	echo "\n" . $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Code the site owner typed; only users with unfiltered_html can set it.
}
add_action( 'wp_head', static fn() => zola_print_page_code( 'zola_code_head' ), 99 );
add_action( 'wp_body_open', static fn() => zola_print_page_code( 'zola_code_body' ), 1 );
add_action( 'wp_footer', static fn() => zola_print_page_code( 'zola_code_footer' ), 99 );

/* ---------- maintenance and coming soon ---------- */

/** "off", "coming" (a coming-soon page) or "maintenance" (503, come back later). */
function zola_maintenance_mode(): string {
	$mode = (string) get_theme_mod( 'zola_maintenance', 'off' );
	return in_array( $mode, array( 'coming', 'maintenance' ), true ) ? $mode : 'off';
}

/**
 * Whether this visitor gets the maintenance page while it is on: everyone but
 * people who can edit posts, the roles let in (theme mod zola_maintenance_roles)
 * and visitors who opened the secret link.
 */
function zola_maintenance_applies(): bool {
	if ( 'off' === zola_maintenance_mode() || current_user_can( 'edit_posts' ) ) {
		return false;
	}
	$roles = array_filter( (array) get_theme_mod( 'zola_maintenance_roles', array() ), 'is_string' );
	return ! array_intersect( $roles, wp_get_current_user()->roles ) && ! zola_maintenance_has_pass();
}

/** The key in the secret link that shows a closed site, or '' when there is no such link. */
function zola_maintenance_key(): string {
	$key = get_theme_mod( 'zola_maintenance_key', '' );
	return is_string( $key ) && strlen( $key ) >= 16 ? $key : '';
}

/** The secret link itself, or '' when there is none. */
function zola_maintenance_link(): string {
	$key = zola_maintenance_key();
	return '' === $key ? '' : add_query_arg( 'zola_access', $key, home_url( '/' ) );
}

/** What the cookie of someone who opened the link holds. A new key makes the old cookies worthless. */
function zola_maintenance_pass(): string {
	return wp_hash( 'zola_maintenance|' . zola_maintenance_key() );
}

/** Whether this visitor opened the secret link before. */
function zola_maintenance_has_pass(): bool {
	$cookie = isset( $_COOKIE['zola_site_pass'] ) && is_string( $_COOKIE['zola_site_pass'] ) ? sanitize_text_field( wp_unslash( $_COOKIE['zola_site_pass'] ) ) : '';
	return '' !== $cookie && '' !== zola_maintenance_key() && hash_equals( zola_maintenance_pass(), $cookie );
}

/** Open the site for a week to someone who comes with the secret link, then take the key out of the address. */
function zola_maintenance_open_link(): void {
	$sent = isset( $_GET['zola_access'] ) && is_string( $_GET['zola_access'] ) ? sanitize_text_field( wp_unslash( $_GET['zola_access'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- The key itself is the proof.
	if ( '' === $sent || 'off' === zola_maintenance_mode() || '' === zola_maintenance_key() || ! hash_equals( zola_maintenance_key(), $sent ) ) {
		return;
	}
	zola_maintenance_no_cache();
	setcookie( 'zola_site_pass', zola_maintenance_pass(), array(
		'expires'  => time() + WEEK_IN_SECONDS,
		'path'     => COOKIEPATH ? COOKIEPATH : '/',
		'domain'   => (string) COOKIE_DOMAIN,
		'secure'   => is_ssl(),
		'httponly' => true,
		'samesite' => 'Lax',
	) );
	wp_safe_redirect( remove_query_arg( 'zola_access' ) );
	exit;
}
add_action( 'template_redirect', 'zola_maintenance_open_link', 0 );

/** Keep a page out of browser and page caches: while the site is closed, who asks decides what is shown. */
function zola_maintenance_no_cache(): void {
	if ( ! defined( 'DONOTCACHEPAGE' ) ) {
		define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- The name cache plugins look for.
	}
	do_action( 'litespeed_control_set_nocache', 'zola maintenance' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
	nocache_headers();
}

/** The heading of the page visitors see while the site is closed. */
function zola_maintenance_heading(): string {
	return 'maintenance' === zola_maintenance_mode() ? __( 'We will be back soon', 'zola' ) : __( 'Coming soon', 'zola' );
}

/** The document title of that page. */
function zola_maintenance_title(): string {
	return zola_maintenance_heading() . ' – ' . get_bloginfo( 'name' );
}

/** The whole page visitors see while the site is closed. */
function zola_maintenance_page(): string {
	$mode    = zola_maintenance_mode();
	$block   = absint( get_theme_mod( 'zola_maintenance_block', 0 ) );
	$block   = $block && function_exists( 'zola_get_translated_post_id' ) ? zola_get_translated_post_id( $block ) : $block;
	$block   = $block && 'wp_block' === get_post_type( $block ) && 'publish' === get_post_status( $block ) ? $block : 0;
	$heading = zola_maintenance_heading();
	$text    = 'maintenance' === $mode
		? __( 'We are making a few improvements. Please come back in a little while.', 'zola' )
		: __( 'Something new is on its way. Please come back soon.', 'zola' );
	add_filter( 'wp_robots', 'wp_robots_no_robots' );
	add_filter( 'pre_get_document_title', 'zola_maintenance_title' );
	ob_start();
	?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="description" content="<?php echo esc_attr( $text ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'zola-maintenance' ); ?>>
<main id="main-content" class="zola-maintenance__main">
	<?php if ( $block ) : ?>
		<?php echo do_blocks( '<!-- wp:block {"ref":' . $block . '} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Block output is rendered and escaped by WordPress. ?>
	<?php else : ?>
		<div class="zola-maintenance__box">
			<p class="zola-maintenance__site"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
			<h1><?php echo esc_html( $heading ); ?></h1>
			<p><?php echo esc_html( $text ); ?></p>
		</div>
	<?php endif; ?>
</main>
<?php wp_footer(); ?>
</body>
</html>
	<?php
	return (string) ob_get_clean();
}

/** Show the maintenance page to visitors, with 503 and a time to come back while under maintenance. */
function zola_maintenance_redirect(): void {
	if ( 'off' === zola_maintenance_mode() || is_robots() || is_favicon() ) {
		return;
	}
	zola_maintenance_no_cache();
	if ( ! zola_maintenance_applies() ) {
		return;
	}
	if ( 'maintenance' === zola_maintenance_mode() ) {
		status_header( 503 );
		header( 'Retry-After: 3600' );
	}
	echo zola_maintenance_page(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
	exit;
}
add_action( 'template_redirect', 'zola_maintenance_redirect', 1 );

/**
 * Remind signed-in editors, who see the site as usual, that visitors do not.
 *
 * @param WP_Admin_Bar $bar The toolbar.
 */
function zola_maintenance_toolbar( WP_Admin_Bar $bar ): void {
	if ( 'off' === zola_maintenance_mode() || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$bar->add_node( array(
		'id'    => 'zola-maintenance',
		'title' => 'maintenance' === zola_maintenance_mode() ? esc_html__( 'Maintenance mode is on', 'zola' ) : esc_html__( 'Coming soon mode is on', 'zola' ),
		'href'  => current_user_can( 'edit_theme_options' ) ? zola_settings_url( 'maintenance' ) : false,
	) );
}
add_action( 'admin_bar_menu', 'zola_maintenance_toolbar', 100 );

/* ---------- WordPress extras ---------- */

/** Leave out the emoji script and the embed discovery a site does not need, when asked to. */
function zola_trim_wordpress_extras(): void {
	if ( get_theme_mod( 'zola_disable_emoji', false ) ) {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
		remove_action( 'admin_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
	}
	if ( get_theme_mod( 'zola_disable_embeds', false ) ) {
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links', 4 );
		remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
		remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	}
}
add_action( 'init', 'zola_trim_wordpress_extras' );
