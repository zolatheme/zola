<?php
/**
 * Zola > Shop rules: discounts, order quantities, delivery dates and badges for
 * many products at once (inc/woocommerce/rules.php). One tab for each kind: its
 * rules in the order they are asked, and a form for one of them. A discount can
 * start from a ready-made one, and shows what customers would pay, worked out
 * by the same function as the cart.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Who may set the shop's prices: whoever runs the shop. */
const ZOLA_RULES_CAPABILITY = 'manage_woocommerce';

/** The tabs: kind of rule => label, what it does, the words of its button, and how rules that meet are settled. */
function zola_shop_rules_tabs(): array {
	return array(
		'deals'      => array(
			'label' => __( 'Discounts', 'zola' ),
			'text'  => __( 'Discounts the shop gives by itself, without a coupon. When two sales are for one product, the lower price counts. Of the other offers the first in this list counts, unless the next one says it may be combined.', 'zola' ),
			'add'   => __( 'Add a discount', 'zola' ),
		),
		'quantities' => array(
			'label' => __( 'Order quantities', 'zola' ),
			'text'  => __( 'How many of a product can be ordered. The first rule for a product counts.', 'zola' ),
			'add'   => __( 'Add a quantity rule', 'zola' ),
		),
		'delivery'   => array(
			'label' => __( 'Delivery dates', 'zola' ),
			'text'  => __( 'How long an order takes, shown on the product page as dates. The first rule for a product counts.', 'zola' ),
			'add'   => __( 'Add a delivery time', 'zola' ),
		),
		'badges'     => array(
			'label' => __( 'Badges', 'zola' ),
			'text'  => __( 'Words of your own on the pictures of the products you choose. The sale, New and Sold out badges are in Zola > Settings > Shop.', 'zola' ),
			'add'   => __( 'Add a badge', 'zola' ),
		),
	);
}

/** The screen under Zola, after Settings. */
function zola_shop_rules_menu(): void {
	$hook = add_submenu_page( 'zola', __( 'Shop rules', 'zola' ), __( 'Shop rules', 'zola' ), ZOLA_RULES_CAPABILITY, 'zola-shop-rules', 'zola_render_shop_rules_page', 3 );
	add_action( 'load-' . $hook, static fn() => add_action( 'admin_enqueue_scripts', 'zola_shop_rules_assets', 20 ) );
}
add_action( 'admin_menu', 'zola_shop_rules_menu', 11 );

/** The shop's own search field for products and terms, and the screen's script. */
function zola_shop_rules_assets(): void {
	$file = '/assets/js/admin/shop-rules.js';
	wp_enqueue_style( 'woocommerce_admin_styles' );
	wp_enqueue_script( 'zola-shop-rules', ZOLA_URI . $file, array( 'jquery', 'wc-enhanced-select' ), (string) filemtime( ZOLA_DIR . $file ), true );
	wp_add_inline_script( 'zola-shop-rules', 'window.zolaShopRules = ' . wp_json_encode( array( 'sure' => __( 'Really delete?', 'zola' ) ) ) . ';', 'before' );
}

/** The screen's address, on one of its tabs. */
function zola_shop_rules_url( string $kind, array $args = array() ): string {
	return add_query_arg( array( 'page' => 'zola-shop-rules', 'tab' => $kind ) + $args, admin_url( 'admin.php' ) );
}

/* ---------- ready-made discounts ---------- */

/** Discounts to start from: name => title, what it is for, and the rule. */
function zola_shop_rules_starts(): array {
	$percent = static fn( float $value ): array => array( 'type' => 'percent', 'value' => $value );
	$gift    = static fn( int $buy, int $get, float $off, array $more = array() ): array => $more + array( 'type' => 'gift', 'buy' => array( 'by' => 'count', 'amount' => $buy ), 'get' => array( 'count' => $get, 'of' => 'cheapest' ), 'off' => $percent( $off ), 'repeat' => 1, 'show' => 1 );
	$tiers   = array( array( 'from' => 3 ) + $percent( 10 ), array( 'from' => 6 ) + $percent( 15 ) );
	return array(
		'weekend'  => array( __( 'Weekend sale', 'zola' ), __( 'A category costs less every Saturday and Sunday.', 'zola' ), array( 'type' => 'sale', 'off' => $percent( 20 ), 'days' => array( 0, 6 ) ) ),
		'clearing' => array( __( 'Clearance', 'zola' ), __( 'Products you choose cost much less until a date.', 'zola' ), array( 'type' => 'sale', 'off' => $percent( 50 ) ) ),
		'more'     => array( __( 'Buy more, save more', 'zola' ), __( 'The more of one product, the lower the price of each.', 'zola' ), array( 'type' => 'tiers', 'tiers' => $tiers, 'show' => 1 ) ),
		'mix'      => array( __( 'Mix and match', 'zola' ), __( 'Any products of a category count together.', 'zola' ), array( 'type' => 'tiers', 'tiers' => array( array( 'from' => 3 ) + $percent( 15 ) ), 'together' => 1, 'show' => 1 ) ),
		'free'     => array( __( 'Buy 2, get 1 free', 'zola' ), __( 'Of every three, the cheapest is free.', 'zola' ), $gift( 2, 1, 100 ) ),
		'second'   => array( __( 'Second at half price', 'zola' ), __( 'Of every two, the cheaper one costs half.', 'zola' ), $gift( 1, 1, 50 ) ),
		'with'     => array( __( 'Cheaper together', 'zola' ), __( 'Whoever buys one product gets another for less.', 'zola' ), $gift( 1, 1, 30, array( 'get' => array( 'count' => 1, 'of' => 'product' ) ) ) ),
		'gift'     => array( __( 'Free gift', 'zola' ), __( 'A product you choose is put in the cart from an amount on.', 'zola' ), array( 'buy' => array( 'by' => 'spend', 'amount' => zola_shop_rules_amount() ), 'get' => array( 'count' => 1, 'of' => 'product', 'auto' => 1 ), 'repeat' => 0 ) + $gift( 1, 1, 100 ) ),
	);
}

/** A round amount of money about twice what a product of this shop costs, for an offer that starts from an amount. */
function zola_shop_rules_amount(): float {
	$price = (float) ( zola_shop_rules_samples( array( 'in' => array(), 'out' => array() ) )[0] ?? null )?->get_price();
	$step  = 10 ** max( 0, (int) floor( log10( max( 1, $price ) ) ) );
	return max( 10, ceil( 2 * $price / $step ) * $step );
}

/* ---------- what a rule does, in words ---------- */

/** What a rule does. */
function zola_shop_rule_does( string $kind, array $rule ): string {
	if ( 'deals' === $kind ) {
		$words = zola_deal_words( array( 'text' => '' ) + $rule );
		if ( 'tiers' === $rule['type'] ) {
			/* translators: 1: from how many, 2: what is taken off, such as "10% off". */
			$words = implode( ', ', array_map( static fn( array $tier ): string => sprintf( __( 'from %1$s: %2$s', 'zola' ), number_format_i18n( $tier['from'] ), zola_deal_off_words( $tier ) ), $rule['tiers'] ) );
		}
		return $words;
	}
	if ( 'quantities' === $kind ) {
		return implode( ', ', array_filter( array(
			/* translators: %s: how many. */
			$rule['min'] > 1 ? sprintf( __( 'at least %s', 'zola' ), number_format_i18n( $rule['min'] ) ) : '',
			/* translators: %s: how many. */
			$rule['max'] ? sprintf( __( 'at most %s', 'zola' ), number_format_i18n( $rule['max'] ) ) : '',
			/* translators: %s: how many. */
			$rule['step'] > 1 ? sprintf( __( 'in packs of %s', 'zola' ), number_format_i18n( $rule['step'] ) ) : '',
		) ) );
	}
	if ( 'delivery' === $kind ) {
		/* translators: 1: fewest days, 2: most days. */
		return $rule['min'] === $rule['max'] ? sprintf( _n( '%d working day', '%d working days', $rule['max'], 'zola' ), $rule['max'] ) : sprintf( __( '%1$d–%2$d working days', 'zola' ), $rule['min'], $rule['max'] );
	}
	return $rule['text'];
}

/** Which products a rule is for. */
function zola_shop_rule_for_words( array $rule ): string {
	$names = static function ( array $targets ): string {
		$names = array();
		foreach ( $targets as $target => $ids ) {
			foreach ( $ids as $id ) {
				$names[] = 'product' === $target ? get_the_title( $id ) : (string) ( get_term( $id, $target )->name ?? '' );
			}
		}
		$names = array_values( array_filter( array_map( static fn( string $name ): string => html_entity_decode( $name, ENT_QUOTES, 'UTF-8' ), $names ) ) );
		$more  = count( $names ) - 4;
		/* translators: %s: how many more. */
		return implode( ', ', array_slice( $names, 0, 4 ) ) . ( $more > 0 ? ' ' . sprintf( __( 'and %s more', 'zola' ), number_format_i18n( $more ) ) : '' );
	};
	$words = $rule['in'] ? $names( $rule['in'] ) : __( 'Every product', 'zola' );
	/* translators: 1: products, 2: the ones left out. */
	return $rule['out'] ? sprintf( __( '%1$s, except %2$s', 'zola' ), $words, $names( $rule['out'] ) ) : $words;
}

/**
 * Whether a rule runs now, and else when.
 *
 * @return array{0: string, 1: string} The class of its mark and the words.
 */
function zola_shop_rule_status( array $rule ): array {
	$now  = current_datetime()->format( 'Y-m-d\TH:i' );
	$date = static fn( string $when ): string => (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), ( new DateTimeImmutable( $when, wp_timezone() ) )->getTimestamp() );
	if ( ! $rule['on'] ) {
		return array( 'off', __( 'Off', 'zola' ) );
	}
	if ( isset( $rule['type'] ) && ! zola_deal_complete( $rule ) ) {
		return array( 'notice', __( 'Choose the product', 'zola' ) );
	}
	if ( '' !== $rule['until'] && $now >= $rule['until'] ) {
		return array( 'off', __( 'Ended', 'zola' ) );
	}
	if ( '' !== $rule['from'] && $now < $rule['from'] ) {
		/* translators: %s: a date and time. */
		return array( 'notice', sprintf( __( 'Starts %s', 'zola' ), $date( $rule['from'] ) ) );
	}
	if ( ! zola_rule_live( $rule ) ) {
		return array( 'notice', __( 'Not today', 'zola' ) );
	}
	/* translators: %s: a date and time. */
	return array( 'ok', '' === $rule['until'] ? __( 'Running', 'zola' ) : sprintf( __( 'Running until %s', 'zola' ), $date( $rule['until'] ) ) );
}

/* ---------- what customers would pay ---------- */

/** Up to three products a rule is for, to show it with. */
function zola_shop_rules_samples( array $rule ): array {
	$products = array_map( 'wc_get_product', zola_rule_products( $rule, 12 ) );
	$products = array_filter( $products, static fn( $product ): bool => $product instanceof WC_Product && $product->get_price() > 0 );
	return array_slice( array_values( $products ), 0, 3 );
}

/** An example of what a rule does, as customers would see it. Prices are the products' own, without other rules. */
function zola_shop_rule_example( string $kind, array $rule ): string {
	if ( 'badges' === $kind ) {
		$color = zola_builder_color( $rule['color'] );
		$style = '' === $color ? '' : zola_builder_style_attr( zola_builder_style( array( 'background-color' => $color, 'color' => zola_builder_letters_on( $rule['color'] ) ) ) );
		return '' === $rule['text'] ? '' : '<p><span class="zola-rules__badge"' . $style . '>' . esc_html( $rule['text'] ) . '</span></p>';
	}
	if ( 'quantities' === $kind ) {
		$least = max( 1, $rule['min'], $rule['step'] );
		$list  = array_filter( array( $least, $least + $rule['step'], $least + 2 * $rule['step'] ), static fn( int $count ): bool => ! $rule['max'] || $count <= $rule['max'] );
		$last  = $rule['max'] && $rule['max'] > max( $list ) ? array( '…', number_format_i18n( $rule['max'] ) ) : ( $rule['max'] ? array() : array( '…' ) );
		/* translators: %s: numbers, such as "2, 4, 6 …". */
		return '<p>' . esc_html( sprintf( __( 'Customers can order: %s', 'zola' ), implode( ', ', array_merge( array_map( 'number_format_i18n', $list ), $last ) ) ) ) . '</p>';
	}
	$samples = 'deals' === $kind && zola_deal_complete( $rule ) ? zola_shop_rules_samples( $rule ) : array();
	if ( ! $samples ) {
		return '';
	}
	$row = static fn( string $name, float $before, float $after ): string => '<tr><th scope="row">' . esc_html( $name ) . '</th><td>' . ( $after < $before ? '<del>' . wp_kses_post( wc_price( $before ) ) . '</del> ' : '' ) . '<strong>' . wp_kses_post( wc_price( $after ) ) . '</strong></td></tr>';
	$out = '';
	if ( 'sale' === $rule['type'] ) {
		foreach ( $samples as $product ) {
			$one    = $product->is_type( 'variable' ) ? wc_get_product( $product->get_visible_children()[0] ?? 0 ) : $product;
			$before = $one ? (float) $one->get_regular_price() : 0.0;
			$out   .= $before ? $row( $product->get_name(), $before, min( (float) $one->get_price(), (float) ( zola_deal_sale_price( $one, array( $rule ) ) ?? $before ) ) ) : '';
		}
		return $out ? '<table>' . $out . '</table>' : '';
	}
	$product = $samples[0];
	$line    = static fn( WC_Product $product, int $quantity ): array => array( 'product' => $product, 'owner' => $product->get_id(), 'quantity' => $quantity, 'base' => (float) $product->get_price() );
	// With one product several times, and for a gift the product given.
	$counts = 'tiers' === $rule['type'] ? array_merge( array( 1 ), array_column( $rule['tiers'], 'from' ) ) : array( (int) $rule['buy']['amount'] + $rule['get']['count'] );
	$other  = 'gift' === $rule['type'] && $rule['get']['product'] ? wc_get_product( $rule['get']['product'] ) : null;
	if ( 'gift' === $rule['type'] && 'spend' === $rule['buy']['by'] ) {
		$counts = array( (int) ceil( $rule['buy']['amount'] / (float) $product->get_price() ) + ( $other ? 0 : $rule['get']['count'] ) );
	} elseif ( $other ) {
		$counts = array( (int) $rule['buy']['amount'] );
	}
	foreach ( $counts as $count ) {
		$lines = array( 'a' => $line( $product, $count ) );
		$name  = $count . ' × ' . $product->get_name();
		if ( $other && $other->get_id() !== $product->get_id() ) {
			$lines['b'] = $line( $other, $rule['get']['count'] );
			$name      .= ' + ' . $rule['get']['count'] . ' × ' . $other->get_name();
		}
		$before = array_sum( array_map( static fn( array $each ): float => $each['base'] * $each['quantity'], $lines ) );
		$paid   = zola_deal_work_out( array_slice( $lines, 0, empty( $rule['get']['auto'] ) ? 2 : 1 ), array( $rule ) )['lines'];
		$out   .= $row( $name, $before, array_sum( array_map( static fn( array $each ): float => $each['price'] * $each['quantity'], $paid ) ) );
	}
	return '<table>' . $out . '</table>';
}

/** The example of the form as it is filled in, for the script. */
function zola_shop_rule_preview(): void {
	check_ajax_referer( 'zola_shop_rules' );
	if ( ! current_user_can( ZOLA_RULES_CAPABILITY ) ) {
		wp_send_json_error( null, 403 );
	}
	list( $kind, $rule ) = zola_shop_rules_sent();
	wp_send_json_success( zola_shop_rule_example_html( $kind, $rule ) );
}
add_action( 'wp_ajax_zola_shop_rule', 'zola_shop_rule_preview' );

/** The rule in words, and its example. */
function zola_shop_rule_example_html( string $kind, array $rule ): string {
	$does = zola_shop_rule_does( $kind, $rule );
	return ( 'badges' === $kind || '' === $does ? '' : '<p class="zola-rules__does">' . esc_html( ucfirst( $does ) ) . '</p>' ) . zola_shop_rule_example( $kind, $rule );
}

/* ---------- saving ---------- */

/**
 * The kind of rule and the rule of a form that was sent.
 *
 * @return array{0: string, 1: array}
 */
function zola_shop_rules_sent(): array {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- The callers check it.
	$kind = isset( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
	$kind = isset( zola_shop_rules_tabs()[ $kind ] ) ? $kind : 'deals';
	$sent = isset( $_POST['rule'] ) && is_array( $_POST['rule'] ) ? wp_unslash( $_POST['rule'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- zola_rule_clean() does.
	// phpcs:enable
	if ( 'own' === ( $sent['color'] ?? '' ) ) {
		$sent['color'] = $sent['color_own'] ?? '';
	}
	return array( $kind, zola_rule_clean( $kind, $sent ) );
}

/** The form of a rule, the buttons of the list and the shop's delivery days all post here. */
function zola_shop_rules_save(): void {
	check_admin_referer( 'zola_shop_rules' );
	if ( ! current_user_can( ZOLA_RULES_CAPABILITY ) ) {
		wp_die( esc_html__( 'You are not allowed to change the shop’s rules.', 'zola' ), '', array( 'response' => 403 ) );
	}
	list( $kind, $rule ) = zola_shop_rules_sent();
	list( $do, $id )     = explode( ':', isset( $_POST['do'] ) ? sanitize_text_field( wp_unslash( $_POST['do'] ) ) : '', 2 ) + array( '', '' );
	if ( 'days' === $do ) {
		$sent = isset( $_POST['delivery'] ) && is_array( $_POST['delivery'] ) ? wp_unslash( $_POST['delivery'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- zola_delivery_clean_settings() does.
		zola_delivery_store( $sent );
	} else {
		zola_rules_store( $kind, 'save' === $do ? zola_shop_rules_with( zola_rules( $kind ), $rule ) : zola_shop_rules_changed( $kind, $do, $id ) );
	}
	wp_safe_redirect( zola_shop_rules_url( $kind, array( 'saved' => 1 ) ) );
	exit;
}
add_action( 'admin_post_zola_shop_rules', 'zola_shop_rules_save' );

/** A list with one rule changed, or added at the end. */
function zola_shop_rules_with( array $rules, array $rule ): array {
	$at           = array_search( $rule['id'], array_column( $rules, 'id' ), true );
	$at           = false === $at ? count( $rules ) : $at;
	$rules[ $at ] = $rule;
	return $rules;
}

/** The rules of a kind after a button of the list: toggle, copy, up, down or delete. */
function zola_shop_rules_changed( string $kind, string $do, string $id ): array {
	$rules = zola_rules( $kind );
	$at    = array_search( $id, array_column( $rules, 'id' ), true );
	if ( false === $at ) {
		return $rules;
	}
	$rule = $rules[ $at ];
	$to   = array( 'up' => $at - 1, 'down' => $at + 1 )[ $do ] ?? $at;
	if ( 'toggle' === $do ) {
		$rules[ $at ]['on'] = ! $rule['on'];
	} elseif ( 'delete' === $do ) {
		unset( $rules[ $at ] );
	} elseif ( 'copy' === $do ) {
		/* translators: %s: the name of a rule. */
		$copy = array( 'id' => '', 'on' => false, 'name' => sprintf( __( '%s (copy)', 'zola' ), '' === $rule['name'] ? zola_shop_rule_does( $kind, $rule ) : $rule['name'] ) );
		array_splice( $rules, $at + 1, 0, array( zola_rule_clean( $kind, $copy + $rule ) ) );
	} elseif ( isset( $rules[ $to ] ) ) {
		$rules[ $at ] = $rules[ $to ];
		$rules[ $to ] = $rule;
	}
	return $rules;
}

/* ---------- the screen ---------- */

/** Zola > Shop rules. */
function zola_render_shop_rules_page(): void {
	if ( ! current_user_can( ZOLA_RULES_CAPABILITY ) ) {
		return;
	}
	$tabs = zola_shop_rules_tabs();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- These only choose what is shown.
	$kind  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'deals';
	$kind  = isset( $tabs[ $kind ] ) ? $kind : 'deals';
	$edit  = isset( $_GET['edit'] ) ? sanitize_key( wp_unslash( $_GET['edit'] ) ) : '';
	$start = isset( $_GET['start'] ) ? sanitize_key( wp_unslash( $_GET['start'] ) ) : '';
	$saved = isset( $_GET['saved'] );
	// phpcs:enable
	?>
	<div class="wrap zola-admin-page zola-settings zola-rules">
		<h1><?php esc_html_e( 'Shop rules', 'zola' ); ?></h1>
		<?php if ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Saved. The shop shows it now.', 'zola' ); ?></p></div>
		<?php endif; ?>
		<div class="zola-settings__layout">
			<nav class="zola-settings__tabs" aria-label="<?php esc_attr_e( 'Shop rules', 'zola' ); ?>">
				<?php foreach ( $tabs as $name => $tab ) : ?>
					<a href="<?php echo esc_url( zola_shop_rules_url( $name ) ); ?>"<?php echo $name === $kind ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $tab['label'] ); ?></a>
				<?php endforeach; ?>
			</nav>
			<div>
				<?php
				if ( '' === $edit ) {
					zola_shop_rules_list_html( $kind );
				} else {
					zola_shop_rule_form_html( $kind, $edit, $start );
				}
				?>
			</div>
		</div>
	</div>
	<?php
}

/** The hidden fields every form here has. */
function zola_shop_rules_form_start( string $kind, string $class = '' ): void {
	printf( '<form class="%1$s" method="post" action="%2$s"><input type="hidden" name="action" value="zola_shop_rules"><input type="hidden" name="kind" value="%3$s">', esc_attr( $class ), esc_url( admin_url( 'admin-post.php' ) ), esc_attr( $kind ) );
	wp_nonce_field( 'zola_shop_rules' );
}

/** The rules of a kind, and below them the ready-made discounts or the shop's delivery days. */
function zola_shop_rules_list_html( string $kind ): void {
	$tab   = zola_shop_rules_tabs()[ $kind ];
	$rules = zola_rules( $kind );
	echo '<h2 class="zola-rules__title">' . esc_html( $tab['label'] ) . ' <a class="button button-primary" href="' . esc_url( zola_shop_rules_url( $kind, array( 'edit' => 'new' ) ) ) . '">' . esc_html( $tab['add'] ) . '</a></h2>';
	echo '<p class="description">' . esc_html( $tab['text'] ) . '</p>';
	if ( $rules ) {
		zola_shop_rules_form_start( $kind );
		echo '<table class="widefat zola-rules__list"><thead><tr><th scope="col">' . esc_html__( 'Rule', 'zola' ) . '</th><th scope="col">' . esc_html__( 'For', 'zola' ) . '</th><th scope="col">' . esc_html__( 'Now', 'zola' ) . '</th><th scope="col">' . esc_html__( 'Actions', 'zola' ) . '</th></tr></thead><tbody>';
		foreach ( $rules as $index => $rule ) {
			$does          = ucfirst( zola_shop_rule_does( $kind, $rule ) );
			$name          = '' === $rule['name'] ? $does : $rule['name'];
			$button        = static fn( string $do, string $words, bool $off = false, string $class = 'button button-small' ): string => sprintf( '<button type="submit" class="%1$s" name="do" value="%2$s" aria-label="%3$s"%4$s>%5$s</button> ', esc_attr( $class ), esc_attr( $do . ':' . $rule['id'] ), esc_attr( $words . ': ' . $name ), $off ? ' disabled' : '', esc_html( $words ) );
			list( $mark, $status ) = zola_shop_rule_status( $rule );
			echo '<tr><td><a class="row-title" href="' . esc_url( zola_shop_rules_url( $kind, array( 'edit' => $rule['id'] ) ) ) . '">' . esc_html( $name ) . '</a>' . ( $name === $does ? '' : '<br>' . esc_html( $does ) ) . '</td><td>' . esc_html( zola_shop_rule_for_words( $rule ) ) . '</td><td><span class="zola-status zola-status--' . esc_attr( $mark ) . '">' . esc_html( $status ) . '</span></td><td class="zola-rules__actions">'
				. $button( 'toggle', $rule['on'] ? __( 'Turn off', 'zola' ) : __( 'Turn on', 'zola' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in $button.
				. $button( 'up', __( 'Move up', 'zola' ), 0 === $index ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- As above.
				. $button( 'down', __( 'Move down', 'zola' ), count( $rules ) - 1 === $index ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- As above.
				. $button( 'copy', __( 'Duplicate', 'zola' ) ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- As above.
				. $button( 'delete', __( 'Delete', 'zola' ), false, 'button button-small button-link-delete' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- As above.
				. '</td></tr>';
		}
		echo '</tbody></table></form>';
	} else {
		echo '<p class="zola-rules__none">' . esc_html__( 'None yet.', 'zola' ) . '</p>';
	}
	if ( 'deals' === $kind ) {
		zola_shop_rules_starts_html();
	} elseif ( 'delivery' === $kind ) {
		zola_shop_rules_days_html();
	}
}

/** The ready-made discounts, each with what customers would pay. */
function zola_shop_rules_starts_html(): void {
	echo '<h2 class="zola-rules__title">' . esc_html__( 'Start from a ready-made one', 'zola' ) . '</h2><div class="zola-rules__starts">';
	foreach ( zola_shop_rules_starts() as $name => list( $title, $text, $rule ) ) {
		$example = zola_shop_rule_example( 'deals', zola_rule_clean( 'deals', $rule ) );
		echo '<section class="zola-settings__panel zola-rules__start"><h3>' . esc_html( $title ) . '</h3><p>' . esc_html( $text ) . '</p>' . ( '' === $example ? '' : '<div class="zola-rules__example">' . $example . '</div>' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
			/* translators: %s: a ready-made discount. */
			. '<a class="button" href="' . esc_url( zola_shop_rules_url( 'deals', array( 'edit' => 'new', 'start' => $name ) ) ) . '" aria-label="' . esc_attr( sprintf( __( 'Start from: %s', 'zola' ), $title ) ) . '">' . esc_html__( 'Use this', 'zola' ) . '</a></section>';
	}
	echo '</div>';
}

/** The days the shop sends orders. */
function zola_shop_rules_days_html(): void {
	$days = zola_delivery_settings();
	echo '<h2 class="zola-rules__title">' . esc_html__( 'Days of the shop', 'zola' ) . '</h2>';
	zola_shop_rules_form_start( 'delivery' );
	echo '<div class="zola-settings__panel">';
	zola_shop_rules_weekdays_html( 'delivery[off][]', __( 'Days that do not count', 'zola' ), $days['off'], __( 'Orders do not leave and are not delivered on these days.', 'zola' ) );
	zola_shop_rules_field_html( 'zola-holidays', __( 'Holidays', 'zola' ), '<textarea class="regular-text code" rows="4" id="zola-holidays" name="delivery[holidays]" placeholder="2027-04-13&#10;12-31" aria-describedby="zola-holidays-help">' . esc_textarea( implode( "\n", $days['holidays'] ) ) . '</textarea>', __( 'One date on a line: 2027-04-13 for that day only, or 12-31 for the day in every year.', 'zola' ) );
	zola_shop_rules_field_html( 'zola-cutoff', __( 'Orders leave the same day until', 'zola' ), '<input type="time" id="zola-cutoff" name="delivery[cutoff]" value="' . esc_attr( $days['cutoff'] ) . '" aria-describedby="zola-cutoff-help">', __( 'In the time of the site. Leave it empty when it does not matter.', 'zola' ) );
	zola_shop_rules_check_html( 'delivery[show]', __( 'Show the dates on the shop’s own product page', 'zola' ), $days['show'], __( 'A product page made in Zola Builder has an Estimated Delivery element for it.', 'zola' ) );
	echo '</div><p><button type="submit" class="button button-primary" name="do" value="days">' . esc_html__( 'Save the days', 'zola' ) . '</button></p></form>';
}

/* ---------- the form of a rule ---------- */

/** One field: its label, control and help. */
function zola_shop_rules_field_html( string $id, string $label, string $control, string $help = '', string $when = '' ): void {
	echo '<div class="zola-settings__field"' . ( '' === $when ? '' : ' data-when="' . esc_attr( $when ) . '"' ) . '><label class="zola-settings__name" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>' . $control . ( '' === $help ? '' : '<p class="description" id="' . esc_attr( $id ) . '-help">' . esc_html( $help ) . '</p>' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The callers escape the control.
}

/** A tick box with its words. */
function zola_shop_rules_check_html( string $name, string $label, bool $on, string $help = '', string $when = '' ): void {
	echo '<div class="zola-settings__field"' . ( '' === $when ? '' : ' data-when="' . esc_attr( $when ) . '"' ) . '><label><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( $on, true, false ) . '> ' . esc_html( $label ) . '</label>' . ( '' === $help ? '' : '<p class="description">' . esc_html( $help ) . '</p>' ) . '</div>';
}

/** The days of the week, from the one the site's weeks start on. */
function zola_shop_rules_weekdays_html( string $name, string $label, array $chosen, string $help ): void {
	global $wp_locale;
	echo '<fieldset class="zola-settings__field"><legend>' . esc_html( $label ) . '</legend><div class="zola-rules__days">';
	for ( $index = 0; $index < 7; $index++ ) {
		$day = ( (int) get_option( 'start_of_week' ) + $index ) % 7;
		printf( '<label><input type="checkbox" name="%1$s" value="%2$d"%3$s> %4$s</label>', esc_attr( $name ), (int) $day, checked( in_array( $day, $chosen, true ), true, false ), esc_html( $wp_locale->get_weekday( $day ) ) );
	}
	echo '</div><p class="description">' . esc_html( $help ) . '</p></fieldset>';
}

/** A list to choose from. */
function zola_shop_rules_select( string $id, string $name, array $choices, string $value, string $more = '' ): string {
	$options = '';
	foreach ( $choices as $choice => $label ) {
		$options .= '<option value="' . esc_attr( (string) $choice ) . '"' . selected( $value, (string) $choice, false ) . '>' . esc_html( $label ) . '</option>';
	}
	return '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $more . '>' . $options . '</select>';
}

/** A number. */
function zola_shop_rules_number( string $id, string $name, float $value, int $min, int $max, string $step = '1' ): string {
	return '<input type="number" class="small-text zola-rules__number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" min="' . $min . '" max="' . $max . '" step="' . esc_attr( $step ) . '">';
}

/** What is taken off: a number and what it is. */
function zola_shop_rules_off( string $id, string $name, array $off ): string {
	$symbol = html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' );
	return zola_shop_rules_number( $id, $name . '[value]', (float) $off['value'], 0, 9999999, 'any' ) . ' ' . zola_shop_rules_select( $id . '-type', $name . '[type]', array(
		'percent' => /* xgettext:no-php-format */ __( '% off', 'zola' ),
		/* translators: %s: the currency's symbol. */
		'amount'  => sprintf( __( '%s off each', 'zola' ), $symbol ),
		/* translators: %s: the currency's symbol. */
		'price'   => sprintf( __( '%s is the price of each', 'zola' ), $symbol ),
	), $off['type'], ' aria-label="' . esc_attr__( 'What the number is', 'zola' ) . '"' );
}

/** A field that searches the products of the shop. */
function zola_shop_rules_product_select( string $id, string $name, array $chosen, bool $many = true ): string {
	$options = '';
	foreach ( array_filter( $chosen ) as $product_id ) {
		$product  = wc_get_product( $product_id );
		$options .= $product ? '<option value="' . absint( $product_id ) . '" selected>' . esc_html( wp_strip_all_tags( $product->get_formatted_name() ) ) . '</option>' : '';
	}
	return '<select class="wc-product-search zola-rules__wide" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . ( $many ? ' multiple' : ' data-allow_clear="true"' ) . ' data-placeholder="' . esc_attr__( 'Search for a product…', 'zola' ) . '" data-action="woocommerce_json_search_products_and_variations">' . $options . '</select>';
}

/** Products and terms: which it is for, or which it leaves out. */
function zola_shop_rules_targets_html( string $part, array $chosen ): void {
	foreach ( zola_rule_targets() as $target => $label ) {
		$id   = 'zola-' . $part . '-' . $target;
		$name = 'rule[' . $part . '][' . $target . '][]';
		if ( 'product' === $target ) {
			zola_shop_rules_field_html( $id, $label, zola_shop_rules_product_select( $id, $name, $chosen['product'] ?? array() ) );
			continue;
		}
		$terms = get_terms( array( 'taxonomy' => $target, 'hide_empty' => false, 'number' => 1000 ) );
		if ( ! $terms || is_wp_error( $terms ) ) {
			continue;
		}
		$options = '';
		foreach ( $terms as $term ) {
			$above    = $term->parent ? get_term_parents_list( $term->parent, $target, array( 'link' => false, 'separator' => ' › ' ) ) : '';
			$options .= '<option value="' . absint( $term->term_id ) . '"' . selected( in_array( $term->term_id, $chosen[ $target ] ?? array(), true ), true, false ) . '>' . esc_html( ( is_string( $above ) ? $above : '' ) . $term->name ) . '</option>';
		}
		zola_shop_rules_field_html( $id, $label, '<select class="wc-enhanced-select zola-rules__wide" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" multiple>' . $options . '</select>' );
	}
}

/** One row of the quantity tiers. */
function zola_shop_rules_tier_html( string $index, array $tier ): string {
	return '<div class="zola-rules__tier"><label for="zola-tier-' . esc_attr( $index ) . '">' . esc_html__( 'From', 'zola' ) . '</label> ' . zola_shop_rules_number( 'zola-tier-' . $index, 'rule[tiers][' . $index . '][from]', $tier['from'], 2, 999 ) . ' <label for="zola-tier-off-' . esc_attr( $index ) . '">' . esc_html__( 'pieces:', 'zola' ) . '</label> ' . zola_shop_rules_off( 'zola-tier-off-' . $index, 'rule[tiers][' . $index . ']', $tier ) . ' <button type="button" class="button-link button-link-delete" data-zola-tier-remove>' . esc_html__( 'Remove', 'zola' ) . '</button></div>';
}

/** The form of a rule: a new one, perhaps from a ready-made one, or one of the list. */
function zola_shop_rule_form_html( string $kind, string $edit, string $start ): void {
	$tab    = zola_shop_rules_tabs()[ $kind ];
	$ready  = 'deals' === $kind ? zola_shop_rules_starts()[ $start ] ?? null : null;
	$stored = array_column( zola_rules( $kind ), null, 'id' )[ $edit ] ?? null;
	$rule   = $stored ?? zola_rule_clean( $kind, array( 'on' => 1 ) + ( $ready ? array( 'name' => $ready[0] ) + $ready[2] : array( 'min' => 1, 'max' => 3, 'show' => 1, 'repeat' => 1, 'off' => array( 'value' => 10 ) ) ) );
	if ( 'quantities' === $kind && ! $stored ) {
		$rule = array( 'min' => 0, 'max' => 0 ) + $rule;
	}
	zola_shop_rules_form_start( $kind, 'zola-rules__form' );
	?>
	<input type="hidden" name="rule[id]" value="<?php echo esc_attr( $rule['id'] ); ?>">
	<p><a href="<?php echo esc_url( zola_shop_rules_url( $kind ) ); ?>"><?php echo esc_html( '← ' . $tab['label'] ); ?></a></p>
	<h2 class="zola-rules__title"><?php echo esc_html( $stored ? __( 'Edit the rule', 'zola' ) : $tab['add'] ); ?></h2>
	<div class="zola-rules__columns">
		<div>
			<div class="zola-settings__panel">
				<?php
				zola_shop_rules_check_html( 'rule[on]', __( 'Turned on', 'zola' ), $rule['on'] );
				zola_shop_rules_field_html( 'zola-rule-name', __( 'Name', 'zola' ), '<input type="text" class="regular-text" id="zola-rule-name" name="rule[name]" maxlength="120" value="' . esc_attr( $rule['name'] ) . '" aria-describedby="zola-rule-name-help">', __( 'Only you see it.', 'zola' ) );
				call_user_func( 'zola_shop_rules_' . $kind . '_html', $rule );
				?>
			</div>
			<div class="zola-settings__panel">
				<h3><?php esc_html_e( 'Which products', 'zola' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Leave them all empty for every product. A category stands for the ones inside it too.', 'zola' ); ?></p>
				<?php zola_shop_rules_targets_html( 'in', $rule['in'] ); ?>
				<details<?php echo $rule['out'] ? ' open' : ''; ?>><summary><?php esc_html_e( 'Leave some out', 'zola' ); ?></summary><?php zola_shop_rules_targets_html( 'out', $rule['out'] ); ?></details>
			</div>
			<div class="zola-settings__panel">
				<h3><?php esc_html_e( 'When', 'zola' ); ?></h3>
				<?php
				zola_shop_rules_field_html( 'zola-rule-from', __( 'From', 'zola' ), '<input type="datetime-local" id="zola-rule-from" name="rule[from]" value="' . esc_attr( $rule['from'] ) . '">' );
				zola_shop_rules_field_html( 'zola-rule-until', __( 'Until', 'zola' ), '<input type="datetime-local" id="zola-rule-until" name="rule[until]" value="' . esc_attr( $rule['until'] ) . '" aria-describedby="zola-rule-until-help">', __( 'Both can be left empty. They are in the time of the site.', 'zola' ) );
				zola_shop_rules_weekdays_html( 'rule[days][]', __( 'Only on these days', 'zola' ), $rule['days'], __( 'None chosen is every day.', 'zola' ) );
				?>
			</div>
		</div>
		<aside class="zola-settings__panel zola-rules__preview" aria-labelledby="zola-rules-preview">
			<h3 id="zola-rules-preview"><?php esc_html_e( 'What it does', 'zola' ); ?></h3>
			<div class="zola-rules__example" aria-live="polite" data-zola-example><?php echo zola_shop_rule_example_html( $kind, $rule ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built. ?></div>
		</aside>
	</div>
	<div class="zola-settings__save"><button type="submit" class="button button-primary" name="do" value="save"><?php esc_html_e( 'Save the rule', 'zola' ); ?></button> <a class="button" href="<?php echo esc_url( zola_shop_rules_url( $kind ) ); ?>"><?php esc_html_e( 'Cancel', 'zola' ); ?></a></div>
	</form>
	<?php
}

/** What a discount does. The parts of every type are there; the script shows those of the type chosen. */
function zola_shop_rules_deals_html( array $rule ): void {
	$rule += array( 'off' => array( 'type' => 'percent', 'value' => 100 ), 'tiers' => array( array( 'from' => 3, 'type' => 'percent', 'value' => 10 ) ), 'together' => false, 'show' => true, 'combine' => false, 'buy' => array( 'by' => 'count', 'amount' => 2 ), 'get' => array( 'count' => 1, 'of' => 'cheapest', 'product' => 0, 'auto' => false ), 'repeat' => true, 'max' => 0 );
	zola_shop_rules_field_html( 'zola-rule-type', __( 'What customers get', 'zola' ), zola_shop_rules_select( 'zola-rule-type', 'rule[type]', array(
		'sale'  => __( 'Sale: the products cost less', 'zola' ),
		'tiers' => __( 'Buy more, save more', 'zola' ),
		'gift'  => __( 'Buy some, get some free or for less', 'zola' ),
	), $rule['type'] ) );

	zola_shop_rules_field_html( 'zola-rule-by', __( 'For customers who', 'zola' ), zola_shop_rules_select( 'zola-rule-by', 'rule[buy][by]', array( 'count' => __( 'buy this many', 'zola' ), 'spend' => __( 'spend this much', 'zola' ) ), $rule['buy']['by'] ) . ' ' . '<input type="number" class="small-text zola-rules__number" name="rule[buy][amount]" value="' . esc_attr( (string) $rule['buy']['amount'] ) . '" min="1" step="any" aria-label="' . esc_attr__( 'How many, or how much', 'zola' ) . '">', '', 'gift' );
	zola_shop_rules_field_html( 'zola-rule-count', __( 'How many they get', 'zola' ), zola_shop_rules_number( 'zola-rule-count', 'rule[get][count]', $rule['get']['count'], 1, 99 ), '', 'gift' );
	zola_shop_rules_field_html( 'zola-rule-of', __( 'What they get', 'zola' ), zola_shop_rules_select( 'zola-rule-of', 'rule[get][of]', array( 'cheapest' => __( 'The cheapest of the products they buy', 'zola' ), 'product' => __( 'A product I choose', 'zola' ) ), $rule['get']['of'] ), '', 'gift' );
	zola_shop_rules_field_html( 'zola-rule-product', __( 'The product', 'zola' ), zola_shop_rules_product_select( 'zola-rule-product', 'rule[get][product]', array( $rule['get']['product'] ), false ), '', 'gift/product' );

	zola_shop_rules_field_html( 'zola-rule-off', __( 'Discount', 'zola' ), zola_shop_rules_off( 'zola-rule-off', 'rule[off]', $rule['off'] ), __( '100% makes it free.', 'zola' ), 'sale gift' );
	zola_shop_rules_check_html( 'rule[get][auto]', __( 'Put the gift in the cart by itself', 'zola' ), $rule['get']['auto'], __( 'Only when it is free and has no choices to make.', 'zola' ), 'gift/product' );
	zola_shop_rules_check_html( 'rule[repeat]', __( 'Again for every time they reach it', 'zola' ), $rule['repeat'], '', 'gift' );
	zola_shop_rules_field_html( 'zola-rule-max', __( 'At most in one order', 'zola' ), zola_shop_rules_number( 'zola-rule-max', 'rule[max]', $rule['max'], 0, 999 ), __( '0 is no limit.', 'zola' ), 'gift' );

	echo '<fieldset class="zola-settings__field" data-when="tiers"><legend>' . esc_html__( 'Price by quantity', 'zola' ) . '</legend><div data-zola-tiers>';
	foreach ( $rule['tiers'] as $index => $tier ) {
		echo zola_shop_rules_tier_html( (string) $index, $tier ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped where it is built.
	}
	echo '</div><template>' . zola_shop_rules_tier_html( '%', array( 'from' => 2, 'type' => 'percent', 'value' => 10 ) ) . '</template><button type="button" class="button" data-zola-tier-add>' . esc_html__( 'Add a step', 'zola' ) . '</button></fieldset>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- As above.
	zola_shop_rules_check_html( 'rule[together]', __( 'Count all these products together', 'zola' ), $rule['together'], __( 'Mix and match: three different ones count as three.', 'zola' ), 'tiers' );

	zola_shop_rules_field_html( 'zola-rule-text', __( 'Words customers see', 'zola' ), '<input type="text" class="regular-text" id="zola-rule-text" name="rule[text]" maxlength="160" value="' . esc_attr( $rule['text'] ) . '" aria-describedby="zola-rule-text-help">', __( 'Leave it empty and the shop says it by itself, such as “Buy 2, get 1 free”.', 'zola' ), 'tiers gift' );
	zola_shop_rules_check_html( 'rule[show]', __( 'Show it on the shop’s own product page', 'zola' ), $rule['show'], __( 'A product page made in Zola Builder has the elements Product Offers and Product Deal Tiers for it.', 'zola' ), 'tiers gift' );
	zola_shop_rules_check_html( 'rule[skip_sale]', __( 'Leave out products that are on sale already', 'zola' ), $rule['skip_sale'] );
	zola_shop_rules_check_html( 'rule[combine]', __( 'May be combined with the offers above it in the list', 'zola' ), $rule['combine'], '', 'tiers gift' );
}

/** How many can be ordered. */
function zola_shop_rules_quantities_html( array $rule ): void {
	zola_shop_rules_field_html( 'zola-rule-min', __( 'At least', 'zola' ), zola_shop_rules_number( 'zola-rule-min', 'rule[min]', $rule['min'], 0, 9999 ) );
	zola_shop_rules_field_html( 'zola-rule-max', __( 'At most', 'zola' ), zola_shop_rules_number( 'zola-rule-max', 'rule[max]', $rule['max'], 0, 9999 ), __( '0 is no limit. All choices of a product count together.', 'zola' ) );
	zola_shop_rules_field_html( 'zola-rule-step', __( 'In packs of', 'zola' ), zola_shop_rules_number( 'zola-rule-step', 'rule[step]', $rule['step'], 1, 9999 ), __( '1 sells single pieces.', 'zola' ) );
}

/** How long it takes. */
function zola_shop_rules_delivery_html( array $rule ): void {
	zola_shop_rules_field_html( 'zola-rule-min', __( 'Fewest days', 'zola' ), zola_shop_rules_number( 'zola-rule-min', 'rule[min]', $rule['min'], 0, 365 ) );
	zola_shop_rules_field_html( 'zola-rule-max', __( 'Most days', 'zola' ), zola_shop_rules_number( 'zola-rule-max', 'rule[max]', $rule['max'], 0, 365 ), __( 'Working days, counted from the day the order leaves.', 'zola' ) );
}

/** A badge's words and color. */
function zola_shop_rules_badges_html( array $rule ): void {
	$named = array( '' => __( 'The color of the sale badge', 'zola' ) );
	foreach ( zola_builder_global_colors() as $name => $color ) {
		$named[ 'global:' . $name ] = $color['label'];
	}
	$own = '' !== $rule['color'] && ! isset( $named[ $rule['color'] ] );
	zola_shop_rules_field_html( 'zola-rule-text', __( 'Words', 'zola' ), '<input type="text" class="regular-text" id="zola-rule-text" name="rule[text]" maxlength="40" required value="' . esc_attr( $rule['text'] ) . '">' );
	zola_shop_rules_field_html( 'zola-rule-color', __( 'Color', 'zola' ), zola_shop_rules_select( 'zola-rule-color', 'rule[color]', $named + array( 'own' => __( 'Another one:', 'zola' ) ), $own ? 'own' : $rule['color'] ) . ' <input type="color" name="rule[color_own]" value="' . esc_attr( $own ? zola_builder_color_hex( $rule['color'] ) : '#16181d' ) . '" aria-label="' . esc_attr__( 'Another color', 'zola' ) . '">', __( 'The words turn light or dark by themselves, so they can be read.', 'zola' ) );
}
