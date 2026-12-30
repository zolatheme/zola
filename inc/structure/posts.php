<?php
/**
 * Posts: archive layouts, post card sizes, the blog sidebar, share links and the hidden page title.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The post type a portfolio plugin keeps its projects in; empty without one. */
function zola_portfolio_post_type(): string {
	return (string) current( array_filter( array( 'portfolio', 'project' ), 'post_type_exists' ) );
}

function zola_archive_layout_class(): string {
	$portfolio_types = array( 'portfolio', 'project' );
	$archive_type    = get_query_var( 'post_type' );
	$is_portfolio    = is_post_type_archive() && (bool) array_intersect( $portfolio_types, (array) $archive_type );
	$setting_id      = $is_portfolio ? 'zola_portfolio_layout' : 'zola_archive_layout';
	$layout          = sanitize_key( get_theme_mod( $setting_id, 'grid' ) );
	return in_array( $layout, array( 'grid', 'list', 'cover' ), true ) ? 'post-grid--' . $layout : 'post-grid--grid';
}

/**
 * The sizes attribute of a post card's picture in the blog's lists, worked out
 * from the list layout, its columns, the site width and the sidebar, so the
 * browser fetches a file near the width the card shows at rather than the
 * full-width one WordPress assumes. Cards stack below 783px.
 *
 * @param bool|null $beside_sidebar Whether the list shares the row with the sidebar; null to ask the page.
 */
function zola_post_card_sizes( ?bool $beside_sidebar = null ): string {
	$layout  = substr( zola_archive_layout_class(), strlen( 'post-grid--' ) );
	$columns = zola_is_portfolio_archive() ? get_theme_mod( 'zola_portfolio_columns', 3 ) : get_theme_mod( 'zola_archive_columns', 3 );
	$columns = 'cover' === $layout ? 2 : min( 4, max( 2, absint( $columns ) ) );
	$wrap    = min( 1680, max( 960, absint( get_theme_mod( 'zola_site_width', 1320 ) ) ) );
	// A list card gives its picture about a third of the row (.55fr of 1.55fr), and .7fr of 1.7fr on a phone.
	$share = 'list' === $layout ? 0.36 : 1 / $columns;
	if ( $beside_sidebar ?? zola_blog_sidebar_visible() ) {
		$share *= 0.76;
	}
	return sprintf( '(max-width: 782px) %dvw, (max-width: %dpx) %dvw, %dpx', 'list' === $layout ? 42 : 100, $wrap, (int) ceil( $share * 100 ), (int) ceil( $share * $wrap ) );
}

function zola_is_portfolio_archive(): bool {
	return is_post_type_archive( 'portfolio' ) || is_post_type_archive( 'project' );
}

function zola_blog_sidebar_visible(): bool {
	return (bool) ( ! zola_is_portfolio_archive()
		&& get_theme_mod( 'zola_blog_show_sidebar', false )
		&& is_active_sidebar( 'zola-blog-sidebar' ) );
}

/** Print the blog sidebar (sidebar.php) when it is switched on and has widgets. */
function zola_render_blog_sidebar(): void {
	if ( zola_blog_sidebar_visible() ) {
		get_sidebar();
	}
}

function zola_share_links_visible(): bool {
	return (bool) ( get_theme_mod( 'zola_share_enabled', true )
		&& (
			get_theme_mod( 'zola_share_facebook', true )
			|| get_theme_mod( 'zola_share_x', true )
			|| get_theme_mod( 'zola_share_linkedin', true )
			|| get_theme_mod( 'zola_share_copy_link', true )
		) );
}

/**
 * Print the content of a page whose template leaves the title to it (Zola
 * Full Width, Zola Canvas, or a page set to hide its title). A page reads best
 * to search engines and screen readers with one main heading: when the
 * content has none, the title becomes one that only they read (the site name
 * on the front page). The builder tells the editor when a page has none, or
 * more than one, while the preview is open.
 */
function zola_the_content_with_title(): void {
	$html = str_replace( ']]>', ']]&gt;', (string) apply_filters( 'the_content', get_the_content() ) );
	if ( ! preg_match( '/<h1[\s>]/i', $html ) && ! zola_builder_is_preview() ) {
		echo '<h1 class="screen-reader-text">' . esc_html( is_front_page() ? get_bloginfo( 'name' ) : get_the_title() ) . '</h1>';
	}
	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The content, as the_content() prints it.
}

/**
 * Whether a part of a single post is shown, from the theme mods zola_single_*.
 *
 * @param string $part "image" (the featured image), "meta" (date, author, categories),
 *                     "author" (the author box) or "nav" (previous and next posts).
 */
function zola_single_option( string $part ): bool {
	$defaults = array( 'image' => true, 'meta' => true, 'author' => false, 'nav' => false );
	if ( ! isset( $defaults[ $part ] ) ) {
		return false;
	}
	return wp_validate_boolean( get_theme_mod( 'zola_single_' . $part, $defaults[ $part ] ) );
}

/** The author box under a post: picture, name, the words from their profile and a link to their posts. */
function zola_author_box(): void {
	if ( ! zola_single_option( 'author' ) || 'post' !== get_post_type() ) {
		return;
	}
	$author = (int) get_the_author_meta( 'ID' );
	if ( ! $author ) {
		return;
	}
	$bio   = (string) get_the_author_meta( 'description', $author );
	$name  = get_the_author_meta( 'display_name', $author );
	$posts = get_author_posts_url( $author );
	?>
	<aside class="author-box" aria-label="<?php esc_attr_e( 'About the author', 'zola' ); ?>">
		<?php echo get_avatar( $author, 72, '', '', array( 'class' => 'author-box__avatar', 'loading' => 'lazy' ) ); ?>
		<div class="author-box__text">
			<p class="author-box__name"><?php echo esc_html( $name ); ?></p>
			<?php if ( '' !== trim( $bio ) ) : ?><p class="author-box__bio"><?php echo esc_html( $bio ); ?></p><?php endif; ?>
			<?php /* translators: %s: the author's name. */ ?>
			<a class="author-box__link" href="<?php echo esc_url( $posts ); ?>"><?php echo esc_html( sprintf( __( 'More posts by %s', 'zola' ), $name ) ); ?></a>
		</div>
	</aside>
	<?php
}

/** Links to the previous and next posts under a post. */
function zola_single_post_navigation(): void {
	if ( ! zola_single_option( 'nav' ) || 'post' !== get_post_type() ) {
		return;
	}
	the_post_navigation( array(
		'prev_text'          => '<span class="post-navigation__label">' . esc_html__( 'Previous post', 'zola' ) . '</span> <span class="post-navigation__title">%title</span>',
		'next_text'          => '<span class="post-navigation__label">' . esc_html__( 'Next post', 'zola' ) . '</span> <span class="post-navigation__title">%title</span>',
		'screen_reader_text' => __( 'More posts', 'zola' ),
		'class'              => 'post-navigation',
	) );
}
