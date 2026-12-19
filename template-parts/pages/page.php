<?php
/**
 * One page with the default template: the title band (unless it is hidden or
 * the page is the front page), then the content. Used inside the loop.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$zola_title_shown = ! is_front_page() && get_theme_mod( 'zola_page_show_title', true );
?>
<article <?php post_class( 'page-content' ); ?>>
	<?php
	if ( $zola_title_shown ) {
		get_template_part( 'template-parts/pages/page-title', null, array(
			'tag'     => 'header',
			'eyebrow' => trim( (string) get_theme_mod( 'zola_page_title_eyebrow', __( 'Page', 'zola' ) ) ),
			'title'   => esc_html( get_the_title() ),
		) );
	}
	?>
	<div class="entry-content wrap entry-content--standard">
		<?php
		// Without the title above, the page still gets one main heading (a hidden one, unless the content has its own).
		$zola_title_shown ? the_content() : zola_the_content_with_title();
		?>
		<?php wp_link_pages( array( 'before' => '<nav class="page-links">' . esc_html__( 'Pages:', 'zola' ), 'after' => '</nav>' ) ); ?>
	</div>
</article>
