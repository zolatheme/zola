<?php
/**
 * Checks for the shop rules (discounts, order quantities, delivery dates,
 * badges), in the throwaway store:
 *   php shop/rules.php [store folder]
 * The rules are given in memory; nothing in the store is changed.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}
$_SERVER['HTTP_HOST']   = '127.0.0.1:8899';
$_SERVER['REQUEST_URI'] = '/';
require ( $argv[1] ?? ( getenv( 'SHOP_DIR' ) ?: sys_get_temp_dir() . '/zola-shop' ) ) . '/wp-load.php';

$failed = 0;
function zola_shop_check( string $name, bool $passed, mixed $detail = '' ): void {
	global $failed;
	echo ( $passed ? 'ok    ' : 'FAIL  ' ) . $name . "\n";
	if ( ! $passed ) {
		++$failed;
		echo '      ' . substr( is_string( $detail ) ? $detail : (string) wp_json_encode( $detail ), 0, 1500 ) . "\n";
	}
}

$given = array();
add_filter( 'pre_option_zola_shop_rules', static function () use ( &$given ): array {
	return $given;
} );
$rules = static function ( string $kind, array ...$sent ) use ( &$given ): array {
	$given = array( $kind => array_map( static fn( array $rule ): array => zola_rule_clean( $kind, $rule + array( 'on' => '1' ) ), $sent ) );
	return $given[ $kind ];
};
$id_of   = static fn( string $name ): int => (int) ( wc_get_products( array( 'name' => $name, 'limit' => 1, 'return' => 'ids' ) )[0] ?? 0 );
$named   = static fn( string $name ): WC_Product => wc_get_product( $id_of( $name ) );
$shirts  = (int) get_term_by( 'name', 'Shirts', 'product_cat' )->term_id;
$percent = static fn( float $value ): array => array( 'type' => 'percent', 'value' => $value );
$view    = static function ( int $id ): void {
	$GLOBALS['wp_query']     = new WP_Query( array( 'post_type' => 'product', 'p' => $id ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	$GLOBALS['wp_the_query'] = $GLOBALS['wp_query']; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	$GLOBALS['wp_query']->the_post();
};
$html = static fn( string $content ): string => zola_builder_render_html( $content );

/* ---------- a rule ---------- */
$rule = zola_rule_clean( 'deals', array( 'name' => '<b>Sale</b>', 'in' => array( 'product_cat' => array( (string) $shirts, 'x', $shirts ), 'made_up' => array( 1 ) ), 'days' => array( '6', '0', '9' ), 'from' => '2027-01-02T10:00', 'until' => 'tomorrow', 'off' => $percent( 250 ), 'extra' => 'x' ) );
zola_shop_check( 'rule: cleaned, unknown parts dropped, no more than 100 percent', 'Sale' === $rule['name'] && array( 'product_cat' => array( $shirts ) ) === $rule['in'] && array( 0, 6 ) === $rule['days'] && '2027-01-02T10:00' === $rule['from'] && '' === $rule['until'] && 100.0 === $rule['off']['value'] && ! isset( $rule['extra'] ) && ! $rule['on'], $rule );
zola_shop_check( 'rule: cleaning it again changes nothing', $rule === zola_rule_clean( 'deals', $rule ), zola_rule_clean( 'deals', $rule ) );
$at   = static fn( string $when ): DateTimeImmutable => new DateTimeImmutable( $when, wp_timezone() );
$week = array( 'on' => true, 'from' => '2027-01-02T10:00', 'until' => '2027-01-31T00:00', 'days' => array( 0, 6 ) );
zola_shop_check( 'rule: runs between its dates, on its weekdays', zola_rule_live( $week, $at( '2027-01-02 10:00' ) ) && ! zola_rule_live( $week, $at( '2027-01-02 09:59' ) ) && ! zola_rule_live( $week, $at( '2027-01-04 12:00' ) ) && ! zola_rule_live( $week, $at( '2027-01-31 00:00' ) ) && ! zola_rule_live( array( 'on' => false ) + $week, $at( '2027-01-02 10:00' ) ) );
$rules( 'deals', array( 'from' => wp_date( 'Y-m-d\TH:i', time() + 7200 ), 'off' => $percent( 10 ) ) );
zola_shop_check( 'rule: the next start is known', abs( zola_rules_next_turn() - time() - 7200 ) < 61, zola_rules_next_turn() - time() );

/* ---------- a sale ---------- */
$plain = $named( 'Plain tee' );
$rules( 'deals', array( 'type' => 'sale', 'in' => array( 'product_cat' => array( $shirts ) ), 'out' => array( 'product' => array( $plain->get_id() ) ), 'off' => $percent( 20 ) ) );
$oxford = $named( 'Oxford shirt' );
$linen  = $named( 'Linen shirt' );
zola_shop_check( 'sale: 20% off a category, and it is on sale', 952.0 === (float) $oxford->get_price() && 952.0 === (float) $oxford->get_sale_price() && 1190.0 === (float) $oxford->get_regular_price() && $oxford->is_on_sale(), array( $oxford->get_price(), $oxford->get_sale_price(), $oxford->is_on_sale() ) );
zola_shop_check( 'sale: struck through where the shop shows a price', (bool) preg_match( '~<del.*1,190.*</del>.*<ins.*952~s', $oxford->get_price_html() ), $oxford->get_price_html() );
zola_shop_check( 'sale: a lower sale price of its own stays', 990.0 === (float) $linen->get_price(), $linen->get_price() );
zola_shop_check( 'sale: a product it leaves out costs what it did', 490.0 === (float) $plain->get_price() && ! $plain->is_on_sale() );
zola_shop_check( 'sale: listed among the products on sale', in_array( $oxford->get_id(), zola_deal_products_on_sale(), true ) && ! in_array( $plain->get_id(), zola_deal_products_on_sale(), true ), zola_deal_products_on_sale() );
$out = $html( '[zola_products show="sale" count="24"]' );
zola_shop_check( 'sale: the Products element shows it too', str_contains( $out, 'Oxford shirt' ) && ! str_contains( $out, 'Plain tee' ), $out );
zola_shop_check( 'sale: the badge says how much', str_contains( zola_product_badges_html( $oxford ), '-20%' ), zola_product_badges_html( $oxford ) );
$rules( 'deals', array( 'type' => 'sale', 'off' => $percent( 50 ), 'skip_sale' => '1' ) );
zola_shop_check( 'sale: products with a sale price of their own can be left out', 990.0 === (float) $linen->get_price() && 595.0 === (float) $oxford->get_price(), array( $linen->get_price(), $oxford->get_price() ) );
$rules( 'deals', array( 'type' => 'sale', 'off' => $percent( 50 ), 'out' => array( 'product' => array( $oxford->get_id() ) ) ) );
zola_shop_check( 'sale: every product but the ones named', 1190.0 === (float) $oxford->get_price() && 245.0 === (float) $plain->get_price(), array( $oxford->get_price(), $plain->get_price() ) );
$rules( 'deals', array( 'type' => 'sale', 'off' => array( 'type' => 'amount', 'value' => 100 ) ), array( 'type' => 'sale', 'off' => array( 'type' => 'price', 'value' => 299 ), 'in' => array( 'product' => array( $plain->get_id() ) ) ) );
zola_shop_check( 'sale: an amount off, a price of its own, and the best of two', 1090.0 === (float) $oxford->get_price() && 299.0 === (float) $plain->get_price(), array( $oxford->get_price(), $plain->get_price() ) );
$hoodie = $named( 'Hoodie' );
$rules( 'deals', array( 'type' => 'sale', 'off' => $percent( 30 ), 'in' => array( 'product' => array( $hoodie->get_id() ) ) ) );
$choice = wc_get_product( $hoodie->get_visible_children()[0] );
zola_shop_check( 'sale: a product with choices, each and as a range', $hoodie->is_on_sale() && 1113.0 === (float) $hoodie->get_variation_price( 'min' ) && 1113.0 === (float) $hoodie->get_variation_price( 'max' ) && 1113.0 === (float) $choice->get_price() && $choice->is_on_sale() && str_contains( $hoodie->get_price_html(), '1,113' ), array( $hoodie->get_variation_price( 'min' ), $hoodie->get_variation_price( 'max' ), $choice->get_price(), $hoodie->get_price_html() ) );
zola_shop_check( 'sale: what the shop\'s script is told of each choice', 1113.0 === (float) $hoodie->get_available_variation( $choice )['display_price'] && 1590.0 === (float) $hoodie->get_available_variation( $choice )['display_regular_price'], $hoodie->get_available_variation( $choice )['display_price'] );
$given = array();
$fresh = wc_get_product( $hoodie->get_id() );
zola_shop_check( 'sale: over, and every price is as before', 1290.0 === (float) $fresh->get_variation_price( 'min' ) && 1590.0 === (float) $fresh->get_variation_price( 'max' ) && 490.0 === (float) $plain->get_price() && 1190.0 === (float) $oxford->get_price(), $fresh->get_price_html() );

/* ---------- the sums ---------- */
$line = static fn( string $name, int $quantity, ?float $base = null ): array => array( 'product' => $named( $name ), 'owner' => $id_of( $name ), 'quantity' => $quantity, 'base' => $base ?? (float) $named( $name )->get_price() );
$cost = static fn( array $done ): float => round( array_sum( array_map( static fn( array $each ): float => $each['price'] * $each['quantity'], $done['lines'] ) ), 2 );
$sums = static fn( array $lines, array ...$sent ): array => zola_deal_work_out( $lines, $rules( 'deals', ...$sent ) );

$tiers = array( 'type' => 'tiers', 'tiers' => array( array( 'from' => 3, 'type' => 'percent', 'value' => 10 ), array( 'from' => 5, 'type' => 'amount', 'value' => 100 ) ) );
$done  = $sums( array( 'a' => $line( 'Plain tee', 2 ), 'b' => $line( 'Oxford shirt', 2 ) ), $tiers );
zola_shop_check( 'tiers: each product on its own does not reach it, and it says how many more', 3360.0 === $cost( $done ) && 2 === count( $done['notes'] ) && 'Plain tee: add 1 more to get 10% off.' === $done['notes'][0]['text'], $done['notes'] );
$done = $sums( array( 'a' => $line( 'Plain tee', 2 ), 'b' => $line( 'Oxford shirt', 2 ) ), array( 'together' => '1' ) + $tiers );
zola_shop_check( 'tiers: counted together they do', 3024.0 === $cost( $done ) && 1 === count( $done['notes'] ), array( $cost( $done ), $done['notes'] ) );
$done = $sums( array( 'a' => $line( 'Plain tee', 5 ) ), $tiers );
zola_shop_check( 'tiers: the highest reached, in money', 1950.0 === $cost( $done ) && $done['notes'][0]['done'], array( $cost( $done ), $done['notes'] ) );

$gift = static fn( array $more ): array => $more + array( 'type' => 'gift', 'buy' => array( 'by' => 'count', 'amount' => 2 ), 'get' => array( 'count' => 1 ), 'off' => $percent( 100 ), 'repeat' => '1' );
$done = $sums( array( 'a' => $line( 'Plain tee', 2 ), 'b' => $line( 'Oxford shirt', 1 ) ), $gift( array() ) );
zola_shop_check( 'buy 2 get 1: the cheapest of three is free', 1680.0 === $cost( $done ) && 'Buy 2, get 1 free' === $done['lines']['a']['words'][0] && 245.0 === $done['lines']['a']['price'], array( $cost( $done ), $done ) );
$done = $sums( array( 'a' => $line( 'Plain tee', 2 ) ), $gift( array() ) );
zola_shop_check( 'buy 2 get 1: with two, one more is needed', 980.0 === $cost( $done ) && 'Buy 2, get 1 free: add 1 more.' === $done['notes'][0]['text'], $done['notes'] );
$costs = array_map( static fn( int $count ): float => $cost( $sums( array( 'a' => $line( 'Plain tee', $count ) ), $gift( array() ) ) ) / 490, array( 3, 4, 5, 6, 9 ) );
zola_shop_check( 'buy 2 get 1: again for every three', array( 2.0, 3.0, 4.0, 4.0, 6.0 ) === $costs, $costs );
$costs = array( $cost( $sums( array( 'a' => $line( 'Plain tee', 9 ) ), $gift( array( 'repeat' => '' ) ) ) ) / 490, $cost( $sums( array( 'a' => $line( 'Plain tee', 9 ) ), $gift( array( 'max' => 2 ) ) ) ) / 490 );
zola_shop_check( 'buy 2 get 1: once, or at most so many', array( 8.0, 7.0 ) === $costs, $costs );
$done = $sums( array( 'a' => $line( 'Plain tee', 2 ) ), $gift( array( 'buy' => array( 'amount' => 1 ), 'off' => $percent( 50 ) ) ) );
zola_shop_check( 'second at half price', 735.0 === $cost( $done ) && 'Buy 1, get 1 at 50% off' === $done['lines']['a']['words'][0], $done['lines']['a']['words'] );
$done = $sums( array( 'a' => $line( 'Oxford shirt', 1 ), 'b' => $line( 'Plain tee', 1 ) ), $gift( array( 'in' => array( 'product_cat' => array( $shirts ) ), 'buy' => array( 'amount' => 1 ), 'get' => array( 'count' => 1, 'product' => $plain->get_id() ) ) ) );
zola_shop_check( 'buy from a category, get a product named', 1190.0 === $cost( $done ) && 0.0 === $done['lines']['b']['price'] && array() === $done['gifts'], $cost( $done ) );
$done = $sums( array( 'a' => $line( 'Oxford shirt', 1 ) ), $gift( array( 'in' => array( 'product_cat' => array( $shirts ) ), 'buy' => array( 'amount' => 1 ), 'get' => array( 'count' => 1, 'product' => $plain->get_id() ) ) ) );
zola_shop_check( 'and until it is in the cart, it says so', str_contains( $done['notes'][0]['text'], 'put Plain tee in your cart' ), $done['notes'] );
$spend = $gift( array( 'buy' => array( 'by' => 'spend', 'amount' => 2000 ), 'get' => array( 'count' => 1, 'product' => $plain->get_id(), 'auto' => '1' ), 'repeat' => '' ) );
$done  = $sums( array( 'a' => $line( 'Denim jacket', 1 ) ), $spend );
$id    = $given['deals'][0]['id'];
zola_shop_check( 'spend 2,000: the gift goes in by itself', array( $id => 1 ) === $done['gifts'] && 2490.0 === $cost( $done ), $done['gifts'] );
$done = $sums( array( 'a' => $line( 'Oxford shirt', 1 ) ), $spend );
zola_shop_check( 'spend 2,000: and before that, how much is missing', array() === $done['gifts'] && str_contains( $done['notes'][0]['text'], '฿810 more' ), $done['notes'] );
zola_shop_check( 'only what is free is put in the cart', ! zola_rule_clean( 'deals', array( 'off' => $percent( 50 ) ) + $spend )['get']['auto'] );
$done = $sums( array( 'a' => $line( 'Plain tee', 3 ) ), $gift( array() ), $tiers );
zola_shop_check( 'two offers on one product: the first counts', 980.0 === $cost( $done ), $cost( $done ) );
$done = $sums( array( 'a' => $line( 'Plain tee', 3 ) ), $gift( array() ), array( 'combine' => '1' ) + $tiers );
zola_shop_check( 'unless the second may be combined', 882.0 === $cost( $done ), $cost( $done ) );
$done = $sums( array( 'a' => $line( 'Linen shirt', 3 ) ), $gift( array( 'skip_sale' => '1' ) ) );
zola_shop_check( 'products on sale can be left out', 2970.0 === $cost( $done ) && array() === $done['notes'], $done['notes'] );
$own = $named( 'Plain tee' );
$own->update_meta_data( '_zola_deal_tiers', array( 3 => 10 ) ); // Not saved.
$done = $sums( array( 'a' => array( 'product' => $own ) + $line( 'Plain tee', 3 ) ), array( 'tiers' => array( array( 'from' => 2, 'type' => 'percent', 'value' => 50 ) ) ) + $tiers );
zola_shop_check( 'a product\'s own tiers come before the rules\'', 1323.0 === $cost( $done ), $cost( $done ) );

/* ---------- the cart ---------- */
WC()->frontend_includes();
wc_load_cart();
$cart = WC()->cart;
$cart->empty_cart();
$rules( 'deals', $gift( array() ), $spend );
$cart->add_to_cart( $id_of( 'Denim jacket' ), 1 );
$cart->add_to_cart( $id_of( 'Oxford shirt' ), 2 );
$cart->calculate_totals();
$cart->calculate_totals();
$prices = array_map( static fn( array $item ): float => (float) $item['data']->get_price(), array_values( $cart->get_cart() ) );
zola_shop_check( 'cart: worked out twice, charged once', array( 2490.0, 595.0 ) === $prices && 3680.0 === (float) $cart->get_subtotal(), array( $prices, $cart->get_subtotal() ) );
$cart->empty_cart();
$rules( 'deals', $spend );
$key = $cart->add_to_cart( $id_of( 'Denim jacket' ), 1 );
$cart->calculate_totals();
$gifts = array_filter( $cart->get_cart(), static fn( array $item ): bool => ! empty( $item['zola_gift'] ) );
$item  = reset( $gifts );
zola_shop_check( 'cart: the gift is a line of its own that costs nothing', 1 === count( $gifts ) && $plain->get_id() === $item['product_id'] && 0.0 === (float) $item['line_total'] && 2490.0 === (float) $cart->get_subtotal() && 2 === $cart->get_cart_contents_count(), $cart->get_cart_contents_count() );
zola_shop_check( 'cart: its number cannot be changed', str_contains( zola_deal_gift_quantity( '<input>', key( $gifts ) ), 'zola-gift-quantity' ) && '<input>' === zola_deal_gift_quantity( '<input>', $key ) );
zola_shop_check( 'cart: a line says which offer it is', 'Spend ฿2,000, get Plain tee free' === ( apply_filters( 'woocommerce_get_item_data', array(), $item )[0]['value'] ?? '' ), apply_filters( 'woocommerce_get_item_data', array(), $item ) );
$cart->remove_cart_item( key( $gifts ) );
$cart->calculate_totals();
zola_shop_check( 'cart: taken out by the visitor, it stays out', 1 === count( $cart->get_cart() ), count( $cart->get_cart() ) );
$cart->empty_cart();
$cart->add_to_cart( $id_of( 'Denim jacket' ), 1 );
$cart->calculate_totals();
$first = count( $cart->get_cart() );
$cart->set_quantity( array_key_first( $cart->get_cart() ), 0 );
$cart->calculate_totals();
zola_shop_check( 'cart: a new cart gets it again, and it goes when nothing earns it', 2 === $first && $cart->is_empty(), array( $first, count( $cart->get_cart() ) ) );
$rules( 'deals', $tiers );
$cart->add_to_cart( $plain->get_id(), 3 );
$cart->calculate_totals();
$one = 'zola_cart_deals';
zola_shop_check( 'cart deals: what is reached and what is next, sent with the fragments', str_contains( zola_builder_cart_deals_html(), 'Plain tee: you get 10% off. Add 2 more to get ฿100 off.' ) && isset( apply_filters( 'woocommerce_add_to_cart_fragments', array() )['div.zola-el-cart-deals'] ), zola_builder_cart_deals_html() );
$given = array();
$cart->calculate_totals();
zola_shop_check( 'cart: the rule ends, and the price is the shop\'s again', 1470.0 === (float) $cart->get_subtotal(), $cart->get_subtotal() );
$cart->empty_cart();

/* ---------- how many ---------- */
$one = zola_rule_clean( 'quantities', array( 'min' => 5, 'max' => 20, 'step' => 6 ) );
zola_shop_check( 'quantities: the least and the most are whole packs', array( 6, 18, 6 ) === array( $one['min'], $one['max'], $one['step'] ), $one );
$rules( 'quantities', array( 'in' => array( 'product' => array( $plain->get_id(), $hoodie->get_id() ) ), 'min' => 2, 'max' => 6, 'step' => 2 ) );
$plain = $named( 'Plain tee' );
zola_shop_check( 'quantities: the shop\'s fields and lists follow it', 2 === (int) $plain->get_min_purchase_quantity() && 6 === (int) $plain->get_max_purchase_quantity() && 2 === (int) $plain->get_purchase_quantity_step() && str_contains( $plain->add_to_cart_url(), 'quantity=2' ) && 1 === (int) $oxford->get_min_purchase_quantity(), $plain->add_to_cart_url() );
$view( $plain->get_id() );
$out = $html( '[zola_product_add_to_cart][zola_product_buy_now]' );
zola_shop_check( 'quantities: and so do the buttons of the builder', (bool) preg_match( '~min="2"~', $out ) && (bool) preg_match( '~step="2"~', $out ) && str_contains( $out, 'name="quantity" value="2"' ), $out );
$tries = array();
foreach ( array( 1, 2, 3, 6, 8 ) as $quantity ) {
	$tries[ $quantity ] = zola_quantity_check_add( true, $plain->get_id(), $quantity );
}
zola_shop_check( 'quantities: only what can be ordered is added', array( 1 => false, 2 => true, 3 => false, 6 => true, 8 => false ) === $tries, $tries );
$said = array_column( wc_get_notices( 'error' ), 'notice' );
zola_shop_check( 'quantities: and it says why', array( 'You need to order at least 2 of Plain tee.', 'Plain tee is sold in packs of 2.', 'You can order at most 6 of Plain tee.' ) === $said, $said );
wc_clear_notices();
$cart->add_to_cart( $plain->get_id(), 3 );
zola_quantity_check_cart();
zola_shop_check( 'quantities: a cart that is wrong stops at the checkout', 1 === wc_notice_count( 'error' ), wc_get_notices() );
wc_clear_notices();
$cart->empty_cart();
$sizes = $hoodie->get_visible_children();
$cart->add_to_cart( $hoodie->get_id(), 4, $sizes[0], array( 'attribute_size' => 'S' ) );
zola_shop_check( 'quantities: the most counts all choices together', ! zola_quantity_check_add( true, $hoodie->get_id(), 4, $sizes[1] ) && zola_quantity_check_add( true, $hoodie->get_id(), 2, $sizes[1] ), wc_get_notices() );
wc_clear_notices();
$cart->empty_cart();

/* ---------- delivery ---------- */
$times = zola_delivery_clean_settings( array( 'off' => array( '0', '1', '2', '3', '4', '5', '6' ), 'holidays' => "2027-01-01 12-25,2027-02-30\nx 02-29", 'cutoff' => '25:00' ) );
zola_shop_check( 'delivery: sensible settings only', array( 0, 6 ) === $times['off'] && array( '02-29', '12-25', '2027-01-01' ) === $times['holidays'] && '' === $times['cutoff'] && ! $times['show'], $times );
$given = array( 'delivery' => array( zola_rule_clean( 'delivery', array( 'on' => 1, 'min' => 1, 'max' => 3, 'in' => array( 'product' => array( $plain->get_id() ) ) ) ), zola_rule_clean( 'delivery', array( 'on' => 1, 'min' => 9, 'max' => 4 ) ) ) );
zola_shop_check( 'delivery: the first rule for a product', array( 1, 3 ) === array( zola_delivery_window( $plain )['min'], zola_delivery_window( $plain )['max'] ) && 9 === zola_delivery_window( $oxford )['max'] );
$own  = static fn(): array => array( 'off' => array( 0 ), 'holidays' => array( '12-31' ), 'cutoff' => '15:30', 'show' => true );
add_filter( 'pre_option_zola_shop_delivery', $own );
$out = $html( '[zola_estimated_delivery source="shop"]' );
zola_shop_check( 'delivery: the element carries the shop\'s days', str_contains( $out, 'data-min="1" data-max="3" data-cutoff="15:30" data-off="0" data-holidays="12-31"' ) && str_contains( $out, 'in 1–3 working days' ), $out );
$out = $html( '[zola_estimated_delivery]' );
zola_shop_check( 'delivery: set on the element, as before', str_contains( $out, 'data-min="2" data-max="4" data-cutoff="14:00" data-off="0,6"' ), $out );
$GLOBALS['product'] = $plain; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
zola_shop_check( 'delivery: on the shop\'s own product page', '[zola_estimated_delivery source="shop"]' === zola_rules_on_product( $plain, 'below' ), zola_rules_on_product( $plain, 'below' ) );

/* ---------- badges ---------- */
$given = array( 'badges' => array( zola_rule_clean( 'badges', array( 'on' => 1, 'text' => 'Staff <i>pick</i>', 'color' => 'global:accent', 'in' => array( 'product_cat' => array( $shirts ) ), 'out' => array( 'product' => array( $plain->get_id() ) ) ) ) ) );
$out   = zola_product_badges_html( $oxford );
zola_shop_check( 'badges: the owner\'s own words and color', str_contains( $out, 'zola-badge--own' ) && str_contains( $out, 'background-color:var(--zola-accent' ) && str_contains( $out, '>Staff pick<' ) && ! str_contains( zola_product_badges_html( $plain ), 'Staff' ), $out );
$given = array();
zola_shop_check( 'badges: New and Sold out are off until turned on', '' === zola_product_badges_html( $plain ), zola_product_badges_html( $plain ) );
add_filter( 'theme_mod_zola_badge_new', '__return_true' );
add_filter( 'theme_mod_zola_badge_new_days', static fn(): int => 9999 );
add_filter( 'theme_mod_zola_badge_sold_out', '__return_true' );
$gone = $named( 'Plain tee' );
$gone->set_stock_status( 'outofstock' ); // Not saved.
$out = zola_product_badges_html( $gone );
zola_shop_check( 'badges: New and Sold out', str_contains( $out, 'zola-badge--new">New<' ) && str_contains( $out, 'zola-badge--sold-out">Sold out<' ), $out );
$out = $html( '[zola_product_image]' ) . $html( '[zola_product_gallery]' );
zola_shop_check( 'badges: in the builder\'s pictures', 2 === substr_count( $out, 'zola-badge--new' ), $out );
$out = $html( '[zola_products count="3"]' );
zola_shop_check( 'badges: and in the shop\'s own cards', 3 === substr_count( $out, 'class="zola-badges"' ), $out );

/* ---------- offers and quick view ---------- */
$rules( 'deals', $gift( array( 'show' => '1' ) ), array( 'show' => '1' ) + $tiers );
$out = $html( '[zola_product_offers title="Now"][zola_product_deal_tiers pick="1"][zola_product_deal_price]' );
zola_shop_check( 'offers: in words on the product', str_contains( $out, '<span>Buy 2, get 1 free</span>' ) && str_contains( $out, 'data-zola-pick="3"' ) && str_contains( $out, '฿100 off' ) && (bool) preg_match( '~As low as <strong>.*390.*</strong> each from 5~s', $out ), $out );
zola_shop_check( 'offers: on the shop\'s own product page', '[zola_product_offers][zola_product_deal_tiers pick="1"]' === zola_rules_on_product( $plain, 'above' ), zola_rules_on_product( $plain, 'above' ) );
zola_shop_check( 'product deals: the products of a rule', str_contains( $html( '[zola_product_deals][zola_product_title][/zola_product_deals]' ), 'Oxford shirt' ) );
$out = $html( '[zola_product_quick_view show="both"][zola_product_quick_view show="icon" hover="1"]' );
zola_shop_check( 'quick view: a button that names the product', 2 === substr_count( $out, 'data-zola-quick-view="' . $plain->get_id() . '"' ) && 2 === substr_count( $out, 'aria-label="Quick view: Plain tee"' ) && 1 === substr_count( $out, '<span>Quick view</span>' ), $out );
$answer = static fn( int $id ): array => (array) rest_do_request( new WP_REST_Request( 'GET', '/zola/v1/quick-view/' . $id ) )->get_data();
$out    = $answer( $hoodie->get_id() )['html'] ?? '';
zola_shop_check( 'quick view: a product with choices can be bought there', str_contains( $out, 'variations_form' ) && str_contains( $out, 'zola-quick-view__image' ), $out );
$draft = wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Quick view check', 'post_content' => zola_builder_design_content( 'quickview-buy' ) ) );
add_filter( 'theme_mod_zola_template_quickview', static fn(): int => $draft );
$GLOBALS['wp_query'] = new WP_Query(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- A request for data is about no page.
$out = $answer( $hoodie->get_id() )['html'] ?? '';
zola_shop_check( 'quick view: one made in the builder, for the product asked for', str_contains( $out, '>Hoodie</a></h2>' ) && str_contains( $out, 'variations_form' ) && ! str_contains( $out, 'data-zola-lightbox' ) && ! str_contains( $out, 'zola-quick-view__image' ), $out );
wp_delete_post( $draft, true );

echo $failed ? "\n$failed FAILED\n" : "\nALL OK\n";
exit( $failed ? 1 : 0 );
