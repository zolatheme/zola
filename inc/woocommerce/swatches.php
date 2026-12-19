<?php
/**
 * Swatches: the choices of a product (a colour, a size) as buttons instead of
 * a drop-down list. A value of a shop attribute (Products > Attributes) can
 * have a colour or a picture; the product page then shows those, and the
 * product lists show the colours under each product. The shop's own select
 * stays in the page, hidden, so its variation script keeps working, and the
 * page still works without the theme's script.
 *
 * Customizer > WooCommerce > zola_swatches: "off", "colors" (only attributes
 * whose values have a colour or picture; the default) or "all" (every other
 * choice as text buttons).
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** How choices are shown: off, colors or all. */
function zola_swatches_mode(): string {
	$mode = (string) get_theme_mod( 'zola_swatches', 'colors' );
	return in_array( $mode, array( 'off', 'all' ), true ) ? $mode : 'colors';
}

/** A colour kept for a value of a shop attribute, or ''. */
function zola_swatch_color( int $term_id ): string {
	return (string) sanitize_hex_color( (string) get_term_meta( $term_id, 'zola_swatch_color', true ) );
}

/** A picture kept for a value of a shop attribute, or 0. */
function zola_swatch_image( int $term_id ): int {
	$id = absint( get_term_meta( $term_id, 'zola_swatch_image', true ) );
	return $id && wp_attachment_is_image( $id ) ? $id : 0;
}

/**
 * The swatches of one attribute of a product: each value with its label and
 * its colour or picture, in the shop's order, and the kind they make together
 * ("color" when any value has a colour or picture, else "label").
 *
 * @param WC_Product $product   The product.
 * @param string     $attribute The attribute ("pa_color", or a name typed on the product).
 * @param array      $options   The values offered (slugs for shop attributes, names otherwise).
 * @return array{kind: string, items: array<int, array{value: string, label: string, color: string, image: int}>}
 */
function zola_swatch_items( WC_Product $product, string $attribute, array $options ): array {
	$items = array();
	$kind  = 'label';
	if ( taxonomy_exists( $attribute ) ) {
		foreach ( wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) ) as $term ) {
			if ( ! in_array( $term->slug, $options, true ) ) {
				continue;
			}
			$color = zola_swatch_color( $term->term_id );
			$image = zola_swatch_image( $term->term_id );
			if ( $color || $image ) {
				$kind = 'color';
			}
			$items[] = array( 'value' => $term->slug, 'label' => $term->name, 'color' => $color, 'image' => $image );
		}
	} else {
		foreach ( $options as $option ) {
			$items[] = array( 'value' => (string) $option, 'label' => (string) $option, 'color' => '', 'image' => 0 );
		}
	}
	return array( 'kind' => $kind, 'items' => $items );
}

/** Load the swatches' script once. */
function zola_swatches_use(): void {
	if ( wp_script_is( 'zola-swatches' ) ) {
		return;
	}
	$file = '/assets/js/extensions/swatches.js';
	wp_enqueue_script( 'zola-swatches', ZOLA_URI . $file, array(), (string) filemtime( ZOLA_DIR . $file ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
}

/** One swatch's look: a colour, a picture or its label. */
function zola_swatch_face( array $item ): string {
	if ( $item['image'] ) {
		return wp_get_attachment_image( $item['image'], 'thumbnail', false, array( 'class' => 'zola-swatch__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '40px' ) );
	}
	if ( $item['color'] ) {
		return '<span class="zola-swatch__color" style="--zola-swatch:' . esc_attr( $item['color'] ) . '"></span>';
	}
	return '<span class="zola-swatch__label">' . esc_html( $item['label'] ) . '</span>';
}

/**
 * The swatches beside the shop's select on the product page.
 *
 * @param string $html The select.
 * @param array  $args What the shop drew it from: options, attribute, product, selected, id.
 */
function zola_swatches_dropdown( string $html, array $args ): string {
	$product = $args['product'] ?? null;
	if ( 'off' === zola_swatches_mode() || ! $product instanceof WC_Product || empty( $args['options'] ) || is_admin() ) {
		return $html;
	}
	$attribute = (string) $args['attribute'];
	$set       = zola_swatch_items( $product, $attribute, array_map( 'strval', (array) $args['options'] ) );
	if ( ! $set['items'] || ( 'label' === $set['kind'] && 'all' !== zola_swatches_mode() ) ) {
		return $html;
	}
	$select   = (string) ( $args['id'] ?? '' ) ?: sanitize_title( $attribute );
	$selected = (string) ( $args['selected'] ?? '' );
	$buttons  = '';
	foreach ( $set['items'] as $index => $item ) {
		$on       = $selected === $item['value'];
		$buttons .= sprintf(
			'<button type="button" class="zola-swatch" role="radio" aria-checked="%1$s" tabindex="%2$s" data-value="%3$s" title="%4$s">%5$s%6$s</button>',
			$on ? 'true' : 'false',
			( $on || ( '' === $selected && 0 === $index ) ) ? '0' : '-1',
			esc_attr( $item['value'] ),
			esc_attr( $item['label'] ),
			zola_swatch_face( $item ),
			'label' === $set['kind'] ? '' : '<span class="screen-reader-text">' . esc_html( $item['label'] ) . '</span>'
		);
	}
	zola_swatches_use();
	// The select stays for the shop's script and for visitors without ours; the buttons stand in for it.
	$html = preg_replace( '/<select\b/', '<select data-zola-swatched="1"', $html, 1 );
	return $html . sprintf(
		'<div class="zola-swatches zola-swatches--%1$s" role="radiogroup" aria-label="%2$s" data-for="%3$s" hidden>%4$s</div>',
		esc_attr( $set['kind'] ),
		esc_attr( wc_attribute_label( $attribute, $product ) ),
		esc_attr( $select ),
		$buttons
	);
}
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', 'zola_swatches_dropdown', 20, 2 );

/* ---------- in product lists ---------- */

/**
 * The colours of a product with choices, under it in a list: each a link to
 * the product with that colour chosen, which shows that choice's picture while
 * pointed at. The first attribute with colours or pictures is used.
 */
function zola_swatches_in_list(): void {
	global $product;
	if ( 'off' === zola_swatches_mode() || ! get_theme_mod( 'zola_swatches_in_lists', true ) || ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) ) {
		return;
	}
	echo zola_swatches_list_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
}
add_action( 'woocommerce_after_shop_loop_item', 'zola_swatches_in_list', 6 );

/** The colours of a product with choices, as links, or ''. At most six, then "+N". */
function zola_swatches_list_html( WC_Product_Variable $product ): string {
	foreach ( $product->get_variation_attributes() as $attribute => $options ) {
		if ( ! taxonomy_exists( (string) $attribute ) ) {
			continue;
		}
		$set = zola_swatch_items( $product, (string) $attribute, array_map( 'strval', (array) $options ) );
		if ( 'color' !== $set['kind'] ) {
			continue;
		}
		$pictures = zola_swatch_variation_images( $product, (string) $attribute );
		$links    = '';
		$shown    = array_slice( $set['items'], 0, 6 );
		foreach ( $shown as $item ) {
			$url   = add_query_arg( 'attribute_' . $attribute, rawurlencode( $item['value'] ), $product->get_permalink() );
			$image = $pictures[ $item['value'] ] ?? 0;
			$swap  = $image ? wp_get_attachment_image_src( $image, 'woocommerce_thumbnail' ) : false;
			$links .= sprintf(
				'<a class="zola-swatch" href="%1$s" title="%2$s"%3$s>%4$s<span class="screen-reader-text">%5$s</span></a>',
				esc_url( $url ),
				esc_attr( $item['label'] ),
				$swap ? ' data-image="' . esc_url( $swap[0] ) . '" data-srcset="' . esc_attr( (string) wp_get_attachment_image_srcset( $image, 'woocommerce_thumbnail' ) ) . '"' : '',
				zola_swatch_face( $item ),
				/* translators: 1: product name, 2: a choice such as a colour. */
				esc_html( sprintf( __( '%1$s in %2$s', 'zola' ), $product->get_name(), $item['label'] ) )
			);
		}
		$more = count( $set['items'] ) - count( $shown );
		if ( $more > 0 ) {
			/* translators: %d: how many more colours there are. */
			$links .= '<a class="zola-swatches__more" href="' . esc_url( $product->get_permalink() ) . '" aria-label="' . esc_attr( sprintf( _n( '%d more choice', '%d more choices', $more, 'zola' ), $more ) ) . '">+' . absint( $more ) . '</a>';
		}
		zola_swatches_use();
		return '<div class="zola-swatches zola-swatches--color zola-swatches--list">' . $links . '</div>';
	}
	return '';
}

/**
 * The picture of the first choice of a product for each value of an attribute.
 *
 * @return array<string, int> value => attachment id
 */
function zola_swatch_variation_images( WC_Product_Variable $product, string $attribute ): array {
	$images = array();
	foreach ( $product->get_children() as $child ) {
		$variation = wc_get_product( $child );
		if ( ! $variation || ! $variation->get_image_id() || 'publish' !== $variation->get_status() ) {
			continue;
		}
		$value = (string) ( $variation->get_attributes()[ $attribute ] ?? '' );
		if ( '' !== $value && ! isset( $images[ $value ] ) ) {
			$images[ $value ] = (int) $variation->get_image_id();
		}
	}
	return $images;
}

/* ---------- the colour or picture of a value, in the dashboard ---------- */

/** Add the fields to every shop attribute's values. */
function zola_swatch_term_fields(): void {
	foreach ( wc_get_attribute_taxonomy_names() as $taxonomy ) {
		add_action( $taxonomy . '_add_form_fields', 'zola_swatch_add_fields' );
		add_action( $taxonomy . '_edit_form_fields', 'zola_swatch_edit_fields' );
		add_action( 'created_' . $taxonomy, 'zola_swatch_save_fields' );
		add_action( 'edited_' . $taxonomy, 'zola_swatch_save_fields' );
	}
}
add_action( 'admin_init', 'zola_swatch_term_fields' );

/** The fields' inputs. */
function zola_swatch_inputs( int $term_id = 0 ): string {
	$color = $term_id ? zola_swatch_color( $term_id ) : '';
	$image = $term_id ? zola_swatch_image( $term_id ) : 0;
	$thumb = $image ? wp_get_attachment_image( $image, 'thumbnail', false, array( 'style' => 'width:40px;height:40px;object-fit:cover;vertical-align:middle;margin-inline-end:8px' ) ) : '';
	return wp_nonce_field( 'zola_swatch', 'zola_swatch_nonce', true, false )
		. '<p><label for="zola-swatch-color">' . esc_html__( 'Swatch colour', 'zola' ) . '</label><br><input type="text" id="zola-swatch-color" name="zola_swatch_color" value="' . esc_attr( $color ) . '" class="zola-swatch-color" data-default-color=""></p>'
		. '<p><label for="zola-swatch-image">' . esc_html__( 'Swatch picture', 'zola' ) . '</label><br><span class="zola-swatch-thumb">' . $thumb . '</span><input type="hidden" id="zola-swatch-image" name="zola_swatch_image" value="' . esc_attr( (string) ( $image ?: '' ) ) . '"> <button type="button" class="button zola-swatch-pick">' . esc_html__( 'Choose a picture', 'zola' ) . '</button> <button type="button" class="button-link zola-swatch-clear">' . esc_html__( 'Remove', 'zola' ) . '</button></p>'
		. '<p class="description">' . esc_html__( 'Shown as a swatch on product pages and in product lists. A picture is used before the colour.', 'zola' ) . '</p>';
}

/** On the Add new screen. */
function zola_swatch_add_fields(): void {
	zola_swatch_admin_assets();
	echo '<div class="form-field">' . zola_swatch_inputs() . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
}

/**
 * On the Edit screen.
 *
 * @param WP_Term $term The value edited.
 */
function zola_swatch_edit_fields( WP_Term $term ): void {
	zola_swatch_admin_assets();
	echo '<tr class="form-field"><th scope="row">' . esc_html__( 'Swatch', 'zola' ) . '</th><td>' . zola_swatch_inputs( (int) $term->term_id ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
}

/** The colour picker and the media library for the fields. */
function zola_swatch_admin_assets(): void {
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	$file = '/assets/js/admin/swatches.js';
	wp_enqueue_script( 'zola-swatches-admin', ZOLA_URI . $file, array( 'jquery', 'wp-color-picker' ), (string) filemtime( ZOLA_DIR . $file ), true );
	wp_localize_script( 'zola-swatches-admin', 'zolaSwatchesAdmin', array( 'title' => __( 'Choose a swatch picture', 'zola' ), 'button' => __( 'Use this picture', 'zola' ) ) );
}

/**
 * Keep the colour and the picture.
 *
 * @param int $term_id The value saved.
 */
function zola_swatch_save_fields( int $term_id ): void {
	if ( ! isset( $_POST['zola_swatch_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['zola_swatch_nonce'] ) ), 'zola_swatch' ) || ! current_user_can( 'manage_product_terms' ) ) {
		return;
	}
	$color = sanitize_hex_color( sanitize_text_field( wp_unslash( $_POST['zola_swatch_color'] ?? '' ) ) );
	$image = absint( $_POST['zola_swatch_image'] ?? 0 );
	if ( $color ) {
		update_term_meta( $term_id, 'zola_swatch_color', $color );
	} else {
		delete_term_meta( $term_id, 'zola_swatch_color' );
	}
	if ( $image && wp_attachment_is_image( $image ) ) {
		update_term_meta( $term_id, 'zola_swatch_image', $image );
	} else {
		delete_term_meta( $term_id, 'zola_swatch_image' );
	}
}

/* ---------- settings ---------- */

/**
 * Customizer > WooCommerce.
 *
 * @param WP_Customize_Manager $wp_customize The Customizer.
 */
function zola_swatches_customize( WP_Customize_Manager $wp_customize ): void {
	zola_add_customizer_control( $wp_customize, 'zola_shop', 'zola_swatches', array(
		'label'       => esc_html__( 'Product choices as swatches', 'zola' ),
		'description' => esc_html__( 'Give a value of an attribute a colour or a picture in Products > Attributes.', 'zola' ),
		'type'        => 'select',
		'default'     => 'colors',
		'sanitize'    => static fn( $value ): string => in_array( $value, array( 'off', 'all' ), true ) ? $value : 'colors',
		'choices'     => array(
			'colors' => esc_html__( 'Colours and pictures as swatches, the rest as lists', 'zola' ),
			'all'    => esc_html__( 'Every choice as swatches or buttons', 'zola' ),
			'off'    => esc_html__( 'Drop-down lists only', 'zola' ),
		),
	) );
	zola_add_customizer_control( $wp_customize, 'zola_shop', 'zola_swatches_in_lists', array(
		'label'    => esc_html__( 'Show the colours under products in lists', 'zola' ),
		'type'     => 'checkbox',
		'default'  => true,
		'sanitize' => 'wp_validate_boolean',
	) );
}
add_action( 'customize_register', 'zola_swatches_customize', 25 );
