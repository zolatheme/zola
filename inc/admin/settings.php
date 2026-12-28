<?php
/**
 * Zola > Settings: a Modules tab that turns the theme's features on and off,
 * and tabs with the settings of the shop, single posts, code in every page,
 * maintenance, speed and connections.
 *
 * Every setting is a theme mod the feature itself reads. Its default here is
 * the one the feature falls back to, so opening or saving this screen changes
 * nothing until something is changed on it; a setting put back to its default
 * is removed again.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- what there is to set ---------- */

/** The tabs, in order: key => label. The shop's tab needs WooCommerce. */
function zola_settings_tabs(): array {
	$tabs = array(
		'modules'     => __( 'Modules', 'zola' ),
		'shop'        => __( 'Shop', 'zola' ),
		'posts'       => __( 'Single posts', 'zola' ),
		'code'        => __( 'Custom code', 'zola' ),
		'forms'       => __( 'Forms', 'zola' ),
		'notices'     => __( 'Notices', 'zola' ),
		'maintenance' => __( 'Maintenance', 'zola' ),
		'speed'       => __( 'Speed', 'zola' ),
		'connections' => __( 'Connections', 'zola' ),
	);
	if ( ! class_exists( 'WooCommerce' ) ) {
		unset( $tabs['shop'] );
	}
	return $tabs;
}

/**
 * The settings: theme mod => field.
 *
 * A field has its tab, a label, a type (switch, select, number, text, link,
 * email, code, token, roles) and its default, and may have a heading that starts a
 * group, help, choices, limits (min, max) and a capability it needs.
 */
function zola_settings_fields(): array {
	$switch = static fn( string $tab, string $label, bool $default, string $help = '', string $heading = '' ): array => array( 'tab' => $tab, 'type' => 'switch', 'label' => $label, 'default' => $default, 'help' => $help, 'heading' => $heading );

	$fields = array(
		'zola_single_image'  => $switch( 'posts', __( 'Show the featured image', 'zola' ), true ),
		'zola_single_meta'   => $switch( 'posts', __( 'Show the date and author above the title', 'zola' ), true ),
		'zola_single_author' => $switch( 'posts', __( 'Show an author box after the post', 'zola' ), false ),
		'zola_single_nav'    => $switch( 'posts', __( 'Show links to the previous and next post', 'zola' ), false ),
		'zola_code_head'     => array(
			'tab'        => 'code',
			'type'       => 'code',
			'label'      => __( 'Top of every page', 'zola' ),
			'help'       => __( 'Printed in the <head>, such as an analytics tag.', 'zola' ),
			'default'    => '',
			'capability' => 'unfiltered_html',
		),
		'zola_code_body'     => array(
			'tab'        => 'code',
			'type'       => 'code',
			'label'      => __( 'Start of the page body', 'zola' ),
			'help'       => __( 'Printed right after <body>, such as the second part of a tag manager.', 'zola' ),
			'default'    => '',
			'capability' => 'unfiltered_html',
		),
		'zola_code_footer'   => array(
			'tab'        => 'code',
			'type'       => 'code',
			'label'      => __( 'End of every page', 'zola' ),
			'help'       => __( 'Printed before </body>, such as a chat widget.', 'zola' ),
			'default'    => '',
			'capability' => 'unfiltered_html',
		),
		'zola_form_to'               => array( 'tab' => 'forms', 'type' => 'email', 'label' => __( 'Send messages to', 'zola' ), 'help' => __( 'For every form that names no address of its own. Empty: the site’s admin email.', 'zola' ), 'default' => '' ),
		'zola_messages_days'         => array( 'tab' => 'forms', 'type' => 'number', 'label' => __( 'Days to keep messages in the dashboard', 'zola' ), 'help' => __( 'Older ones are deleted for good once a day. 0 keeps them until you delete them.', 'zola' ), 'default' => 0, 'min' => 0, 'max' => 3650 ),
		'zola_cookie_notice_delay'   => array( 'tab' => 'notices', 'type' => 'number', 'heading' => __( 'Cookie notice', 'zola' ), 'label' => __( 'Seconds before it shows', 'zola' ), 'help' => __( 'Its words and colors are in Customizer > Cookie Consent, or make one of your own in Zola > Site Builder.', 'zola' ), 'default' => 0, 'min' => 0, 'max' => 60 ),
		'zola_cookie_notice_version' => array( 'tab' => 'notices', 'type' => 'text', 'label' => __( 'Version', 'zola' ), 'help' => __( 'Change it after changing what the notice says, and everyone is asked again.', 'zola' ), 'default' => '1' ),
		'zola_age_gate_where'        => array(
			'tab'     => 'notices',
			'type'    => 'select',
			'heading' => __( 'Age gate', 'zola' ),
			'label'   => __( 'Ask on', 'zola' ),
			'help'    => __( 'The privacy policy can always be read.', 'zola' ),
			'default' => 'all',
			'choices' => array( 'all' => __( 'Every page', 'zola' ) ) + ( class_exists( 'WooCommerce' ) ? array( 'shop' => __( 'The shop’s pages', 'zola' ) ) : array() ),
		),
		'zola_age_gate_age'          => array( 'tab' => 'notices', 'type' => 'number', 'label' => __( 'Lowest age', 'zola' ), 'help' => __( 'The age, the address and the days are for the theme’s own window. One made in Zola > Site Builder has them in the options of its Age Gate element.', 'zola' ), 'default' => 20, 'min' => 1, 'max' => 99 ),
		'zola_age_gate_leave'        => array( 'tab' => 'notices', 'type' => 'link', 'label' => __( 'Where the No button leads (empty: a short message)', 'zola' ), 'default' => '' ),
		'zola_age_gate_days'         => array( 'tab' => 'notices', 'type' => 'number', 'label' => __( 'Days to remember the answer', 'zola' ), 'default' => 30, 'min' => 0, 'max' => 365 ),
		'zola_age_gate_version'      => array( 'tab' => 'notices', 'type' => 'number', 'label' => __( 'Version', 'zola' ), 'help' => __( 'Raise it to ask everyone again, for example after changing the age.', 'zola' ), 'default' => 1, 'min' => 1, 'max' => 9999 ),
		'zola_maintenance'   => array(
			'tab'     => 'maintenance',
			'type'    => 'select',
			'label'   => __( 'Close the site to visitors', 'zola' ),
			'help'    => __( 'Visitors see one page; people who can edit posts see the site as usual. Under maintenance, search engines are told to come back later.', 'zola' ),
			'default' => 'off',
			'choices' => array(
				'off'         => __( 'Open', 'zola' ),
				'coming'      => __( 'Coming soon', 'zola' ),
				'maintenance' => __( 'Under maintenance', 'zola' ),
			),
		),
		'zola_maintenance_block' => array(
			'tab'     => 'maintenance',
			'type'    => 'select',
			'label'   => __( 'What visitors see', 'zola' ),
			'help'    => __( 'A saved Block, made in Zola Builder, or a short message with the site name.', 'zola' ),
			'default' => 0,
			'choices' => array( 0 => __( 'A short message', 'zola' ) ) + zola_footer_block_choices(),
		),
		'zola_maintenance_roles' => array(
			'tab'     => 'maintenance',
			'type'    => 'roles',
			'label'   => __( 'Also show the site to', 'zola' ),
			'help'    => __( 'People with these roles see the site once they are signed in.', 'zola' ),
			'default' => array(),
			'choices' => zola_settings_visitor_roles(),
		),
		'zola_disable_emoji'  => $switch( 'speed', __( 'Leave out the WordPress emoji script', 'zola' ), false, __( 'Browsers draw emoji themselves.', 'zola' ) ),
		'zola_disable_embeds' => $switch( 'speed', __( 'Leave out the links that let other sites embed your posts', 'zola' ), false ),
		'zola_instagram_token' => array(
			'tab'     => 'connections',
			'type'    => 'token',
			'label'   => __( 'Instagram access token', 'zola' ),
			'help'    => __( 'For the Instagram element, which shows the latest posts of the account the token belongs to.', 'zola' ),
			'default' => '',
		),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$fields += array(
			'zola_shop_columns'    => array(
				'tab'     => 'shop',
				'type'    => 'select',
				'heading' => __( 'Product lists', 'zola' ),
				'label'   => __( 'Product columns', 'zola' ),
				'default' => 3,
				'choices' => array( 2 => '2', 3 => '3', 4 => '4' ),
			),
			'zola_shop_per_page'   => array( 'tab' => 'shop', 'type' => 'number', 'label' => __( 'Products per shop page', 'zola' ), 'default' => 12, 'min' => 1, 'max' => 100 ),
			'zola_shop_pagination' => array(
				'tab'     => 'shop',
				'type'    => 'select',
				'label'   => __( 'How visitors reach more products', 'zola' ),
				'default' => 'numbers',
				'choices' => zola_load_more_choices(),
			),
			'zola_shop_sale_badge' => array(
				'tab'     => 'shop',
				'type'    => 'select',
				'label'   => __( 'Sale badge', 'zola' ),
				'default' => 'percent',
				'choices' => array( 'percent' => __( 'Discount, such as -20%', 'zola' ), 'text' => __( 'The word “Sale!”', 'zola' ) ),
			),
			'zola_badge_new'       => $switch( 'shop', __( 'New badge on products added lately', 'zola' ), false ),
			'zola_badge_new_days'  => array( 'tab' => 'shop', 'type' => 'number', 'label' => __( 'Days a product is new', 'zola' ), 'default' => 30, 'min' => 1, 'max' => 365 ),
			'zola_badge_sold_out'  => $switch( 'shop', __( 'Sold out badge', 'zola' ), false, __( 'Badges with words of your own are in Zola > Shop rules > Badges.', 'zola' ) ),
			'zola_shop_quick_view' => $switch( 'shop', __( 'Quick view button on products', 'zola' ), true, __( 'What its window shows can be made in Zola > Site Builder.', 'zola' ) ),
			'zola_shop_mini_cart'  => $switch( 'shop', __( 'Show the cart contents when pointing at the header cart', 'zola' ), true, '', __( 'Cart', 'zola' ) ),
			'zola_side_cart'       => $switch( 'shop', __( 'Side cart', 'zola' ), false, __( 'The header cart opens a panel at the side of the screen, where visitors can change how many they buy.', 'zola' ) ),
			'zola_side_cart_open'  => $switch( 'shop', __( 'Open the side cart when something is added', 'zola' ), true, __( 'Products are then added without leaving the page, on the product page too.', 'zola' ) ),
			'zola_product_layout'  => array(
				'tab'     => 'shop',
				'type'    => 'select',
				'heading' => __( 'Product page', 'zola' ),
				'label'   => __( 'Product page layout', 'zola' ),
				'help'    => __( 'For the shop’s own product page. A product page template made in Zola Builder replaces it.', 'zola' ),
				'default' => 'left',
				'choices' => zola_product_layout_choices(),
			),
			'zola_product_sticky'     => $switch( 'shop', __( 'Keep the product details in view beside a long gallery', 'zola' ), false ),
			'zola_sticky_add_to_cart' => $switch( 'shop', __( 'Sticky Add to cart bar', 'zola' ), false, __( 'A bar at the bottom of the screen once the product’s own button has scrolled away.', 'zola' ) ),
			'zola_swatches'           => array(
				'tab'     => 'shop',
				'type'    => 'select',
				'heading' => __( 'Swatches', 'zola' ),
				'label'   => __( 'Product choices as swatches', 'zola' ),
				'help'    => __( 'Give a value of an attribute a colour or a picture in Products > Attributes.', 'zola' ),
				'default' => 'colors',
				'choices' => array(
					'colors' => __( 'Colours and pictures as swatches, the rest as lists', 'zola' ),
					'all'    => __( 'Every choice as swatches or buttons', 'zola' ),
					'off'    => __( 'Drop-down lists only', 'zola' ),
				),
			),
			'zola_swatches_in_lists' => $switch( 'shop', __( 'Show the colours under products in lists', 'zola' ), true ),
			'zola_shop_filters'      => array(
				'tab'     => 'shop',
				'type'    => 'select',
				'heading' => __( 'Filters', 'zola' ),
				'label'   => __( 'Filters on the shop’s lists', 'zola' ),
				'help'    => __( 'Shows the Shop filters widget area (Appearance > Widgets), or the shop’s own filters while it is empty.', 'zola' ),
				'default' => 'off',
				'choices' => array(
					'off'     => __( 'None', 'zola' ),
					'sidebar' => __( 'A sidebar beside the products', 'zola' ),
					'panel'   => __( 'A Filter button that opens a panel', 'zola' ),
				),
			),
			'zola_shop_ajax_filters' => $switch( 'shop', __( 'Change the list without reloading the page', 'zola' ), true, __( 'Filters, the sort order and page numbers update the products in place.', 'zola' ) ),
			'zola_catalog_mode'      => array(
				'tab'     => 'shop',
				'type'    => 'select',
				'heading' => __( 'Catalog mode', 'zola' ),
				'label'   => __( 'Show the products without taking orders', 'zola' ),
				'default' => 'off',
				'choices' => array(
					'off'   => __( 'Off: a shop', 'zola' ),
					'buy'   => __( 'Prices shown, nothing to buy', 'zola' ),
					'price' => __( 'No prices and nothing to buy', 'zola' ),
				),
			),
			'zola_catalog_guests_only' => $switch( 'shop', __( 'Only for visitors who are not signed in', 'zola' ), false, __( 'Customers with an account still see prices and buy.', 'zola' ) ),
			'zola_catalog_button_text' => array( 'tab' => 'shop', 'type' => 'text', 'label' => __( 'Button on the product page instead', 'zola' ), 'default' => '', 'placeholder' => __( 'Ask about this product', 'zola' ) ),
			'zola_catalog_button_url'  => array( 'tab' => 'shop', 'type' => 'link', 'label' => __( 'The button’s address', 'zola' ), 'help' => __( 'Such as your contact page. {product} becomes the product’s name. Leave empty for no button.', 'zola' ), 'default' => '' ),
		);
	}

	/**
	 * Filters the settings of Zola > Settings. Each key must be a theme mod.
	 *
	 * @param array $fields theme mod => field.
	 */
	return (array) apply_filters( 'zola_settings_fields', $fields );
}

/** The roles that cannot edit posts, so do not see a closed site anyway: slug => name. */
function zola_settings_visitor_roles(): array {
	$roles = array();
	foreach ( wp_roles()->roles as $slug => $role ) {
		if ( empty( $role['capabilities']['edit_posts'] ) ) {
			$roles[ $slug ] = translate_user_role( $role['name'] );
		}
	}
	return $roles;
}

/**
 * The features on the Modules tab: theme mod => module.
 *
 * A module has a group (general, shop), an icon, a title, one line of text, its
 * default, what is stored for off and on, and where its settings are.
 */
function zola_settings_modules(): array {
	$customizer = static fn( string $section ): string => admin_url( 'customize.php?autofocus[section]=' . $section );
	$tab        = static fn( string $name ): string => zola_settings_url( $name );
	$modules    = array(
		'zola_live_search'           => array( 'group' => 'general', 'icon' => 'search', 'title' => __( 'Live search', 'zola' ), 'text' => __( 'Results show under the search box as the visitor types.', 'zola' ), 'default' => true, 'more' => $customizer( 'zola_header_search' ) ),
		'zola_share_enabled'         => array( 'group' => 'general', 'icon' => 'share', 'title' => __( 'Share links', 'zola' ), 'text' => __( 'Links to share a post, under its text.', 'zola' ), 'default' => true, 'more' => $customizer( 'zola_share' ) ),
		'zola_breadcrumbs'           => array( 'group' => 'general', 'icon' => 'chevrons-right', 'title' => __( 'Breadcrumbs', 'zola' ), 'text' => __( 'The way back to the pages above, at the top of a page.', 'zola' ), 'default' => false, 'more' => $customizer( 'zola_pages' ) ),
		'zola_back_to_top_button'    => array( 'group' => 'general', 'icon' => 'arrow-up', 'title' => __( 'Back to top button', 'zola' ), 'text' => __( 'A floating button once the visitor has scrolled down.', 'zola' ), 'default' => false, 'more' => $customizer( 'zola_footer' ) ),
		'zola_cookie_notice_enabled' => array( 'group' => 'general', 'icon' => 'cookie', 'title' => __( 'Cookie notice', 'zola' ), 'text' => __( 'Asks visitors about cookies on their first visit.', 'zola' ), 'default' => false, 'more' => $tab( 'notices' ) ),
		'zola_age_gate'              => array( 'group' => 'general', 'icon' => 'user-shield', 'title' => __( 'Age gate', 'zola' ), 'text' => __( 'Asks visitors to confirm their age before they see the site.', 'zola' ), 'default' => false, 'more' => $tab( 'notices' ) ),
		'zola_maintenance'           => array( 'group' => 'general', 'icon' => 'lock', 'title' => __( 'Coming soon page', 'zola' ), 'text' => __( 'Closes the site to visitors and shows them one page.', 'zola' ), 'default' => 'off', 'off' => 'off', 'on' => 'coming', 'more' => $tab( 'maintenance' ) ),
		'zola_ai'                    => array( 'group' => 'general', 'icon' => 'robot', 'title' => __( 'AI apps', 'zola' ), 'text' => __( 'An AI app you use can build and change the site when you ask it to.', 'zola' ), 'default' => false, 'more' => zola_ai_screen_url() ),
	);
	if ( class_exists( 'WooCommerce' ) ) {
		$modules += array(
			'zola_shop_quick_view'    => array( 'group' => 'shop', 'icon' => 'eye', 'title' => __( 'Quick view', 'zola' ), 'text' => __( 'Look at a product in a window without leaving the list.', 'zola' ), 'default' => true, 'more' => $tab( 'shop' ) ),
			'zola_shop_mini_cart'     => array( 'group' => 'shop', 'icon' => 'shopping-cart', 'title' => __( 'Mini cart', 'zola' ), 'text' => __( 'The cart’s contents under the cart in the header.', 'zola' ), 'default' => true, 'more' => $tab( 'shop' ) ),
			'zola_side_cart'          => array( 'group' => 'shop', 'icon' => 'layout-sidebar-right', 'title' => __( 'Side cart', 'zola' ), 'text' => __( 'A cart that opens at the side when something is added.', 'zola' ), 'default' => false, 'more' => $tab( 'shop' ) ),
			'zola_swatches'           => array( 'group' => 'shop', 'icon' => 'palette', 'title' => __( 'Swatches', 'zola' ), 'text' => __( 'Product choices as colours and pictures instead of lists.', 'zola' ), 'default' => 'colors', 'off' => 'off', 'on' => 'colors', 'more' => $tab( 'shop' ) ),
			'zola_shop_filters'       => array( 'group' => 'shop', 'icon' => 'filter', 'title' => __( 'Shop filters', 'zola' ), 'text' => __( 'Narrow the shop’s lists by price, category and more.', 'zola' ), 'default' => 'off', 'off' => 'off', 'on' => 'sidebar', 'more' => $tab( 'shop' ) ),
			'zola_sticky_add_to_cart' => array( 'group' => 'shop', 'icon' => 'shopping-bag', 'title' => __( 'Sticky Add to cart', 'zola' ), 'text' => __( 'The buy button stays at hand on a long product page.', 'zola' ), 'default' => false, 'more' => $tab( 'shop' ) ),
			'zola_catalog_mode'       => array( 'group' => 'shop', 'icon' => 'building-store', 'title' => __( 'Catalog mode', 'zola' ), 'text' => __( 'Show the products without a cart or checkout.', 'zola' ), 'default' => 'off', 'off' => 'off', 'on' => 'buy', 'more' => $tab( 'shop' ) ),
		);
	}

	/**
	 * Filters the features on the Modules tab. Each key must be a theme mod.
	 *
	 * @param array $modules theme mod => module.
	 */
	return (array) apply_filters( 'zola_settings_modules', $modules );
}

/* ---------- reading and saving ---------- */

/**
 * Clean one value for a field. Null for one that cannot be kept.
 *
 * @param array $field The field.
 * @param mixed $value What was sent or stored.
 */
function zola_settings_clean( array $field, mixed $value ): mixed {
	if ( 'roles' === $field['type'] ) {
		return array_values( array_intersect( array_keys( $field['choices'] ), array_filter( (array) $value, 'is_string' ) ) );
	}
	if ( ! is_scalar( $value ) ) {
		return null;
	}
	switch ( $field['type'] ) {
		case 'switch':
			return wp_validate_boolean( $value );
		case 'select':
			if ( ! array_key_exists( (string) $value, $field['choices'] ) ) {
				return null;
			}
			return is_int( $field['default'] ) ? (int) $value : (string) $value;
		case 'number':
			return is_numeric( $value ) ? max( $field['min'], min( $field['max'], (int) $value ) ) : null;
		case 'link':
			// {product} is not an address character: it is set aside while the address is cleaned.
			return str_replace( 'ZOLAPRODUCT', '{product}', esc_url_raw( str_replace( '{product}', 'ZOLAPRODUCT', trim( (string) $value ) ) ) );
		case 'email':
			return '' === trim( (string) $value ) || is_email( trim( (string) $value ) ) ? sanitize_email( (string) $value ) : null;
		case 'code':
			return trim( (string) $value );
		case 'token':
			return zola_instagram_sanitize_token( (string) $value );
	}
	return sanitize_text_field( (string) $value );
}

/** A setting's value now. */
function zola_settings_value( string $key, array $field ): mixed {
	return zola_settings_clean( $field, get_theme_mod( $key, $field['default'] ) ) ?? $field['default'];
}

/** Whether a module is on. */
function zola_settings_module_on( string $key, array $module ): bool {
	$value = get_theme_mod( $key, $module['default'] );
	return isset( $module['off'] ) ? $module['off'] !== $value : wp_validate_boolean( $value );
}

/** Store a theme mod, or remove it when it is the default. True when that changed it. */
function zola_settings_store( string $key, mixed $value, mixed $default ): bool {
	if ( get_theme_mod( $key, $default ) === $value ) {
		return false;
	}
	if ( $value === $default ) {
		remove_theme_mod( $key );
	} else {
		set_theme_mod( $key, $value );
	}
	return true;
}

/**
 * Save what was sent for one tab. Only fields that were sent are touched, and
 * only those the user may change. Gives back how many changed.
 *
 * @param string $tab  The tab.
 * @param array  $sent theme mod => value, unslashed.
 */
function zola_settings_save( string $tab, array $sent ): int {
	$changed = 0;
	if ( 'modules' === $tab ) {
		foreach ( zola_settings_modules() as $key => $module ) {
			// Turning on what is on already keeps the way it was set up.
			if ( ! isset( $sent[ $key ] ) || zola_settings_module_on( $key, $module ) === (bool) $sent[ $key ] ) {
				continue;
			}
			$on       = (bool) $sent[ $key ];
			$changed += (int) zola_settings_store( $key, $on ? ( $module['on'] ?? true ) : ( $module['off'] ?? false ), $module['default'] );
		}
		return $changed;
	}
	foreach ( zola_settings_fields() as $key => $field ) {
		if ( $tab !== $field['tab'] || ! isset( $sent[ $key ] ) || ! current_user_can( $field['capability'] ?? 'edit_theme_options' ) ) {
			continue;
		}
		$value = zola_settings_clean( $field, $sent[ $key ] );
		if ( null !== $value ) {
			$changed += (int) zola_settings_store( $key, $value, $field['default'] );
		}
	}
	return $changed;
}

/** Pages kept by the cache plugin still show the site as it was set before. */
function zola_settings_changed(): void {
	do_action( 'litespeed_purge_all', 'zola settings' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
}

/** The screen's address, on one of its tabs. */
function zola_settings_url( string $tab = 'modules', array $args = array() ): string {
	return add_query_arg( array( 'page' => 'zola-settings', 'tab' => $tab ) + $args, admin_url( 'admin.php' ) );
}

/** The form posts here. */
function zola_settings_handle_save(): void {
	check_admin_referer( 'zola_settings' );
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change these settings.', 'zola' ), '', array( 'response' => 403 ) );
	}
	$tab = isset( $_POST['tab'] ) ? sanitize_key( wp_unslash( $_POST['tab'] ) ) : '';
	if ( ! isset( zola_settings_tabs()[ $tab ] ) ) {
		$tab = 'modules';
	}
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each value is cleaned for its field.
	$sent    = isset( $_POST['zola'] ) && is_array( $_POST['zola'] ) ? wp_unslash( $_POST['zola'] ) : array();
	$changed = zola_settings_save( $tab, $sent );
	$link    = isset( $_POST['zola_link'] ) ? sanitize_key( wp_unslash( $_POST['zola_link'] ) ) : '';
	if ( 'maintenance' === $tab && in_array( $link, array( 'new', 'remove' ), true ) ) {
		$changed += (int) zola_settings_store( 'zola_maintenance_key', 'new' === $link ? wp_generate_password( 24, false ) : '', '' );
	}
	if ( $changed ) {
		zola_settings_changed();
	}
	wp_safe_redirect( zola_settings_url( $tab, array( 'saved' => 1 ) ) );
	exit;
}
add_action( 'admin_post_zola_settings', 'zola_settings_handle_save' );

/* ---------- the screen ---------- */

/** Zola > Settings. */
function zola_render_settings_page(): void {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$tabs = zola_settings_tabs();
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- these only choose what is shown.
	$tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'modules';
	$saved = isset( $_GET['saved'] );
	// phpcs:enable
	$tab    = isset( $tabs[ $tab ] ) ? $tab : 'modules';
	$script = '/assets/js/admin/settings.js';
	wp_enqueue_script( 'zola-settings', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), true );
	?>
	<div class="wrap zola-admin-page zola-settings">
		<h1><?php esc_html_e( 'Settings', 'zola' ); ?></h1>
		<?php if ( $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'zola' ); ?></p></div>
		<?php endif; ?>
		<div class="zola-settings__layout">
			<nav class="zola-settings__tabs" aria-label="<?php esc_attr_e( 'Settings', 'zola' ); ?>">
				<?php foreach ( $tabs as $name => $label ) : ?>
					<a href="<?php echo esc_url( zola_settings_url( $name ) ); ?>"<?php echo $name === $tab ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>
			<form class="zola-settings__form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="zola_settings">
				<input type="hidden" name="tab" value="<?php echo esc_attr( $tab ); ?>">
				<?php wp_nonce_field( 'zola_settings' ); ?>
				<h2 class="screen-reader-text"><?php echo esc_html( $tabs[ $tab ] ); ?></h2>
				<?php
				if ( 'modules' === $tab ) {
					zola_settings_modules_html();
				} else {
					zola_settings_fields_html( $tab );
				}
				?>
				<div class="zola-settings__save">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save changes', 'zola' ); ?></button>
					<?php /* translators: %d: how many settings were changed and not saved yet. */ ?>
					<span class="zola-settings__changes" role="status" data-one="<?php esc_attr_e( 'You have 1 unsaved change', 'zola' ); ?>" data-many="<?php esc_attr_e( 'You have %d unsaved changes', 'zola' ); ?>"></span>
				</div>
			</form>
		</div>
	</div>
	<?php
}

/** The Modules tab: a card with a switch for each feature. */
function zola_settings_modules_html(): void {
	$modules = zola_settings_modules();
	foreach ( array( 'general' => __( 'General', 'zola' ), 'shop' => __( 'Shop', 'zola' ) ) as $group => $label ) {
		$cards = array_filter( $modules, static fn( array $module ): bool => $group === $module['group'] );
		if ( ! $cards ) {
			continue;
		}
		$on = count( array_filter( $cards, static fn( array $module, string $key ): bool => zola_settings_module_on( $key, $module ), ARRAY_FILTER_USE_BOTH ) );
		?>
		<section class="zola-settings__group">
			<div class="zola-settings__group-head">
				<h3><?php echo esc_html( $label ); ?></h3>
				<?php /* translators: 1: how many features are on, 2: how many there are. */ ?>
				<span><?php echo esc_html( sprintf( __( '%1$d of %2$d on', 'zola' ), $on, count( $cards ) ) ); ?></span>
			</div>
			<div class="zola-settings__modules">
				<?php foreach ( $cards as $key => $module ) : ?>
					<div class="zola-settings__module">
						<span class="zola-settings__icon" aria-hidden="true"><?php echo zola_icon( $module['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG from the theme's own set. ?></span>
						<div>
							<label class="zola-settings__name" for="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $module['title'] ); ?></label>
							<p id="<?php echo esc_attr( $key ); ?>-help"><?php echo esc_html( $module['text'] ); ?></p>
							<?php /* translators: %s: the name of a feature. */ ?>
							<a href="<?php echo esc_url( $module['more'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Settings of %s', 'zola' ), $module['title'] ) ); ?>"><?php esc_html_e( 'Settings', 'zola' ); ?></a>
						</div>
						<?php zola_settings_switch_html( $key, zola_settings_module_on( $key, $module ) ); ?>
					</div>
				<?php endforeach; ?>
			</div>
		</section>
		<?php
	}
}

/** A switch. The hidden 0 says "off", so a setting that was not on the page is told apart from one turned off. */
function zola_settings_switch_html( string $key, bool $on ): void {
	?>
	<input type="hidden" name="zola[<?php echo esc_attr( $key ); ?>]" value="0">
	<input type="checkbox" role="switch" class="zola-switch" id="<?php echo esc_attr( $key ); ?>" name="zola[<?php echo esc_attr( $key ); ?>]" value="1" aria-describedby="<?php echo esc_attr( $key ); ?>-help"<?php checked( $on ); ?>>
	<?php
}

/** The settings of one tab. */
function zola_settings_fields_html( string $tab ): void {
	$fields = array_filter( zola_settings_fields(), static fn( array $field ): bool => $tab === $field['tab'] );
	$shown  = array_filter( $fields, static fn( array $field ): bool => current_user_can( $field['capability'] ?? 'edit_theme_options' ) );
	if ( count( $shown ) < count( $fields ) ) {
		echo '<p class="zola-settings__note">' . esc_html__( 'Only people who may post any HTML can change this code.', 'zola' ) . '</p>';
	}
	echo '<div class="zola-settings__panel">';
	foreach ( $shown as $key => $field ) {
		if ( ! empty( $field['heading'] ) ) {
			echo '<h3>' . esc_html( $field['heading'] ) . '</h3>';
		}
		zola_settings_field_html( $key, $field );
	}
	if ( 'maintenance' === $tab ) {
		zola_settings_link_html();
	}
	echo '</div>';
}

/** One setting: its label, control and help. */
function zola_settings_field_html( string $key, array $field ): void {
	$value = zola_settings_value( $key, $field );
	$name  = 'zola[' . $key . ']';
	$help  = (string) ( $field['help'] ?? '' );
	echo '<div class="zola-settings__field zola-settings__field--' . esc_attr( $field['type'] ) . '">';
	if ( 'roles' === $field['type'] ) {
		echo '<fieldset><legend>' . esc_html( $field['label'] ) . '</legend><input type="hidden" name="' . esc_attr( $name ) . '[]" value="">';
		foreach ( $field['choices'] as $slug => $label ) {
			printf( '<label><input type="checkbox" name="%1$s[]" value="%2$s"%3$s> %4$s</label>', esc_attr( $name ), esc_attr( $slug ), checked( in_array( $slug, $value, true ), true, false ), esc_html( $label ) );
		}
		echo '</fieldset>';
	} else {
		echo '<label class="zola-settings__name" for="' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label>';
		$attrs = ' id="' . esc_attr( $key ) . '" name="' . esc_attr( $name ) . '" aria-describedby="' . esc_attr( $key ) . '-help"';
		switch ( $field['type'] ) {
			case 'switch':
				zola_settings_switch_html( $key, $value );
				break;
			case 'select':
				echo '<select' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
				foreach ( $field['choices'] as $choice => $label ) {
					printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( (string) $choice ), selected( (string) $value, (string) $choice, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			case 'number':
				printf( '<input type="number" class="small-text" min="%1$d" max="%2$d" value="%3$d"%4$s>', (int) $field['min'], (int) $field['max'], (int) $value, $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
				break;
			case 'code':
				echo '<textarea class="large-text code" rows="8" spellcheck="false" dir="ltr"' . $attrs . '>' . esc_textarea( $value ) . '</textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
				break;
			default:
				printf( '<input type="%1$s" class="regular-text" value="%2$s" placeholder="%3$s" autocomplete="off"%4$s>', 'token' === $field['type'] ? 'password' : 'text', esc_attr( $value ), esc_attr( $field['placeholder'] ?? '' ), $attrs ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
		}
	}
	echo '<p class="description" id="' . esc_attr( $key ) . '-help">' . esc_html( $help ) . '</p></div>';
}

/** The secret link that shows a closed site to a customer. */
function zola_settings_link_html(): void {
	$link = zola_maintenance_link();
	?>
	<div class="zola-settings__field zola-settings__field--share">
		<label class="zola-settings__name" for="zola-maintenance-link"><?php esc_html_e( 'Secret link', 'zola' ); ?></label>
		<?php if ( '' !== $link ) : ?>
			<div class="zola-settings__link">
				<input type="text" class="regular-text code" id="zola-maintenance-link" value="<?php echo esc_url( $link ); ?>" readonly aria-describedby="zola-maintenance-link-help">
				<button type="button" class="button" data-zola-copy="zola-maintenance-link" data-done="<?php esc_attr_e( 'Copied', 'zola' ); ?>"><?php esc_html_e( 'Copy', 'zola' ); ?></button>
			</div>
			<button type="submit" class="button" name="zola_link" value="new"><?php esc_html_e( 'Make a new link', 'zola' ); ?></button>
			<button type="submit" class="button button-link-delete" name="zola_link" value="remove"><?php esc_html_e( 'Remove the link', 'zola' ); ?></button>
		<?php else : ?>
			<button type="submit" class="button" id="zola-maintenance-link" name="zola_link" value="new" aria-describedby="zola-maintenance-link-help"><?php esc_html_e( 'Make a link', 'zola' ); ?></button>
		<?php endif; ?>
		<p class="description" id="zola-maintenance-link-help"><?php esc_html_e( 'Whoever opens it sees the closed site for a week, without signing in: send it to a customer who should look at the work. A new link stops the old one.', 'zola' ); ?></p>
	</div>
	<?php
}
