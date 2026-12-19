<?php
/**
 * Starter sites: Zola > Starter sites adds a whole small site in one step, with
 * pages built in Zola Builder from the ready-made sections, a menu of them, and,
 * when asked, the home page setting and the Primary menu place.
 *
 * Nothing is replaced: pages and the menu are added beside what the site has,
 * marked with the post meta `_zola_starter`, and what was changed is remembered
 * (option `zola_starter_import`) so "Remove" puts the settings back and moves
 * only the added pages to the trash.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Extra sections the starter sites use beside the editor's ready-made ones. */
function zola_starter_sections(): array {
	$sections = array();
	foreach ( zola_builder_ready_sections() as $key => $section ) {
		$sections[ $key ] = $section['tree'];
	}
	// The header sits over the top of the home page by default, in dark text unless set to light:
	// the hero is the light band then, so the menu stays readable over it.
	if ( isset( $sections['hero'] ) && 'light' !== get_theme_mod( 'zola_header_text_mode', 'dark' ) ) {
		$sections['hero']['atts'] = array_merge(
			array_diff_key( $sections['hero']['atts'], array_flip( array( 'color', 'overlay', 'overlay_opacity' ) ) ),
			array( 'bg' => '#f5f6f7' )
		);
	}
	$sections['latest-posts'] = zola_builder_part( 'section', array(), array(
		zola_builder_part( 'heading', array( 'align' => 'center', 'mb' => '32px' ), __( 'Latest from the blog', 'zola' ) ),
		zola_builder_part( 'posts', array( 'count' => '6', 'pagination' => 'none' ) ),
	) );
	if ( zola_builder_get_element( 'zola_products' ) ) {
		$sections['new-products'] = zola_builder_part( 'section', array(), array(
			zola_builder_part( 'heading', array( 'align' => 'center', 'mb' => '32px' ), __( 'New in the shop', 'zola' ) ),
			zola_builder_part( 'products', array( 'count' => '8' ) ),
		) );
	}
	return $sections;
}

/**
 * The starter sites offered: key => title, description, what they need, and their
 * pages (key => title, section keys, and whether it is the home or the posts page).
 */
function zola_starter_sites(): array {
	$sites = array(
		'business' => array(
			'title'       => __( 'Business', 'zola' ),
			'description' => __( 'A company or a service: a home page, about, services with prices, and contact.', 'zola' ),
			'pages'       => array(
				'home'     => array( 'title' => __( 'Home', 'zola' ), 'sections' => array( 'hero', 'features', 'stats', 'testimonials', 'cta' ), 'front' => true ),
				'about'    => array( 'title' => __( 'About us', 'zola' ), 'sections' => array( 'image-text', 'stats', 'testimonials' ) ),
				'services' => array( 'title' => __( 'Services', 'zola' ), 'sections' => array( 'features', 'pricing', 'faq', 'cta' ) ),
				'contact'  => array( 'title' => __( 'Contact', 'zola' ), 'sections' => array( 'contact' ) ),
			),
		),
		'studio'   => array(
			'title'       => __( 'Studio or portfolio', 'zola' ),
			'description' => __( 'Show your work: a home page, a page of projects, about, and contact.', 'zola' ),
			'pages'       => array(
				'home'    => array( 'title' => __( 'Home', 'zola' ), 'sections' => array( 'hero', 'image-text', 'features', 'testimonials', 'cta' ), 'front' => true ),
				'work'    => array( 'title' => __( 'Our work', 'zola' ), 'sections' => array( 'image-text', 'image-text', 'stats', 'cta' ) ),
				'about'   => array( 'title' => __( 'About us', 'zola' ), 'sections' => array( 'image-text', 'testimonials' ) ),
				'contact' => array( 'title' => __( 'Contact', 'zola' ), 'sections' => array( 'contact' ) ),
			),
		),
		'blog'     => array(
			'title'       => __( 'Blog or magazine', 'zola' ),
			'description' => __( 'Writing first: a home page with the latest posts, the blog, about, and contact.', 'zola' ),
			'pages'       => array(
				'home'    => array( 'title' => __( 'Home', 'zola' ), 'sections' => array( 'hero', 'latest-posts', 'cta' ), 'front' => true ),
				'blog'    => array( 'title' => __( 'Blog', 'zola' ), 'sections' => array(), 'posts' => true ),
				'about'   => array( 'title' => __( 'About us', 'zola' ), 'sections' => array( 'image-text' ) ),
				'contact' => array( 'title' => __( 'Contact', 'zola' ), 'sections' => array( 'contact' ) ),
			),
		),
		'shop'     => array(
			'title'       => __( 'Shop', 'zola' ),
			'description' => __( 'An online shop: a home page with new products, about, questions, and contact. The shop’s own pages go in the menu.', 'zola' ),
			'needs'       => 'shop',
			'pages'       => array(
				'home'    => array( 'title' => __( 'Home', 'zola' ), 'sections' => array( 'hero', 'new-products', 'features', 'testimonials', 'cta' ), 'front' => true ),
				'about'   => array( 'title' => __( 'About us', 'zola' ), 'sections' => array( 'image-text', 'stats' ) ),
				'faq'     => array( 'title' => __( 'Questions', 'zola' ), 'sections' => array( 'faq' ) ),
				'contact' => array( 'title' => __( 'Contact', 'zola' ), 'sections' => array( 'contact' ) ),
			),
		),
	);

	/**
	 * Filters the starter sites.
	 *
	 * @param array $sites key => title, description, needs ('shop' or nothing), pages.
	 */
	return (array) apply_filters( 'zola_starter_sites', $sites );
}

/** Whether this site has what a starter site needs. */
function zola_starter_site_ready( array $site ): bool {
	return 'shop' !== ( $site['needs'] ?? '' ) || zola_builder_has_shop();
}

/** The import in place, or an empty array. */
function zola_starter_current(): array {
	$current = get_option( 'zola_starter_import', array() );
	return is_array( $current ) && ! empty( $current['site'] ) ? $current : array();
}

/** The band at the top of a page other than the home page: the page's name as its main heading. */
function zola_starter_page_hero( string $title ): array {
	return zola_builder_part( 'section', array( 'bg' => '#f5f6f7', 'padding' => '72px', 'padding_m' => '48px', 'width' => 'content' ), array(
		zola_builder_part( 'heading', array( 'level' => '1', 'align' => 'center', 'size' => '44px', 'size_m' => '32px' ), $title ),
	) );
}

/** Point the sections' empty links ("#") at an address. */
function zola_starter_links( array $node, string $url ): array {
	foreach ( array( 'link', 'primary_link' ) as $key ) {
		if ( '#' === ( $node['atts'][ $key ] ?? null ) ) {
			$node['atts'][ $key ] = $url;
		}
	}
	if ( ! empty( $node['children'] ) ) {
		$node['children'] = array_map( static fn( array $child ): array => zola_starter_links( $child, $url ), $node['children'] );
	}
	return $node;
}

/**
 * The content of one page: its sections, cleaned like the editor's, written as shortcodes.
 *
 * @param array  $page    The page from zola_starter_sites().
 * @param string $contact Where the sections' buttons lead, or '' to leave them.
 * @param bool   $hero    Put the page's name at the top (every page but the home page).
 */
function zola_starter_page_content( array $page, string $contact = '', bool $hero = false ): string {
	$sections = zola_starter_sections();
	$tree     = $hero ? array( zola_starter_page_hero( (string) $page['title'] ) ) : array();
	foreach ( (array) ( $page['sections'] ?? array() ) as $key ) {
		if ( isset( $sections[ $key ] ) ) {
			$tree[] = '' !== $contact ? zola_starter_links( $sections[ $key ], $contact ) : $sections[ $key ];
		}
	}
	return $tree ? zola_builder_serialize_tree( zola_builder_sanitize_tree( $tree ) ) : '';
}

/**
 * What importing a site would do, without doing it.
 *
 * @param string $key     The site.
 * @param array  $choices 'front' (make its home page the site's) and 'menu' (put its menu in the Primary place).
 * @return array|WP_Error pages (key => title, front, posts), menu (title), front, menu_location, shop (the shop's page id or 0).
 */
function zola_starter_plan( string $key, array $choices = array() ) {
	$sites = zola_starter_sites();
	if ( ! isset( $sites[ $key ] ) ) {
		return new WP_Error( 'zola_starter_unknown', __( 'That starter site does not exist.', 'zola' ) );
	}
	$site = $sites[ $key ];
	if ( ! zola_starter_site_ready( $site ) ) {
		return new WP_Error( 'zola_starter_needs', __( 'This starter site needs WooCommerce. Turn it on first.', 'zola' ) );
	}
	$pages = array();
	foreach ( $site['pages'] as $page_key => $page ) {
		$pages[ $page_key ] = array(
			'title' => (string) $page['title'],
			'front' => ! empty( $page['front'] ),
			'posts' => ! empty( $page['posts'] ),
		);
	}
	$shop = 'shop' === ( $site['needs'] ?? '' ) && function_exists( 'wc_get_page_id' ) ? max( 0, (int) wc_get_page_id( 'shop' ) ) : 0;
	return array(
		'site'          => $key,
		'title'         => (string) $site['title'],
		'pages'         => $pages,
		/* translators: %s: the starter site's name. */
		'menu'          => sprintf( __( 'Starter site: %s', 'zola' ), $site['title'] ),
		'front'         => ! empty( $choices['front'] ) && current_user_can( 'manage_options' ),
		'menu_location' => ! empty( $choices['menu'] ) && isset( get_registered_nav_menus()['primary'] ),
		'shop'          => $shop && 'publish' === get_post_status( $shop ) ? $shop : 0,
	);
}

/**
 * Import a starter site.
 *
 * @return array|WP_Error What was added and changed, as kept in `zola_starter_import`.
 */
function zola_starter_import( string $key, array $choices = array() ) {
	if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'publish_pages' ) ) {
		return new WP_Error( 'zola_starter_denied', __( 'You are not allowed to add a starter site.', 'zola' ) );
	}
	if ( zola_starter_current() ) {
		return new WP_Error( 'zola_starter_there', __( 'A starter site is already in place. Remove it first.', 'zola' ) );
	}
	$plan = zola_starter_plan( $key, $choices );
	if ( is_wp_error( $plan ) ) {
		return $plan;
	}
	$site = zola_starter_sites()[ $key ];

	// First the pages, empty, so each section's buttons can lead to the contact page.
	$ids = array();
	foreach ( $plan['pages'] as $page_key => $page ) {
		$id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $page['title'],
			'post_content' => '',
			'menu_order'   => count( $ids ),
			'meta_input'   => array(
				'_zola_starter'     => $key,
				'_wp_page_template' => $page['posts'] ? 'default' : 'template-full-width.php',
			),
		), true );
		if ( is_wp_error( $id ) ) {
			foreach ( $ids as $added ) {
				wp_delete_post( $added, true );
			}
			return $id;
		}
		if ( function_exists( 'pll_set_post_language' ) && function_exists( 'pll_default_language' ) ) {
			pll_set_post_language( $id, (string) pll_default_language() );
		}
		$ids[ $page_key ] = $id;
	}
	$contact = isset( $ids['contact'] ) ? (string) get_permalink( $ids['contact'] ) : '';
	foreach ( $ids as $page_key => $id ) {
		$page    = $site['pages'][ $page_key ];
		$content = zola_starter_page_content( $page, $contact, empty( $page['front'] ) && empty( $page['posts'] ) );
		if ( '' !== $content ) {
			wp_update_post( array( 'ID' => $id, 'post_content' => wp_slash( $content ) ) );
		}
	}

	// The menu: every page in order, the shop's page after the home page.
	$menu = wp_create_nav_menu( zola_starter_menu_name( $plan['menu'] ) );
	$menu = is_wp_error( $menu ) ? 0 : (int) $menu;
	if ( $menu ) {
		foreach ( $ids as $page_key => $id ) {
			wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object' => 'page', 'menu-item-object-id' => $id, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
			if ( 'home' === $page_key && $plan['shop'] ) {
				wp_update_nav_menu_item( $menu, 0, array( 'menu-item-object' => 'page', 'menu-item-object-id' => $plan['shop'], 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
			}
		}
	}

	$locations = get_theme_mod( 'nav_menu_locations', array() );
	$record    = array(
		'site'     => $key,
		'pages'    => array_values( $ids ),
		'menu'     => $menu,
		'previous' => array(
			'show_on_front'  => get_option( 'show_on_front' ),
			'page_on_front'  => (int) get_option( 'page_on_front' ),
			'page_for_posts' => (int) get_option( 'page_for_posts' ),
			'primary'        => (int) ( $locations['primary'] ?? 0 ),
		),
		'front'    => false,
		'location' => false,
		'time'     => time(),
	);
	if ( $plan['front'] ) {
		foreach ( $plan['pages'] as $page_key => $page ) {
			if ( $page['front'] ) {
				update_option( 'show_on_front', 'page' );
				update_option( 'page_on_front', $ids[ $page_key ] );
				$record['front'] = true;
			} elseif ( $page['posts'] ) {
				update_option( 'page_for_posts', $ids[ $page_key ] );
			}
		}
	}
	if ( $plan['menu_location'] && $menu ) {
		$locations['primary'] = $menu;
		set_theme_mod( 'nav_menu_locations', $locations );
		$record['location'] = true;
	}
	update_option( 'zola_starter_import', $record, false );
	return $record;
}

/** A menu name not taken yet. */
function zola_starter_menu_name( string $name ): string {
	$try = $name;
	for ( $i = 2; wp_get_nav_menu_object( $try ); $i++ ) {
		$try = $name . ' ' . $i;
	}
	return $try;
}

/**
 * Take a starter site away: its pages go to the trash, its menu is deleted, and the
 * settings it changed are put back where they still point at what it added.
 */
function zola_starter_remove() {
	if ( ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'delete_pages' ) ) {
		return new WP_Error( 'zola_starter_denied', __( 'You are not allowed to remove the starter site.', 'zola' ) );
	}
	$record = zola_starter_current();
	if ( ! $record ) {
		return new WP_Error( 'zola_starter_none', __( 'There is no starter site to remove.', 'zola' ) );
	}
	$pages    = array_map( 'intval', (array) $record['pages'] );
	$previous = (array) $record['previous'];
	if ( ! empty( $record['front'] ) && current_user_can( 'manage_options' ) ) {
		if ( in_array( (int) get_option( 'page_on_front' ), $pages, true ) ) {
			update_option( 'show_on_front', (string) $previous['show_on_front'] );
			update_option( 'page_on_front', (int) $previous['page_on_front'] );
		}
		if ( in_array( (int) get_option( 'page_for_posts' ), $pages, true ) ) {
			update_option( 'page_for_posts', (int) $previous['page_for_posts'] );
		}
	}
	$locations = get_theme_mod( 'nav_menu_locations', array() );
	if ( ! empty( $record['location'] ) && (int) ( $locations['primary'] ?? 0 ) === (int) $record['menu'] ) {
		$locations['primary'] = (int) $previous['primary'];
		if ( ! $locations['primary'] ) {
			unset( $locations['primary'] );
		}
		set_theme_mod( 'nav_menu_locations', $locations );
	}
	if ( $record['menu'] && wp_get_nav_menu_object( (int) $record['menu'] ) ) {
		wp_delete_nav_menu( (int) $record['menu'] );
	}
	$trashed = 0;
	foreach ( $pages as $id ) {
		// Only a page this import added, still marked as such.
		if ( 'page' === get_post_type( $id ) && $record['site'] === get_post_meta( $id, '_zola_starter', true ) && wp_trash_post( $id ) ) {
			++$trashed;
		}
	}
	delete_option( 'zola_starter_import' );
	return $trashed;
}

/* ---------- the screen ---------- */

/** Add Zola > Starter sites. */
function zola_starter_menu(): void {
	add_submenu_page( 'zola', __( 'Starter sites', 'zola' ), __( 'Starter sites', 'zola' ), 'edit_theme_options', 'zola-starter-sites', 'zola_render_starter_sites_page' );
}
add_action( 'admin_menu', 'zola_starter_menu', 20 );

/** The screen's address, with arguments. */
function zola_starter_url( array $args = array() ): string {
	return add_query_arg( $args, admin_url( 'admin.php?page=zola-starter-sites' ) );
}

/** Zola > Starter sites: the list, a confirm step for one site, or the confirm step to remove. */
function zola_render_starter_sites_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$sites   = zola_starter_sites();
	$current = zola_starter_current();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- these only choose what is shown.
	$chosen = isset( $_GET['site'] ) ? sanitize_key( wp_unslash( $_GET['site'] ) ) : '';
	$remove = isset( $_GET['remove'] );
	$done   = isset( $_GET['done'] ) ? sanitize_key( wp_unslash( $_GET['done'] ) ) : '';
	// phpcs:enable
	$error = (string) get_transient( 'zola_starter_error_' . get_current_user_id() );
	delete_transient( 'zola_starter_error_' . get_current_user_id() );
	?>
	<div class="wrap zola-admin-page zola-starter">
		<h1><?php esc_html_e( 'Starter sites', 'zola' ); ?></h1>
		<?php if ( '' !== $error ) : ?>
			<div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
		<?php endif; ?>
		<?php if ( 'import' === $done && $current ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'The starter site is in place. Open each page in Zola Builder and make it yours.', 'zola' ); ?></p></div>
		<?php elseif ( 'remove' === $done ) : ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'The starter site was removed. Its pages are in the trash, and the settings it changed are back.', 'zola' ); ?></p></div>
		<?php endif; ?>

		<?php if ( $current && $remove ) : ?>
			<?php zola_starter_remove_form( $current ); ?>
		<?php elseif ( '' !== $chosen && isset( $sites[ $chosen ] ) ) : ?>
			<?php zola_starter_confirm_form( $chosen, $sites[ $chosen ], $current ); ?>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'Add a whole small site in one step: pages built in Zola Builder from the ready-made sections, and a menu of them. Nothing on the site is replaced, and it can be removed again.', 'zola' ); ?></p>
			<?php if ( $current ) : ?>
				<?php zola_starter_current_box( $current ); ?>
			<?php endif; ?>
			<div class="zola-admin-grid zola-starter__grid">
				<?php foreach ( $sites as $key => $site ) : ?>
					<?php $ready = zola_starter_site_ready( $site ); ?>
					<section class="zola-admin-card zola-starter__card<?php echo $ready ? '' : ' is-unavailable'; ?>">
						<h2><?php echo esc_html( $site['title'] ); ?></h2>
						<p><?php echo esc_html( $site['description'] ); ?></p>
						<p class="zola-starter__pages"><?php echo esc_html( implode( ' · ', wp_list_pluck( $site['pages'], 'title' ) ) ); ?></p>
						<?php if ( ! $ready ) : ?>
							<p class="description"><?php esc_html_e( 'This starter site needs WooCommerce. Turn it on first.', 'zola' ); ?></p>
						<?php elseif ( ! $current ) : ?>
							<?php /* translators: %s: the starter site's name. */ ?>
							<a class="button button-primary" href="<?php echo esc_url( zola_starter_url( array( 'site' => $key ) ) ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Choose the starter site: %s', 'zola' ), $site['title'] ) ); ?>"><?php esc_html_e( 'Choose', 'zola' ); ?></a>
						<?php endif; ?>
					</section>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/** The box saying which starter site is in place, with its pages and a way to remove it. */
function zola_starter_current_box( array $current ): void {
	$sites = zola_starter_sites();
	$title = $sites[ $current['site'] ]['title'] ?? $current['site'];
	?>
	<div class="notice notice-info inline zola-starter__current">
		<?php /* translators: %s: the starter site's name. */ ?>
		<p><strong><?php echo esc_html( sprintf( __( 'In place: %s', 'zola' ), $title ) ); ?></strong></p>
		<ul>
			<?php foreach ( (array) $current['pages'] as $id ) : ?>
				<?php if ( get_post( (int) $id ) ) : ?>
					<li>
						<?php echo esc_html( get_the_title( (int) $id ) ); ?> —
						<a href="<?php echo esc_url( zola_builder_launch_url( (int) $id ) ); ?>"><?php esc_html_e( 'Edit with Zola Builder', 'zola' ); ?></a> ·
						<a href="<?php echo esc_url( (string) get_permalink( (int) $id ) ); ?>"><?php esc_html_e( 'View', 'zola' ); ?></a>
					</li>
				<?php endif; ?>
			<?php endforeach; ?>
		</ul>
		<p><a class="button" href="<?php echo esc_url( zola_starter_url( array( 'remove' => 1 ) ) ); ?>"><?php esc_html_e( 'Remove this starter site', 'zola' ); ?></a></p>
	</div>
	<?php
}

/** The confirm step for one site: what will be added and changed, and the choices. */
function zola_starter_confirm_form( string $key, array $site, array $current ): void {
	$plan = zola_starter_plan( $key, array( 'front' => true, 'menu' => true ) );
	?>
	<p><a href="<?php echo esc_url( zola_starter_url() ); ?>">&larr; <?php esc_html_e( 'All starter sites', 'zola' ); ?></a></p>
	<?php /* translators: %s: the starter site's name. */ ?>
	<h2><?php echo esc_html( sprintf( __( 'Add the starter site: %s', 'zola' ), $site['title'] ) ); ?></h2>
	<?php if ( is_wp_error( $plan ) ) : ?>
		<div class="notice notice-error inline"><p><?php echo esc_html( $plan->get_error_message() ); ?></p></div>
		<?php return; ?>
	<?php endif; ?>
	<?php if ( $current ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'A starter site is already in place. Remove it first.', 'zola' ); ?></p></div>
		<?php return; ?>
	<?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="zola-starter__confirm">
		<input type="hidden" name="action" value="zola_starter_import">
		<input type="hidden" name="site" value="<?php echo esc_attr( $key ); ?>">
		<?php wp_nonce_field( 'zola_starter_import' ); ?>
		<p><?php esc_html_e( 'These pages will be added and published, each built in Zola Builder:', 'zola' ); ?></p>
		<ul class="ul-disc">
			<?php foreach ( $plan['pages'] as $page ) : ?>
				<li><?php echo esc_html( $page['title'] ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php /* translators: %s: the menu's name. */ ?>
		<p><?php echo esc_html( sprintf( __( 'A menu of them will be added, named “%s”.', 'zola' ), zola_starter_menu_name( $plan['menu'] ) ) ); ?></p>
		<fieldset>
			<legend class="screen-reader-text"><?php esc_html_e( 'Settings to change', 'zola' ); ?></legend>
			<?php if ( $plan['front'] ) : ?>
				<p><label><input type="checkbox" name="front" value="1" checked> <?php esc_html_e( 'Show its Home page as the site’s home page (Settings > Reading)', 'zola' ); ?></label></p>
			<?php endif; ?>
			<?php if ( $plan['menu_location'] ) : ?>
				<p><label><input type="checkbox" name="menu" value="1" checked> <?php esc_html_e( 'Put its menu in the header (the Primary navigation place)', 'zola' ); ?></label></p>
			<?php endif; ?>
		</fieldset>
		<p class="description"><?php esc_html_e( 'Nothing already on the site is replaced. “Remove this starter site” moves these pages to the trash and puts the settings back.', 'zola' ); ?></p>
		<?php submit_button( __( 'Add these pages', 'zola' ) ); ?>
	</form>
	<?php
}

/** The confirm step to remove the starter site in place. */
function zola_starter_remove_form( array $current ): void {
	?>
	<p><a href="<?php echo esc_url( zola_starter_url() ); ?>">&larr; <?php esc_html_e( 'All starter sites', 'zola' ); ?></a></p>
	<h2><?php esc_html_e( 'Remove the starter site', 'zola' ); ?></h2>
	<p><?php esc_html_e( 'These pages will be moved to the trash, including any changes made to them since. Its menu will be deleted, and the home page and header menu settings put back.', 'zola' ); ?></p>
	<ul class="ul-disc">
		<?php foreach ( (array) $current['pages'] as $id ) : ?>
			<?php if ( get_post( (int) $id ) && 'trash' !== get_post_status( (int) $id ) ) : ?>
				<li><?php echo esc_html( get_the_title( (int) $id ) ); ?></li>
			<?php endif; ?>
		<?php endforeach; ?>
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
function zola_starter_result( $result, string $done, array $back ): array {
	if ( is_wp_error( $result ) ) {
		set_transient( 'zola_starter_error_' . get_current_user_id(), $result->get_error_message(), MINUTE_IN_SECONDS );
		return $back;
	}
	return array( 'done' => $done );
}

/** The form posts here to import. */
function zola_starter_handle_import(): void {
	check_admin_referer( 'zola_starter_import' );
	$key    = isset( $_POST['site'] ) ? sanitize_key( wp_unslash( $_POST['site'] ) ) : '';
	$result = zola_starter_import( $key, array( 'front' => ! empty( $_POST['front'] ), 'menu' => ! empty( $_POST['menu'] ) ) );
	wp_safe_redirect( zola_starter_url( zola_starter_result( $result, 'import', array( 'site' => $key ) ) ) );
	exit;
}
add_action( 'admin_post_zola_starter_import', 'zola_starter_handle_import' );

/** The form posts here to remove. */
function zola_starter_handle_remove(): void {
	check_admin_referer( 'zola_starter_remove' );
	$result = zola_starter_remove();
	wp_safe_redirect( zola_starter_url( zola_starter_result( $result, 'remove', array( 'remove' => 1 ) ) ) );
	exit;
}
add_action( 'admin_post_zola_starter_remove', 'zola_starter_handle_remove' );
