<?php
/**
 * Zola Builder — ready-made sections and elements saved for reuse.
 *
 * Ready-made sections are trees in the same form as an element's preset.
 * Saved ones are posts of a private type, stored like page content.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const ZOLA_BUILDER_TEMPLATE_TYPE = 'zola_template';

/* ---------- ready-made sections ---------- */

/** Shorthand for one element of a ready-made section. */
function zola_builder_part( string $name, array $atts = array(), string|array $inside = '' ): array {
	$part = array( 'tag' => 'zola_' . $name, 'atts' => $atts );
	return $part + ( is_array( $inside ) ? array( 'children' => $inside ) : array( 'content' => $inside ) );
}

/** A centered heading with an introduction, used at the top of several sections. */
function zola_builder_part_intro( string $heading, string $text ): array {
	return array(
		zola_builder_part( 'heading', array( 'align' => 'center' ), $heading ),
		zola_builder_part( 'text', array( 'align' => 'center', 'mb' => '40px' ), '<p>' . $text . '</p>' ),
	);
}

/** The sections offered in the editor: name => title, icon and tree. */
function zola_builder_ready_sections(): array {
	$sentence = '<p>' . esc_html__( 'Explain it in one or two sentences.', 'zola' ) . '</p>';
	$thirds   = array( 'span' => '4', 'span_t' => '4' );
	$half     = array( 'span' => '6' );

	$features = array();
	foreach ( array( 'bolt' => __( 'Fast', 'zola' ), 'shield-check' => __( 'Reliable', 'zola' ), 'heart-handshake' => __( 'Friendly', 'zola' ) ) as $icon => $title ) {
		$features[] = zola_builder_part( 'col', $thirds, array( zola_builder_part( 'icon_box', array( 'icon' => $icon, 'icon_width' => '48px', 'title' => $title ), $sentence ) ) );
	}

	$stats = array();
	foreach ( array( array( '250', '+', __( 'Projects finished', 'zola' ) ), array( '98', '%', __( 'Happy customers', 'zola' ) ), array( '12', '', __( 'Years of experience', 'zola' ) ) ) as $stat ) {
		$stats[] = zola_builder_part( 'col', $thirds, array( zola_builder_part( 'counter', array( 'number' => $stat[0], 'suffix' => $stat[1] ), $stat[2] ) ) );
	}

	$quotes = array();
	for ( $i = 0; $i < 3; $i++ ) {
		$quotes[] = zola_builder_part( 'col', array( 'span' => '4', 'span_t' => '12' ), array(
			zola_builder_part( 'testimonial', array( 'name' => __( 'Customer name', 'zola' ), 'role' => __( 'Company', 'zola' ), 'rating' => '5', 'card' => '1' ), '<p>' . esc_html__( 'What this customer says about you.', 'zola' ) . '</p>' ),
		) );
	}

	$plans = array();
	foreach ( array( array( __( 'Starter', 'zola' ), '490', '' ), array( __( 'Business', 'zola' ), '990', '1' ), array( __( 'Premium', 'zola' ), '1,990', '' ) ) as $plan ) {
		$plans[] = zola_builder_part( 'col', array( 'span' => '4', 'span_t' => '12' ), array(
			zola_builder_part( 'price_table', array(
				'title'    => $plan[0],
				'price'    => $plan[1],
				'period'   => __( '/ month', 'zola' ),
				'featured' => $plan[2],
				'badge'    => $plan[2] ? __( 'Most popular', 'zola' ) : '',
				'button'   => __( 'Choose this plan', 'zola' ),
				'link'     => '#',
			), '<ul><li>' . esc_html__( 'First thing included', 'zola' ) . '</li><li>' . esc_html__( 'Second thing included', 'zola' ) . '</li><li>' . esc_html__( 'Third thing included', 'zola' ) . '</li></ul>' ),
		) );
	}

	$questions = array();
	foreach ( array( __( 'How long does it take?', 'zola' ), __( 'What does it cost?', 'zola' ), __( 'How do I get help?', 'zola' ) ) as $index => $question ) {
		$questions[] = zola_builder_part( 'accordion_item', array( 'title' => $question, 'open' => 0 === $index ? '1' : '' ), array(
			zola_builder_part( 'text', array(), '<p>' . esc_html__( 'Write the answer here.', 'zola' ) . '</p>' ),
		) );
	}

	$sections = array(
		'hero'         => array(
			'title' => __( 'Hero', 'zola' ),
			'icon'  => 'cover-image',
			'tree'  => zola_builder_part( 'section', array( 'bg' => '#101828', 'color' => '#ffffff', 'padding' => '120px', 'padding_m' => '72px', 'width' => 'content', 'overlay' => '#101828', 'overlay_opacity' => '60' ), array(
				zola_builder_part( 'heading', array( 'level' => '1', 'align' => 'center', 'size' => '56px', 'size_t' => '44px', 'size_m' => '34px' ), __( 'Say what you do in one line', 'zola' ) ),
				zola_builder_part( 'text', array( 'align' => 'center', 'size' => '20px', 'size_m' => '17px' ), '<p>' . esc_html__( 'Add one sentence that tells visitors why it matters to them.', 'zola' ) . '</p>' ),
				zola_builder_part( 'button', array( 'link' => '#', 'align' => 'center', 'size' => 'large' ), __( 'Get started', 'zola' ) ),
			) ),
		),
		'image-text'   => array(
			'title' => __( 'Image and text', 'zola' ),
			'icon'  => 'align-pull-left',
			'tree'  => zola_builder_part( 'section', array(), array(
				zola_builder_part( 'row', array( 'gap' => '48px', 'gap_m' => '28px', 'valign' => 'center' ), array(
					zola_builder_part( 'col', $half, array( zola_builder_part( 'image', array( 'radius' => '12px' ) ) ) ),
					zola_builder_part( 'col', $half, array(
						zola_builder_part( 'heading', array(), __( 'Tell your story', 'zola' ) ),
						zola_builder_part( 'text', array(), '<p>' . esc_html__( 'Describe what the picture shows and why it matters to your visitors.', 'zola' ) . '</p>' ),
						// "Read more" says nothing about where it leads, and search engines mark it down.
						zola_builder_part( 'button', array( 'link' => '#' ), __( 'Read our story', 'zola' ) ),
					) ),
				) ),
			) ),
		),
		'features'     => array(
			'title' => __( 'Features', 'zola' ),
			'icon'  => 'grid-view',
			'tree'  => zola_builder_part( 'section', array(), array_merge(
				zola_builder_part_intro( __( 'Why choose us', 'zola' ), esc_html__( 'Three short reasons work better than ten long ones.', 'zola' ) ),
				array( zola_builder_part( 'row', array( 'gap' => '32px' ), $features ) )
			) ),
		),
		'stats'        => array(
			'title' => __( 'Numbers', 'zola' ),
			'icon'  => 'chart-bar',
			'tree'  => zola_builder_part( 'section', array( 'bg' => '#f5f6f7' ), array( zola_builder_part( 'row', array( 'gap' => '32px' ), $stats ) ) ),
		),
		'testimonials' => array(
			'title' => __( 'Testimonials', 'zola' ),
			'icon'  => 'format-quote',
			'tree'  => zola_builder_part( 'section', array(), array_merge(
				zola_builder_part_intro( __( 'What customers say', 'zola' ), esc_html__( 'Use real quotes, with a name and a photo.', 'zola' ) ),
				array( zola_builder_part( 'row', array(), $quotes ) )
			) ),
		),
		'pricing'      => array(
			'title' => __( 'Pricing', 'zola' ),
			'icon'  => 'tag',
			'tree'  => zola_builder_part( 'section', array( 'bg' => '#f5f6f7' ), array_merge(
				zola_builder_part_intro( __( 'Simple pricing', 'zola' ), esc_html__( 'Say what is included and what is not.', 'zola' ) ),
				array( zola_builder_part( 'row', array(), $plans ) )
			) ),
		),
		'faq'          => array(
			'title' => __( 'Questions and answers', 'zola' ),
			'icon'  => 'editor-help',
			'tree'  => zola_builder_part( 'section', array( 'width' => 'content' ), array(
				zola_builder_part( 'heading', array( 'align' => 'center', 'mb' => '32px' ), __( 'Common questions', 'zola' ) ),
				zola_builder_part( 'accordion', array(), $questions ),
			) ),
		),
		'cta'          => array(
			'title' => __( 'Call to Action', 'zola' ),
			'icon'  => 'megaphone',
			'tree'  => zola_builder_part( 'section', array(), array(
				zola_builder_part( 'cta', array( 'heading' => __( 'Ready to start?', 'zola' ), 'primary' => __( 'Contact us', 'zola' ), 'primary_link' => '#', 'bg' => '#101828', 'color' => '#ffffff' ), '<p>' . esc_html__( 'Tell visitors what happens next.', 'zola' ) . '</p>' ),
			) ),
		),
		'contact'      => array(
			'title' => __( 'Contact', 'zola' ),
			'icon'  => 'email',
			'tree'  => zola_builder_part( 'section', array(), array(
				zola_builder_part( 'row', array( 'gap' => '48px', 'gap_m' => '28px' ), array(
					zola_builder_part( 'col', $half, array(
						zola_builder_part( 'heading', array(), __( 'Talk to us', 'zola' ) ),
						zola_builder_part( 'text', array(), '<p>' . esc_html__( 'Address, phone number, email and opening hours go here.', 'zola' ) . '</p>' ),
					) ),
					zola_builder_part( 'col', $half, array(
						zola_builder_part( 'form', array( 'consent' => '1' ) ),
					) ),
				) ),
			) ),
		),
	);

	/**
	 * Filters the ready-made sections. A section with 'group' => 'shop' is listed under
	 * "Product page" in the editor.
	 *
	 * @param array $sections name => title, icon, tree (and group).
	 */
	return (array) apply_filters( 'zola_builder_ready_sections', $sections );
}

/* ---------- saved elements ---------- */

/** Register the private type that holds saved elements. */
function zola_builder_register_template_type(): void {
	register_post_type( ZOLA_BUILDER_TEMPLATE_TYPE, array(
		'label'        => __( 'Builder templates', 'zola' ),
		'public'       => false,
		'map_meta_cap' => true,
		'supports'     => array( 'title', 'editor' ),
	) );
}
add_action( 'init', 'zola_builder_register_template_type' );

/** One saved element as the editor needs it, or null when it is empty. */
function zola_builder_saved_item( WP_Post $post ): ?array {
	$tree = zola_builder_sanitize_tree( zola_builder_parse_content( $post->post_content ) );
	if ( ! $tree || '' === $tree[0]['tag'] ) {
		return null;
	}
	return array(
		'id'        => $post->ID,
		'title'     => html_entity_decode( $post->post_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'tree'      => $tree[0],
		'canDelete' => current_user_can( 'delete_post', $post->ID ),
	);
}

/** Every saved element, by name. */
function zola_builder_saved_items(): array {
	$posts = get_posts( array(
		'post_type'   => ZOLA_BUILDER_TEMPLATE_TYPE,
		'numberposts' => 200,
		'orderby'     => 'title',
		'order'       => 'ASC',
	) );
	return array_values( array_filter( array_map( 'zola_builder_saved_item', $posts ) ) );
}

/** Register the routes that save and delete them. */
function zola_builder_register_template_routes(): void {
	register_rest_route( 'zola/v1', '/builder-templates', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => static fn(): bool => current_user_can( 'publish_posts' ),
		'callback'            => 'zola_builder_rest_save_template',
		'args'                => array(
			'title' => array( 'type' => 'string', 'required' => true ),
			'node'  => array( 'type' => 'object', 'required' => true ),
			// The page it was made on: its language is the one the default texts are in.
			'post'  => array( 'type' => 'integer', 'default' => 0, 'minimum' => 0 ),
		),
	) );
	register_rest_route( 'zola/v1', '/builder-templates/(?P<id>\d+)/delete', array(
		'methods'             => WP_REST_Server::CREATABLE,
		'permission_callback' => static fn( WP_REST_Request $request ): bool => ZOLA_BUILDER_TEMPLATE_TYPE === get_post_type( (int) $request['id'] ) && current_user_can( 'delete_post', (int) $request['id'] ),
		'callback'            => static fn( WP_REST_Request $request ): WP_REST_Response => new WP_REST_Response( array( 'deleted' => (bool) wp_delete_post( (int) $request['id'], true ) ) ),
	) );
}
add_action( 'rest_api_init', 'zola_builder_register_template_routes' );

/** Save one element with everything in it. */
function zola_builder_rest_save_template( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	return zola_builder_in_language( zola_builder_content_locale( (int) $request['post'] ), static fn() => zola_builder_store_template( $request ) );
}

function zola_builder_store_template( WP_REST_Request $request ): WP_REST_Response|WP_Error {
	$title = sanitize_text_field( $request['title'] );
	$tree  = zola_builder_sanitize_tree( array( $request['node'] ) );
	if ( '' === $title || ! $tree || '' === $tree[0]['tag'] ) {
		return new WP_Error( 'zola_builder_template', __( 'Only a builder element with a name can be saved.', 'zola' ), array( 'status' => 400 ) );
	}
	$id = wp_insert_post( wp_slash( array(
		'post_type'    => ZOLA_BUILDER_TEMPLATE_TYPE,
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_content' => zola_builder_serialize_tree( $tree ),
	) ), true );
	if ( is_wp_error( $id ) ) {
		$id->add_data( array( 'status' => 500 ) );
		return $id;
	}
	return new WP_REST_Response( zola_builder_saved_item( get_post( $id ) ) );
}
