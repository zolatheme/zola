<?php
/** The Zola dashboard, its simple screens and the shortcuts to the homepage. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zola_add_admin_page(): void {
	add_menu_page(
		__( 'Zola', 'zola' ),
		__( 'Zola', 'zola' ),
		'edit_theme_options',
		'zola',
		'zola_render_admin_page',
		'dashicons-admin-customizer',
		3
	);
	add_submenu_page( 'zola', __( 'Theme Options', 'zola' ), __( 'Theme Options', 'zola' ), 'edit_theme_options', 'zola-theme-options', 'zola_render_theme_options_page' );
	add_submenu_page( 'zola', __( 'Settings', 'zola' ), __( 'Settings', 'zola' ), 'edit_theme_options', 'zola-settings', 'zola_render_settings_page' );
	add_submenu_page( 'zola', __( 'Header Builder', 'zola' ), __( 'Header Builder', 'zola' ), 'edit_theme_options', 'zola-header-builder', 'zola_open_header_builder' );
	add_submenu_page( 'zola', __( 'Site Builder', 'zola' ), __( 'Site Builder', 'zola' ), 'edit_theme_options', 'zola-site-builder', 'zola_render_site_builder_page' );
	add_submenu_page( 'zola', __( 'Features', 'zola' ), __( 'Features', 'zola' ), 'edit_theme_options', 'zola-features', 'zola_render_features_page' );
	add_submenu_page( 'zola', __( 'System Status', 'zola' ), __( 'System Status', 'zola' ), 'edit_theme_options', 'zola-status', 'zola_render_status_page' );
	add_submenu_page( 'zola', __( 'Help & Guides', 'zola' ), __( 'Help & Guides', 'zola' ), 'edit_theme_options', 'zola-help', 'zola_render_help_page' );
}
add_action( 'admin_menu', 'zola_add_admin_page' );

/** Open the header layout control directly in the Customizer. */
function zola_open_header_builder(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	wp_safe_redirect( admin_url( 'customize.php?autofocus%5Bsection%5D=zola_header_presets' ) );
	exit;
}

/** Load the admin-only styles for Zola pages. */
function zola_enqueue_admin_assets( string $hook_suffix ): void {
	if ( false === strpos( $hook_suffix, 'zola' ) ) {
		return;
	}
	wp_enqueue_style( 'zola-admin', ZOLA_URI . '/assets/css/admin/admin.css', array( 'dashicons' ), (string) filemtime( ZOLA_DIR . '/assets/css/admin/admin.css' ) );
}
add_action( 'admin_enqueue_scripts', 'zola_enqueue_admin_assets' );

/** Keep old Appearance page links working after moving the theme menu. */
function zola_redirect_legacy_theme_admin_pages(): void {
	if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_GET['page'] ) || ! is_string( $_GET['page'] ) ) {
		return;
	}
	$page = sanitize_key( wp_unslash( $_GET['page'] ) );
	if ( ! in_array( $page, array( 'zola', 'zola-site-builder' ), true ) ) {
		return;
	}
	wp_safe_redirect( admin_url( 'admin.php?page=' . rawurlencode( $page ) ) );
	exit;
}
add_action( 'load-themes.php', 'zola_redirect_legacy_theme_admin_pages' );

/** Show a compact hub for the controls exposed by WordPress and the theme. */
function zola_render_theme_options_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$customizer_url = admin_url( 'customize.php' );
	$menus_url      = admin_url( 'nav-menus.php' );
	?>
	<div class="wrap zola-admin-page">
		<h1><?php esc_html_e( 'Theme Options', 'zola' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Open the right editor for each shared site setting.', 'zola' ); ?></p>
		<div class="zola-admin-grid">
			<section class="zola-admin-card"><h2><?php esc_html_e( 'Global Design', 'zola' ); ?></h2><p><?php esc_html_e( 'Colors, typography, widths, blog layout and theme header/footer settings.', 'zola' ); ?></p><a class="button button-primary" href="<?php echo esc_url( $customizer_url ); ?>"><?php esc_html_e( 'Open Customizer', 'zola' ); ?></a></section>
			<section class="zola-admin-card"><h2><?php esc_html_e( 'Site templates', 'zola' ); ?></h2><p><?php esc_html_e( 'Templates for the header, footer, posts, lists and the page not found.', 'zola' ); ?></p><a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=zola-site-builder' ) ); ?>"><?php esc_html_e( 'Open Site Builder', 'zola' ); ?></a></section>
			<section class="zola-admin-card"><h2><?php esc_html_e( 'WordPress Menus', 'zola' ); ?></h2><p><?php esc_html_e( 'Create menus here, then assign them to the theme locations.', 'zola' ); ?></p><a class="button" href="<?php echo esc_url( $menus_url ); ?>"><?php esc_html_e( 'Manage Menus', 'zola' ); ?></a></section>
		</div>
	</div>
	<?php
}

/** Describe what the theme can do. */
function zola_render_features_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$features = array(
		__( 'Zola Builder', 'zola' ) => __( 'Build pages, posts, Blocks and popups on the page itself: drag elements in, choose from the designs, and see every change at once.', 'zola' ),
		__( 'Site templates', 'zola' ) => __( 'Design the header, footer, single posts, the blog, search results and the page not found in Zola Builder, also for one category only.', 'zola' ),
		__( 'Blog and archive layouts', 'zola' ) => __( 'Choose grid, list or cover cards, columns, excerpts, metadata and sidebar settings.', 'zola' ),
		__( 'WooCommerce support', 'zola' ) => __( 'Use the shared theme layout with WooCommerce product grids and gallery support.', 'zola' ),
		__( 'Shop rules', 'zola' ) => __( 'Discounts without a coupon, order quantities, delivery dates and badges for the products you choose, in Zola > Shop rules.', 'zola' ),
		__( 'Side cart and quick view', 'zola' ) => __( 'A cart that opens at the side of the screen, and a product window you can design in Zola Builder.', 'zola' ),
		__( 'Performance and accessibility', 'zola' ) => __( 'Deferred lightweight interactions, responsive images, reduced-motion support and keyboard-friendly navigation.', 'zola' ),
	);
	?>
	<div class="wrap zola-admin-page">
		<h1><?php esc_html_e( 'Zola Features', 'zola' ); ?></h1>
		<p class="description"><?php esc_html_e( 'What the theme can do. Turn features on and off in Zola > Settings.', 'zola' ); ?></p>
		<div class="zola-admin-grid">
			<?php foreach ( $features as $title => $description ) : ?>
				<section class="zola-admin-card"><h2><?php echo esc_html( $title ); ?></h2><p><?php echo esc_html( $description ); ?></p></section>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/** Report the active versions and the theme's minimum requirements. */
function zola_render_status_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$theme            = wp_get_theme();
	$wordpress_version = get_bloginfo( 'version' );
	$checks = array(
		array( 'label' => __( 'Theme version', 'zola' ), 'value' => $theme->get( 'Version' ), 'status' => true ),
		array( 'label' => __( 'WordPress', 'zola' ), 'value' => $wordpress_version, 'status' => version_compare( $wordpress_version, '6.8', '>=' ) ),
		array( 'label' => __( 'PHP', 'zola' ), 'value' => PHP_VERSION, 'status' => version_compare( PHP_VERSION, '8.2', '>=' ) ),
		array( 'label' => __( 'WooCommerce', 'zola' ), 'value' => defined( 'WC_VERSION' ) ? WC_VERSION : __( 'Not active', 'zola' ), 'status' => true ),
	);
	?>
	<div class="wrap zola-admin-page">
		<h1><?php esc_html_e( 'System Status', 'zola' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Review the theme environment and optional integrations.', 'zola' ); ?></p>
		<table class="widefat striped zola-status-table"><tbody>
			<?php foreach ( $checks as $check ) : ?>
				<tr><th scope="row"><?php echo esc_html( $check['label'] ); ?></th><td><?php echo esc_html( $check['value'] ); ?></td><td><span class="zola-status zola-status--<?php echo $check['status'] ? 'ok' : 'notice'; ?>"><?php echo $check['status'] ? esc_html__( 'Ready', 'zola' ) : esc_html__( 'Check required', 'zola' ); ?></span></td></tr>
			<?php endforeach; ?>
		</tbody></table>
	</div>
	<?php
}

/** Give site owners direct steps for the common workflows. */
function zola_render_help_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	?>
	<div class="wrap zola-admin-page">
		<h1><?php esc_html_e( 'Help & Guides', 'zola' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Quick steps for building and managing a Zola site.', 'zola' ); ?></p>
		<div class="zola-admin-grid">
			<section class="zola-admin-card"><h2><?php esc_html_e( 'Build a page', 'zola' ); ?></h2><p><?php esc_html_e( 'Create a page and choose Edit with Zola Builder. Start with a design, or drag in elements one by one.', 'zola' ); ?></p><a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=page' ) ); ?>"><?php esc_html_e( 'Open Pages', 'zola' ); ?></a></section>
			<section class="zola-admin-card"><h2><?php esc_html_e( 'Build the Header and Footer', 'zola' ); ?></h2><p><?php esc_html_e( 'Arrange the header in Header Builder and set the footer in the Customizer, or make templates for them in Zola Builder.', 'zola' ); ?></p><a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=zola-site-builder' ) ); ?>"><?php esc_html_e( 'Open Site Builder', 'zola' ); ?></a></section>
			<section class="zola-admin-card"><h2><?php esc_html_e( 'Set shared styles', 'zola' ); ?></h2><p><?php esc_html_e( 'Use the Customizer for theme colors, typography, blog layouts and header/footer options.', 'zola' ); ?></p><a class="button" href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>"><?php esc_html_e( 'Open Customizer', 'zola' ); ?></a></section>
		</div>
	</div>
	<?php
}

function zola_render_admin_page(): void {
	$front_page_id = 'page' === get_option( 'show_on_front' ) ? absint( get_option( 'page_on_front' ) ) : 0;
	$front_page    = $front_page_id ? get_post( $front_page_id ) : null;
	$blog_page_id  = $front_page ? absint( get_option( 'page_for_posts' ) ) : 0;
	$edit_url      = $front_page
		? zola_page_edit_url( $front_page_id )
		: wp_nonce_url( admin_url( 'admin-post.php?action=zola_create_homepage' ), 'zola_create_homepage' );
	$button_label  = $front_page ? __( 'Edit homepage', 'zola' ) : __( 'Create a homepage', 'zola' );
	$customize_url = admin_url( 'customize.php' );
	?>
	<div class="wrap zola-dashboard">
		<h1><?php esc_html_e( 'Zola', 'zola' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Build pages in Zola Builder and manage shared site settings here.', 'zola' ); ?></p>

		<div class="zola-dashboard__grid">
			<section class="zola-dashboard__card zola-dashboard__card--primary">
				<h2><?php esc_html_e( 'Homepage', 'zola' ); ?></h2>
				<?php if ( $front_page ) : ?>
					<p><?php printf( esc_html__( 'Current homepage: %s', 'zola' ), '<strong>' . esc_html( get_the_title( $front_page_id ) ) . '</strong>' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'Your site shows the latest posts. Create a page, publish it, then choose Set as homepage in its page settings in Zola Builder.', 'zola' ); ?></p>
				<?php endif; ?>
				<a class="button button-primary" href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $button_label ); ?></a>
				<?php if ( ! $front_page ) : ?> <a class="button" href="<?php echo esc_url( admin_url( 'options-reading.php' ) ); ?>"><?php esc_html_e( 'Homepage settings', 'zola' ); ?></a><?php endif; ?>
			</section>

			<section class="zola-dashboard__card">
				<h2><?php esc_html_e( 'Blog page', 'zola' ); ?></h2>
				<?php if ( $blog_page_id ) : ?>
					<p><?php printf( /* translators: %s: the title of the blog page. */ esc_html__( 'Current blog page: %s. Its design is the template “Blog and archives”.', 'zola' ), '<strong>' . esc_html( get_the_title( $blog_page_id ) ) . '</strong>' ); ?></p>
				<?php elseif ( $front_page ) : ?>
					<p><?php esc_html_e( 'No page shows your posts yet. Choose one as the Posts page.', 'zola' ); ?></p>
				<?php else : ?>
					<p><?php esc_html_e( 'The homepage is the blog now. Its design is the template “Blog and archives”.', 'zola' ); ?></p>
				<?php endif; ?>
				<?php if ( $front_page && ! $blog_page_id ) : ?>
					<a class="button" href="<?php echo esc_url( admin_url( 'options-reading.php' ) ); ?>"><?php esc_html_e( 'Choose a blog page', 'zola' ); ?></a>
				<?php else : ?>
					<?php zola_template_button( 'archive' ); ?>
				<?php endif; ?>
			</section>

			<section class="zola-dashboard__card">
				<h2><?php esc_html_e( 'Global design', 'zola' ); ?></h2>
				<p><?php esc_html_e( 'Set theme colors, typography, content width, button shape, blog layout and header options.', 'zola' ); ?></p>
				<a class="button" href="<?php echo esc_url( $customize_url ); ?>"><?php esc_html_e( 'Open Customizer', 'zola' ); ?></a>
			</section>

			<section class="zola-dashboard__card">
				<h2><?php esc_html_e( 'Header Builder', 'zola' ); ?></h2>
				<p><?php esc_html_e( 'Arrange your logo, menu, buttons and other elements across header rows for desktop and mobile.', 'zola' ); ?></p>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=zola-header-builder' ) ); ?>"><?php esc_html_e( 'Customize header', 'zola' ); ?></a>
			</section>

			<section class="zola-dashboard__card">
				<h2><?php esc_html_e( 'Setup', 'zola' ); ?></h2>
				<p><?php esc_html_e( 'Logo, colors, features and the first pages, one step at a time, with a list of what is left to do.', 'zola' ); ?></p>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=zola-setup' ) ); ?>"><?php esc_html_e( 'Open the setup', 'zola' ); ?></a>
			</section>

			<section class="zola-dashboard__card">
				<h2><?php esc_html_e( 'Site Builder', 'zola' ); ?></h2>
				<p><?php esc_html_e( 'Templates for the header, footer, posts, lists and the page not found.', 'zola' ); ?></p>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=zola-site-builder' ) ); ?>"><?php esc_html_e( 'Open Site Builder', 'zola' ); ?></a>
			</section>
		</div>
	</div>
	<?php
}

/** Where a page is edited: Zola Builder, or the WordPress editor for someone the builder is closed to. */
function zola_page_edit_url( int $page_id ): string {
	return zola_builder_user_can_edit( $page_id ) ? zola_builder_launch_url( $page_id ) : admin_url( 'post.php?post=' . $page_id . '&action=edit' );
}

/** Put a homepage edit link in the front-end admin bar. */
function zola_admin_bar_home_link( WP_Admin_Bar $admin_bar ): void {
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_theme_options' ) || ! is_front_page() ) {
		return;
	}
	$front_page_id = 'page' === get_option( 'show_on_front' ) ? absint( get_option( 'page_on_front' ) ) : 0;
	$href          = $front_page_id
		? zola_page_edit_url( $front_page_id )
		: admin_url( 'admin.php?page=zola' );
	$title         = $front_page_id ? esc_html__( 'Edit homepage', 'zola' ) : esc_html__( 'Set up homepage', 'zola' );
	$admin_bar->add_node( array(
		'id'     => 'zola-homepage',
		'parent' => 'site-name',
		'title'  => $title,
		'href'   => $href,
	) );
}
add_action( 'admin_bar_menu', 'zola_admin_bar_home_link', 100 );

/**
 * The homepage made by the button before, so a second click opens it again.
 * Drafts have no address yet, so they are found by a marker, or by the title
 * and template the button gives them.
 */
function zola_find_created_homepage(): ?WP_Post {
	$statuses = array( 'publish', 'draft', 'pending', 'private', 'future' );
	$found    = get_posts( array(
		'post_type'   => 'page',
		'post_status' => $statuses,
		'numberposts' => 1,
		'orderby'     => 'ID',
		'order'       => 'ASC',
		'meta_key'    => '_zola_homepage', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin action, run on a click.
	) );
	if ( ! $found ) {
		$found = get_posts( array(
			'post_type'   => 'page',
			'post_status' => $statuses,
			'numberposts' => 1,
			'orderby'     => 'ID',
			'order'       => 'ASC',
			'title'       => __( 'Home', 'zola' ),
			'meta_key'    => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value'  => array( 'templates/template-full-width.php', 'template-full-width.php' ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- The old name too: pages made before the move.
			'meta_compare' => 'IN',
		) );
	}
	if ( ! $found ) {
		$page  = get_page_by_path( 'home', OBJECT, 'page' );
		$found = $page && 'trash' !== $page->post_status ? array( $page ) : array();
	}
	return $found ? $found[0] : null;
}

/** Create a draft page and send the administrator straight to Zola Builder. */
function zola_create_homepage(): void {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html__( 'You do not have permission to create pages.', 'zola' ) );
	}
	check_admin_referer( 'zola_create_homepage' );
	$existing_home = zola_find_created_homepage();
	if ( $existing_home && current_user_can( 'edit_post', $existing_home->ID ) ) {
		wp_safe_redirect( zola_page_edit_url( $existing_home->ID ) );
		exit;
	}
	$page_id = zola_builder_create( 'page', __( 'Home', 'zola' ) );
	if ( is_wp_error( $page_id ) ) {
		wp_die( esc_html( $page_id->get_error_message() ) );
	}
	update_post_meta( $page_id, '_zola_homepage', 1 );
	wp_safe_redirect( zola_page_edit_url( $page_id ) );
	exit;
}
add_action( 'admin_post_zola_create_homepage', 'zola_create_homepage' );
