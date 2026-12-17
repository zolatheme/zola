<?php
/** Hub for the site-wide header and footer settings. */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zola_render_site_builder_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}

	$site_parts = array(
		array(
			'icon'        => '↑',
			'label'       => __( 'Header', 'zola' ),
			'description' => __( 'There is one responsive site-wide header. Arrange its desktop and mobile layout in the Zola Header Builder.', 'zola' ),
			'url'         => admin_url( 'admin.php?page=zola-header-builder' ),
			'button'      => __( 'Open Header Builder', 'zola' ),
		),
		array(
			'icon'        => '↓',
			'label'       => __( 'Footer', 'zola' ),
			'description' => __( 'Set the footer menu, copyright text and back to top link.', 'zola' ),
			'url'         => admin_url( 'customize.php?autofocus%5Bsection%5D=zola_footer' ),
			'button'      => __( 'Open footer settings', 'zola' ),
		),
	);
	?>
	<div class="wrap zola-site-builder">
		<h1><?php esc_html_e( 'Site Builder', 'zola' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Manage the header and footer shown across the whole site.', 'zola' ); ?></p>

		<div class="zola-site-builder__grid">
			<?php foreach ( $site_parts as $site_part ) : ?>
				<section class="zola-site-builder__card">
					<div class="zola-site-builder__card-head">
						<span class="zola-site-builder__icon" aria-hidden="true"><?php echo esc_html( $site_part['icon'] ); ?></span>
						<div>
							<h2><?php echo esc_html( $site_part['label'] ); ?></h2>
							<p><?php echo esc_html( $site_part['description'] ); ?></p>
						</div>
					</div>
					<a class="button button-primary" href="<?php echo esc_url( $site_part['url'] ); ?>"><?php echo esc_html( $site_part['button'] ); ?></a>
				</section>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}
