<?php
/**
 * Mega menu: a top-level item of a menu can open a saved Block, built in Zola
 * Builder, as a wide panel under the header instead of a short list. Chosen
 * per item in Appearance > Menus ("Mega menu"). The panel opens like any
 * submenu (pointing, focus, the toggle button theme.js adds) and, on phones,
 * folds into the menu like one.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The saved Block a menu item opens as a mega menu, or 0. */
function zola_mega_block( int $item_id ): int {
	$block = absint( get_post_meta( $item_id, '_zola_mega_block', true ) );
	if ( ! $block ) {
		return 0;
	}
	$block = zola_get_translated_post_id( $block );
	return 'wp_block' === get_post_type( $block ) && 'publish' === get_post_status( $block ) ? $block : 0;
}

/**
 * Mark an item with a mega menu as one with a submenu.
 *
 * @param array    $classes The item's classes.
 * @param WP_Post  $item    The item.
 * @param stdClass $args    The menu's arguments.
 * @param int      $depth   How deep the item is.
 */
function zola_mega_item_class( array $classes, $item, $args = null, int $depth = 0 ): array {
	if ( 0 === $depth && $item instanceof WP_Post && zola_mega_block( (int) $item->ID ) ) {
		$classes[] = 'menu-item-has-children';
		$classes[] = 'zola-mega-item';
	}
	return array_values( array_unique( $classes ) );
}
add_filter( 'nav_menu_css_class', 'zola_mega_item_class', 10, 4 );

/**
 * Put the Block after the item's link.
 *
 * @param string   $output The item's link.
 * @param WP_Post  $item   The item.
 * @param int      $depth  How deep the item is.
 * @param stdClass $args   The menu's arguments.
 */
function zola_mega_item_output( string $output, $item, int $depth = 0, $args = null ): string {
	if ( 0 !== $depth || ! $item instanceof WP_Post || is_admin() ) {
		return $output;
	}
	$block = zola_mega_block( (int) $item->ID );
	if ( ! $block ) {
		return $output;
	}
	$html = do_blocks( '<!-- wp:block {"ref":' . $block . '} /-->' );
	return $output . '<div class="zola-mega"><div class="zola-mega__inner entry-content entry-content--builder">' . $html . '</div></div>';
}
add_filter( 'walker_nav_menu_start_el', 'zola_mega_item_output', 10, 4 );

/** Load the styles of the elements in the mega menus of the menus a page prints, so they are in the head. */
function zola_mega_assets(): void {
	foreach ( array_unique( array_filter( array_map( 'intval', get_nav_menu_locations() ), static fn( int $id ): bool => $id > 0 ) ) as $menu ) {
		// A place can still name a menu that was deleted: WordPress then gives false, not a list.
		$items = wp_get_nav_menu_items( $menu );
		if ( ! is_array( $items ) ) {
			continue;
		}
		foreach ( $items as $item ) {
			if ( ! $item instanceof WP_Post || $item->menu_item_parent ) {
				continue;
			}
			if ( $block = zola_mega_block( (int) $item->ID ) ) { // phpcs:ignore Generic.CodeAnalysis.AssignmentInCondition.Found
				zola_builder_enqueue_used( (string) get_post_field( 'post_content', $block ) );
			}
		}
	}
}
add_action( 'wp_enqueue_scripts', 'zola_mega_assets', 11 );

/* ---------- the field in Appearance > Menus ---------- */

/**
 * The "Mega menu" field of a menu item.
 *
 * @param int     $item_id The item.
 * @param WP_Post $item    The item.
 * @param int     $depth   How deep the item is.
 */
function zola_mega_field( int $item_id, $item, int $depth ): void {
	$chosen  = absint( get_post_meta( $item_id, '_zola_mega_block', true ) );
	$choices = zola_footer_block_choices();
	$choices[0] = __( 'None: a list of the items under it', 'zola' );
	wp_nonce_field( 'zola_mega', 'zola_mega_nonce', false );
	?>
	<p class="field-zola-mega description description-wide">
		<label for="zola-mega-<?php echo esc_attr( (string) $item_id ); ?>">
			<?php esc_html_e( 'Mega menu (top-level items)', 'zola' ); ?><br>
			<select id="zola-mega-<?php echo esc_attr( (string) $item_id ); ?>" class="widefat" name="zola_mega_block[<?php echo esc_attr( (string) $item_id ); ?>]">
				<?php foreach ( $choices as $id => $label ) : ?>
					<option value="<?php echo esc_attr( (string) $id ); ?>"<?php selected( $chosen, (int) $id ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<span class="description"><?php esc_html_e( 'A saved Block, built in Zola Builder, shown as a wide panel when this item opens.', 'zola' ); ?></span>
	</p>
	<?php
}
add_action( 'wp_nav_menu_item_custom_fields', 'zola_mega_field', 10, 3 );

/**
 * Keep the choice.
 *
 * @param int $menu_id The menu.
 * @param int $item_id The item.
 */
function zola_mega_save( int $menu_id, int $item_id ): void {
	if ( ! isset( $_POST['zola_mega_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['zola_mega_nonce'] ) ), 'zola_mega' ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$chosen = isset( $_POST['zola_mega_block'][ $item_id ] ) ? absint( wp_unslash( $_POST['zola_mega_block'][ $item_id ] ) ) : 0;
	if ( $chosen && 'wp_block' === get_post_type( $chosen ) ) {
		update_post_meta( $item_id, '_zola_mega_block', $chosen );
	} else {
		delete_post_meta( $item_id, '_zola_mega_block' );
	}
}
add_action( 'wp_update_nav_menu_item', 'zola_mega_save', 10, 2 );
