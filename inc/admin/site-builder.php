<?php
/**
 * Zola > Site Builder: the parts of the site that can have a template made in
 * Zola Builder, what each uses now, and the way to make or edit it. Templates for
 * one category or item, and using a Block the site has, are in the editor's
 * document menu (inc/builder/documents.php).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The screen. */
function zola_render_site_builder_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	// The theme's own version of a part, where it has settings of its own.
	$own = array(
		'header' => array( admin_url( 'admin.php?page=zola-header-builder' ), __( 'Open Header Builder', 'zola' ) ),
		'footer' => array( admin_url( 'customize.php?autofocus%5Bsection%5D=zola_footer' ), __( 'Open footer settings', 'zola' ) ),
	);
	?>
	<div class="wrap zola-admin-page">
		<h1><?php esc_html_e( 'Site Builder', 'zola' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Each part of the site can have a template made in Zola Builder. A new one starts as a draft: visitors keep seeing the theme’s own design until you publish it.', 'zola' ); ?></p>
		<div class="zola-admin-grid">
			<?php foreach ( zola_site_template_slots() as $slot => $info ) : ?>
				<?php
				$block = get_post( absint( get_theme_mod( zola_site_template_setting( $slot ), 0 ) ) ?: -1 );
				$rules = zola_site_template_rules( $slot );
				?>
				<section class="zola-admin-card">
					<h2><?php echo esc_html( $info['label'] ); ?></h2>
					<p><?php echo esc_html( $info['where'] ); ?></p>
					<p class="zola-site-builder__name">
						<?php if ( $block ) : ?>
							<?php echo esc_html( get_the_title( $block ) ); ?>
							<span class="zola-status zola-status--<?php echo 'publish' === $block->post_status ? 'ok' : 'notice'; ?>"><?php echo 'publish' === $block->post_status ? esc_html__( 'In use', 'zola' ) : esc_html__( 'Draft, not shown yet', 'zola' ); ?></span>
						<?php else : ?>
							<?php esc_html_e( 'The theme’s own design', 'zola' ); ?>
						<?php endif; ?>
					</p>
					<div class="zola-site-builder__actions">
						<?php zola_template_button( (string) $slot ); ?>
						<?php if ( ! $block && isset( $own[ $slot ] ) ) : ?>
							<a class="button" href="<?php echo esc_url( $own[ $slot ][0] ); ?>"><?php echo esc_html( $own[ $slot ][1] ); ?></a>
						<?php endif; ?>
					</div>
					<?php if ( $rules ) : ?>
						<ul class="zola-site-builder__rules">
							<?php foreach ( $rules as $target => $id ) : ?>
								<?php /* translators: %s: a category, post or product. */ ?>
								<li><a href="<?php echo esc_url( zola_builder_launch_url( $id ) ); ?>"><?php echo esc_html( sprintf( __( 'Only for %s', 'zola' ), zola_builder_target_title( $target ) ) ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</section>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}

/** The button that opens a part's template in Zola Builder, or makes one first. */
function zola_template_button( string $slot ): void {
	$block = absint( get_theme_mod( zola_site_template_setting( $slot ), 0 ) );
	$label = zola_site_template_slots()[ $slot ]['label'];
	if ( $block && zola_builder_user_can_edit( $block ) ) {
		$url  = zola_builder_launch_url( $block );
		$text = __( 'Edit in Zola Builder', 'zola' );
	} else {
		$url  = wp_nonce_url( admin_url( 'admin-post.php?action=zola_make_template&slot=' . rawurlencode( $slot ) ), 'zola_make_template_' . $slot );
		$text = __( 'Make in Zola Builder', 'zola' );
	}
	printf( '<a class="button button-primary" href="%1$s" aria-label="%2$s">%3$s</a>', esc_url( $url ), esc_attr( $text . ': ' . $label ), esc_html( $text ) );
}

/** Make a template for a part and open it. */
function zola_handle_make_template(): void {
	$slot = isset( $_GET['slot'] ) ? sanitize_key( wp_unslash( $_GET['slot'] ) ) : '';
	check_admin_referer( 'zola_make_template_' . $slot );
	if ( ! current_user_can( 'edit_theme_options' ) || ! zola_builder_user_can_create( 'wp_block' ) || ! isset( zola_site_template_slots()[ $slot ] ) ) {
		wp_die( esc_html__( 'You are not allowed to make this template.', 'zola' ), '', array( 'response' => 403 ) );
	}
	$id = zola_builder_template_make( $slot );
	if ( is_wp_error( $id ) ) {
		wp_die( esc_html( $id->get_error_message() ) );
	}
	wp_safe_redirect( zola_builder_launch_url( $id ) . zola_builder_design_hash( $slot ) );
	exit;
}
add_action( 'admin_post_zola_make_template', 'zola_handle_make_template' );
