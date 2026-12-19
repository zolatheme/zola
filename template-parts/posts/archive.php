<?php
/**
 * A list of posts as cards, with page numbers and the blog sidebar: the blog,
 * archives and search results.
 *
 * $args:
 * - grid_class   Extra classes for the grid, such as 'post-grid--portfolio'.
 * - pagination   Arguments for the_posts_pagination().
 * - empty        What to say when there is nothing to list.
 * - search_form  True adds a search form under that message.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$zola_list = wp_parse_args( $args, array( 'grid_class' => '', 'pagination' => array(), 'empty' => '', 'search_form' => false ) );
?>
<div class="wrap archive-layout<?php echo zola_blog_sidebar_visible() ? ' archive-layout--with-sidebar' : ''; ?>">
	<div class="archive-layout__main">
	<?php if ( have_posts() ) : ?>
		<div class="post-grid <?php echo esc_attr( trim( zola_archive_layout_class() . ' ' . $zola_list['grid_class'] ) ); ?>"<?php echo zola_load_more_blog_attrs(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?>>
			<?php
			$zola_card = 0;
			while ( have_posts() ) :
				the_post();
				// The first card's picture is likely the largest thing on screen, so it is fetched first.
				get_template_part( 'template-parts/posts/content', 'card', array( 'prioritize_image' => 0 === $zola_card ) );
				++$zola_card;
			endwhile;
			?>
		</div>
		<?php the_posts_pagination( $zola_list['pagination'] ); ?>
	<?php else : ?>
		<p><?php echo esc_html( $zola_list['empty'] ); ?></p>
		<?php
		if ( $zola_list['search_form'] ) {
			get_search_form();
		}
		?>
	<?php endif; ?>
	</div>
	<?php zola_render_blog_sidebar(); ?>
</div>
