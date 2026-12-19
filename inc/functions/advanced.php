<?php
/**
 * Customizer > Advanced: code added to every page, a maintenance or
 * coming-soon page for visitors, and switches for WordPress scripts a site may
 * not need.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- code in every page ---------- */

/**
 * Keep code as typed for people who may post any HTML; others get what posts allow.
 * Only they can change the settings anyway (capability unfiltered_html).
 *
 * @param mixed $value The code.
 */
function zola_sanitize_page_code( $value ): string {
	$value = is_string( $value ) ? $value : '';
	return current_user_can( 'unfiltered_html' ) ? $value : wp_kses_post( $value );
}

/**
 * Print one of the code settings, never in the builder's preview (analytics would count the editor).
 *
 * @param string $setting "zola_code_head" or "zola_code_footer".
 */
function zola_print_page_code( string $setting ): void {
	$code = (string) get_theme_mod( $setting, '' );
	if ( '' === trim( $code ) || ( function_exists( 'zola_builder_is_preview' ) && zola_builder_is_preview() ) ) {
		return;
	}
	echo "\n" . $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Code the site owner typed; only users with unfiltered_html can set it.
}
add_action( 'wp_head', static fn() => zola_print_page_code( 'zola_code_head' ), 99 );
add_action( 'wp_footer', static fn() => zola_print_page_code( 'zola_code_footer' ), 99 );

/* ---------- maintenance and coming soon ---------- */

/** "off", "coming" (a coming-soon page) or "maintenance" (503, come back later). */
function zola_maintenance_mode(): string {
	$mode = (string) get_theme_mod( 'zola_maintenance', 'off' );
	return in_array( $mode, array( 'coming', 'maintenance' ), true ) ? $mode : 'off';
}

/** Whether this visitor gets the maintenance page: everyone who cannot edit posts, while it is on. */
function zola_maintenance_applies(): bool {
	return 'off' !== zola_maintenance_mode() && ! current_user_can( 'edit_posts' );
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
	if ( ! zola_maintenance_applies() || is_robots() || is_favicon() ) {
		return;
	}
	nocache_headers();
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
		'href'  => current_user_can( 'edit_theme_options' ) ? admin_url( 'customize.php?autofocus[section]=zola_advanced' ) : false,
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

/* ---------- the settings ---------- */

/**
 * Customizer > Advanced.
 *
 * @param WP_Customize_Manager $wp_customize The Customizer.
 */
function zola_advanced_customize( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section( 'zola_advanced', array(
		'title'       => esc_html__( 'Advanced', 'zola' ),
		'description' => esc_html__( 'Code for every page, a page for visitors while the site is closed, and WordPress scripts you may not need.', 'zola' ),
		'priority'    => 150,
	) );
	$code = array(
		'zola_code_head'   => array( esc_html__( 'Code at the top of every page', 'zola' ), esc_html__( 'Printed in the <head>, such as an analytics tag. Only people who may post any HTML can change it.', 'zola' ) ),
		'zola_code_footer' => array( esc_html__( 'Code at the end of every page', 'zola' ), esc_html__( 'Printed before </body>, such as a chat widget.', 'zola' ) ),
	);
	foreach ( $code as $setting => $words ) {
		zola_add_customizer_control( $wp_customize, 'zola_advanced', $setting, array(
			'label'       => $words[0],
			'description' => $words[1],
			'type'        => 'textarea',
			'default'     => '',
			'sanitize'    => 'zola_sanitize_page_code',
			'capability'  => 'unfiltered_html',
		) );
	}
	zola_add_customizer_control( $wp_customize, 'zola_advanced', 'zola_maintenance', array(
		'label'       => esc_html__( 'Close the site to visitors', 'zola' ),
		'description' => esc_html__( 'Visitors see one page; people who can edit posts see the site as usual. Under maintenance, search engines are told to come back later.', 'zola' ),
		'type'        => 'select',
		'default'     => 'off',
		'sanitize'    => static fn( $value ): string => in_array( $value, array( 'coming', 'maintenance' ), true ) ? $value : 'off',
		'choices'     => array(
			'off'         => esc_html__( 'Open', 'zola' ),
			'coming'      => esc_html__( 'Coming soon', 'zola' ),
			'maintenance' => esc_html__( 'Under maintenance', 'zola' ),
		),
	) );
	$blocks    = zola_footer_block_choices();
	$blocks[0] = esc_html__( 'A short message', 'zola' );
	zola_add_customizer_control( $wp_customize, 'zola_advanced', 'zola_maintenance_block', array(
		'label'       => esc_html__( 'What visitors see', 'zola' ),
		'description' => esc_html__( 'A saved Block, made in Zola Builder, or a short message with the site name.', 'zola' ),
		'type'        => 'select',
		'default'     => 0,
		'sanitize'    => 'absint',
		'choices'     => $blocks,
	) );
	$extras = array(
		'zola_disable_emoji'  => esc_html__( 'Leave out the WordPress emoji script (browsers draw emoji themselves)', 'zola' ),
		'zola_disable_embeds' => esc_html__( 'Leave out the links that let other sites embed your posts', 'zola' ),
	);
	foreach ( $extras as $setting => $label ) {
		zola_add_customizer_control( $wp_customize, 'zola_advanced', $setting, array(
			'label'    => $label,
			'type'     => 'checkbox',
			'default'  => false,
			'sanitize' => 'wp_validate_boolean',
		) );
	}
}
add_action( 'customize_register', 'zola_advanced_customize', 25 );
