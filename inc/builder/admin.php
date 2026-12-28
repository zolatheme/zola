<?php
/**
 * Zola Builder — launchers and the full-screen editor shell.
 *
 * Adds an "Edit with Zola Builder" launcher (admin bar + list-table row action)
 * and a full-screen shell that shows the post's live preview in an iframe next
 * to an element inserter and a layers tree built from the element registry.
 *
 * The interface itself is built by assets/js/builder/editor.js; it renders and
 * saves through the REST routes in inc/builder/rest.php.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post types with no page of their own that the builder shows on a preview
 * page it makes: saved Blocks, and what adds itself (popups).
 */
function zola_builder_canvas_types(): array {
	return (array) apply_filters( 'zola_builder_canvas_types', array( 'wp_block' ) );
}

/** Can the current user open the builder for this post? */
function zola_builder_user_can_edit( int $post_id ): bool {
	$post = get_post( $post_id );
	if ( ! $post || 'trash' === $post->post_status || ! post_type_supports( $post->post_type, 'editor' ) ) {
		return false;
	}
	// The preview needs a page of its own that prints the post's content. Saved Blocks and popups get one from the builder.
	$viewable = is_post_type_viewable( $post->post_type ) || in_array( $post->post_type, zola_builder_canvas_types(), true );
	if ( ! $viewable || (int) get_option( 'page_for_posts' ) === $post_id ) {
		return false;
	}
	return current_user_can( 'edit_post', $post_id );
}

/** The URL that launches the builder shell for a post, the same wherever it is linked from. */
function zola_builder_launch_url( int $post_id ): string {
	return add_query_arg( 'zola_builder', $post_id, zola_builder_home_url( $post_id ) );
}

/* ---------- launchers ---------- */

/** Add "Edit with Zola Builder" to the admin bar and, on the site, the ways to its header and footer. */
function zola_builder_admin_bar( WP_Admin_Bar $bar ): void {
	$post_id = 0;
	$manage  = current_user_can( 'edit_theme_options' );
	$slot    = '';

	if ( is_admin() ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'post' === $screen->base ) {
			$post_id = (int) get_the_ID();
		}
	} elseif ( is_singular() ) {
		$post_id = (int) get_queried_object_id();
	} else {
		// The blog, a list or the page not found: its design is a site template, or can be.
		$slot = $manage ? zola_site_template_for_request() : '';
	}

	/** Where a part of the site is edited: its template, or the screen where one is made. */
	$part = static function ( string $slot ): string {
		$template = zola_site_template_id( $slot );
		return $template && zola_builder_user_can_edit( $template ) ? zola_builder_launch_url( $template ) : admin_url( 'admin.php?page=zola-site-builder' );
	};
	$icon = '<span class="ab-icon dashicons dashicons-layout" style="top:2px;"></span>';
	if ( '' !== $slot ) {
		$bar->add_node( array( 'id' => 'zola-builder-edit', 'title' => $icon . esc_html__( 'Edit the template', 'zola' ), 'href' => esc_url( $part( $slot ) ) ) );
	} elseif ( $post_id > 0 && zola_builder_user_can_edit( $post_id ) ) {
		$bar->add_node( array(
			'id'    => 'zola-builder-edit',
			'title' => $icon . esc_html__( 'Edit with Zola Builder', 'zola' ),
			'href'  => esc_url( zola_builder_launch_url( $post_id ) ),
			'meta'  => array( 'title' => esc_attr__( 'Open the Zola Builder', 'zola' ) ),
		) );
	} else {
		return;
	}
	if ( $manage && ! is_admin() ) {
		$bar->add_node( array( 'parent' => 'zola-builder-edit', 'id' => 'zola-builder-header', 'title' => esc_html__( 'Edit the header', 'zola' ), 'href' => esc_url( $part( 'header' ) ) ) );
		$bar->add_node( array( 'parent' => 'zola-builder-edit', 'id' => 'zola-builder-footer', 'title' => esc_html__( 'Edit the footer', 'zola' ), 'href' => esc_url( $part( 'footer' ) ) ) );
	}
}
add_action( 'admin_bar_menu', 'zola_builder_admin_bar', 100 );

/** Add a row action to the posts/pages list tables. */
function zola_builder_row_action( array $actions, WP_Post $post ): array {
	if ( zola_builder_user_can_edit( (int) $post->ID ) ) {
		$actions['zola_builder'] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( zola_builder_launch_url( (int) $post->ID ) ),
			esc_html__( 'Zola Builder', 'zola' )
		);
	}
	return $actions;
}
add_filter( 'post_row_actions', 'zola_builder_row_action', 10, 2 );
add_filter( 'page_row_actions', 'zola_builder_row_action', 10, 2 );

/* ---------- the shell route ---------- */

/** Catch ?zola_builder=ID on the front end and render the shell instead of the page. */
function zola_builder_maybe_launch(): void {
	if ( ! isset( $_GET['zola_builder'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$post_id = absint( wp_unslash( $_GET['zola_builder'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( $post_id <= 0 || ! zola_builder_user_can_edit( $post_id ) ) {
		wp_die(
			esc_html__( 'You are not allowed to edit this content with the Zola Builder.', 'zola' ),
			esc_html__( 'Zola Builder', 'zola' ),
			array( 'response' => 403 )
		);
	}
	// An old link, or one from a page in another language: the editor opens in the language of the post itself.
	$url  = zola_builder_launch_url( $post_id );
	$path = static fn( string $address ): string => untrailingslashit( (string) wp_parse_url( $address, PHP_URL_PATH ) );
	if ( $path( $url ) !== $path( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '' ) ) {
		wp_safe_redirect( $url );
		exit;
	}
	zola_builder_render_shell( $post_id );
	exit;
}
add_action( 'template_redirect', 'zola_builder_maybe_launch' );

/** Add an "Edit with Zola Builder" button to the block editor, also in place of each element. */
function zola_builder_block_editor_button(): void {
	$post = get_post();
	if ( ! $post || ! zola_builder_user_can_edit( (int) $post->ID ) ) {
		return;
	}
	$file = '/assets/js/builder/launch.js';
	$names = array();
	foreach ( zola_builder_used_elements( $post->post_content ) as $tag ) {
		$names[ zola_builder_block_name( $tag ) ] = zola_builder_get_element( $tag )['title'];
	}
	wp_enqueue_script( 'zola-builder-launch', ZOLA_URI . $file, array( 'wp-block-editor', 'wp-components', 'wp-data', 'wp-editor', 'wp-element', 'wp-hooks', 'wp-i18n', 'wp-plugins' ), (string) filemtime( ZOLA_DIR . $file ), true );
	wp_add_inline_script( 'zola-builder-launch', 'window.zolaBuilderLaunch = ' . wp_json_encode( array( 'url' => zola_builder_launch_url( (int) $post->ID ), 'names' => (object) $names ) ) . ';', 'before' );
	wp_set_script_translations( 'zola-builder-launch', 'zola', ZOLA_DIR . '/languages' );
}
add_action( 'enqueue_block_editor_assets', 'zola_builder_block_editor_button' );

/* ---------- shell data ---------- */

/**
 * The element registry as the editor needs it.
 *
 * @param array $content The registry in the language of the page, which what an element starts with comes from.
 */
function zola_builder_registry_for_ui( array $content = array() ): array {
	$ui = array();
	foreach ( zola_builder_get_elements() as $tag => $element ) {
		$own     = $content[ $tag ] ?? $element;
		$options = array();
		foreach ( $element['options'] as $key => $field ) {
			$field['default'] = $own['options'][ $key ]['default'] ?? $field['default'] ?? '';
			if ( isset( $field['choices'] ) ) {
				// A list keeps its order in JavaScript whatever the keys are.
				$choices = array();
				foreach ( $field['choices'] as $value => $label ) {
					$choices[] = array( 'value' => (string) $value, 'label' => $label );
				}
				$field['choices'] = $choices;
			}
			$options[] = array( 'key' => $key ) + $field;
		}
		$ui[] = array(
			'tag'       => $tag,
			'title'     => $element['title'],
			'icon'      => $element['icon'],
			// An icon from the theme's set is drawn by the editor; any other name is a Dashicon.
			'svg'       => zola_icon_exists( $element['icon'] ) ? $element['icon'] : '',
			'group'     => $element['group'],
			'listed'    => (bool) $element['listed'],
			'needs'     => (string) $element['needs'],
			'container' => (bool) $element['container'],
			'options'   => $options,
			'content'   => $element['content'] ? $element['content'] : null,
			'parents'   => $element['parents'],
			'children'  => $element['children'],
			'preset'    => (object) $own['preset'],
			'presets'   => zola_builder_presets_for_ui( $element['presets'] ),
			'starts'    => zola_builder_starts_for_ui( $tag, $element['starts'], $own['starts'] ),
			'help'      => $element['help'],
			'reuse'     => (bool) $element['reuse'],
		);
	}
	return $ui;
}

/**
 * What a new element can start as: its name in the editor's language, and
 * the element itself in the page's.
 */
function zola_builder_starts_for_ui( string $tag, array $starts, array $own ): array {
	$ui = array();
	foreach ( $starts as $name => $start ) {
		$ui[] = array(
			'label' => $start['label'],
			'icon'  => $start['icon'],
			'node'  => array( 'tag' => $tag ) + array_diff_key( $own[ $name ] ?? $start, array( 'label' => 1, 'icon' => 1 ) ),
		);
	}
	return $ui;
}

/** The ready-made looks of one element, each with the style of the tile that stands for it. */
function zola_builder_presets_for_ui( array $presets ): array {
	$ui = array();
	foreach ( $presets as $name => $preset ) {
		$atts = (array) ( $preset['atts'] ?? array() );
		$ui[] = array(
			'name'  => (string) $name,
			'label' => (string) ( $preset['label'] ?? $name ),
			'atts'  => (object) array_map( 'strval', $atts ),
			'style' => zola_builder_preset_style( $atts ),
		);
	}
	return $ui;
}

/** The site's colors, offered by every color option: name, label, value, its dark value and the text on both. */
function zola_builder_colors_for_ui(): array {
	$ui = array();
	foreach ( zola_builder_global_colors() as $name => $color ) {
		$ui[] = array( 'name' => $name ) + $color;
	}
	return $ui;
}

/** Headings of the element list, in order. */
function zola_builder_groups_for_ui(): array {
	return array(
		array( 'name' => 'layout', 'label' => __( 'Layout', 'zola' ) ),
		array( 'name' => 'content', 'label' => __( 'Content', 'zola' ) ),
		array( 'name' => 'media', 'label' => __( 'Media', 'zola' ) ),
		array( 'name' => 'interactive', 'label' => __( 'Interactive', 'zola' ) ),
		array( 'name' => 'navigation', 'label' => __( 'Header and navigation', 'zola' ) ),
		array( 'name' => 'dynamic', 'label' => __( 'Dynamic content', 'zola' ) ),
		array( 'name' => 'shop', 'label' => __( 'Shop', 'zola' ) ),
	);
}

/** The headings for the collapsible groups in the options panel, in the order they appear. */
function zola_builder_option_groups_for_ui(): array {
	$notes  = array(
		'conditions' => __( 'The editor always shows the element. A page kept by a cache plugin changes only once its cache is cleared, so dates work best with the cache cleared on a schedule.', 'zola' ),
	);
	$groups = array();
	foreach ( zola_builder_option_groups() as $name => $label ) {
		$groups[] = array( 'name' => $name, 'label' => $label, 'note' => $notes[ $name ] ?? '' );
	}
	return $groups;
}

/** Page templates this post can use, as choices. Empty when there is nothing to choose. */
function zola_builder_page_templates( WP_Post $post ): array {
	$choices = array();
	foreach ( wp_get_theme()->get_page_templates( $post ) as $file => $name ) {
		$choices[] = array( 'value' => $file, 'label' => $name );
	}
	if ( $choices ) {
		array_unshift( $choices, array( 'value' => 'default', 'label' => __( 'Default template', 'zola' ) ) );
	}
	return $choices;
}

/**
 * The groups of designs for what is edited, with their designs.
 *
 * @param array $content The designs in the language of the page, whose texts are used.
 */
function zola_builder_designs_for_ui( WP_Post $post, array $content ): array {
	$groups = array();
	foreach ( zola_builder_design_groups_for( $post ) as $name => $group ) {
		$items = array();
		foreach ( zola_builder_designs( (string) $name ) as $key => $design ) {
			$items[] = array( 'name' => (string) $key, 'title' => $design['title'], 'nodes' => $content[ $key ]['nodes'] ?? $design['nodes'] );
		}
		$groups[] = array( 'name' => (string) $name, 'label' => $group['label'], 'icon' => $group['icon'], 'part' => (string) ( $group['part'] ?? '' ), 'items' => $items );
	}
	return $groups;
}

/** Interface text for the editor. */
function zola_builder_ui_strings(): array {
	return array(
		'elements'     => __( 'Elements', 'zola' ),
		'layers'       => __( 'Layers', 'zola' ),
		'inspector'    => __( 'Options', 'zola' ),
		'menuItems'    => __( 'Items of this menu', 'zola' ),
		'menuNone'     => __( 'This menu has no items yet.', 'zola' ),
		'menuKept'     => __( 'These belong to the menu: a change is kept at once and shows wherever the menu does.', 'zola' ),
		'menuEdit'     => __( 'Add, rename and order items', 'zola' ),
		'menuMega'     => __( 'Edit the mega menu', 'zola' ),
		'menuDraft'    => __( 'This Block is a draft. Until it is published, the item opens its short list.', 'zola' ),
		'designs'        => __( 'Designs', 'zola' ),
		'designsBrowse'  => __( 'Browse the designs', 'zola' ),
		'designsHint'    => __( 'Click a section to add it, or drag it onto the page. Then change its text and colors.', 'zola' ),
		'designsAdd'     => __( 'Drawn in your colors and fonts. Choose one to add it to the page, then change its text and pictures.', 'zola' ),
		'designsReplace' => __( 'The design you choose takes the place of what is here now. Undo brings it back.', 'zola' ),
		'designUsed'     => __( 'Design in place. Undo brings back what was here.', 'zola' ),
		'siteStyles'   => __( 'Site styles', 'zola' ),
		'stylesHint'   => __( 'These change the whole site. The page shows them as you go; nothing is kept until you save.', 'zola' ),
		'stylesSave'   => __( 'Save site styles', 'zola' ),
		'stylesSaved'  => __( 'Site styles saved', 'zola' ),
		'stylesError'  => __( 'The site styles could not be saved. Please try again.', 'zola' ),
		'stylesReset'  => __( 'Undo changes', 'zola' ),
		'stylesResetHint' => __( 'Back to the saved styles', 'zola' ),
		'stylesMore'   => __( 'More in the Customizer', 'zola' ),
		'fontsInstall' => __( 'Install or upload fonts', 'zola' ),
		'fontsHint'    => __( 'Reload this page after adding a font to find it in the lists.', 'zola' ),
		'lookAt'       => __( 'Look at the page', 'zola' ),
		'lightPage'    => __( 'Light', 'zola' ),
		'darkPage'     => __( 'Dark', 'zola' ),
		'automatic'    => __( 'Automatic', 'zola' ),
		/* translators: %s: the name of a color. */
		'lettersOn'    => __( 'Text on %s', 'zola' ),
		'lettersSample' => _x( 'Aa', 'sample letters', 'zola' ),
		'lettersHint'  => __( 'Aa is the text on each color. It is light or dark, whichever is easier to read, until you choose one.', 'zola' ),
		'ownColors'    => __( 'Your colors', 'zola' ),
		'colorAdd'     => __( 'Add a color', 'zola' ),
		/* translators: %s: a number. */
		'colorNew'     => __( 'Color %s', 'zola' ),
		'colorName'    => __( 'Name', 'zola' ),
		/* translators: %s: the name of a color or gradient. */
		'colorRemove'  => __( 'Remove %s', 'zola' ),
		'gradientNewAdd' => __( 'Add a gradient', 'zola' ),
		/* translators: %s: a number. */
		'gradientNew'  => __( 'Gradient %s', 'zola' ),
		'ownHint'      => __( 'Once saved, every color option offers them. An element whose color you remove goes back to having none.', 'zola' ),
		'cssHint'      => __( 'Your own CSS for the whole site. The page shows it as you type.', 'zola' ),
		/* translators: 1: a character of CSS code, 2: a line number. */
		'cssOpen'      => __( 'The %1$s on line %2$s is never closed. The CSS after it will not work.', 'zola' ),
		/* translators: 1: a character of CSS code, 2: a line number. */
		'cssExtra'     => __( 'The %1$s on line %2$s closes nothing.', 'zola' ),
		'defaultsHint' => __( 'Choose an element to set how it starts on the whole site.', 'zola' ),
		/* translators: %s: element name, e.g. "Button". */
		'defaultsNote' => __( 'Every %s on the site gets these values, except where it has one of its own.', 'zola' ),
		'defaultsClear' => __( 'Back to the theme’s values', 'zola' ),
		/* translators: %s: element name, e.g. "Button". */
		'defaultsOpen' => __( 'Change every %s on the site', 'zola' ),
		'mine'         => __( 'Saved by you', 'zola' ),
		'mineEmpty'    => __( 'Select an element and press the star to save it here for other pages.', 'zola' ),
		'saveTemplate' => __( 'Save for reuse', 'zola' ),
		'keepName'     => __( 'Name', 'zola' ),
		/* translators: %s: the name of an element, such as Form. */
		'reuseOpen'    => __( 'Use this %s on other pages too', 'zola' ),
		'keepHow'      => __( 'When you use it again', 'zola' ),
		'keepCopy'     => __( 'A copy each time', 'zola' ),
		'keepCopyHint' => __( 'Change one and the others stay as they are.', 'zola' ),
		'keepSync'     => __( 'The same everywhere', 'zola' ),
		'keepSyncHint' => __( 'Change it once and every page that shows it follows.', 'zola' ),
		'keepSave'     => __( 'Save', 'zola' ),
		'synced'       => __( 'Synced Blocks', 'zola' ),
		'syncedHint'   => __( 'Change one of these once and every page that shows it follows.', 'zola' ),
		'blockChoose'  => __( 'Choose a Block', 'zola' ),
		'blockGone'    => __( 'Block #%s', 'zola' ),
		/* translators: %s: a Block's title. */
		'blockDraft'   => __( '%s (draft)', 'zola' ),
		'blockEdit'    => __( 'Edit the original', 'zola' ),
		'blockDetach'  => __( 'Detach', 'zola' ),
		'blockHint'    => __( 'Detach turns it into ordinary elements of this page, which no longer follow the Block.', 'zola' ),
		'blockError'   => __( 'The Block could not be opened. Please try again.', 'zola' ),
		'blockMade'    => __( 'Saved as a Block', 'zola' ),
		/* translators: %s: template name. */
		'deleteAsk'    => __( 'Delete the template “%s”? Pages that use it keep their content.', 'zola' ),
		'templateSaved' => __( 'Template saved', 'zola' ),
		'templateError' => __( 'The template could not be changed. Please try again.', 'zola' ),
		'pageTemplate' => __( 'Page template', 'zola' ),
		'header_style' => __( 'Header', 'zola' ),
		'header_text'  => __( 'Header text while transparent', 'zola' ),
		/* translators: %s: element name, e.g. "Tab". */
		'addChild'     => __( 'Add: %s', 'zola' ),
		/* translators: %s: device name, e.g. "Tablet". */
		'perDevice'    => __( 'This value is for: %s. Click to change the screen size.', 'zola' ),
		'inherit'      => __( 'Same as on larger screens', 'zola' ),
		'looks'        => __( 'Look', 'zola' ),
		'startWith'    => __( 'Start with', 'zola' ),
		'themeColors'  => __( 'Theme colors', 'zola' ),
		'siteColors'   => __( 'Site colors', 'zola' ),
		/* translators: %s: the name of a color set in the Customizer, such as Primary. */
		'themeColor'   => __( '%s, a site color', 'zola' ),
		'noColor'      => __( 'No color', 'zola' ),
		'customColor'  => __( 'Custom color', 'zola' ),
		'colorPlain'   => __( 'Color', 'zola' ),
		'gradient'     => __( 'Gradient', 'zola' ),
		'siteGradients' => __( 'Site gradients', 'zola' ),
		/* translators: %s: the name of a gradient. */
		'siteGradient' => __( 'Site gradient: %s', 'zola' ),
		'gradientLinear' => __( 'Straight', 'zola' ),
		'gradientRadial' => __( 'From the middle', 'zola' ),
		'gradientAngle' => __( 'Direction', 'zola' ),
		'gradientColors' => __( 'Colors of the gradient', 'zola' ),
		/* translators: %s: a number. */
		'gradientStop' => __( 'Color %s', 'zola' ),
		'gradientPlace' => __( 'place in percent', 'zola' ),
		'colorShade'   => __( 'Shade: left and right for how strong, up and down for how light', 'zola' ),
		'colorHue'     => __( 'Hue', 'zola' ),
		'colorOpacity' => __( 'Opacity (%)', 'zola' ),
		'colorPick'    => __( 'Pick a color from the screen', 'zola' ),
		'colorsEdit'   => __( 'Change the site colors', 'zola' ),
		'chooseImages' => __( 'Choose images', 'zola' ),
		'earlier'      => __( 'Move earlier', 'zola' ),
		'later'        => __( 'Move later', 'zola' ),
		'elementsHint' => __( 'Click an element to add it, or drag it onto the page.', 'zola' ),
		'layersEmpty'  => __( 'This page is empty. Press Add block to start.', 'zola' ),
		'canvasEmpty'  => __( 'This is empty. How would you like to start?', 'zola' ),
		'startElement' => __( 'Add an element', 'zola' ),
		'startDesign'  => __( 'Choose a design', 'zola' ),
		'selectHint'   => __( 'Select an element on the page to edit its options.', 'zola' ),
		'inlineHint'   => __( 'You can also double-click the element on the page to edit it there.', 'zola' ),
		'noMainHeading'    => __( 'This page has no main heading (H1). Search engines are given the page title instead; set one Heading to H1 for the best result.', 'zola' ),
		/* translators: %d: number of main headings on the page. */
		'manyMainHeadings' => __( 'This page has %d main headings (H1). Keep one and set the others to H2.', 'zola' ),
		'existing'     => __( 'Existing content', 'zola' ),
		'existingHint' => __( 'This content was made outside the Zola Builder. You can move or delete it here; edit it in the WordPress editor.', 'zola' ),
		'reload'       => __( 'Reload preview', 'zola' ),
		'view'         => __( 'View page', 'zola' ),
		'exit'         => __( 'Exit to WordPress', 'zola' ),
		'save'         => __( 'Save draft', 'zola' ),
		'publish'      => __( 'Publish', 'zola' ),
		'published'    => __( 'Published', 'zola' ),
		'update'       => __( 'Update', 'zola' ),
		'cancel'       => __( 'Cancel', 'zola' ),
		'new_page'     => __( 'Add a page', 'zola' ),
		'new_post'     => __( 'Add a post', 'zola' ),
		'new_wp_block' => __( 'Add a Block', 'zola' ),
		'newTitle'     => __( 'Title', 'zola' ),
		'newMake'      => __( 'Create draft', 'zola' ),
		'newError'     => __( 'It could not be created. Please try again.', 'zola' ),
		'frontSet'     => __( 'Set as homepage', 'zola' ),
		'frontIs'      => __( 'This is the homepage', 'zola' ),
		'frontDone'    => __( 'This page is the homepage now', 'zola' ),
		'frontPublish' => __( 'Publish the page first. Then it can be the homepage.', 'zola' ),
		/* translators: %s: the title of the page that is the homepage now. */
		'frontAsk'     => __( 'The homepage is “%s” now. Use this page instead?', 'zola' ),
		/* translators: %s: a part of the site, such as Header. */
		'partOptions'  => __( 'Template options: %s', 'zola' ),
		'partMake'     => __( 'Make a template', 'zola' ),
		'partChoose'   => __( 'Use a Block you have', 'zola' ),
		'partNoBlocks' => __( 'There are no Blocks yet.', 'zola' ),
		'partOnly'     => __( 'Only for', 'zola' ),
		'partFind'     => __( 'Find a category or an item', 'zola' ),
		'partError'    => __( 'The template could not be changed. Please try again.', 'zola' ),
		/* translators: %s: the name of a template. */
		'partStop'     => __( 'Stop using: %s', 'zola' ),
		/* translators: %s: the name of a template. */
		'partStopAsk'  => __( 'Visitors will see the theme’s own design there again. Stop using “%s”? The Block itself is kept.', 'zola' ),
		/* translators: 1: the name of a Block, 2: a part of the site, such as Header. */
		'partUseAsk'   => __( 'Visitors will see “%1$s” at once. Use it for: %2$s?', 'zola' ),
		'screenSize'   => __( 'Screen size', 'zola' ),
		'copied'       => __( 'Copied. Paste it with Ctrl+V or ⌘V, on this page or another.', 'zola' ),
		'preview'      => __( 'Preview in a new tab', 'zola' ),
		'documents'    => __( 'Open another page, post or template', 'zola' ),
		'back'         => __( 'Back', 'zola' ),
		'settings'     => __( 'Page settings', 'zola' ),
		'scheme'       => __( 'Look of the editor', 'zola' ),
		'scheme_light' => _x( 'Light', 'look of the editor', 'zola' ),
		'scheme_dark'  => _x( 'Dark', 'look of the editor', 'zola' ),
		'scheme_auto'  => _x( 'As the device', 'look of the editor', 'zola' ),
		'panel'        => __( 'Show or hide the side panel', 'zola' ),
		'add'          => __( 'Add', 'zola' ),
		'addBlock'     => __( 'Add block', 'zola' ),
		/* translators: %s: the name of a container in the layers list, such as Hero. */
		'addTo'        => __( 'Add to %s', 'zola' ),
		/* translators: %s: the only element a container takes, such as Column in a Row. */
		'addOne'       => __( 'Add %s', 'zola' ),
		/* translators: %s: the name of the element new ones go into. */
		'addingTo'     => __( 'Adding to: %s', 'zola' ),
		'addAnywhere'  => __( 'Add beside the selection instead', 'zola' ),
		'addHere'      => __( 'Add here', 'zola' ),
		/* translators: %s: the name of the element new ones go before. */
		'addingBefore' => __( 'Adding before: %s', 'zola' ),
		/* translators: %s: the name of the element new ones go after. */
		'addingAfter'  => __( 'Adding after: %s', 'zola' ),
		'recent'       => __( 'Used lately', 'zola' ),
		'thePage'      => __( 'the page', 'zola' ),
		/* translators: 1: the element being dragged, 2: the one it would land in, such as Row. */
		'dragMove'     => __( 'Move %1$s to %2$s', 'zola' ),
		/* translators: 1: the element being dragged from the Add panel, 2: the one it would land in, such as Row. */
		'dragAdd'      => __( 'Add %1$s to %2$s', 'zola' ),
		'close'        => __( 'Close', 'zola' ),
		'sections'     => __( 'Sections', 'zola' ),
		'searchElements' => __( 'Search elements', 'zola' ),
		'noElements'   => __( 'No element has that name.', 'zola' ),
		/* translators: %s: the title of the post or product a template is shown with. */
		'previewWith'  => __( 'Preview: %s', 'zola' ),
		'previewPick'  => __( 'Show the template with', 'zola' ),
		'search'       => __( 'Search', 'zola' ),
		'searching'    => __( 'Searching…', 'zola' ),
		'nothingFound' => __( 'Nothing has that name.', 'zola' ),
		'searchError'  => __( 'The search did not work. Try again.', 'zola' ),
		'rename'       => __( 'Rename', 'zola' ),
		'layerName'    => __( 'Name in the layers list', 'zola' ),
		'draft'        => __( 'Draft', 'zola' ),
		/* translators: %s: display conditions, e.g. "Visitor is signed in and Price is less than 500". */
		'shownWhen'    => __( 'Shown when: %s', 'zola' ),
		'and'          => __( 'and', 'zola' ),
		'or'           => __( 'or', 'zola' ),
		'whenAdd'      => __( 'Add a condition', 'zola' ),
		'whenAnd'      => __( 'And …', 'zola' ),
		'whenOr'       => __( 'Or …', 'zola' ),
		'askAlways'    => __( 'Always', 'zola' ),
		/* translators: %s: the label of a form field. */
		'askAfter'     => __( 'After an answer to “%s”', 'zola' ),
		'askAnswer'    => __( 'The answer it waits for', 'zola' ),
		'askAny'       => __( 'Any answer', 'zola' ),
		'askHint'      => __( 'A field can wait for the answer to one before it.', 'zola' ),
		/* translators: %s: what the field waited for. */
		'askGone'      => __( 'No field before this one gives “%s”, so it always shows.', 'zola' ),
		'whenWhat'     => __( 'What is checked', 'zola' ),
		'whenHow'      => __( 'How', 'zola' ),
		'whenValue'    => __( 'Value', 'zola' ),
		'whenRemove'   => __( 'Remove this condition', 'zola' ),
		'whenUnmet'    => __( 'Left out for what the page is shown with now, so it is faded here.', 'zola' ),
		'hiddenDesktop' => __( 'Hidden on desktop', 'zola' ),
		'hiddenTablet' => __( 'Hidden on tablet', 'zola' ),
		'hiddenMobile' => __( 'Hidden on mobile', 'zola' ),
		/* translators: %s: device name, e.g. "Tablet". */
		'ownValues'    => __( '%s: the selected element has values of its own', 'zola' ),
		'saving'       => __( 'Saving…', 'zola' ),
		'saved'        => __( 'Saved', 'zola' ),
		'unsaved'      => __( 'Unsaved changes', 'zola' ),
		'undo'         => __( 'Undo', 'zola' ),
		'redo'         => __( 'Redo', 'zola' ),
		'desktop'      => __( 'Desktop', 'zola' ),
		'tablet'       => __( 'Tablet', 'zola' ),
		'mobile'       => __( 'Mobile', 'zola' ),
		'moveUp'       => __( 'Move up', 'zola' ),
		'moveDown'     => __( 'Move down', 'zola' ),
		'copy'         => __( 'Copy', 'zola' ),
		'paste'        => __( 'Paste', 'zola' ),
		'duplicate'    => __( 'Duplicate', 'zola' ),
		'remove'       => __( 'Delete', 'zola' ),
		'parent'       => __( 'Select the parent element', 'zola' ),
		'clear'        => __( 'Clear', 'zola' ),
		'chooseImage'  => __( 'Choose image', 'zola' ),
		'chooseFile'   => __( 'Choose file', 'zola' ),
		'top'          => __( 'Top', 'zola' ),
		'right'        => __( 'Right', 'zola' ),
		'bottom'       => __( 'Bottom', 'zola' ),
		'left'         => __( 'Left', 'zola' ),
		'replaceImage' => __( 'Replace image', 'zola' ),
		'removeImage'  => __( 'Remove image', 'zola' ),
		'chooseIcon'   => __( 'Choose an icon', 'zola' ),
		'noIcon'       => __( 'No icon', 'zola' ),
		'searchIcons'  => __( 'Search icons', 'zola' ),
		'noIconsFound' => __( 'No icon has that name.', 'zola' ),
		'moreIcons'    => __( 'Show 3,000 more', 'zola' ),
		'loadingIcons' => __( 'Opening the icon library…', 'zola' ),
		'ownIcons'     => __( 'Your own', 'zola' ),
		'ownPicture'   => __( 'A picture', 'zola' ),
		'uploadIcon'   => __( 'Upload an SVG', 'zola' ),
		'pictureIcon'  => __( 'Use a picture', 'zola' ),
		'removeIcon'   => __( 'Delete this icon', 'zola' ),
		'removeIconSure' => __( 'Really delete it from the site?', 'zola' ),
		'lengthHint'   => __( 'Use a size such as 24px, 2rem or 50%.', 'zola' ),
		'textTools'    => __( 'Text formatting', 'zola' ),
		'paragraph'    => __( 'Paragraph', 'zola' ),
		'heading'      => __( 'Heading', 'zola' ),
		'bold'         => __( 'Bold', 'zola' ),
		'italic'       => __( 'Italic', 'zola' ),
		'bulletList'   => __( 'Bulleted list', 'zola' ),
		'numberList'   => __( 'Numbered list', 'zola' ),
		'link'         => __( 'Link', 'zola' ),
		'linkPrompt'   => __( 'Link address (leave empty to remove the link)', 'zola' ),
		'html'         => __( 'Edit as HTML', 'zola' ),
		'previewError' => __( 'The preview could not be updated.', 'zola' ),
		'noCanvas'     => __( 'The preview page does not show this content, so it cannot be edited on the page. Use the Layers tab instead.', 'zola' ),
		'saveError'    => __( 'Saving failed. Your changes are still here; please try again.', 'zola' ),
		'conflict'     => __( 'This content was changed somewhere else since you opened it. Overwrite it with your version?', 'zola' ),
	);
}

/* ---------- what the document menu lists ---------- */

/** Query arguments for items with these words in the title; none for an empty search. */
function zola_builder_title_search( string $search ): array {
	return '' === $search ? array() : array( 's' => $search, 'search_columns' => array( 'post_title' ) );
}

/**
 * Query arguments for the language of a list in the editor: the one of what is
 * edited. A search, and something with no language of its own (a popup), finds
 * them all. Without Polylang the argument does nothing.
 */
function zola_builder_list_language( WP_Post $current, string $search ): array {
	return array( 'lang' => '' === $search ? zola_builder_post_language( $current->ID ) : '' );
}

/**
 * The newest items of one kind the user can open in the builder, for the
 * document menu at the top of the editor.
 *
 * @param string  $type    Post type.
 * @param WP_Post $current The item being edited, marked as such.
 * @param string  $search  Only items with these words in the title.
 * @return array<int, array{id: int, title: string, url: string, current: bool, draft: bool}>
 */
function zola_builder_document_items( string $type, WP_Post $current, string $search = '' ): array {
	if ( ! post_type_exists( $type ) ) {
		return array();
	}
	$posts = get_posts( array(
		'post_type'        => $type,
		'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'numberposts'      => '' === $search ? 30 : 10,
		'orderby'          => 'modified',
		'order'            => 'DESC',
		'suppress_filters' => false,
	) + zola_builder_list_language( $current, $search ) + zola_builder_title_search( $search ) );
	$items = array();
	foreach ( $posts as $post ) {
		if ( (int) get_option( 'page_for_posts' ) === $post->ID && current_user_can( 'edit_theme_options' ) ) {
			// The blog page shows a list, not content of its own: its design is the template of the blog.
			$items[] = array( 'id' => $post->ID, 'title' => html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 'slot' => 'archive', 'part' => __( 'Blog page', 'zola' ), 'url' => '', 'current' => false, 'draft' => false );
			continue;
		}
		if ( ! zola_builder_user_can_edit( $post->ID ) ) {
			continue;
		}
		$title   = html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$items[] = array(
			'id'      => $post->ID,
			'title'   => '' === trim( $title ) ? __( '(no title)', 'zola' ) : $title,
			'url'     => zola_builder_launch_url( $post->ID ),
			'current' => $post->ID === $current->ID,
			'draft'   => 'publish' !== $post->post_status,
		);
	}
	return $items;
}

/** A template as the menus show it: its name, the address that opens it and whether visitors see it yet. Null when the user cannot open it. */
function zola_builder_template_item( int $id, WP_Post $current ): ?array {
	$id    = $id ? zola_get_translated_post_id( $id ) : 0;
	$block = $id ? get_post( $id ) : null;
	if ( ! $block || 'wp_block' !== $block->post_type || ! zola_builder_user_can_edit( $id ) ) {
		return null;
	}
	return array(
		'title'   => html_entity_decode( get_the_title( $block ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'url'     => zola_builder_launch_url( $id ),
		'current' => $id === $current->ID,
		'draft'   => 'publish' !== $block->post_status,
	);
}

/**
 * The parts of the site a saved Block can stand in for, with the Block of each
 * and the ones made for a category or an item only. Someone who may not change
 * the site's templates gets the parts they can open, without the rest.
 *
 * @return array<int, array{title: string, slot: string, where: string, part: string, url: string, current: bool, empty: bool, own: ?array, rules: array, targets: bool}>
 */
function zola_builder_template_parts( WP_Post $current ): array {
	$parts  = array();
	$manage = current_user_can( 'edit_theme_options' );
	foreach ( zola_site_template_slots() as $slot => $info ) {
		$own   = zola_builder_template_item( absint( get_theme_mod( zola_site_template_setting( $slot ), 0 ) ), $current );
		$rules = array();
		foreach ( zola_site_template_rules( $slot ) as $target => $id ) {
			$item = zola_builder_template_item( $id, $current );
			if ( $item ) {
				$rules[] = array( 'target' => $target, 'for' => zola_builder_target_title( $target ) ) + $item;
			}
		}
		if ( ! $manage && ! $own ) {
			continue;
		}
		$parts[] = array(
			'title'   => $info['label'],
			'slot'    => (string) $slot,
			'where'   => $info['where'],
			'part'    => $own ? $own['title'] : __( 'Default', 'zola' ),
			'url'     => $own['url'] ?? '',
			'current' => ( $own['current'] ?? false ) || in_array( true, array_column( $rules, 'current' ), true ),
			'empty'   => ! $own,
			'own'     => $own,
			'rules'   => $rules,
			'targets' => isset( $info['terms'] ) || isset( $info['items'] ),
		);
	}
	return $parts;
}

/** The document menu: pages, posts, saved Blocks and the site's template parts, all of them or those with the words searched for. */
function zola_builder_documents_for_ui( WP_Post $current, string $search = '' ): array {
	$parts = zola_builder_template_parts( $current );
	if ( '' !== $search ) {
		$parts = array_values( array_filter( $parts, static fn( array $part ): bool => false !== mb_stripos( $part['title'] . ' ' . $part['part'], $search ) ) );
	}
	$lists = array(
		array( 'name' => 'pages', 'label' => __( 'Pages', 'zola' ), 'icon' => 'file-text', 'items' => zola_builder_document_items( 'page', $current, $search ) ),
		array( 'name' => 'posts', 'label' => __( 'Posts', 'zola' ), 'icon' => 'news', 'items' => zola_builder_document_items( 'post', $current, $search ) ),
		array( 'name' => 'blocks', 'label' => __( 'Blocks', 'zola' ), 'heading' => __( 'Reusable', 'zola' ), 'icon' => 'components', 'items' => zola_builder_document_items( 'wp_block', $current, $search ) ),
		array( 'name' => 'popups', 'label' => __( 'Popups', 'zola' ), 'icon' => 'app-window', 'items' => zola_builder_document_items( 'zola_popup', $current, $search ) ),
		array( 'name' => 'parts', 'label' => __( 'Site templates', 'zola' ), 'heading' => __( 'Layout', 'zola' ), 'icon' => 'template', 'items' => $parts ),
	);
	foreach ( $lists as &$list ) {
		$type        = array( 'pages' => 'page', 'posts' => 'post', 'blocks' => 'wp_block' )[ $list['name'] ] ?? '';
		$list['new'] = '' === $search && '' !== $type && zola_builder_user_can_create( $type ) ? $type : '';
	}
	unset( $list );
	return array_values( array_filter( $lists, static fn( array $list ): bool => $list['items'] || '' !== $list['new'] ) );
}

/**
 * Whether search engines are told to skip the page, so the editor need not ask
 * it for a main heading: the shop's cart, checkout and account pages, which the
 * shop marks noindex (in every language Polylang gives them). Filter
 * `zola_builder_unindexed_page` to add others.
 */
function zola_builder_unindexed_page( WP_Post $post ): bool {
	$ids = array();
	if ( function_exists( 'wc_get_page_id' ) ) {
		foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
			$id    = (int) wc_get_page_id( $page );
			$ids[] = $id;
			if ( $id > 0 && function_exists( 'pll_get_post_translations' ) ) {
				$ids = array_merge( $ids, array_map( 'intval', (array) pll_get_post_translations( $id ) ) );
			}
		}
	}
	return (bool) apply_filters( 'zola_builder_unindexed_page', $post->ID > 0 && in_array( $post->ID, $ids, true ), $post );
}

/**
 * The posts a single post or product template can be shown with while it is
 * edited, newest first, and the one shown at first. Empty for anything else.
 */
function zola_builder_samples_for_ui( WP_Post $post, string $search = '' ): array {
	$type = zola_site_template_sample_type( $post );
	if ( '' === $type ) {
		return array( 'items' => array(), 'chosen' => 0 );
	}
	$items = array();
	$find  = array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => 50, 'has_password' => false, 'suppress_filters' => false ) + zola_builder_list_language( $post, $search ) + zola_builder_title_search( $search );
	// A template for one category or item is shown with what it is for, unless something is looked for by name.
	$only  = '' === $search ? zola_site_template_sample_args( $post ) : array();
	$found = $only ? get_posts( $only + $find ) : array();
	foreach ( $found ? $found : get_posts( $find ) as $item ) {
		$items[] = array( 'id' => $item->ID, 'title' => html_entity_decode( get_the_title( $item ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
	}
	return array( 'items' => $items, 'chosen' => $items ? $items[0]['id'] : 0 );
}

/* ---------- how the screen looks ---------- */

/** What the editor's own screen can look like; the first is the default. "auto" is as the device is set. */
const ZOLA_BUILDER_SCHEMES = array( 'light', 'dark', 'auto' );

/** How the current user likes the editor's screen. It says nothing about the site: that is zola_color_scheme(). */
function zola_builder_user_scheme(): string {
	$scheme = get_user_meta( get_current_user_id(), 'zola_builder_scheme', true );
	return in_array( $scheme, ZOLA_BUILDER_SCHEMES, true ) ? $scheme : ZOLA_BUILDER_SCHEMES[0];
}

/** Keep how the current user likes it; the default is not stored. */
function zola_builder_rest_scheme( WP_REST_Request $request ): WP_REST_Response {
	$scheme = (string) $request['scheme'];
	if ( ZOLA_BUILDER_SCHEMES[0] === $scheme ) {
		delete_user_meta( get_current_user_id(), 'zola_builder_scheme' );
	} else {
		update_user_meta( get_current_user_id(), 'zola_builder_scheme', $scheme );
	}
	return new WP_REST_Response( array( 'scheme' => zola_builder_user_scheme() ) );
}

/* ---------- shell renderer ---------- */

/** Output the full-screen builder shell for a post, then the caller exits. */
function zola_builder_render_shell( int $post_id ): void {
	$post     = get_post( $post_id );
	if ( in_array( $post->post_type, zola_builder_canvas_types(), true ) ) {
		$preview_url = add_query_arg( array( 'zola_builder_block' => $post_id, 'zola_builder_preview' => '1' ), home_url( '/' ) );
	} else {
		$preview_url = add_query_arg( 'zola_builder_preview', '1', zola_builder_view_url( $post ) );
	}
	$edit_url = get_edit_post_link( $post_id, 'raw' );
	$title    = html_entity_decode( get_the_title( $post ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );

	// The page's own words, in its language; everything else here is in the user's.
	$content = zola_builder_in_language( zola_builder_content_locale( $post_id ), static fn(): array => array(
		'elements' => zola_builder_get_elements(),
		'designs'  => zola_builder_designs(),
		'saved'    => zola_builder_saved_items(),
		'tree'     => zola_builder_sanitize_tree( zola_builder_parse_content( $post->post_content ) ),
	) );

	$data = array(
		'post'         => $post_id,
		'title'        => $title,
		'previewUrl'   => $preview_url,
		'editUrl'      => $edit_url ? $edit_url : home_url( '/' ),
		'restUrl'      => rest_url( 'zola/v1/builder/' . $post_id ),
		'nonce'        => wp_create_nonce( 'wp_rest' ),
		'nonceUrl'     => admin_url( 'admin-ajax.php?action=rest-nonce' ),
		'hash'         => zola_builder_content_hash( $post ),
		'status'       => zola_builder_status_for_ui( $post ),
		'front'        => zola_builder_front_for_ui( $post ),
		'manage'       => current_user_can( 'edit_theme_options' ),
		'siteUrl'      => rest_url( 'zola/v1/builder/' ),
		'canUpload'    => current_user_can( 'upload_files' ),
		'elements'     => zola_builder_registry_for_ui( $content['elements'] ),
		'groups'       => zola_builder_groups_for_ui(),
		'optionGroups' => zola_builder_option_groups_for_ui(),
		'conditions'   => zola_builder_conditions_for_ui(),
		// What an element may need, and whether the site has it: one that needs what is missing shows greyed out.
		'needs'        => array(
			'shop' => array(
				'ready' => zola_builder_has_shop(),
				'note'  => __( 'Turn on WooCommerce in Plugins to use these elements.', 'zola' ),
			),
		),
		'colors'       => zola_builder_colors_for_ui(),
		'gradients'    => array_values( zola_palette_gradients() ),
		'styles'       => zola_builder_styles_for_ui(),
		'stylesUrl'    => rest_url( 'zola/v1/builder/styles' ),
		'icons'        => zola_icon_picker_data( $post->post_content ),
		'designs'      => zola_builder_designs_for_ui( $post, $content['designs'] ),
		'part'         => zola_builder_document_part( $post ),
		'libraryUrl'   => add_query_arg( 'for', $post_id, home_url( '/' ) ),
		'samplesUrl'   => ZOLA_URI . '/assets/img/samples/',
		'saved'        => $content['saved'],
		'blocks'       => zola_builder_blocks_for_ui( $post ),
		'canSync'      => zola_builder_user_can_sync(),
		'canSave'      => current_user_can( 'publish_posts' ),
		'saveUrl'      => rest_url( 'zola/v1/builder-templates' ),
		'templates'    => zola_builder_page_templates( $post ),
		'template'     => get_page_template_slug( $post ) ? get_page_template_slug( $post ) : 'default',
		'header'       => in_array( $post->post_type, zola_page_header_types(), true ) ? zola_page_header_meta( $post->ID ) : null,
		'headerChoices' => zola_page_header_choices(),
		'tree'         => $content['tree'],
		'kind'         => 'zola_popup' === $post->post_type ? 'popup' : ( in_array( $post->post_type, zola_builder_canvas_types(), true ) ? 'block' : ( 'page' === $post->post_type ? 'page' : 'post' ) ),
		'documents'    => zola_builder_documents_for_ui( $post ),
		'samples'      => zola_builder_samples_for_ui( $post ),
		// A page the shop keeps out of search results gets no advice to add a main heading.
		'unindexed'    => zola_builder_unindexed_page( $post ),
		'i18n'         => zola_builder_ui_strings(),
	);

	$style  = '/assets/css/builder/editor.css';
	$script = '/assets/js/builder/editor.js';

	if ( $data['canUpload'] ) {
		wp_enqueue_media( array( 'post' => $post_id ) );
	}
	wp_enqueue_style( 'zola-builder-app', ZOLA_URI . $style, array( 'dashicons' ), (string) filemtime( ZOLA_DIR . $style ) );
	wp_enqueue_script( 'zola-builder-app', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), true );
	// JSON_HEX_TAG: page content must not be able to close the script element.
	wp_add_inline_script( 'zola-builder-app', 'window.ZolaBuilder = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );

	nocache_headers();
	header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
	header( 'X-Frame-Options: SAMEORIGIN' );

	?><!DOCTYPE html>
<html <?php language_attributes(); ?> data-zb-scheme="<?php echo esc_attr( zola_builder_user_scheme() ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php echo esc_html( __( 'Zola Builder', 'zola' ) . ' · ' . $title ); ?></title>
	<?php
	// WordPress' own way of the past to print the emoji styles; this screen uses none.
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	wp_print_styles();
	?>
</head>
<body class="zola-builder-shell wp-core-ui">
	<?php
	if ( $data['canUpload'] ) {
		wp_print_media_templates();
	}
	wp_print_footer_scripts();
	?>
</body>
</html>
	<?php
}
