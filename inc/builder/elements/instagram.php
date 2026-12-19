<?php
/**
 * Zola Builder element: Instagram — the latest pictures of an Instagram
 * account, each linked to its post, or pictures chosen from the media library
 * when there is no account to read.
 *
 * The account's access token is a site setting (Customizer > Instagram), never
 * part of the content. Posts are fetched on the server, kept for an hour, and
 * the token is renewed before it runs out.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Instagram element. */
function zola_builder_register_instagram_element(): void {
	zola_builder_register_element( 'zola_instagram', array(
		'title'   => __( 'Instagram', 'zola' ),
		'icon'    => 'brand-instagram',
		'group'   => 'media',
		'styles'  => array( 'zola-builder-loop' ),
		'help'    => __( 'Shows the account set in Customizer > Instagram; without one, the pictures chosen below.', 'zola' ),
		'options' => array(
			'count'    => array( 'type' => 'number', 'label' => __( 'How many', 'zola' ), 'default' => '6', 'min' => 1, 'max' => 12, 'control' => 'range' ),
			'columns'  => array( 'type' => 'number', 'label' => __( 'Columns', 'zola' ), 'default' => '6', 'min' => 1, 'max' => 6, 'responsive' => true, 'mobile' => '3' ),
			'gap'      => array( 'type' => 'length', 'label' => __( 'Space between', 'zola' ), 'default' => '8px' ),
			'radius'   => array( 'type' => 'length', 'label' => __( 'Corner radius', 'zola' ) ),
			'images'   => array( 'type' => 'images', 'label' => __( 'Pictures to show when there is no account', 'zola' ) ),
			'profile'  => array( 'type' => 'url', 'label' => __( 'Link to the profile', 'zola' ) ),
			'button'   => array( 'type' => 'text', 'label' => __( 'Profile button text', 'zola' ), 'default' => __( 'Follow us on Instagram', 'zola' ) ),
		),
		'render'  => 'zola_builder_render_instagram',
	) );
}
add_action( 'init', 'zola_builder_register_instagram_element', 9 );

/** Customizer > Instagram: the access token the element reads posts with. */
function zola_instagram_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_section( 'zola_instagram', array(
		'title'       => esc_html__( 'Instagram', 'zola' ),
		'description' => esc_html__( 'An access token from the Instagram API (with Instagram Login) of a professional account. The Instagram element shows its latest posts; the token is renewed automatically.', 'zola' ),
		'priority'    => 135,
	) );
	$wp_customize->add_setting( 'zola_instagram_token', array(
		'default'           => '',
		'sanitize_callback' => 'zola_instagram_sanitize_token',
		'transport'         => 'refresh',
	) );
	$wp_customize->add_control( 'zola_instagram_token', array(
		'label'       => esc_html__( 'Access token', 'zola' ),
		'section'     => 'zola_instagram',
		'type'        => 'password',
		'input_attrs' => array( 'autocomplete' => 'off' ),
	) );
}
add_action( 'customize_register', 'zola_instagram_customize_register' );

/** A token is letters, digits and a few signs; anything else is dropped. */
function zola_instagram_sanitize_token( $value ): string {
	return (string) preg_replace( '/[^A-Za-z0-9_\-.|]/', '', is_string( $value ) ? $value : '' );
}

/** Pictures come only from Instagram's own image hosts, posts only from instagram.com. */
function zola_instagram_safe_url( string $url, bool $post = false ): string {
	$host = (string) wp_parse_url( $url, PHP_URL_HOST );
	if ( 'https' !== wp_parse_url( $url, PHP_URL_SCHEME ) || '' === $host ) {
		return '';
	}
	$allowed = $post ? '/(^|\.)instagram\.com$/' : '/(^|\.)(cdninstagram\.com|fbcdn\.net)$/';
	return preg_match( $allowed, $host ) ? $url : '';
}

/**
 * The account's latest posts: array( url, link, caption ) each. Empty when
 * there is no token or Instagram does not answer (a failure is remembered for
 * a few minutes, so a page does not wait on it again and again).
 */
function zola_instagram_posts( int $count ): array {
	$token = zola_instagram_sanitize_token( (string) get_theme_mod( 'zola_instagram_token', '' ) );
	if ( '' === $token ) {
		return array();
	}
	$key    = 'zola_instagram_' . md5( $token . '|' . $count );
	$cached = get_transient( $key );
	if ( is_array( $cached ) ) {
		return $cached;
	}
	zola_instagram_renew_token( $token );
	$response = wp_remote_get( add_query_arg( array(
		'fields'       => 'id,caption,media_type,media_url,thumbnail_url,permalink',
		'limit'        => $count,
		'access_token' => $token,
	), 'https://graph.instagram.com/me/media' ), array( 'timeout' => 5 ) );
	$body  = is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
	$posts = array();
	foreach ( (array) ( $body['data'] ?? array() ) as $item ) {
		$image = 'VIDEO' === ( $item['media_type'] ?? '' ) ? ( $item['thumbnail_url'] ?? '' ) : ( $item['media_url'] ?? '' );
		$image = zola_instagram_safe_url( (string) $image );
		$link  = zola_instagram_safe_url( (string) ( $item['permalink'] ?? '' ), true );
		if ( '' !== $image && '' !== $link ) {
			$posts[] = array(
				'url'     => $image,
				'link'    => $link,
				'caption' => wp_trim_words( wp_strip_all_tags( (string) ( $item['caption'] ?? '' ) ), 14, '…' ),
			);
		}
	}
	$posts = array_slice( $posts, 0, $count );
	set_transient( $key, $posts, $posts ? HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
	return $posts;
}

/** Long-lived tokens last 60 days; renew one at most once a week, while it still works. */
function zola_instagram_renew_token( string $token ): void {
	if ( get_transient( 'zola_instagram_renewed' ) ) {
		return;
	}
	set_transient( 'zola_instagram_renewed', 1, WEEK_IN_SECONDS );
	$response = wp_remote_get( add_query_arg( array(
		'grant_type'   => 'ig_refresh_token',
		'access_token' => $token,
	), 'https://graph.instagram.com/refresh_access_token' ), array( 'timeout' => 5 ) );
	$body  = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
	$fresh = zola_instagram_sanitize_token( (string) ( $body['access_token'] ?? '' ) );
	if ( '' !== $fresh && $fresh !== $token ) {
		set_theme_mod( 'zola_instagram_token', $fresh );
	}
}

/** Forget the posts kept when the token changes, so the new account shows at once. */
function zola_instagram_forget(): void {
	delete_transient( 'zola_instagram_renewed' );
}
add_action( 'customize_save_zola_instagram_token', 'zola_instagram_forget' );

function zola_builder_render_instagram( array $atts ): string {
	$count  = max( 1, min( 12, (int) $atts['count'] ) );
	$posts  = zola_instagram_posts( $count );
	$items  = '';
	$radius = zola_sanitize_css_length( $atts['radius'] );
	$sizes  = zola_builder_image_sizes( array( 'mobile' => '' === $atts['columns_m'] ? 3 : max( 1, (int) $atts['columns_m'] ) ) + zola_builder_loop_columns( $atts ) );
	if ( $posts ) {
		foreach ( $posts as $post ) {
			$alt    = '' === $post['caption'] ? __( 'An Instagram post', 'zola' ) : $post['caption'];
			$items .= '<li class="zola-el-query__item zola-el-instagram__item"><a href="' . esc_url( $post['link'] ) . '"><img class="zola-el-instagram__image" src="' . esc_url( $post['url'] ) . '" alt="' . esc_attr( $alt ) . '" width="640" height="640" loading="lazy" decoding="async"></a></li>';
		}
	} else {
		$ids = array_slice( array_filter( array_map( 'absint', explode( ',', $atts['images'] ) ), 'wp_attachment_is_image' ), 0, $count );
		foreach ( $ids as $id ) {
			$image = (string) wp_get_attachment_image( $id, 'medium_large', false, array( 'class' => 'zola-el-instagram__image', 'sizes' => $sizes ) );
			$url   = esc_url( $atts['profile'] );
			$alt   = (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
			$items .= '<li class="zola-el-query__item zola-el-instagram__item">' . ( '' === $url ? $image : '<a href="' . $url . '"' . ( '' === $alt ? ' aria-label="' . esc_attr__( 'Our Instagram profile', 'zola' ) . '"' : '' ) . '>' . $image . '</a>' ) . '</li>';
		}
	}
	if ( '' === $items ) {
		return zola_builder_is_preview() ? '<div class="zola-el-instagram zola-el-dyn-empty">' . esc_html__( 'Set an account in Customizer > Instagram, or choose pictures to show.', 'zola' ) . '</div>' : '';
	}
	$button = '';
	if ( '' !== $atts['profile'] && '' !== $atts['button'] ) {
		$button = '<p class="zola-el-instagram__more"><a class="zola-el-button zola-el-button--secondary" href="' . esc_url( $atts['profile'] ) . '">' . esc_html( $atts['button'] ) . '</a></p>';
	}
	$style = zola_builder_style( array( '--zb-insta-radius' => $radius ) );
	return '<div class="zola-el-query zola-el-instagram"' . zola_builder_style_attr( $style ) . '>' . zola_builder_loop_list( $atts, $items, 'zola-el-instagram' ) . $button . '</div>';
}
