<?php
/**
 * One post: its header, content, topics, share links, the author box and the
 * links to the previous and next posts (Customizer > Single posts), comments
 * and the blog sidebar, then related posts. Used inside the loop.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
?>
<div class="single-layout wrap<?php echo zola_blog_sidebar_visible() ? ' single-layout--with-sidebar' : ''; ?>">
<article <?php post_class( 'single-article' ); ?>>
	<header class="single-article__header">
		<?php zola_breadcrumbs(); ?>
		<?php if ( zola_single_option( 'meta' ) ) : ?><p class="eyebrow" data-reveal><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time> <span>/</span> <?php echo esc_html( get_the_author() ); ?><?php if ( get_the_category() ) : ?> <span>/</span> <?php the_category( ', ' ); ?><?php endif; ?></p><?php endif; ?>
		<h1 data-reveal><?php echo esc_html( get_the_title() ); ?></h1>
		<?php if ( zola_single_option( 'image' ) && has_post_thumbnail() && ! post_password_required() ) : ?><div class="single-article__image" data-reveal><?php the_post_thumbnail( 'large', array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async', 'data-no-lazy' => '1' ) ); ?></div><?php endif; ?>
	</header>
	<div class="entry-content entry-content--standard"><?php the_content(); ?><?php wp_link_pages(); ?></div>
	<footer class="single-article__footer"><?php the_tags( '<span>' . esc_html__( 'Topics:', 'zola' ) . '</span> ', ', ' ); ?></footer>
	<?php get_template_part( 'template-parts/posts/share' ); ?>
	<?php zola_author_box(); ?>
	<?php zola_single_post_navigation(); ?>
	<?php
	if ( comments_open() || get_comments_number() ) :
		comments_template();
	endif;
	?>
</article>
<?php zola_render_blog_sidebar(); ?>
</div>
<?php get_template_part( 'template-parts/posts/related' ); ?>
