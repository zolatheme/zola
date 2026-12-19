<?php
/**
 * A post as a card in a list: picture, date, category, title and excerpt.
 * Used by the blog, archives, search, related posts and the builder's Posts
 * element.
 *
 * $args:
 * - prioritize_image  True for the first card on screen: its picture is fetched first.
 * - sizes             The width the picture shows at (default zola_post_card_sizes()).
 * - heading           'h2' (default), 'h3' or 'h4' for the title.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}
	$prioritize_image = isset( $args['prioritize_image'] ) && $args['prioritize_image'];
	$image_attributes = array(
		'loading'  => $prioritize_image ? 'eager' : 'lazy',
		'decoding' => 'async',
		// The width the card shows at, so the browser picks a file to match (lists and the builder pass their own).
		'sizes'    => isset( $args['sizes'] ) && is_string( $args['sizes'] ) ? $args['sizes'] : zola_post_card_sizes(),
	);
	// The title is a level below the heading of the part the card sits in: h2 in a list, h3 under "Related".
	$card_heading = isset( $args['heading'] ) && in_array( $args['heading'], array( 'h2', 'h3', 'h4' ), true ) ? $args['heading'] : 'h2';
	if ( $prioritize_image ) {
		$image_attributes['fetchpriority'] = 'high';
		$image_attributes['data-no-lazy']  = '1';
	}
?>
<article <?php post_class( 'post-card' ); ?> data-reveal>
	<a class="post-card__link" href="<?php the_permalink(); ?>">
		<div class="post-card__media">
			<?php if ( has_post_thumbnail() ) : the_post_thumbnail( 'large', $image_attributes ); else : ?><span class="post-card__placeholder" aria-hidden="true"><i></i><i></i><i></i></span><?php endif; ?>
			<span class="post-card__arrow" aria-hidden="true">↗</span>
		</div>
		<?php
		$is_portfolio   = in_array( get_post_type(), array( 'portfolio', 'project' ), true );
		$show_date      = $is_portfolio ? get_theme_mod( 'zola_portfolio_show_date', false ) : get_theme_mod( 'zola_blog_show_date', true );
		$show_categories = ! $is_portfolio && get_theme_mod( 'zola_blog_show_categories', true );
		$show_excerpt   = $is_portfolio || get_theme_mod( 'zola_blog_show_excerpt', true );
		$excerpt_length = $is_portfolio
			? absint( get_theme_mod( 'zola_portfolio_excerpt_length', 18 ) )
			: absint( get_theme_mod( 'zola_blog_excerpt_length', 22 ) );
		$category       = $show_categories ? zola_primary_category() : null; // The primary category chosen in an SEO plugin, if any.
		$has_meta       = ( $show_date && get_the_date() ) || $category;
		?>
		<?php if ( $has_meta ) : ?>
			<div class="post-card__meta">
				<?php if ( $show_date ) : ?><time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time><?php endif; ?>
				<?php if ( $category ) : ?><span><?php echo esc_html( $category->name ); ?></span><?php endif; ?>
			</div>
		<?php endif; ?>
		<<?php echo $card_heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- One of three tag names. ?> class="post-card__title"><?php echo esc_html( get_the_title() ); ?></<?php echo $card_heading; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php if ( $show_excerpt ) : ?><p><?php echo esc_html( wp_trim_words( get_the_excerpt(), min( 60, max( 8, $excerpt_length ) ) ) ); ?></p><?php endif; ?>
	</a>
</article>

