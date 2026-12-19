<?php
/**
 * Up to three more posts from the current post's categories.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$zola_related_categories = wp_get_post_categories( get_the_ID() );
if ( ! $zola_related_categories ) {
	return;
}
$zola_related_posts = new WP_Query( array(
	'category__in'        => $zola_related_categories,
	'post__not_in'        => array( get_the_ID() ),
	'posts_per_page'      => 3,
	'ignore_sticky_posts' => true,
) );
if ( $zola_related_posts->have_posts() ) :
	?>
	<section class="related-posts wrap" aria-labelledby="related-posts-title">
		<p class="eyebrow"><?php esc_html_e( 'Keep exploring', 'zola' ); ?></p>
		<h2 id="related-posts-title"><?php esc_html_e( 'Related notes.', 'zola' ); ?></h2>
		<div class="post-grid post-grid--home">
			<?php
			while ( $zola_related_posts->have_posts() ) :
				$zola_related_posts->the_post();
				// The heading under "Related" is an h2, so the cards' titles are h3.
				get_template_part( 'template-parts/posts/content', 'card', array( 'heading' => 'h3', 'sizes' => zola_post_card_sizes( false ) ) );
			endwhile;
			?>
		</div>
	</section>
	<?php
endif;
wp_reset_postdata();
