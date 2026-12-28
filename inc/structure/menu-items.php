<?php
/**
 * What an item of a menu can have beside its link: a tag such as "New" or
 * "Sale", an icon, and, at the top level, a mega menu: a saved Block, built in
 * Zola Builder, that opens as a wide panel instead of a short list.
 *
 * Set per item in Appearance > Menus, or from the options of a Navigation
 * element in the builder, and kept in the item's own meta, so every place that
 * shows the menu shows the same. The panel opens like any submenu (pointing,
 * its button, the keyboard) and, on phones, folds into the menu like one.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The meta an item's extras are kept in: name => meta key. */
const ZOLA_MENU_ITEM_META = array(
	'tag'   => '_zola_menu_tag',
	'color' => '_zola_menu_tag_color',
	'icon'  => '_zola_menu_icon',
	'mega'  => '_zola_mega_block',
	'width' => '_zola_mega_width',
);

/** How wide a mega menu opens. */
function zola_mega_widths(): array {
	return array(
		''    => __( 'As wide as the header', 'zola' ),
		'fit' => __( 'As wide as what is in it', 'zola' ),
	);
}

/**
 * An item's extras as they are stored: tag, color, icon, mega (a Block) and width.
 *
 * @return array{tag: string, color: string, icon: string, mega: int, width: string}
 */
function zola_menu_item_extras( int $item_id ): array {
	$extras         = array_map( static fn( string $key ): string => (string) get_post_meta( $item_id, $key, true ), ZOLA_MENU_ITEM_META );
	$extras['mega'] = absint( $extras['mega'] );
	return $extras;
}

/**
 * Keep an item's extras, cleaned. Only the ones named are touched, and an empty one is removed.
 *
 * @param int   $item_id The item.
 * @param array $extras  Any of tag, color, icon, mega and width.
 */
function zola_menu_item_store( int $item_id, array $extras ): void {
	$clean = array(
		'tag'   => static fn( $value ): string => mb_substr( sanitize_text_field( (string) $value ), 0, 30 ),
		'color' => static fn( $value ): string => zola_builder_sanitize_color( (string) $value ),
		'icon'  => static fn( $value ): string => zola_icon_exists( (string) $value ) ? (string) $value : '',
		'mega'  => static fn( $value ): string => 'wp_block' === get_post_type( absint( $value ) ) ? (string) absint( $value ) : '',
		'width' => static fn( $value ): string => isset( zola_mega_widths()[ $value ] ) ? (string) $value : '',
	);
	foreach ( array_intersect_key( $clean, $extras ) as $name => $cleaner ) {
		$value = $cleaner( $extras[ $name ] );
		if ( '' === $value ) {
			delete_post_meta( $item_id, ZOLA_MENU_ITEM_META[ $name ] );
		} else {
			update_post_meta( $item_id, ZOLA_MENU_ITEM_META[ $name ], $value );
		}
	}
}

/** Whether a mega menu's panel is being made: a menu inside it opens none, or it could hold itself. */
function &zola_mega_open(): bool {
	static $open = false;
	return $open;
}

/** The saved Block a menu item opens as a mega menu, in the visitor's language, or 0. A draft counts as none. */
function zola_mega_block( int $item_id ): int {
	$block = zola_mega_open() ? 0 : zola_menu_item_extras( $item_id )['mega'];
	$block = $block ? zola_get_translated_post_id( $block ) : 0;
	return $block && 'wp_block' === get_post_type( $block ) && 'publish' === get_post_status( $block ) ? $block : 0;
}

/** Whether a menu item opens this Block, or one it is a translation of, as its mega menu. */
function zola_mega_is_one( int $block ): bool {
	$ids = function_exists( 'pll_get_post_translations' ) ? array_values( array_map( 'intval', (array) pll_get_post_translations( $block ) ) ) : array();
	return (bool) get_posts( array(
		'post_type'   => 'nav_menu_item',
		'post_status' => 'any',
		'numberposts' => 1,
		'fields'      => 'ids',
		'lang'        => '',
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Asked once, when the editor opens.
		'meta_query'  => array( array( 'key' => ZOLA_MENU_ITEM_META['mega'], 'value' => array_merge( array( $block ), $ids ), 'compare' => 'IN' ) ),
	) );
}

/** A mega menu's panel: the Block, in the class of the menu it opens from. */
function zola_mega_html( int $block, string $class ): string {
	$open = &zola_mega_open();
	$open = true;
	$html = do_blocks( '<!-- wp:block {"ref":' . $block . '} /-->' );
	$open = false;
	return '<div class="' . esc_attr( $class ) . '"><div class="zola-mega__inner entry-content entry-content--builder">' . $html . '</div></div>';
}

/** The tag beside an item's words, or nothing. The text on it reads on its color. */
function zola_menu_tag_html( array $extras ): string {
	if ( '' === $extras['tag'] ) {
		return '';
	}
	$style = '' === $extras['color'] ? '' : zola_builder_style( array(
		'background-color' => zola_builder_color( $extras['color'] ),
		'color'            => zola_builder_letters_on( $extras['color'] ),
	) );
	return ' <span class="zola-menu-tag"' . zola_builder_style_attr( $style ) . '>' . esc_html( $extras['tag'] ) . '</span>';
}

/**
 * Put an item's icon and tag around its words, wherever WordPress prints a menu.
 *
 * @param string  $title The item's words.
 * @param WP_Post $item  The item.
 */
function zola_menu_item_title( string $title, $item ): string {
	if ( is_admin() || ! $item instanceof WP_Post ) {
		return $title;
	}
	$extras = zola_menu_item_extras( (int) $item->ID );
	return ( '' === $extras['icon'] ? '' : zola_icon( $extras['icon'], array( 'class' => 'zola-menu-icon' ) ) ) . $title . zola_menu_tag_html( $extras );
}
add_filter( 'nav_menu_item_title', 'zola_menu_item_title', 10, 2 );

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
		if ( 'fit' === zola_menu_item_extras( (int) $item->ID )['width'] ) {
			$classes[] = 'zola-mega-item--fit';
		}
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
	return $block ? $output . zola_mega_html( $block, 'zola-mega' ) : $output;
}
add_filter( 'walker_nav_menu_start_el', 'zola_mega_item_output', 10, 4 );

/**
 * The mega menus opened by the top items of a menu, as Blocks.
 *
 * @return array<int, int>
 */
function zola_mega_blocks_of( int $menu ): array {
	// A place can still name a menu that was deleted: WordPress then gives false, not a list.
	$items = $menu ? wp_get_nav_menu_items( $menu ) : false;
	$tops  = array_filter( is_array( $items ) ? $items : array(), static fn( $item ): bool => $item instanceof WP_Post && ! $item->menu_item_parent );
	return array_values( array_filter( array_map( static fn( WP_Post $item ): int => zola_mega_block( (int) $item->ID ), $tops ) ) );
}

/** Load the styles of the elements in the mega menus of some menus, so they are in the head. */
function zola_mega_assets( array $menus ): void {
	$open   = &zola_mega_open();
	$blocks = array_merge( array(), ...array_map( 'zola_mega_blocks_of', array_values( array_unique( array_map( 'absint', $menus ) ) ) ) );
	$was    = $open;
	$open   = true;
	foreach ( array_unique( $blocks ) as $block ) {
		zola_builder_enqueue_used( (string) get_post_field( 'post_content', $block ) );
	}
	$open = $was;
}
add_action( 'wp_enqueue_scripts', static fn() => zola_mega_assets( get_nav_menu_locations() ), 11 );

/* ---------- the fields in Appearance > Menus ---------- */

/** The Blocks a menu item can open, drafts too. */
function zola_mega_choices(): array {
	$choices = array( 0 => __( 'None: a list of the items under it', 'zola' ) );
	foreach ( get_posts( array( 'post_type' => 'wp_block', 'post_status' => array( 'publish', 'draft', 'private' ), 'numberposts' => 200, 'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => false ) ) as $block ) {
		/* translators: %d: the number of a Block without a name. */
		$name                  = '' === $block->post_title ? sprintf( __( 'Block #%d', 'zola' ), $block->ID ) : $block->post_title;
		$choices[ $block->ID ] = 'publish' === $block->post_status ? $name : $name . ' (' . __( 'Draft, not shown yet', 'zola' ) . ')';
	}
	return $choices;
}

/** The layouts a new mega menu can start from: name => title. */
function zola_mega_starts(): array {
	return array_map( static fn( array $design ): string => $design['title'], zola_builder_designs( 'mega' ) );
}

/**
 * The fields of a menu item.
 *
 * @param int     $item_id The item.
 * @param WP_Post $item    The item.
 * @param int     $depth   How deep the item is.
 */
function zola_menu_item_fields( int $item_id, $item, int $depth ): void {
	static $blocks = null, $starts = null;
	$blocks = $blocks ?? zola_mega_choices();
	$starts = $starts ?? zola_mega_starts();
	$extras = zola_menu_item_extras( $item_id );
	$field  = static fn( string $name ): string => 'id="zola-menu-' . esc_attr( $name . '-' . $item_id ) . '" name="zola_menu[' . esc_attr( (string) $item_id ) . '][' . esc_attr( $name ) . ']"';
	$colors = array( '' => __( 'Accent', 'zola' ) );
	foreach ( zola_builder_global_colors() as $name => $color ) {
		$colors[ 'global:' . $name ] = $color['label'];
	}
	// A color of its own, picked in the builder, stays until another is chosen here.
	$colors += array( $extras['color'] => $extras['color'] );
	$options = static function ( array $choices, string $chosen ): void {
		foreach ( $choices as $value => $label ) {
			echo '<option value="' . esc_attr( (string) $value ) . '"' . selected( $chosen, (string) $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
	};
	wp_nonce_field( 'zola_menu_items', 'zola_menu_nonce', false );
	?>
	<p class="field-zola-tag description description-thin">
		<label for="zola-menu-tag-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'Tag beside it, such as New or Sale', 'zola' ); ?><br>
			<input type="text" class="widefat" maxlength="30" <?php echo $field( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?> value="<?php echo esc_attr( $extras['tag'] ); ?>">
		</label>
	</p>
	<p class="field-zola-tag-color description description-thin">
		<label for="zola-menu-color-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'Color of the tag', 'zola' ); ?><br>
			<select class="widefat" <?php echo $field( 'color' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>><?php $options( $colors, $extras['color'] ); ?></select>
		</label>
	</p>
	<p class="field-zola-mega description description-wide">
		<label for="zola-menu-mega-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'Mega menu (top-level items)', 'zola' ); ?><br>
			<select class="widefat" <?php echo $field( 'mega' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>>
				<?php $options( $blocks, (string) $extras['mega'] ); ?>
				<optgroup label="<?php esc_attr_e( 'Make a new one', 'zola' ); ?>"><?php $options( array_combine( array_map( static fn( $name ): string => 'new:' . $name, array_keys( $starts ) ), $starts ), '' ); ?></optgroup>
			</select>
		</label>
		<span class="description">
			<?php esc_html_e( 'A saved Block, built in Zola Builder, shown as a wide panel when this item opens.', 'zola' ); ?>
			<?php if ( $extras['mega'] && zola_builder_user_can_edit( $extras['mega'] ) ) : ?>
				<a href="<?php echo esc_url( zola_builder_launch_url( $extras['mega'] ) ); ?>"><?php esc_html_e( 'Edit with Zola Builder', 'zola' ); ?></a>
			<?php endif; ?>
		</span>
	</p>
	<p class="field-zola-mega-width description description-wide">
		<label for="zola-menu-width-<?php echo esc_attr( (string) $item_id ); ?>"><?php esc_html_e( 'Width of the mega menu', 'zola' ); ?><br>
			<select class="widefat" <?php echo $field( 'width' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>><?php $options( zola_mega_widths(), $extras['width'] ); ?></select>
		</label>
	</p>
	<?php
}
add_action( 'wp_nav_menu_item_custom_fields', 'zola_menu_item_fields', 10, 3 );

/** Make a Block for a mega menu from one of the layouts, as a draft: the item keeps its short list until it is published. */
function zola_mega_make( int $item_id, string $start ): int {
	$designs = zola_builder_designs( 'mega' );
	if ( ! isset( $designs[ $start ] ) || ! zola_builder_user_can_create( 'wp_block' ) ) {
		return 0;
	}
	$item = get_post( $item_id );
	$name = $item ? wp_strip_all_tags( (string) wp_setup_nav_menu_item( $item )->title ) : '';
	/* translators: %s: the words of a menu item. */
	$title = sprintf( __( 'Mega menu: %s', 'zola' ), '' === $name ? '#' . $item_id : $name );
	$id    = zola_builder_create( 'wp_block', $title, zola_builder_design_content( $start ), function_exists( 'pll_default_language' ) ? (string) pll_default_language() : '' );
	return is_wp_error( $id ) ? 0 : $id;
}

/**
 * Keep the fields.
 *
 * @param int $menu_id The menu.
 * @param int $item_id The item.
 */
function zola_menu_item_save( int $menu_id, int $item_id ): void {
	if ( ! isset( $_POST['zola_menu_nonce'], $_POST['zola_menu'][ $item_id ] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['zola_menu_nonce'] ) ), 'zola_menu_items' ) || ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$extras = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['zola_menu'][ $item_id ] ) );
	if ( str_starts_with( $extras['mega'] ?? '', 'new:' ) ) {
		$extras['mega'] = (string) zola_mega_make( $item_id, substr( $extras['mega'], 4 ) );
	}
	zola_menu_item_store( $item_id, $extras );
}
add_action( 'wp_update_nav_menu_item', 'zola_menu_item_save', 10, 2 );
