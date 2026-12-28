<?php
/**
 * Zola > Setup: a new site in four steps — its name, logo and colors; the
 * features it uses; a starter site or a few pages to begin with; and what is
 * left to do. Every step can be left out, and each one only sets what other
 * screens set too, so nothing here is needed later.
 *
 * It opens by itself once: when the theme is turned on at a site nobody has
 * written anything on yet.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The steps in order: name => label. */
function zola_setup_steps(): array {
	return array(
		'site'     => __( 'Your site', 'zola' ),
		'features' => __( 'Features', 'zola' ),
		'start'    => __( 'Pages', 'zola' ),
		'done'     => __( 'What is left', 'zola' ),
	);
}

/** Add Zola > Setup. */
function zola_setup_menu(): void {
	add_submenu_page( 'zola', __( 'Setup', 'zola' ), __( 'Setup', 'zola' ), 'edit_theme_options', 'zola-setup', 'zola_render_setup_page', 1 );
}
add_action( 'admin_menu', 'zola_setup_menu', 20 );

/** The address of a step. */
function zola_setup_url( string $step = 'site', array $args = array() ): string {
	return add_query_arg( array( 'step' => $step ) + $args, admin_url( 'admin.php?page=zola-setup' ) );
}

/** The step after this one. */
function zola_setup_next( string $step ): string {
	$steps = array_keys( zola_setup_steps() );
	return $steps[ (int) array_search( $step, $steps, true ) + 1 ] ?? 'done';
}

/** Open it when the theme is turned on at a site that is still as WordPress made it. */
function zola_setup_first_time(): void {
	if ( isset( $_GET['activated'] ) && get_option( 'fresh_site' ) && current_user_can( 'edit_theme_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only leads to a screen.
		wp_safe_redirect( zola_setup_url() );
		exit;
	}
}
add_action( 'load-themes.php', 'zola_setup_first_time' );

/* ---------- saving ---------- */

/** The name, logo and colors. Gives back whether something changed. */
function zola_setup_save_site( array $given ): bool {
	$changed = false;
	if ( current_user_can( 'manage_options' ) ) {
		foreach ( array( 'blogname', 'blogdescription' ) as $name ) {
			$changed = ( isset( $given[ $name ] ) && update_option( $name, sanitize_text_field( $given[ $name ] ) ) ) || $changed;
		}
	}
	$logo = absint( $given['logo'] ?? 0 );
	if ( $logo && wp_attachment_is_image( $logo ) ) {
		$changed = zola_settings_store( 'custom_logo', $logo, 0 ) || $changed;
	}
	$was = zola_setup_colors();
	foreach ( zola_setup_colors() as $name => $now ) {
		$color = (string) sanitize_hex_color( $given[ $name ] ?? '' );
		if ( '' !== $color && $color !== $now ) {
			set_theme_mod( $name, $color );
			$changed = true;
		}
	}
	// Links that wore the main color go on wearing it.
	$accent = zola_setup_colors()['zola_accent_color'];
	if ( $accent !== $was['zola_accent_color'] && $was['zola_accent_color'] === zola_get_theme_mod_color_value( 'zola_link_color', '#2563eb' ) ) {
		set_theme_mod( 'zola_link_color', $accent );
	}
	return $changed;
}

/** The two colors the first step asks for, as they are now. */
function zola_setup_colors(): array {
	return array(
		'zola_accent_color'    => zola_get_theme_mod_color_value( 'zola_accent_color', '#2563eb' ),
		'zola_secondary_color' => zola_get_theme_mod_color_value( 'zola_secondary_color', '#202124' ),
	);
}

/** The pages the site can begin with that it does not have: name => title. */
function zola_setup_pages(): array {
	$front = 'page' === get_option( 'show_on_front' );
	return array_filter( array(
		'home'    => $front || ! current_user_can( 'manage_options' ) ? '' : __( 'Home', 'zola' ),
		'blog'    => ( $front && get_option( 'page_for_posts' ) ) || ! current_user_can( 'manage_options' ) ? '' : __( 'Blog', 'zola' ),
		'contact' => get_page_by_path( 'contact' ) ? '' : __( 'Contact', 'zola' ),
	) );
}

/** Make the pages asked for, from designs of the library, in the language of the site. */
function zola_setup_make_pages( array $wanted ): bool {
	$make = array_intersect_key( zola_setup_pages(), array_filter( $wanted ) );
	if ( ! $make || ! current_user_can( 'publish_pages' ) ) {
		return false;
	}
	$uses = array(
		'home'    => array( 'hero' => 'hero-split', 'features' => 'features', 'cta' => 'cta' ),
		'blog'    => array(),
		'contact' => array( 'contact' => 'contact' ),
	);
	$ids  = zola_builder_in_language( zola_builder_site_locale(), static function () use ( $make, $uses ): array {
		$titles = zola_setup_pages();
		$ids    = array();
		foreach ( array_keys( $make ) as $name ) {
			$nodes = array();
			foreach ( $uses[ $name ] as $group => $design ) {
				$nodes = array_merge( $nodes, zola_builder_designs( $group )[ $design ]['nodes'] );
			}
			$content = zola_builder_serialize_tree( zola_builder_sanitize_tree( $nodes ) );
			$id      = zola_builder_create( 'page', $titles[ $name ], $content, function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '', 'publish' );
			if ( ! is_wp_error( $id ) ) {
				$ids[ $name ] = $id;
			}
		}
		return $ids;
	} );
	if ( isset( $ids['home'] ) ) {
		update_option( 'page_on_front', $ids['home'] );
		update_option( 'show_on_front', 'page' );
	}
	// Without a homepage of its own the blog is the homepage already.
	if ( isset( $ids['blog'] ) && 'page' === get_option( 'show_on_front' ) ) {
		update_option( 'page_for_posts', $ids['blog'] );
	}
	return (bool) $ids;
}

/** The form of each step posts here, and goes on to the next one. */
function zola_setup_handle(): void {
	check_admin_referer( 'zola_setup' );
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change these settings.', 'zola' ), '', array( 'response' => 403 ) );
	}
	$given = wp_unslash( $_POST );
	$step  = sanitize_key( is_string( $given['step'] ?? null ) ? $given['step'] : '' );
	$zola  = is_array( $given['zola'] ?? null ) ? $given['zola'] : array();
	if ( 'site' === $step ) {
		$changed = zola_setup_save_site( array_filter( $given, 'is_string' ) );
	} elseif ( 'features' === $step ) {
		$changed = (bool) zola_settings_save( 'modules', $zola );
	} else {
		$step    = 'start';
		$changed = zola_setup_make_pages( $zola );
	}
	if ( $changed ) {
		zola_settings_changed();
	}
	wp_safe_redirect( zola_setup_url( zola_setup_next( $step ) ) );
	exit;
}
add_action( 'admin_post_zola_setup', 'zola_setup_handle' );

/* ---------- the screen ---------- */

/** Zola > Setup. */
function zola_render_setup_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$steps = zola_setup_steps();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- These only choose what is shown.
	$step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : 'site';
	$site = isset( $_GET['site'] ) ? sanitize_key( wp_unslash( $_GET['site'] ) ) : '';
	// phpcs:enable
	$step = isset( $steps[ $step ] ) ? $step : 'site';
	?>
	<div class="wrap zola-admin-page zola-setup zola-starter--wide">
		<h1><?php esc_html_e( 'Set up your site', 'zola' ); ?></h1>
		<nav aria-label="<?php esc_attr_e( 'Steps', 'zola' ); ?>">
			<ol class="zola-setup__steps">
				<?php foreach ( $steps as $name => $label ) : ?>
					<li><a href="<?php echo esc_url( zola_setup_url( $name ) ); ?>"<?php echo $name === $step ? ' aria-current="step"' : ''; ?>><?php echo esc_html( $label ); ?></a></li>
				<?php endforeach; ?>
			</ol>
		</nav>
		<?php
		if ( 'start' === $step ) {
			zola_setup_start_html( $site );
		} elseif ( 'done' === $step ) {
			zola_setup_done_html();
		} else {
			zola_setup_form_html( $step );
		}
		?>
	</div>
	<?php
}

/** The form around a step, with its button and a way past it. */
function zola_setup_form_html( string $step ): void {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="zola_setup">
		<input type="hidden" name="step" value="<?php echo esc_attr( $step ); ?>">
		<?php
		wp_nonce_field( 'zola_setup' );
		'site' === $step ? zola_setup_site_html() : zola_setup_features_html();
		?>
		<p class="zola-setup__go">
			<button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save and go on', 'zola' ); ?></button>
			<a href="<?php echo esc_url( zola_setup_url( zola_setup_next( $step ) ) ); ?>"><?php esc_html_e( 'Leave this step out', 'zola' ); ?></a>
		</p>
	</form>
	<?php
}

/** The first step: name, logo and colors. */
function zola_setup_site_html(): void {
	?>
	<div class="zola-admin-card zola-setup__card">
		<?php if ( current_user_can( 'manage_options' ) ) : ?>
			<label class="zola-starter__field"><strong><?php esc_html_e( 'Name of the site', 'zola' ); ?></strong><input type="text" class="regular-text" name="blogname" value="<?php echo esc_attr( wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ) ); ?>"></label>
			<label class="zola-starter__field"><strong><?php esc_html_e( 'What it is about, in a few words', 'zola' ); ?></strong><input type="text" class="regular-text" name="blogdescription" value="<?php echo esc_attr( wp_specialchars_decode( get_option( 'blogdescription' ), ENT_QUOTES ) ); ?>"></label>
		<?php endif; ?>
		<?php
		zola_starter_logo_field();
		zola_starter_color_fields( zola_setup_colors() );
		?>
		<p class="description"><?php esc_html_e( 'Fonts and every other color are in Site styles, inside Zola Builder.', 'zola' ); ?></p>
	</div>
	<?php
}

/** The second step: the shop plugin, and the features to turn on. */
function zola_setup_features_html(): void {
	$shop = zola_setup_shop_link();
	if ( $shop ) {
		?>
		<div class="zola-admin-card zola-setup__card">
			<h2><?php esc_html_e( 'Will you sell something?', 'zola' ); ?></h2>
			<p><?php esc_html_e( 'A shop needs the free plugin WooCommerce. With it on, this step also shows the features for a shop.', 'zola' ); ?></p>
			<a class="button" href="<?php echo esc_url( $shop[1] ); ?>"><?php echo esc_html( $shop[0] ); ?></a>
		</div>
		<?php
	}
	zola_settings_modules_html();
}

/** The button that gets or turns on WooCommerce: its label and address, or nothing when it is on or not for this person. */
function zola_setup_shop_link(): array {
	if ( class_exists( 'WooCommerce' ) ) {
		return array();
	}
	$plugin = 'woocommerce/woocommerce.php';
	if ( file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
		return current_user_can( 'activate_plugin', $plugin ) ? array( __( 'Turn on WooCommerce', 'zola' ), wp_nonce_url( self_admin_url( 'plugins.php?action=activate&plugin=' . rawurlencode( $plugin ) ), 'activate-plugin_' . $plugin ) ) : array();
	}
	return current_user_can( 'install_plugins' ) ? array( __( 'Get WooCommerce', 'zola' ), self_admin_url( 'plugin-install.php?tab=search&type=term&s=woocommerce' ) ) : array();
}

/** The third step: a starter site, or a few pages. */
function zola_setup_start_html( string $chosen ): void {
	$sites   = zola_starter_sites();
	$current = zola_starter_current();
	if ( ! $current && isset( $sites[ $chosen ] ) && zola_starter_site_ready( $sites[ $chosen ] ) ) {
		zola_starter_add_form( $chosen, $sites[ $chosen ], zola_setup_url( 'start' ) );
		return;
	}
	$pages = $current ? array() : zola_setup_pages();
	zola_starter_error();
	if ( $pages && current_user_can( 'publish_pages' ) ) {
		?>
		<form class="zola-admin-card zola-setup__card" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="zola_setup">
			<input type="hidden" name="step" value="start">
			<?php wp_nonce_field( 'zola_setup' ); ?>
			<h2><?php esc_html_e( 'A few pages to begin with', 'zola' ); ?></h2>
			<p><?php esc_html_e( 'Each one starts from a design, with words you replace in Zola Builder.', 'zola' ); ?></p>
			<fieldset class="zola-starter__field">
				<legend class="screen-reader-text"><?php esc_html_e( 'Pages to make', 'zola' ); ?></legend>
				<?php foreach ( $pages as $name => $title ) : ?>
					<label><input type="checkbox" name="zola[<?php echo esc_attr( $name ); ?>]" value="1" checked> <?php echo esc_html( $title ); ?></label>
				<?php endforeach; ?>
			</fieldset>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Make these pages', 'zola' ); ?></button>
		</form>
		<h2><?php esc_html_e( 'Or a whole site', 'zola' ); ?></h2>
		<?php
	}
	zola_starter_list( $sites, $current, zola_setup_url( 'start' ) );
	?>
	<p class="zola-setup__go"><a href="<?php echo esc_url( zola_setup_url( 'done' ) ); ?>"><?php esc_html_e( 'Leave this step out', 'zola' ); ?></a></p>
	<?php
}

/**
 * What a site needs before it opens: label, whether it is done, and the
 * screen where it is.
 */
function zola_setup_checks(): array {
	$front  = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	$checks = array(
		array( __( 'A homepage of its own', 'zola' ), $front > 0, $front ? zola_page_edit_url( $front ) : admin_url( 'admin.php?page=zola' ) ),
		array( __( 'A logo', 'zola' ), has_custom_logo(), zola_setup_url( 'site' ) ),
		array( __( 'A menu in the header', 'zola' ), has_nav_menu( 'primary' ) || zola_site_template_id( 'header' ) > 0, admin_url( 'nav-menus.php' ) ),
		array( __( 'A privacy policy visitors can read', 'zola' ), '' !== get_privacy_policy_url(), admin_url( 'options-privacy.php' ) ),
		array( __( 'Addresses with words in them', 'zola' ), (bool) get_option( 'permalink_structure' ), admin_url( 'options-permalink.php' ) ),
		array( __( 'Search engines may list the site', 'zola' ), (bool) get_option( 'blog_public' ), admin_url( 'options-reading.php' ) ),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$checks[] = array( __( 'A way to pay', 'zola' ), in_array( 'yes', wp_list_pluck( WC()->payment_gateways()->payment_gateways(), 'enabled' ), true ), admin_url( 'admin.php?page=wc-settings&tab=checkout' ) );
		$checks[] = array( __( 'The shop is open to visitors', 'zola' ), 'yes' !== get_option( 'woocommerce_coming_soon' ), admin_url( 'admin.php?page=wc-settings&tab=site-visibility' ) );
	}
	return $checks;
}

/** The last step: what is done and what is left. */
function zola_setup_done_html(): void {
	?>
	<div class="zola-admin-card zola-setup__card">
		<h2><?php esc_html_e( 'Before you open', 'zola' ); ?></h2>
		<ul class="zola-setup__checks">
			<?php foreach ( zola_setup_checks() as list( $label, $done, $url ) ) : ?>
				<li>
					<span class="zola-status zola-status--<?php echo $done ? 'ok' : 'notice'; ?>"><?php echo $done ? esc_html__( 'Done', 'zola' ) : esc_html__( 'To do', 'zola' ); ?></span>
					<a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="zola-setup__go">
			<a class="button button-primary button-hero" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Visit the site', 'zola' ); ?></a>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=zola-site-builder' ) ); ?>"><?php esc_html_e( 'Edit the header and footer', 'zola' ); ?></a>
		</p>
	</div>
	<?php
}
