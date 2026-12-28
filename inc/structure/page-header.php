<?php
/**
 * The header of one page: a post or page can lay the header over its content
 * (transparent until the visitor scrolls) or keep it solid, and choose light or
 * dark text while it is transparent. "Automatic" reads the first section of a
 * page built in Zola Builder: a dark or pictured one gets light text.
 *
 * Kept in the post meta `_zola_header_style` ('', overlay, solid) and
 * `_zola_header_text` ('', light, dark); empty means the site's setting
 * (Customizer > Header: transparent on the static home page) and automatic text.
 * Set in the post editor ("Header of this page") or in Zola Builder's page settings.
 * The layout itself stays the Header Builder's.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The choices: style and text. */
function zola_page_header_choices(): array {
	return array(
		'style' => array(
			''        => __( 'As the site is set', 'zola' ),
			'overlay' => __( 'Transparent, over the content', 'zola' ),
			'solid'   => __( 'Solid, above the content', 'zola' ),
		),
		'text'  => array(
			''      => __( 'Automatic, from the first section', 'zola' ),
			'light' => __( 'Light', 'zola' ),
			'dark'  => __( 'Dark', 'zola' ),
		),
	);
}

/** Post types a page header can be set for: the public ones a visitor views alone. */
function zola_page_header_types(): array {
	$types = array_values( array_diff( get_post_types( array( 'public' => true, 'show_ui' => true ) ), array( 'attachment' ) ) );
	return (array) apply_filters( 'zola_page_header_types', $types );
}

/**
 * A post's own choice, cleaned. In Zola Builder's preview, the choice not saved yet wins.
 *
 * @return array{style: string, text: string}
 */
function zola_page_header_meta( int $post_id ): array {
	$choices = zola_page_header_choices();
	$value   = array(
		'style' => (string) get_post_meta( $post_id, '_zola_header_style', true ),
		'text'  => (string) get_post_meta( $post_id, '_zola_header_text', true ),
	);
	if ( function_exists( 'zola_builder_is_preview' ) && zola_builder_is_preview() && current_user_can( 'edit_post', $post_id ) ) {
		foreach ( array( 'style', 'text' ) as $key ) {
			if ( isset( $_GET[ 'zola_builder_header_' . $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only preview, gated by capability.
				$value[ $key ] = sanitize_key( wp_unslash( $_GET[ 'zola_builder_header_' . $key ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}
	}
	foreach ( $value as $key => $chosen ) {
		if ( ! isset( $choices[ $key ][ $chosen ] ) ) {
			$value[ $key ] = '';
		}
	}
	return $value;
}

/** The post whose header choice applies to this request, or null. */
function zola_page_header_post(): ?WP_Post {
	if ( ! is_singular() ) {
		return null;
	}
	$post = get_queried_object();
	return $post instanceof WP_Post && in_array( $post->post_type, zola_page_header_types(), true ) ? $post : null;
}

/** How light a colour is, from 0 (black) to 1 (white), or -1 when it is not one. */
function zola_page_header_lightness( string $color ): float {
	$hex = ltrim( function_exists( 'zola_builder_color_hex' ) ? zola_builder_color_hex( $color ) : (string) sanitize_hex_color( $color ), '#' );
	if ( 3 === strlen( $hex ) ) {
		$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
	}
	if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
		return -1.0;
	}
	$channel = static function ( string $pair ): float {
		$value = hexdec( $pair ) / 255;
		return $value <= 0.04045 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
	};
	return 0.2126 * $channel( substr( $hex, 0, 2 ) ) + 0.7152 * $channel( substr( $hex, 2, 2 ) ) + 0.0722 * $channel( substr( $hex, 4, 2 ) );
}

/**
 * The header text a page's first section asks for: 'light' over a dark or pictured
 * section, 'dark' over a light one, '' when it cannot tell (no builder section first).
 */
function zola_page_header_auto_text( WP_Post $post ): string {
	if ( ! function_exists( 'zola_builder_parse_content' ) || ! zola_builder_used_elements( $post->post_content ) ) {
		return '';
	}
	$first = null;
	foreach ( zola_builder_parse_content( $post->post_content ) as $node ) {
		if ( '' === $node['tag'] ) {
			if ( '' !== trim( wp_strip_all_tags( (string) preg_replace( '/<!--.*?-->/s', '', $node['content'] ) ) ) ) {
				return ''; // Text before any element: not a section the header lies over.
			}
			continue;
		}
		$first = $node;
		break;
	}
	// A slider is read from its first slide.
	if ( $first && 'zola_slider' === $first['tag'] && ! empty( $first['children'][0] ) ) {
		$first = $first['children'][0];
	}
	if ( ! $first ) {
		return '';
	}
	$atts = $first['atts'];
	// The section's own text colour says best what stands out on it.
	if ( '' !== ( $atts['color'] ?? '' ) ) {
		$text = zola_page_header_lightness( (string) $atts['color'] );
		if ( $text >= 0 ) {
			return $text > 0.5 ? 'light' : 'dark';
		}
	}
	if ( (int) ( $atts['overlay_opacity'] ?? 0 ) >= 30 && '' !== ( $atts['overlay'] ?? '' ) ) {
		$overlay = zola_page_header_lightness( (string) $atts['overlay'] );
		if ( $overlay >= 0 ) {
			return $overlay < 0.4 ? 'light' : 'dark';
		}
	}
	if ( '' !== ( $atts['bg_image'] ?? '' ) || ( 'zola_banner' === $first['tag'] && '' !== ( $atts['image'] ?? '' ) ) ) {
		return 'light';
	}
	if ( '' !== ( $atts['bg'] ?? '' ) ) {
		$background = zola_page_header_lightness( (string) $atts['bg'] );
		if ( $background >= 0 ) {
			return $background < 0.4 ? 'light' : 'dark';
		}
	}
	return '';
}

/**
 * How the header looks on this request.
 *
 * @return array{overlay: bool, text: string} text: 'light', 'dark' or '' (the site's setting).
 */
function zola_page_header(): array {
	$post   = zola_page_header_post();
	$chosen = $post ? zola_page_header_meta( $post->ID ) : array( 'style' => '', 'text' => '' );
	if ( 'overlay' === $chosen['style'] ) {
		$overlay = true;
	} elseif ( 'solid' === $chosen['style'] ) {
		$overlay = false;
	} else {
		$overlay = 'page' === get_option( 'show_on_front' ) && is_front_page() && get_theme_mod( 'zola_transparent_header', true );
	}
	$text = '';
	if ( $overlay && $post ) {
		static $auto = array();
		$key = $post->ID . ':' . md5( $post->post_content );
		if ( ! isset( $auto[ $key ] ) ) {
			$auto[ $key ] = zola_page_header_auto_text( $post );
		}
		$text = '' !== $chosen['text'] ? $chosen['text'] : $auto[ $key ];
	}
	/**
	 * Filters how the header looks on this request.
	 *
	 * @param array        $header overlay (bool) and text ('light', 'dark' or '').
	 * @param WP_Post|null $post   The post viewed, if any.
	 */
	return (array) apply_filters( 'zola_page_header', array( 'overlay' => (bool) $overlay, 'text' => $text ), $post );
}

/** Mark the body of a page whose header lies over the content, so the content starts at the top. */
function zola_page_header_body_class( array $classes ): array {
	if ( zola_page_header()['overlay'] ) {
		$classes[] = 'zola-header-overlay';
	}
	return $classes;
}
add_filter( 'body_class', 'zola_page_header_body_class' );

/* ---------- the box in the post editor ---------- */

/** Add "Header of this page" to the post editor. */
function zola_page_header_meta_box(): void {
	add_meta_box( 'zola-page-header', __( 'Header of this page', 'zola' ), 'zola_page_header_meta_box_html', zola_page_header_types(), 'side', 'default' );
}
add_action( 'add_meta_boxes', 'zola_page_header_meta_box' );

/** The box's fields. */
function zola_page_header_meta_box_html( WP_Post $post ): void {
	$value   = zola_page_header_meta( $post->ID );
	$choices = zola_page_header_choices();
	$labels  = array(
		'style' => __( 'Header', 'zola' ),
		'text'  => __( 'Text while transparent', 'zola' ),
	);
	wp_nonce_field( 'zola_page_header', 'zola_page_header_nonce' );
	foreach ( $labels as $key => $label ) :
		?>
		<p>
			<label for="zola-header-<?php echo esc_attr( $key ); ?>"><strong><?php echo esc_html( $label ); ?></strong></label><br>
			<select id="zola-header-<?php echo esc_attr( $key ); ?>" name="zola_header_<?php echo esc_attr( $key ); ?>" class="widefat">
				<?php foreach ( $choices[ $key ] as $choice => $choice_label ) : ?>
					<option value="<?php echo esc_attr( $choice ); ?>"<?php selected( $value[ $key ], $choice ); ?>><?php echo esc_html( $choice_label ); ?></option>
				<?php endforeach; ?>
			</select>
		</p>
		<?php
	endforeach;
	?>
	<p class="description"><?php esc_html_e( 'A transparent header lies over the first section until the visitor scrolls: give that section a background, or a picture. The header’s layout stays as set in the Header Builder.', 'zola' ); ?></p>
	<?php
}

/**
 * Keep a post's choice. Only non-empty values are stored.
 *
 * @param int    $post_id The post.
 * @param string $style   '', overlay or solid.
 * @param string $text    '', light or dark.
 */
function zola_page_header_store( int $post_id, string $style, string $text ): void {
	$choices = zola_page_header_choices();
	foreach ( array( 'style' => $style, 'text' => $text ) as $key => $chosen ) {
		if ( '' !== $chosen && isset( $choices[ $key ][ $chosen ] ) ) {
			update_post_meta( $post_id, '_zola_header_' . $key, $chosen );
		} else {
			delete_post_meta( $post_id, '_zola_header_' . $key );
		}
	}
}

/** Save the box. */
function zola_page_header_save( int $post_id ): void {
	if ( ! isset( $_POST['zola_page_header_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['zola_page_header_nonce'] ) ), 'zola_page_header' ) ) {
		return;
	}
	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	zola_page_header_store(
		$post_id,
		isset( $_POST['zola_header_style'] ) ? sanitize_key( wp_unslash( $_POST['zola_header_style'] ) ) : '',
		isset( $_POST['zola_header_text'] ) ? sanitize_key( wp_unslash( $_POST['zola_header_text'] ) ) : ''
	);
}
add_action( 'save_post', 'zola_page_header_save' );
