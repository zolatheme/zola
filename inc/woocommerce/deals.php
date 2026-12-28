<?php
/**
 * Automatic discounts, set in Zola > Shop rules (inc/woocommerce/rules.php):
 *
 * - sale:  products cost less while the rule runs, everywhere the shop shows a price.
 * - tiers: a product costs less each when more are bought. A product can also have
 *          tiers of its own (Product data > General), which come before any rule.
 * - gift:  buy so many, or spend so much, and get some free or for less.
 *
 * What a visitor pays is always worked out here from the shop's own prices:
 * a sale through the shop's price filters, the other two on the lines of the
 * cart each time its totals are worked out. zola_deal_work_out() does the
 * sums for the cart and for the examples in the dashboard alike.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- a rule's own parts ---------- */

/** The parts of a discount rule that belong to its type. */
function zola_deal_clean( array $sent ): array {
	$type = in_array( $sent['type'] ?? '', array( 'sale', 'tiers', 'gift' ), true ) ? $sent['type'] : 'sale';
	$rule = array(
		'type'      => $type,
		'text'      => mb_substr( sanitize_text_field( is_string( $sent['text'] ?? null ) ? $sent['text'] : '' ), 0, 160 ),
		'skip_sale' => ! empty( $sent['skip_sale'] ),
	);
	if ( 'sale' === $type ) {
		return $rule + array( 'off' => zola_deal_clean_off( $sent['off'] ?? array() ) );
	}
	$rule += array( 'show' => ! empty( $sent['show'] ), 'combine' => ! empty( $sent['combine'] ) );
	if ( 'tiers' === $type ) {
		return $rule + array( 'tiers' => zola_deal_clean_tiers( is_array( $sent['tiers'] ?? null ) ? $sent['tiers'] : array() ), 'together' => ! empty( $sent['together'] ) );
	}
	$buy     = is_array( $sent['buy'] ?? null ) ? $sent['buy'] : array();
	$get     = is_array( $sent['get'] ?? null ) ? $sent['get'] : array();
	$spend   = 'spend' === ( $buy['by'] ?? '' );
	$product = absint( $get['product'] ?? 0 );
	$named   = isset( $get['of'] ) ? 'product' === $get['of'] : (bool) $product;
	$product = $named ? $product : 0;
	$off     = zola_deal_clean_off( $sent['off'] ?? array() );
	return $rule + array(
		'buy'    => array( 'by' => $spend ? 'spend' : 'count', 'amount' => $spend ? max( 1, round( (float) ( $buy['amount'] ?? 0 ), 2 ) ) : max( 1, min( 999, absint( $buy['amount'] ?? 1 ) ) ) ),
		'get'    => array(
			'count'   => max( 1, min( 99, absint( $get['count'] ?? 1 ) ) ),
			'of'      => $named ? 'product' : 'cheapest',
			'product' => $product,
			// Only what is free is ever put in the cart for the visitor.
			'auto'    => $named && ! empty( $get['auto'] ) && zola_deal_is_free( $off ),
		),
		'off'    => $off,
		'repeat' => ! empty( $sent['repeat'] ),
		'max'    => max( 0, min( 999, absint( $sent['max'] ?? 0 ) ) ),
	);
}

/** Whether a rule says all it needs: one that gives a product has to name it. */
function zola_deal_complete( array $rule ): bool {
	return 'gift' !== $rule['type'] || 'product' !== $rule['get']['of'] || $rule['get']['product'];
}

/** What is taken off a price: percent or amount off, or the price it becomes. */
function zola_deal_clean_off( mixed $sent ): array {
	$sent  = is_array( $sent ) ? $sent : array();
	$type  = in_array( $sent['type'] ?? '', array( 'percent', 'amount', 'price' ), true ) ? $sent['type'] : 'percent';
	$value = is_numeric( $sent['value'] ?? null ) ? round( max( 0, (float) $sent['value'] ), 2 ) : 0.0;
	return array( 'type' => $type, 'value' => 'percent' === $type ? min( 100.0, $value ) : $value );
}

/** Keep only sensible tiers, one for each number of pieces from 2 to 999, the smallest first. */
function zola_deal_clean_tiers( array $tiers ): array {
	$clean = array();
	foreach ( $tiers as $tier ) {
		$from = is_array( $tier ) ? absint( $tier['from'] ?? 0 ) : 0;
		$off  = zola_deal_clean_off( $tier );
		if ( $from >= 2 && $from <= 999 && ( $off['value'] > 0 || 'price' === $off['type'] ) ) {
			$clean[ $from ] = array( 'from' => $from ) + $off;
		}
	}
	ksort( $clean );
	return array_values( $clean );
}

/* ---------- prices and words ---------- */

/** A price with something taken off. */
function zola_deal_price( float $price, array $off ): float {
	$less = match ( $off['type'] ) {
		'percent' => $price * ( 1 - $off['value'] / 100 ),
		'amount'  => $price - $off['value'],
		default   => $off['value'],
	};
	return max( 0.0, min( $price, $less ) );
}

/** Whether nothing is left to pay. */
function zola_deal_is_free( array $off ): bool {
	return 'percent' === $off['type'] && 100.0 === (float) $off['value'] || 'price' === $off['type'] && 0.0 === (float) $off['value'];
}

/** An amount of money as plain text. */
function zola_deal_money( float $amount ): string {
	return html_entity_decode( wp_strip_all_tags( wc_price( $amount, 0.0 === fmod( $amount, 1.0 ) ? array( 'decimals' => 0 ) : array() ) ), ENT_QUOTES, 'UTF-8' );
}

/** What is taken off, in words: "10% off", "฿50 off", "฿199 each". */
function zola_deal_off_words( array $off ): string {
	if ( 'price' === $off['type'] ) {
		/* translators: %s: a price. */
		return sprintf( __( '%s each', 'zola' ), zola_deal_money( (float) $off['value'] ) );
	}
	/* translators: %s: a percentage or an amount of money. */
	return sprintf( __( '%s off', 'zola' ), 'percent' === $off['type'] ? wc_format_localized_decimal( $off['value'] ) . '%' : zola_deal_money( (float) $off['value'] ) );
}

/** What a tier saves on one piece of a product, in words. */
function zola_deal_saving_words( WC_Product $product, array $tier ): string {
	if ( 'price' !== $tier['type'] ) {
		return zola_deal_off_words( $tier );
	}
	return zola_deal_off_words( array( 'type' => 'amount', 'value' => zola_deal_display_price( $product ) - zola_deal_display_price( $product, $tier ) ) );
}

/** A rule in words, as customers read it: the owner's own, or what it does. */
function zola_deal_words( array $rule ): string {
	if ( '' !== $rule['text'] ) {
		return $rule['text'];
	}
	if ( 'sale' === $rule['type'] ) {
		return zola_deal_off_words( $rule['off'] );
	}
	if ( 'tiers' === $rule['type'] ) {
		return __( 'Buy more, save more', 'zola' );
	}
	$gift = $rule['get']['product'] ? wc_get_product( $rule['get']['product'] ) : null;
	$what = number_format_i18n( $rule['get']['count'] );
	if ( 'product' === $rule['get']['of'] ) {
		$name = $gift ? wp_strip_all_tags( $gift->get_name() ) : __( 'a product', 'zola' );
		/* translators: 1: how many, 2: a product's name. */
		$what = $rule['get']['count'] > 1 ? sprintf( __( '%1$s × %2$s', 'zola' ), $what, $name ) : $name;
	}
	$what = zola_deal_is_free( $rule['off'] )
		/* translators: %s: how many, or a product's name. */
		? sprintf( __( '%s free', 'zola' ), $what )
		/* translators: 1: how many, or a product's name, 2: what is taken off, such as "50% off". */
		: sprintf( __( '%1$s at %2$s', 'zola' ), $what, zola_deal_off_words( $rule['off'] ) );
	return 'spend' === $rule['buy']['by']
		/* translators: 1: an amount of money, 2: what the customer gets, such as "1 free". */
		? sprintf( __( 'Spend %1$s, get %2$s', 'zola' ), zola_deal_money( (float) $rule['buy']['amount'] ), $what )
		/* translators: 1: how many, 2: what the customer gets, such as "1 free". */
		: sprintf( __( 'Buy %1$s, get %2$s', 'zola' ), number_format_i18n( $rule['buy']['amount'] ), $what );
}

/** The discount rules of one type that run now. */
function zola_deal_rules( string $type ): array {
	return array_values( array_filter( zola_rules_live( 'deals' ), static fn( array $rule ): bool => $type === $rule['type'] && zola_deal_complete( $rule ) ) );
}

/* ---------- a sale ---------- */

/** Whether the shop shows its prices to customers now. The dashboard, where prices are edited, always sees the product's own. */
function zola_deal_in_shop(): bool {
	return ! is_admin() || ( wp_doing_ajax() && ! str_starts_with( (string) wp_get_raw_referer(), admin_url() ) );
}

/** Whether the product has a sale price of its own that runs now. */
function zola_deal_own_sale( WC_Product $product ): bool {
	if ( ! $product->is_type( 'variable' ) ) {
		return $product->is_on_sale( 'edit' );
	}
	foreach ( $product->get_visible_children() as $id ) {
		if ( wc_get_product( $id )?->is_on_sale( 'edit' ) ) {
			return true;
		}
	}
	return false;
}

/**
 * What the best sale running now makes a product cost, or null when none does.
 * It is counted from the regular price.
 *
 * @param WC_Product $product The product, or one choice of it.
 * @param array|null $rules   The sales to ask, else the ones that run now.
 */
function zola_deal_sale_price( WC_Product $product, ?array $rules = null ): ?string {
	$regular = $product->get_regular_price();
	if ( '' === (string) $regular ) {
		return null;
	}
	$best = null;
	foreach ( $rules ?? zola_deal_rules( 'sale' ) as $rule ) {
		if ( zola_rule_fits( $rule, $product ) && ! ( $rule['skip_sale'] && zola_deal_own_sale( $product ) ) ) {
			$price = zola_deal_price( (float) $regular, $rule['off'] );
			$best  = null === $best ? $price : min( $best, $price );
		}
	}
	return null === $best || $best >= (float) $regular ? null : wc_format_decimal( $best, wc_get_price_decimals() );
}

/**
 * The lower of a price and the sale's. What another plugin or a deal below set
 * on a line of the cart is left alone, and so is a product without a price.
 *
 * @param mixed      $price   The price.
 * @param WC_Product $product The product, or one choice of it.
 */
function zola_deal_filter_price( $price, WC_Product $product ) {
	if ( '' === (string) $price || ! zola_deal_rules( 'sale' ) || array_key_exists( 'price', $product->get_changes() ) || ! zola_deal_in_shop() ) {
		return $price;
	}
	if ( $product->is_type( 'variable' ) ) {
		return (string) $product->get_variation_price( 'min' );
	}
	$sale = zola_deal_sale_price( $product );
	return null !== $sale && (float) $sale < (float) $price ? $sale : $price;
}
add_filter( 'woocommerce_product_get_price', 'zola_deal_filter_price', 20, 2 );
add_filter( 'woocommerce_product_variation_get_price', 'zola_deal_filter_price', 20, 2 );
add_filter( 'woocommerce_variation_prices_price', 'zola_deal_filter_price', 20, 2 );

/**
 * The sale price: the lower of the product's own, while it runs, and the sale's.
 *
 * @param mixed      $price   The product's sale price, or ''.
 * @param WC_Product $product The product, or one choice of it.
 */
function zola_deal_filter_sale_price( $price, WC_Product $product ) {
	if ( ! zola_deal_rules( 'sale' ) || ! zola_deal_in_shop() ) {
		return $price;
	}
	$sale = zola_deal_sale_price( $product );
	return null !== $sale && ( '' === (string) $price || (float) $sale < (float) $price || ! $product->is_on_sale( 'edit' ) ) ? $sale : $price;
}
add_filter( 'woocommerce_product_get_sale_price', 'zola_deal_filter_sale_price', 20, 2 );
add_filter( 'woocommerce_product_variation_get_sale_price', 'zola_deal_filter_sale_price', 20, 2 );
add_filter( 'woocommerce_variation_prices_sale_price', 'zola_deal_filter_sale_price', 20, 2 );

/** A product is on sale when a rule says so, whatever the dates of its own sale price. */
function zola_deal_filter_on_sale( bool $on_sale, WC_Product $product ): bool {
	return $on_sale || ( zola_deal_rules( 'sale' ) && zola_deal_in_shop() && null !== zola_deal_sale_price( $product ) );
}
add_filter( 'woocommerce_product_is_on_sale', 'zola_deal_filter_on_sale', 20, 2 );

/** The shop keeps the prices of a product's choices: keep them apart for each set of sales. */
function zola_deal_prices_hash( array $hash ): array {
	$rules = zola_deal_in_shop() ? zola_deal_rules( 'sale' ) : array();
	if ( $rules ) {
		$hash[] = md5( (string) wp_json_encode( $rules ) );
	}
	return $hash;
}
add_filter( 'woocommerce_get_variation_prices_hash', 'zola_deal_prices_hash' );

/** The products on sale: the ones with a sale price of their own and the ones a rule puts on sale. */
function zola_deal_products_on_sale(): array {
	$ids = wc_get_product_ids_on_sale();
	foreach ( zola_deal_rules( 'sale' ) as $rule ) {
		$ids = array_merge( $ids, zola_rule_products( $rule, 200 ) );
	}
	return array_values( array_unique( array_map( 'absint', $ids ) ) );
}

/** The products with an offer or quantity tiers now: of a rule, or tiers of their own. */
function zola_deal_products(): array {
	$ids = get_posts( array( 'post_type' => 'product', 'fields' => 'ids', 'posts_per_page' => 200, 'meta_key' => '_zola_deal_tiers', 'no_found_rows' => true ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- One indexed key.
	foreach ( array_merge( zola_deal_rules( 'tiers' ), zola_deal_rules( 'gift' ) ) as $rule ) {
		$ids = array_merge( $ids, zola_rule_products( $rule, 200 ) );
	}
	return array_values( array_unique( array_map( 'absint', $ids ) ) );
}

/* ---------- quantity tiers ---------- */

/** The tiers typed on the product itself, on one line each: "3 = 10" means 10% off each from 3 pieces. */
function zola_deal_parse_tiers( string $text ): array {
	$tiers = array();
	foreach ( preg_split( '/\R/', $text ) as $line ) {
		if ( preg_match( '/^\s*(\d+)\s*[=:]\s*(\d+(?:[.,]\d+)?)\s*%?\s*$/', $line, $match ) && (float) $match[2] < 100 ) {
			$tiers[] = array( 'from' => $match[1], 'type' => 'percent', 'value' => str_replace( ',', '.', $match[2] ) );
		}
	}
	return zola_deal_clean_tiers( $tiers );
}

/** The tiers a product has of its own; a choice (variation) uses its product's. */
function zola_deal_own_tiers( WC_Product $product ): array {
	$owner = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
	$tiers = $owner ? $owner->get_meta( '_zola_deal_tiers' ) : array();
	if ( ! is_array( $tiers ) || ! $tiers ) {
		return array();
	}
	return zola_deal_clean_tiers( array_map( static fn( int|string $from, mixed $percent ): array => array( 'from' => $from, 'type' => 'percent', 'value' => $percent ), array_keys( $tiers ), $tiers ) );
}

/** The rule that gives a product its tiers, when it has none of its own, or null. */
function zola_deal_tiers_rule( WC_Product $product ): ?array {
	foreach ( zola_deal_rules( 'tiers' ) as $rule ) {
		if ( zola_rule_fits( $rule, $product ) && ! ( $rule['skip_sale'] && $product->is_on_sale() ) ) {
			return $rule;
		}
	}
	return null;
}

/** The tiers a product is sold with: its own, else those of the first rule for it. */
function zola_deal_tiers( WC_Product $product ): array {
	$own = zola_deal_own_tiers( $product );
	return $own ? $own : zola_deal_tiers_rule( $product )['tiers'] ?? array();
}

/** The tier a quantity reaches, or null. */
function zola_deal_reached( array $tiers, int $quantity ): ?array {
	$reached = null;
	foreach ( $tiers as $tier ) {
		$reached = $quantity >= $tier['from'] ? $tier : $reached;
	}
	return $reached;
}

/** The next tier above a quantity, or null at the top. */
function zola_deal_next( array $tiers, int $quantity ): ?array {
	foreach ( $tiers as $tier ) {
		if ( $quantity < $tier['from'] ) {
			return $tier;
		}
	}
	return null;
}

/** The field on the product: Product data > General. */
function zola_deal_product_field(): void {
	global $product_object;
	$tiers = $product_object instanceof WC_Product ? zola_deal_own_tiers( $product_object ) : array();
	echo '<div class="options_group show_if_simple show_if_variable">';
	woocommerce_wp_textarea_input( array(
		'id'          => '_zola_deal_tiers_text',
		'label'       => __( 'Quantity deals', 'zola' ),
		'placeholder' => "3 = 10\n6 = 15",
		'description' => __( 'One per line: how many, then the percent off each. "3 = 10" takes 10 percent off every piece when 3 or more are bought. For many products at once, use Zola > Shop rules.', 'zola' ),
		'desc_tip'    => true,
		'value'       => implode( "\n", array_map( static fn( array $tier ): string => $tier['from'] . ' = ' . wc_format_localized_decimal( $tier['value'] ), $tiers ) ),
		'rows'        => 3,
	) );
	echo '</div>';
}
add_action( 'woocommerce_product_options_pricing', 'zola_deal_product_field' );

/** Save the field with the product. WooCommerce checks the nonce and the right to edit before this runs. */
function zola_deal_save_product( WC_Product $product ): void {
	if ( ! isset( $_POST['_zola_deal_tiers_text'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Checked by WooCommerce before woocommerce_admin_process_product_object.
		return;
	}
	$tiers = zola_deal_parse_tiers( sanitize_textarea_field( wp_unslash( $_POST['_zola_deal_tiers_text'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- As above.
	if ( $tiers ) {
		$product->update_meta_data( '_zola_deal_tiers', array_column( $tiers, 'value', 'from' ) );
	} else {
		$product->delete_meta_data( '_zola_deal_tiers' );
	}
}
add_action( 'woocommerce_admin_process_product_object', 'zola_deal_save_product' );

/* ---------- the sums ---------- */

/**
 * Work out what the lines of a cart cost with the deals.
 *
 * Each line has its product, the product it is a choice of (owner), how many,
 * and what one costs before any deal (base). It gets back with what one costs
 * (price; when only some of a line are free it is their share, and the line is
 * mixed), the words of the deals on it, and whether a deal has taken it: the
 * next deal leaves a taken line alone unless it may be combined with others.
 *
 * @param array $lines Key => product, owner, quantity, base.
 * @param array $rules Quantity tiers and gifts, in their order.
 * @return array{lines: array, gifts: array<string, int>, notes: array} Gifts are how many each rule puts in the cart
 *                                                                     by itself; notes say what applies and what is near.
 */
function zola_deal_work_out( array $lines, array $rules ): array {
	$gifts = array();
	$notes = array();
	foreach ( $lines as $key => $line ) {
		$lines[ $key ] += array( 'price' => (float) $line['base'], 'words' => array(), 'taken' => false, 'mixed' => false, 'own' => zola_deal_own_tiers( $line['product'] ) );
	}

	// A product's own tiers come first and count all its choices together.
	$own = array_filter( $lines, static fn( array $line ): bool => (bool) $line['own'] );
	foreach ( array_unique( array_column( $own, 'owner' ) ) as $owner ) {
		$same  = array_filter( $own, static fn( array $line ): bool => $owner === $line['owner'] );
		$first = reset( $same );
		zola_deal_apply_tiers( $lines, $notes, array_keys( $same ), $first['own'], '', $first['product'] );
	}

	foreach ( $rules as $rule ) {
		$open = array_filter( $lines, static fn( array $line ): bool => ( ! $line['taken'] || $rule['combine'] )
			&& ! ( 'tiers' === $rule['type'] && $line['own'] )
			&& ! ( $rule['skip_sale'] && $line['product']->is_on_sale() )
			&& zola_rule_fits( $rule, $line['product'] ) );
		if ( 'gift' === $rule['type'] ) {
			$gifts[ $rule['id'] ] = zola_deal_apply_gift( $lines, $notes, array_keys( $open ), $rule );
		} elseif ( $rule['together'] ) {
			zola_deal_apply_tiers( $lines, $notes, array_keys( $open ), $rule['tiers'], zola_deal_words( $rule ) );
		} else {
			foreach ( array_unique( array_column( $open, 'owner' ) ) as $owner ) {
				$same = array_filter( $open, static fn( array $line ): bool => $owner === $line['owner'] );
				zola_deal_apply_tiers( $lines, $notes, array_keys( $same ), $rule['tiers'], '' === $rule['text'] ? '' : $rule['text'], reset( $same )['product'] );
			}
		}
	}
	return array( 'lines' => $lines, 'gifts' => array_filter( $gifts ), 'notes' => $notes );
}

/**
 * Tiers for the lines counted together.
 *
 * @param array           $lines   All lines; the ones named are changed.
 * @param array           $notes   What to tell the visitor; added to.
 * @param array           $keys    The lines that count together.
 * @param array           $tiers   The tiers.
 * @param string          $words   The deal in words, or '' to say only what is taken off.
 * @param WC_Product|null $product The product, when the lines are all of one.
 */
function zola_deal_apply_tiers( array &$lines, array &$notes, array $keys, array $tiers, string $words, ?WC_Product $product = null ): void {
	if ( ! $keys || ! $tiers ) {
		return;
	}
	$quantity = (int) array_sum( array_map( static fn( string $key ): float => (float) $lines[ $key ]['quantity'], $keys ) );
	$reached  = zola_deal_reached( $tiers, $quantity );
	$next     = zola_deal_next( $tiers, $quantity );
	if ( $reached ) {
		foreach ( $keys as $key ) {
			$lines[ $key ]['price']   = zola_deal_price( $lines[ $key ]['price'], $reached );
			$lines[ $key ]['words'][] = '' === $words ? zola_deal_off_words( $reached ) : $words;
			$lines[ $key ]['taken']   = true;
		}
	}
	$name = $product ? ( $product->get_parent_id() ? $product->get_title() : $product->get_name() ) : $words;
	$said = array();
	if ( $reached ) {
		/* translators: 1: a product or an offer, 2: what is taken off, such as "10% off". */
		$said[] = sprintf( __( '%1$s: you get %2$s.', 'zola' ), $name, zola_deal_off_words( $reached ) );
	}
	if ( $next ) {
		/* translators: 1: a product or an offer, 2: how many more, 3: what is taken off, such as "10% off". */
		$said[] = sprintf( $reached ? __( 'Add %2$s more to get %3$s.', 'zola' ) : __( '%1$s: add %2$s more to get %3$s.', 'zola' ), $name, number_format_i18n( $next['from'] - $quantity ), zola_deal_off_words( $next ) );
	}
	$notes[] = array( 'text' => implode( ' ', $said ), 'done' => ! $next );
}

/**
 * Buy some, get some. The cheapest of what the visitor buys, or a product
 * named by the rule, becomes free or costs less.
 *
 * One by one, starting with the cheapest, a piece is given while what is left
 * to pay for still earns it: so nobody gets a piece for buying that same piece.
 *
 * @param array $lines All lines; the ones given are changed.
 * @param array $notes What to tell the visitor; added to.
 * @param array $keys  The lines that count.
 * @param array $rule  The rule.
 * @return int How many of the gift go into the cart by themselves.
 */
function zola_deal_apply_gift( array &$lines, array &$notes, array $keys, array $rule ): int {
	$spend  = 'spend' === $rule['buy']['by'];
	$need   = (float) $rule['buy']['amount'];
	$worth  = static fn( string $key ): float => $spend ? $lines[ $key ]['price'] : 1.0;
	$have   = array_sum( array_map( static fn( string $key ): float => $worth( $key ) * (int) $lines[ $key ]['quantity'], $keys ) );
	$counts = array_flip( $keys );
	$gift   = $rule['get']['product'];
	$pool   = $keys;
	if ( ! $keys ) {
		return 0;
	}
	if ( $gift ) {
		$pool = $rule['get']['auto'] ? array() : array_keys( array_filter( $lines, static fn( array $line ): bool => ( ! $line['taken'] || $rule['combine'] ) && array_intersect( array( $line['owner'], $line['product']->get_id() ), zola_with_translations( 'post', array( $gift ) ) ) ) );
	}
	usort( $pool, static fn( string $a, string $b ): int => $lines[ $a ]['price'] <=> $lines[ $b ]['price'] );

	$given = array();
	$total = 0;
	$most  = $rule['max'] ? $rule['max'] : 999;
	$most  = $rule['repeat'] ? $most : min( $most, $rule['get']['count'] );
	$paid  = $have;
	while ( $total < $most ) {
		$earned = ceil( ( $total + 1 ) / $rule['get']['count'] ) * $need;
		if ( $rule['get']['auto'] ) {
			if ( $paid < $earned ) {
				break;
			}
			++$total;
			continue;
		}
		$key = $pool[0] ?? null;
		if ( null === $key ) {
			break;
		}
		$paid -= isset( $counts[ $key ] ) ? $worth( $key ) : 0;
		if ( $paid + 0.00001 < $earned ) {
			break;
		}
		++$total;
		$given[ $key ] = ( $given[ $key ] ?? 0 ) + 1;
		if ( $given[ $key ] >= (int) $lines[ $key ]['quantity'] ) {
			array_shift( $pool );
		}
	}

	$words = zola_deal_words( $rule );
	foreach ( $given as $key => $count ) {
		$price                    = $lines[ $key ]['price'];
		$quantity                 = (int) $lines[ $key ]['quantity'];
		$lines[ $key ]['price']   = ( $price * ( $quantity - $count ) + zola_deal_price( $price, $rule['off'] ) * $count ) / $quantity;
		$lines[ $key ]['words'][] = $words;
		$lines[ $key ]['mixed']   = $lines[ $key ]['mixed'] || $count < $quantity;
	}
	if ( $total ) {
		foreach ( array_unique( array_merge( $keys, array_keys( $given ) ) ) as $key ) {
			$lines[ $key ]['taken'] = true;
		}
		/* translators: %s: an offer, such as "Buy 2, get 1 free". */
		$notes[] = array( 'text' => sprintf( __( 'You got the offer: %s.', 'zola' ), $words ), 'done' => true );
		return $rule['get']['auto'] ? $total : 0;
	}

	// How far it still is: the cheapest piece has to be there as well, on top of what earns it.
	$first   = $gift ? 0.0 : ( $spend ? min( array_map( $worth, $keys ) ) : 1.0 );
	$missing = $need + $first - $have;
	if ( $gift && ! $rule['get']['auto'] && $missing <= 0 ) {
		/* translators: 1: an offer, 2: a product's name. */
		$notes[] = array( 'text' => sprintf( __( '%1$s: put %2$s in your cart to get it.', 'zola' ), $words, (string) wc_get_product( $gift )?->get_name() ), 'done' => false );
	} elseif ( $missing > 0 ) {
		/* translators: 1: an offer, 2: how many more. */
		$notes[] = array( 'text' => $spend ? sprintf( /* translators: 1: an offer, 2: an amount of money. */ __( '%1$s: spend %2$s more.', 'zola' ), $words, zola_deal_money( $missing ) ) : sprintf( __( '%1$s: add %2$s more.', 'zola' ), $words, number_format_i18n( ceil( $missing ) ) ), 'done' => false );
	}
	return 0;
}

/* ---------- the cart ---------- */

/** How many of a product (all its choices together) are in the cart, gifts left out. */
function zola_deal_quantity_in_cart( int $product_id ): int {
	$count = 0;
	foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
		$count += (int) $item['product_id'] === $product_id && empty( $item['zola_gift'] ) ? (int) $item['quantity'] : 0;
	}
	return $count;
}

/** What the deals say about the cart now: a list of text and done. */
function &zola_deal_notes(): array {
	static $notes = array();
	return $notes;
}

/**
 * Work the deals out for the cart, each time its totals are worked out and
 * when it comes back from the visitor's session. A line keeps what it cost
 * before, so working it out twice never takes a discount twice, and a price
 * another plugin has set is what the deal starts from.
 */
function zola_deal_apply_to_cart( WC_Cart $cart ): void {
	$notes =& zola_deal_notes();
	$notes = array();
	if ( ! zola_deal_in_shop() ) {
		return;
	}
	$lines = array();
	foreach ( $cart->get_cart() as $key => $item ) {
		$product = $item['data'] ?? null;
		if ( ! $product instanceof WC_Product || ! empty( $item['zola_gift'] ) || $item['quantity'] <= 0 ) {
			continue;
		}
		$price         = (float) $product->get_price();
		$before        = $item['zola_deal'] ?? null;
		$lines[ $key ] = array( 'product' => $product, 'owner' => (int) $item['product_id'], 'quantity' => $item['quantity'], 'base' => $before && abs( $price - $before['price'] ) < 0.00001 ? $before['base'] : $price );
	}
	$rules = array_values( array_filter( zola_rules_live( 'deals' ), static fn( array $rule ): bool => 'sale' !== $rule['type'] && zola_deal_complete( $rule ) && ( empty( $rule['get']['auto'] ) || zola_deal_gift( $rule ) ) ) );
	$done  = zola_deal_work_out( $lines, $rules );
	$notes = $done['notes'];
	foreach ( $done['lines'] as $key => $line ) {
		$had = ! empty( $cart->cart_contents[ $key ]['zola_deal'] );
		unset( $cart->cart_contents[ $key ]['zola_deal'] );
		if ( $line['words'] ) {
			$line['product']->set_price( $line['price'] );
			$cart->cart_contents[ $key ]['zola_deal'] = array( 'base' => $line['base'], 'price' => (float) $line['product']->get_price(), 'mixed' => $line['mixed'], 'words' => implode( ', ', array_unique( $line['words'] ) ) );
		} elseif ( $had ) {
			$line['product']->set_price( $line['base'] );
		}
	}
	zola_deal_put_gifts( $cart, $rules, $done['gifts'] );
}
add_action( 'woocommerce_before_calculate_totals', 'zola_deal_apply_to_cart', 20 );
add_action( 'woocommerce_cart_loaded_from_session', 'zola_deal_apply_to_cart', 20 );

/** The product a rule puts in the cart, or null when it cannot: sold out, or taken out of the cart by the visitor. */
function zola_deal_gift( array $rule ): ?WC_Product {
	if ( WC()->session && in_array( $rule['id'], (array) WC()->session->get( 'zola_gifts_refused', array() ), true ) ) {
		return null;
	}
	$product = wc_get_product( zola_get_translated_post_id( $rule['get']['product'] ) );
	return $product && ( $product->is_type( 'simple' ) || $product->is_type( 'variation' ) ) && 'publish' === $product->get_status() && $product->is_in_stock() ? $product : null;
}

/** Keep the gifts in the cart as many as were earned: a line of its own for each rule, which costs nothing. */
function zola_deal_put_gifts( WC_Cart $cart, array $rules, array $gifts ): void {
	foreach ( $cart->cart_contents as $key => $item ) {
		if ( ! empty( $item['zola_gift'] ) ) {
			unset( $cart->cart_contents[ $key ] );
		}
	}
	foreach ( $rules as $rule ) {
		$count = $gifts[ $rule['id'] ] ?? 0;
		if ( ! $count ) {
			continue;
		}
		$product   = zola_deal_gift( $rule );
		$count     = $product->managing_stock() && ! $product->backorders_allowed() ? min( $count, (int) $product->get_stock_quantity() ) : $count;
		$owner     = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();
		$choice    = $product->is_type( 'variation' ) ? $product->get_id() : 0;
		$variation = $choice ? $product->get_variation_attributes() : array();
		$own       = array( 'zola_gift' => $rule['id'] );
		$key       = $cart->generate_cart_id( $owner, $choice, $variation, $own );
		$base      = (float) $product->get_price();
		$product->set_price( 0 );
		$cart->cart_contents[ $key ] = $own + array(
			'key'          => $key,
			'product_id'   => $owner,
			'variation_id' => $choice,
			'variation'    => $variation,
			'quantity'     => $count,
			'data'         => $product,
			'data_hash'    => wc_get_cart_item_data_hash( $product ),
			'zola_deal'    => array( 'base' => $base, 'price' => 0.0, 'mixed' => false, 'words' => zola_deal_words( $rule ) ),
		);
	}
}

/** A gift the visitor takes out of the cart is not put back, until they undo that or start a new cart. */
function zola_deal_gift_removed( string $key, WC_Cart $cart ): void {
	$rule = $cart->removed_cart_contents[ $key ]['zola_gift'] ?? '';
	if ( $rule && WC()->session ) {
		WC()->session->set( 'zola_gifts_refused', array_merge( (array) WC()->session->get( 'zola_gifts_refused', array() ), array( $rule ) ) );
	}
}
add_action( 'woocommerce_cart_item_removed', 'zola_deal_gift_removed', 10, 2 );

/** The gifts taken out may come back. */
function zola_deal_gifts_again(): void {
	if ( WC()->session ) {
		WC()->session->set( 'zola_gifts_refused', null );
	}
}
add_action( 'woocommerce_cart_item_restored', 'zola_deal_gifts_again' );
add_action( 'woocommerce_cart_emptied', 'zola_deal_gifts_again' );

/** How many of a gift there are follows from the rest of the cart. */
function zola_deal_gift_quantity( string $html, string $key ): string {
	$item = WC()->cart ? WC()->cart->get_cart_item( $key ) : array();
	return empty( $item['zola_gift'] ) ? $html : '<span class="zola-gift-quantity">' . esc_html( number_format_i18n( $item['quantity'] ) ) . '</span>';
}
add_filter( 'woocommerce_cart_item_quantity', 'zola_deal_gift_quantity', 10, 2 );

/** The same in the cart and checkout blocks. */
function zola_deal_gift_editable( $editable, $product, $item = null ) {
	return empty( $item['zola_gift'] ) ? $editable : false;
}
add_filter( 'woocommerce_store_api_product_quantity_editable', 'zola_deal_gift_editable', 10, 3 );

/** What so many of a line cost with its deal, after what they cost without, struck through. */
function zola_deal_cart_price_html( array $item, float $quantity ): string {
	$cost = static fn( float $each ): float => (float) wc_get_price_to_display( $item['data'], array( 'price' => $each, 'qty' => $quantity, 'display_context' => 'cart' ) );
	return wc_format_sale_price( $cost( $item['zola_deal']['base'] ), $cost( $item['zola_deal']['price'] ) );
}

/** The cart shows it for the whole line. */
function zola_deal_cart_item_subtotal( string $price, array $item ): string {
	return empty( $item['zola_deal'] ) ? $price : zola_deal_cart_price_html( $item, (float) $item['quantity'] );
}
add_filter( 'woocommerce_cart_item_subtotal', 'zola_deal_cart_item_subtotal', 10, 2 );

/** And for one, but where one of three is free no one of them costs a third less: there it is the shop's price. */
function zola_deal_cart_item_price( string $price, array $item ): string {
	if ( empty( $item['zola_deal'] ) ) {
		return $price;
	}
	return $item['zola_deal']['mixed'] ? wc_price( (float) wc_get_price_to_display( $item['data'], array( 'price' => $item['zola_deal']['base'], 'display_context' => 'cart' ) ) ) : zola_deal_cart_price_html( $item, 1 );
}
add_filter( 'woocommerce_cart_item_price', 'zola_deal_cart_item_price', 10, 2 );

/** The offer's words under the product's name, in the cart and at the checkout. */
function zola_deal_cart_item_data( array $data, array $item ): array {
	if ( ! empty( $item['zola_deal']['words'] ) ) {
		$data[] = array( 'key' => __( 'Offer', 'zola' ), 'value' => $item['zola_deal']['words'] );
	}
	return $data;
}
add_filter( 'woocommerce_get_item_data', 'zola_deal_cart_item_data', 10, 2 );

/** And on the order, so the shop sees why the price is lower. */
function zola_deal_order_item( WC_Order_Item_Product $order_item, string $key, array $item ): void {
	if ( ! empty( $item['zola_deal']['words'] ) ) {
		$order_item->add_meta_data( __( 'Offer', 'zola' ), $item['zola_deal']['words'], true );
	}
}
add_action( 'woocommerce_checkout_create_order_line_item', 'zola_deal_order_item', 10, 3 );

/** The deal is worked out again on every request: never keep it in the visitor's session. */
function zola_deal_session_item( array $item ): array {
	unset( $item['zola_deal'] );
	return $item;
}
add_filter( 'woocommerce_get_cart_item_from_session', 'zola_deal_session_item' );

/* ---------- on the product page ---------- */

/** The price of one piece, as the shop displays prices (with or without tax). */
function zola_deal_display_price( WC_Product $product, ?array $tier = null ): float {
	$price = (float) $product->get_price();
	return (float) wc_get_price_to_display( $product, array( 'price' => $tier ? zola_deal_price( $price, $tier ) : $price ) );
}

/** The offers a product is part of: what to buy it for, or that it can be had with something else. */
function zola_deal_offers( WC_Product $product ): array {
	return array_values( array_filter( zola_deal_rules( 'gift' ), static function ( array $rule ) use ( $product ): bool {
		return $rule['show'] && zola_rule_fits( $rule, $product ) && ! ( $rule['skip_sale'] && $product->is_on_sale() );
	} ) );
}

/** Whether the shop's own product page shows the product's tiers by itself: its own always, a rule's when the rule says so. */
function zola_deal_shows_tiers( WC_Product $product ): bool {
	return zola_deal_own_tiers( $product ) || ( zola_deal_tiers_rule( $product )['show'] ?? false );
}
