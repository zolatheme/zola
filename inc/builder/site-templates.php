<?php
/**
 * Zola Builder: site templates. A saved Block (Appearance > Blocks, edited in
 * the builder) can stand in for a part of the site: the header, single posts,
 * the blog and its archives, search results or the page-not-found page. Each
 * is chosen in Customizer > Site templates; the footer is chosen in
 * Customizer > Footer, as before.
 *
 * Inside a template the dynamic elements show what the page is about: Post
 * Title the post viewed, Archive Title the list's name, a Posts Query set to
 * "the ones the page is listing" the list itself.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The parts of the site a Block can stand in for. The shop adds its own
 * (product, shop) through the filter.
 *
 * @return array<string, array{label: string, where: string}>
 */
function zola_site_template_slots(): array {
	return (array) apply_filters( 'zola_site_template_slots', array(
		'header'  => array( 'label' => __( 'Header', 'zola' ), 'where' => __( 'The top of every page.', 'zola' ) ),
		'single'  => array( 'label' => __( 'Single post', 'zola' ), 'where' => __( 'Each blog post. Use Post Title, Post Content and the other post elements.', 'zola' ) ),
		'archive' => array( 'label' => __( 'Blog and archives', 'zola' ), 'where' => __( 'The blog, categories, tags, authors and dates. Use Archive Title and a Posts Query set to the ones the page is listing.', 'zola' ) ),
		'search'  => array( 'label' => __( 'Search results', 'zola' ), 'where' => __( 'The search results page.', 'zola' ) ),
		'404'     => array( 'label' => __( 'Page not found', 'zola' ), 'where' => __( 'The page shown for an address that does not exist.', 'zola' ) ),
	) );
}

/** The Block chosen for a part of the site, in the visitor's language, or 0 for the theme's own. */
function zola_site_template_id( string $slot ): int {
	if ( ! isset( zola_site_template_slots()[ $slot ] ) ) {
		return 0;
	}
	$id = absint( get_theme_mod( 'zola_template_' . $slot, 0 ) );
	if ( ! $id ) {
		return 0;
	}
	$id    = zola_get_translated_post_id( $id );
	$block = get_post( $id );
	return $block && 'wp_block' === $block->post_type && 'publish' === $block->post_status ? $id : 0;
}

/** Which template the page being viewed uses, besides the header: single, archive, search, 404 or ''. */
function zola_site_template_for_request(): string {
	$slot = '';
	if ( is_404() ) {
		$slot = '404';
	} elseif ( is_search() ) {
		$slot = 'search';
	} elseif ( is_singular( 'post' ) ) {
		$slot = 'single';
	} elseif ( is_home() || is_category() || is_tag() || is_author() || is_date() ) {
		$slot = 'archive';
	}
	return (string) apply_filters( 'zola_site_template_for_request', $slot );
}

/** The Blocks that are some part's template, slot => id. */
function zola_site_template_blocks(): array {
	$blocks = array();
	foreach ( array_keys( zola_site_template_slots() ) as $slot ) {
		$id = absint( get_theme_mod( 'zola_template_' . $slot, 0 ) );
		if ( $id ) {
			$blocks[ $slot ] = $id;
		}
	}
	return $blocks;
}

/** The part a Block is the template of ('header', 'single' …), in any language, or ''. */
function zola_site_template_slot_of( int $block_id ): string {
	foreach ( zola_site_template_blocks() as $slot => $id ) {
		if ( $id === $block_id || zola_get_translated_post_id( $id ) === $block_id ) {
			return $slot;
		}
		if ( function_exists( 'pll_get_post_translations' ) && in_array( $block_id, array_map( 'intval', (array) pll_get_post_translations( $id ) ), true ) ) {
			return $slot;
		}
	}
	return '';
}

/**
 * Print a part's template. Returns false when it has none, so the theme
 * prints its own.
 *
 * @param string $slot header, single, archive, search or 404.
 */
function zola_render_site_template( string $slot ): bool {
	$id = zola_site_template_id( $slot );
	if ( ! $id ) {
		return false;
	}
	$html = do_blocks( '<!-- wp:block {"ref":' . $id . '} /-->' );
	if ( 'header' === $slot ) {
		$html = '<header class="zola-site-header">' . $html . '</header>';
	} elseif ( 'footer' !== $slot ) {
		// Every page keeps one main heading: a template without one gets the page's name as a hidden one.
		if ( ! preg_match( '~<h1[\s>]~i', $html ) ) {
			$html = '<h1 class="screen-reader-text">' . esc_html( zola_site_template_page_name() ) . '</h1>' . $html;
		}
		$html = '<div class="entry-content entry-content--builder zola-site-template zola-site-template--' . esc_attr( $slot ) . '">' . $html . '</div>';
	}
	/**
	 * Filters a part's template as printed: the shop wraps its product page template in the product's own markup.
	 *
	 * @param string $html The template, wrapped.
	 * @param string $slot header, single, archive, search, 404, product or shop.
	 */
	echo apply_filters( 'zola_site_template_html', $html, $slot ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Builder elements escape their own output.
	return true;
}

/** The name of the page viewed, as its main heading would say it. */
function zola_site_template_page_name(): string {
	if ( is_404() ) {
		return __( 'Page not found', 'zola' );
	}
	if ( is_search() ) {
		/* translators: %s: the words searched for. */
		return sprintf( __( 'Results for “%s”', 'zola' ), get_search_query( false ) );
	}
	if ( is_home() ) {
		return get_option( 'page_for_posts' ) ? get_the_title( (int) get_option( 'page_for_posts' ) ) : __( 'Latest posts', 'zola' );
	}
	if ( is_archive() ) {
		return wp_strip_all_tags( get_the_archive_title() );
	}
	return wp_strip_all_tags( get_the_title() );
}

/**
 * The header: in the builder's preview of the header template its canvas,
 * else the chosen template, else nothing (the theme's Header Builder runs).
 */
function zola_render_site_header(): bool {
	if ( function_exists( 'zola_builder_preview_block_id' ) && zola_builder_is_preview() && zola_builder_preview_block_id() && 'header' === zola_site_template_slot_of( zola_builder_preview_block_id() ) ) {
		echo '<header class="zola-site-header">' . zola_builder_preview_canvas_markers() . '</header>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed markup.
		return true;
	}
	return zola_render_site_template( 'header' );
}

/** The main content of a page with a template: the template, or false for the theme's own. */
function zola_render_site_main(): bool {
	$slot = zola_site_template_for_request();
	return '' !== $slot && zola_render_site_template( $slot );
}

/** Load the elements' styles and scripts of the templates this page uses, so they are in the head. */
function zola_site_template_assets(): void {
	foreach ( array_unique( array_filter( array( 'header', zola_site_template_for_request() ) ) ) as $slot ) {
		$id = zola_site_template_id( $slot );
		if ( $id ) {
			zola_builder_enqueue_used( (string) get_post_field( 'post_content', $id ) );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'zola_site_template_assets', 11 );

/** The post type a template shows while it is edited ('post', 'product'), or '' when the Block is not such a template. */
function zola_site_template_sample_type( WP_Post $block ): string {
	if ( 'wp_block' !== $block->post_type ) {
		return '';
	}
	$types = (array) apply_filters( 'zola_site_template_sample_types', array( 'single' => 'post' ) );
	$slot  = zola_site_template_slot_of( $block->ID );
	return isset( $types[ $slot ] ) ? (string) $types[ $slot ] : '';
}

/**
 * What a template shows while it is edited in the builder: the one chosen in
 * the editor when it is of the right kind, else the latest post for a single
 * post template (the shop adds a product for its own). Null when the Block is
 * not such a template.
 *
 * @param WP_Post $block  The Block being edited.
 * @param int     $chosen The post the editor asked to show, or 0.
 */
function zola_site_template_sample( WP_Post $block, int $chosen = 0 ): ?WP_Post {
	$type = zola_site_template_sample_type( $block );
	if ( '' === $type ) {
		return null;
	}
	$post = $chosen ? get_post( $chosen ) : null;
	if ( $post && $type === $post->post_type && 'publish' === $post->post_status && ! post_password_required( $post ) ) {
		return $post;
	}
	$latest = get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 1, 'has_password' => false ) );
	return $latest ? $latest[0] : null;
}

/** Customizer > Site templates: a Block for each part. */
function zola_site_templates_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section( 'zola_site_templates', array(
		'title'       => esc_html__( 'Site templates', 'zola' ),
		'description' => esc_html__( 'Design a part of the site as a Block (Appearance > Blocks, then Edit with Zola Builder) and choose it here. The footer is chosen under Footer.', 'zola' ),
		'priority'    => 65,
	) );
	$choices = zola_footer_block_choices();
	$choices[0] = esc_html__( 'Use the theme\'s own', 'zola' );
	foreach ( zola_site_template_slots() as $slot => $info ) {
		$wp_customize->add_setting( 'zola_template_' . $slot, array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		) );
		$wp_customize->add_control( 'zola_template_' . $slot, array(
			'label'       => $info['label'],
			'description' => $info['where'],
			'section'     => 'zola_site_templates',
			'type'        => 'select',
			'choices'     => $choices,
		) );
	}
}
add_action( 'customize_register', 'zola_site_templates_customize_register' );
