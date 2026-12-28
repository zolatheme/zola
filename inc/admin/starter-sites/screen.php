<?php
/**
 * Zola > Starter sites: the list, with each site drawn small as it would be; the
 * step where one gets the owner's logo and colors beside a preview of it
 * (assets/js/admin/starter-sites.js); and the step that takes away the one in place.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Add Zola > Starter sites. */
function zola_starter_menu(): void {
	add_submenu_page( 'zola', __( 'Starter sites', 'zola' ), __( 'Starter sites', 'zola' ), 'edit_theme_options', 'zola-starter-sites', 'zola_render_starter_sites_page' );
}
add_action( 'admin_menu', 'zola_starter_menu', 20 );

/** Load what the screen needs: its script, and the media library to choose a logo from. */
function zola_starter_assets( string $hook_suffix ): void {
	if ( ! str_ends_with( $hook_suffix, '_page_zola-starter-sites' ) && ! str_ends_with( $hook_suffix, '_page_zola-setup' ) ) {
		return;
	}
	$file = '/assets/js/admin/starter-sites.js';
	wp_enqueue_media();
	wp_enqueue_script( 'zola-starter-sites', ZOLA_URI . $file, array( 'media-editor' ), (string) filemtime( ZOLA_DIR . $file ), array( 'in_footer' => true ) );
}
add_action( 'admin_enqueue_scripts', 'zola_starter_assets' );

/** The screen's address, with arguments. */
function zola_starter_url( array $args = array() ): string {
	return add_query_arg( $args, admin_url( 'admin.php?page=zola-starter-sites' ) );
}

/** Zola > Starter sites: the list, the step for one site, or the step to remove. */
function zola_render_starter_sites_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$sites   = zola_starter_sites();
	$current = zola_starter_current();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- These only choose what is shown.
	$chosen = isset( $_GET['site'] ) ? sanitize_key( wp_unslash( $_GET['site'] ) ) : '';
	$remove = isset( $_GET['remove'] );
	$done   = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : '';
	// phpcs:enable
	$chosen = isset( $sites[ $chosen ] ) && zola_starter_site_ready( $sites[ $chosen ] ) && ! $current ? $chosen : '';
	?>
	<div class="wrap zola-admin-page zola-starter<?php echo '' === $chosen ? '' : ' zola-starter--wide'; ?>">
		<h1><?php esc_html_e( 'Starter sites', 'zola' ); ?></h1>
		<?php zola_starter_error(); ?>
		<?php if ( 'import' === $done && $current ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'The starter site is in place. Open each page in Zola Builder and make it yours.', 'zola' ); ?> <a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Visit the site', 'zola' ); ?></a></p></div>
		<?php elseif ( 'remove' === $done ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'The starter site was removed. What it had added is in the trash, and the settings it changed are back.', 'zola' ); ?></p></div>
		<?php endif; ?>

		<?php
		if ( $current && $remove ) {
			zola_starter_remove_form( $current );
		} elseif ( '' !== $chosen ) {
			zola_starter_add_form( $chosen, $sites[ $chosen ] );
		} else {
			zola_starter_list( $sites, $current );
		}
		?>
	</div>
	<?php
}

/** Say, once, why the last import or removal failed. */
function zola_starter_error(): void {
	$error = (string) get_transient( 'zola_starter_error_' . get_current_user_id() );
	if ( '' !== $error ) {
		delete_transient( 'zola_starter_error_' . get_current_user_id() );
		echo '<div class="notice notice-error"><p>' . esc_html( $error ) . '</p></div>';
	}
}

/**
 * The sites to choose from.
 *
 * @param string $base The screen they are chosen on: this one, or Zola > Setup.
 */
function zola_starter_list( array $sites, array $current, string $base = '' ): void {
	?>
	<p class="description"><?php esc_html_e( 'A whole site in one step: pages, a header, a footer, a menu, colors and words to begin with. Add your logo and colors before it goes in. Nothing of yours is replaced, and it can be taken away again.', 'zola' ); ?></p>
	<?php
	if ( $current ) {
		zola_starter_current_box( $current, $sites );
	}
	?>
	<div class="zola-starter__grid">
		<?php foreach ( $sites as $key => $site ) : ?>
			<?php $ready = zola_starter_site_ready( $site ); ?>
			<section class="zola-admin-card zola-starter__card<?php echo $ready ? '' : ' is-unavailable'; ?>">
				<div class="zola-starter__shot" data-starter-frame="1280"><?php if ( $ready ) : ?><iframe src="<?php echo esc_url( zola_starter_preview_url( $key ) ); ?>" loading="lazy" title="<?php echo esc_attr( $site['title'] ); ?>" inert></iframe><?php endif; ?></div>
				<h2><?php echo esc_html( $site['title'] ); ?></h2>
				<p><?php echo esc_html( $site['description'] ); ?></p>
				<?php if ( ! $ready ) : ?>
					<p class="description"><?php esc_html_e( 'This starter site needs WooCommerce. Turn it on first.', 'zola' ); ?></p>
				<?php elseif ( ! $current ) : ?>
					<?php /* translators: %s: the starter site's name. */ ?>
					<a class="button button-primary" href="<?php echo esc_url( add_query_arg( 'site', $key, '' === $base ? zola_starter_url() : $base ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Choose the starter site: %s', 'zola' ), $site['title'] ) ); ?>"><?php esc_html_e( 'Choose', 'zola' ); ?></a>
				<?php endif; ?>
			</section>
		<?php endforeach; ?>
	</div>
	<?php
}

/** The box saying which starter site is in place, with its pages and a way to remove it. */
function zola_starter_current_box( array $current, array $sites ): void {
	?>
	<div class="notice <?php echo $current['done'] ? 'notice-info' : 'notice-warning'; ?> inline zola-starter__current">
		<p><strong><?php echo esc_html( sprintf(
			/* translators: %s: the starter site's name. */
			$current['done'] ? __( 'In place: %s', 'zola' ) : __( 'Not finished: %s. The import was cut off, so remove it and try again.', 'zola' ),
			$sites[ $current['site'] ]['title'] ?? $current['site']
		) ); ?></strong></p>
		<ul>
			<?php foreach ( array_filter( $current['pages'], 'get_post' ) as $id ) : ?>
				<li>
					<?php echo esc_html( get_the_title( $id ) ); ?> —
					<a href="<?php echo esc_url( zola_builder_launch_url( $id ) ); ?>"><?php esc_html_e( 'Edit with Zola Builder', 'zola' ); ?></a> ·
					<a href="<?php echo esc_url( (string) get_permalink( $id ) ); ?>"><?php esc_html_e( 'View', 'zola' ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
		<p>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=zola-site-builder' ) ); ?>"><?php esc_html_e( 'Edit the header and footer', 'zola' ); ?></a>
			<a class="button" href="<?php echo esc_url( zola_starter_url( array( 'remove' => 1 ) ) ); ?>"><?php esc_html_e( 'Remove this starter site', 'zola' ); ?></a>
		</p>
	</div>
	<?php
}

/** The logo, with the button that chooses one from the media library. */
function zola_starter_logo_field(): void {
	$logo = (int) get_theme_mod( 'custom_logo' );
	?>
	<div class="zola-starter__field">
		<strong><?php esc_html_e( 'Logo', 'zola' ); ?></strong>
		<input type="hidden" name="logo" value="<?php echo esc_attr( (string) $logo ); ?>">
		<img src="<?php echo esc_url( (string) wp_get_attachment_image_url( $logo, 'medium' ) ); ?>" alt=""<?php echo $logo ? '' : ' hidden'; ?>>
		<button type="button" class="button" data-starter-logo="<?php esc_attr_e( 'Choose a logo', 'zola' ); ?>"><?php esc_html_e( 'Choose a logo', 'zola' ); ?></button>
	</div>
	<?php
}

/** The main and the second color: the name of each field => its value. */
function zola_starter_color_fields( array $colors ): void {
	$labels = array( __( 'Main color', 'zola' ), __( 'Second color', 'zola' ) );
	echo '<div class="zola-starter__colors">';
	foreach ( $colors as $name => $value ) {
		printf( '<label class="zola-starter__field"><strong>%s</strong><input type="color" name="%s" value="%s"></label>', esc_html( (string) array_shift( $labels ) ), esc_attr( $name ), esc_attr( $value ) );
	}
	echo '</div>';
}

/**
 * One site: the logo, the colors and what to add, beside a preview that follows them.
 *
 * @param string $setup The step of Zola > Setup it is shown on, whose colors it then starts with; empty on its own screen.
 */
function zola_starter_add_form( string $key, array $site, string $setup = '' ): void {
	$logo    = (int) get_theme_mod( 'custom_logo' );
	$own     = '' === $setup ? array() : array_diff_assoc( zola_setup_colors(), array( 'zola_accent_color' => '#2563eb', 'zola_secondary_color' => '#202124' ) );
	$colors  = array( 'accent' => $own['zola_accent_color'] ?? $site['look']['zola_accent_color'], 'secondary' => $own['zola_secondary_color'] ?? $site['look']['zola_secondary_color'] );
	$choices = array_filter( array(
		'look'    => __( 'Use its colors and fonts', 'zola' ),
		'parts'   => __( 'Use its header, menu and footer', 'zola' ),
		'front'   => current_user_can( 'manage_options' ) ? __( 'Show its Home page as the site’s home page', 'zola' ) : '',
		'samples' => $site['products'] ? __( 'Add its products', 'zola' ) : ( $site['posts'] ? __( 'Add its posts', 'zola' ) : '' ),
	) );
	?>
	<p><a href="<?php echo esc_url( '' === $setup ? zola_starter_url() : $setup ); ?>">&larr; <?php esc_html_e( 'All starter sites', 'zola' ); ?></a></p>
	<div class="zola-starter__step">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="zola-admin-card zola-starter__form" data-starter-form="<?php echo esc_url( zola_starter_preview_url( $key ) ); ?>">
			<input type="hidden" name="action" value="zola_starter_import">
			<input type="hidden" name="site" value="<?php echo esc_attr( $key ); ?>">
			<?php if ( '' !== $setup ) : ?>
				<input type="hidden" name="setup" value="1">
			<?php endif; ?>
			<?php wp_nonce_field( 'zola_starter_import' ); ?>
			<h2><?php echo esc_html( $site['title'] ); ?></h2>
			<p><?php echo esc_html( $site['description'] ); ?></p>

			<?php
			zola_starter_logo_field();
			zola_starter_color_fields( $colors );
			?>
			<fieldset class="zola-starter__field">
				<legend><strong><?php esc_html_e( 'What to add', 'zola' ); ?></strong></legend>
				<label><input type="checkbox" checked disabled> <?php
				/* translators: %s: the names of pages, separated by commas. */
				echo esc_html( sprintf( __( 'Its pages: %s', 'zola' ), implode( ', ', array_column( $site['pages'], 'title' ) ) ) );
				?></label>
				<?php foreach ( $choices as $name => $label ) : ?>
					<label><input type="checkbox" name="<?php echo esc_attr( $name ); ?>" value="1" checked> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</fieldset>
			<p><button class="button button-primary button-hero" data-starter-wait="<?php esc_attr_e( 'Adding the site…', 'zola' ); ?>"><?php esc_html_e( 'Add this site', 'zola' ); ?></button></p>
			<p class="description"><?php esc_html_e( 'Nothing already on the site is replaced. “Remove this starter site” takes away what was added and puts the settings back.', 'zola' ); ?></p>
		</form>
		<div class="zola-starter__view">
			<div class="zola-starter__sizes" role="group" aria-label="<?php esc_attr_e( 'Screen size', 'zola' ); ?>">
				<button type="button" class="button" data-starter-size="1280" aria-pressed="true"><?php esc_html_e( 'Computer', 'zola' ); ?></button>
				<button type="button" class="button" data-starter-size="390" aria-pressed="false"><?php esc_html_e( 'Phone', 'zola' ); ?></button>
			</div>
			<div class="zola-starter__frame" data-starter-frame="1280"><iframe src="<?php echo esc_url( zola_starter_preview_url( $key, array_filter( array( 'logo' => $logo, 'accent' => $own ? $colors['accent'] : '', 'secondary' => $own ? $colors['secondary'] : '' ) ) ) ); ?>" title="<?php esc_attr_e( 'Preview', 'zola' ); ?>"></iframe></div>
		</div>
	</div>
	<?php
}

/** The step that takes away the starter site in place. */
function zola_starter_remove_form( array $current ): void {
	$count = count( array_filter( $current['posts'], static fn( int $id ): bool => ! in_array( get_post_type( $id ), array( false, 'wp_block' ), true ) ) );
	?>
	<p><a href="<?php echo esc_url( zola_starter_url() ); ?>">&larr; <?php esc_html_e( 'All starter sites', 'zola' ); ?></a></p>
	<h2><?php esc_html_e( 'Remove the starter site', 'zola' ); ?></h2>
	<p><?php esc_html_e( 'These pages go to the trash, with every change made to them since, and so do its header and footer. Its menu and sample pictures are deleted. The home page, menu, colors and fonts go back to what they were, except where you have changed them since.', 'zola' ); ?></p>
	<ul class="ul-disc">
		<?php foreach ( array_filter( $current['pages'], static fn( int $id ): bool => ! in_array( get_post_status( $id ), array( false, 'trash' ), true ) ) as $id ) : ?>
			<li><?php echo esc_html( get_the_title( $id ) ); ?></li>
		<?php endforeach; ?>
		<?php if ( $count ) : ?>
			<?php /* translators: %d: how many posts or products. */ ?>
			<li><?php echo esc_html( sprintf( _n( '%d post or product', '%d posts or products', $count, 'zola' ), $count ) ); ?></li>
		<?php endif; ?>
	</ul>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="zola_starter_remove">
		<?php wp_nonce_field( 'zola_starter_remove' ); ?>
		<?php submit_button( __( 'Remove the starter site', 'zola' ), 'delete' ); ?>
	</form>
	<?php
}

/**
 * Where to go after a form: back to the step on an error, kept for the screen
 * to show once (never in the address, so a link cannot put words on it).
 */
function zola_starter_result( int|array|WP_Error $result, string $done, array $back ): array {
	if ( is_wp_error( $result ) ) {
		set_transient( 'zola_starter_error_' . get_current_user_id(), $result->get_error_message(), MINUTE_IN_SECONDS );
		return $back;
	}
	return array( 'done' => $done );
}

/** The form posts here to import. */
function zola_starter_handle_import(): void {
	check_admin_referer( 'zola_starter_import' );
	$given  = array_map( 'sanitize_text_field', array_filter( wp_unslash( $_POST ), 'is_string' ) );
	$key    = sanitize_key( $given['site'] ?? '' );
	$result = zola_starter_import( $key, array_intersect_key( $given, array_flip( array( 'look', 'parts', 'front', 'samples', 'accent', 'secondary', 'logo' ) ) ) );
	$to     = zola_starter_result( $result, 'import', array( 'site' => $key ) );
	$setup  = isset( $given['setup'] ) ? ( isset( $to['done'] ) ? zola_setup_url( 'done' ) : zola_setup_url( 'start', $to ) ) : '';
	wp_safe_redirect( '' === $setup ? zola_starter_url( $to ) : $setup );
	exit;
}
add_action( 'admin_post_zola_starter_import', 'zola_starter_handle_import' );

/** The form posts here to remove. */
function zola_starter_handle_remove(): void {
	check_admin_referer( 'zola_starter_remove' );
	wp_safe_redirect( zola_starter_url( zola_starter_result( zola_starter_remove(), 'remove', array( 'remove' => 1 ) ) ) );
	exit;
}
add_action( 'admin_post_zola_starter_remove', 'zola_starter_handle_remove' );
