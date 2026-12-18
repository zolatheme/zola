<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
get_header();
?>
<main id="main-content" class="site-main page-main">
	<?php while ( have_posts() ) : the_post(); ?>
		<?php $page_title_shown = ! is_front_page() && get_theme_mod( 'zola_page_show_title', true ); ?>
		<article <?php post_class( 'page-content' ); ?>>
			<?php if ( $page_title_shown ) : ?>
				<header class="page-intro"><div class="wrap"><?php zola_breadcrumbs(); ?><?php $page_eyebrow = trim( (string) get_theme_mod( 'zola_page_title_eyebrow', __( 'Page', 'zola' ) ) ); ?><?php if ( $page_eyebrow ) : ?><p class="eyebrow" data-reveal><?php echo esc_html( $page_eyebrow ); ?></p><?php endif; ?><h1 data-reveal><?php echo esc_html( get_the_title() ); ?></h1></div></header>
			<?php endif; ?>
			<div class="entry-content wrap entry-content--standard">
				<?php
				// Without the title above, the page still gets one main heading (a hidden one, unless the content has its own).
				$page_title_shown ? the_content() : zola_the_content_with_title();
				?>
				<?php wp_link_pages( array( 'before' => '<nav class="page-links">' . esc_html__( 'Pages:', 'zola' ), 'after' => '</nav>' ) ); ?>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>

