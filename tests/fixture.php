<?php
/**
 * Temporary user and page for the browser tests.
 *
 *   php fixture.php create            prints JSON: page id, addresses and login cookies
 *   php fixture.php block              makes a saved Block, prints its id and builder address
 *   php fixture.php content <page>    prints the page's stored content
 *   php fixture.php append <page> <text>
 *   php fixture.php meta <page> <key>
 *   php fixture.php publish <page>     prints the page's address
 *   php fixture.php page <title> <content>  makes a published page, prints JSON: id and address
 *   php fixture.php post <title> [type]     makes a published post (or product …), prints JSON: id and address
 *   php fixture.php menu               makes a menu with a dropdown two levels deep, prints its id
 *   php fixture.php template <page> <file>  sets the page template (empty for the default)
 *   php fixture.php languages          prints JSON: the languages a post can be given (Polylang), code => locale
 *   php fixture.php language <page> <code>  gives a test page or post one of them
 *   php fixture.php speak <locale>     sets the test user's own language, as in their profile (empty for the site's)
 *   php fixture.php images <count>    makes that many more test pictures, with alt text and a caption; prints their ids
 *   php fixture.php forget-sends      lets this computer send form messages again at once
 *   php fixture.php delete            removes everything the tests made
 *
 * @package Zola
 */

require __DIR__ . '/bootstrap.php';
require_once ABSPATH . 'wp-admin/includes/user.php';

// ZOLA_TEST_RUN (letters and digits) gives a run a user of its own, so several test files can run at the same time.
define( 'ZOLA_TEST_RUN', preg_replace( '/[^a-z0-9]/', '', strtolower( (string) getenv( 'ZOLA_TEST_RUN' ) ) ) );
define( 'ZOLA_TEST_LOGIN', 'zola-builder-test' . ZOLA_TEST_RUN );

/** The address the browser tests send form messages from. */
define( 'ZOLA_TEST_SENDER', 'zola-test' . ZOLA_TEST_RUN . '@example.invalid' );

/** The name every menu the tests make starts with. */
define( 'ZOLA_TEST_MENU', 'Zola builder test' . ( '' === ZOLA_TEST_RUN ? '' : ' ' . ZOLA_TEST_RUN ) . ' menu' );

/** Forget the form messages this computer sent, so the limit per visitor does not stop the next run. */
function zola_tests_forget_sends(): void {
	foreach ( array( '127.0.0.1', '::1' ) as $address ) {
		delete_transient( 'zola_form_' . md5( $address . wp_salt( 'nonce' ) ) );
	}
}

/** Remove the test user with everything that user made, and the messages the tests sent. */
function zola_tests_delete(): void {
	zola_tests_forget_sends();
	if ( function_exists( 'zola_messages_by_email' ) ) {
		foreach ( zola_messages_by_email( ZOLA_TEST_SENDER, 1 ) as $message ) {
			wp_delete_post( $message->ID, true );
		}
	}
	foreach ( wp_get_nav_menus() as $menu ) {
		if ( str_starts_with( $menu->name, ZOLA_TEST_MENU ) ) {
			wp_delete_nav_menu( $menu->term_id );
		}
	}
	$user = get_user_by( 'login', ZOLA_TEST_LOGIN );
	if ( ! $user ) {
		return;
	}
	$types = array( 'page', 'post', 'attachment', 'revision', 'wp_block', 'zola_template' );
	foreach ( get_posts( array( 'author' => $user->ID, 'post_type' => $types, 'post_status' => array_keys( get_post_stati() ), 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true, 'lang' => '' ) ) as $id ) { // In every language: a translation plugin gives one only.
		wp_delete_post( $id, true );
	}
	wp_delete_user( $user->ID );
}

$command = $argv[1] ?? '';
$page    = (int) ( $argv[2] ?? 0 );

if ( in_array( $command, array( 'append', 'publish', 'template', 'language' ), true ) && get_userdata( (int) get_post_field( 'post_author', $page ) )?->user_login !== ZOLA_TEST_LOGIN ) {
	fwrite( STDERR, "That page was not made by the tests.\n" );
	exit( 1 );
}

switch ( $command ) {
	case 'create':
		zola_tests_delete();
		$user_id = wp_insert_user( array( 'user_login' => ZOLA_TEST_LOGIN, 'user_pass' => wp_generate_password( 32 ), 'user_email' => 'test' . ZOLA_TEST_RUN . '@example.invalid', 'role' => 'editor' ) );
		wp_set_current_user( $user_id );
		$page_id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'draft',
			'post_title'   => 'Builder test',
			'post_author'  => $user_id,
			'post_content' => "<!-- wp:paragraph -->\n<p>Existing paragraph</p>\n<!-- /wp:paragraph -->",
		) );

		// A picture of our own, so image tests do not depend on the site's library.
		$upload = wp_upload_bits( 'zola-builder-test.png', null, (string) file_get_contents( ZOLA_DIR . '/assets/img/logo/logo.png' ) );
		$image  = wp_insert_attachment( array( 'post_title' => 'zola-builder-test', 'post_mime_type' => 'image/png', 'post_author' => $user_id, 'post_status' => 'inherit' ), $upload['file'] );
		require_once ABSPATH . 'wp-admin/includes/image.php';
		wp_update_attachment_metadata( $image, wp_generate_attachment_metadata( $image, $upload['file'] ) );

		$expires = time() + HOUR_IN_SECONDS;
		$token   = WP_Session_Tokens::get_instance( $user_id )->create( $expires );
		$host    = wp_parse_url( home_url(), PHP_URL_HOST );
		$cookies = array();
		foreach ( array( LOGGED_IN_COOKIE => 'logged_in', SECURE_AUTH_COOKIE => 'secure_auth', AUTH_COOKIE => 'auth' ) as $name => $scheme ) {
			$cookies[] = array( 'name' => $name, 'value' => wp_generate_auth_cookie( $user_id, $expires, $scheme, $token ), 'domain' => $host, 'path' => '/' );
		}
		echo wp_json_encode( array(
			'page'    => $page_id,
			'image'   => $image,
			'builder' => zola_builder_launch_url( $page_id ),
			'view'    => home_url( '/?page_id=' . $page_id ),
			'home'    => home_url( '/' ),
			'admin'   => admin_url(),
			'theme'   => set_url_scheme( get_template_directory_uri(), (string) wp_parse_url( home_url(), PHP_URL_SCHEME ) ),
			'seo'     => defined( 'RANK_MATH_VERSION' ),
			'cookies' => $cookies,
		) );
		break;
	case 'block':
		$author = get_user_by( 'login', ZOLA_TEST_LOGIN );
		$block  = wp_insert_post( array( 'post_type' => 'wp_block', 'post_status' => 'publish', 'post_title' => 'Builder test block', 'post_name' => 'zola-builder-test-block', 'post_author' => $author->ID, 'post_content' => '' ) );
		echo wp_json_encode( array( 'id' => $block, 'builder' => zola_builder_launch_url( $block ), 'edit' => admin_url( 'post.php?action=edit&post=' . $block ) ) );
		break;
	case 'content':
		echo get_post_field( 'post_content', $page, 'raw' );
		break;
	case 'append':
		wp_update_post( wp_slash( array( 'ID' => $page, 'post_content' => get_post_field( 'post_content', $page, 'raw' ) . ( $argv[3] ?? '' ) ) ) );
		break;
	case 'meta':
		echo wp_json_encode( get_post_meta( $page, $argv[3] ?? '', true ) );
		break;
	case 'draft':
		// An empty draft page, as "Add a page" in the editor makes it.
		wp_set_current_user( (int) get_user_by( 'login', ZOLA_TEST_LOGIN )?->ID );
		$id = zola_builder_create( 'page', $argv[2] ?? 'Draft' );
		echo wp_json_encode( array( 'id' => $id, 'builder' => zola_builder_launch_url( $id ) ) );
		break;
	case 'status':
		echo get_post_status( $page );
		break;
	case 'manage':
		// What an administrator has in the editor besides, for a browser test that answers those requests itself.
		$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
		wp_set_current_user( (int) ( $admins[0] ?? 0 ) );
		echo wp_json_encode( array( 'manage' => true, 'documents' => zola_builder_documents_for_ui( get_post( $page ) ), 'front' => zola_builder_front_for_ui( get_post( $page ) ) ) );
		break;
	case 'publish':
		// wp_publish_post() would leave the address empty.
		wp_update_post( array( 'ID' => $page, 'post_status' => 'publish', 'post_name' => 'zola-builder-test' ) );
		echo get_permalink( $page );
		break;
	case 'translate':
		// Interface text in the site's language, so the browser checks pass on a translated site.
		echo __( $argv[2] ?? '', 'zola' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText
		break;
	case 'page':
		// A published page of a test's own: prints its id and address.
		$user = get_user_by( 'login', ZOLA_TEST_LOGIN );
		if ( ! $user ) {
			fwrite( STDERR, "Run create first.\n" );
			exit( 1 );
		}
		$id = wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $argv[2] ?? 'Test page', 'post_author' => $user->ID, 'post_content' => $argv[3] ?? '' ) ) );
		echo wp_json_encode( array( 'id' => $id, 'url' => get_permalink( $id ) ) );
		break;
	case 'post':
		// A published post of a test's own, for the lists: prints its id and address.
		$user = get_user_by( 'login', ZOLA_TEST_LOGIN );
		if ( ! $user ) {
			fwrite( STDERR, "Run create first.\n" );
			exit( 1 );
		}
		$type = in_array( $argv[3] ?? 'post', array( 'post', 'product' ), true ) ? ( $argv[3] ?? 'post' ) : 'post';
		$id   = wp_insert_post( wp_slash( array( 'post_type' => $type, 'post_status' => 'publish', 'post_title' => $argv[2] ?? 'Test post', 'post_author' => $user->ID, 'post_content' => '<p>Words of a test post.</p>' ) ) );
		echo wp_json_encode( array( 'id' => $id, 'url' => get_permalink( $id ) ) );
		break;
	case 'menu':
		// A menu of the tests' own: Shop > Shoes > Boots, and About. Links go to spots on the home page.
		$menu = wp_create_nav_menu( ZOLA_TEST_MENU . ' ' . wp_generate_password( 6, false ) );
		$link = static fn( string $title, string $spot, int $parent = 0 ): int => (int) wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => $title, 'menu-item-url' => home_url( '/#' . $spot ), 'menu-item-parent-id' => $parent, 'menu-item-status' => 'publish' ) );
		$shop  = $link( 'Shop', 'shop' );
		$shoes = $link( 'Shoes', 'shoes', $shop );
		$link( 'Boots', 'boots', $shoes );
		$link( 'About', 'about' );
		echo (int) $menu;
		break;
	case 'template':
		// The page template, such as templates/template-full-width.php; empty for the default.
		update_post_meta( $page, '_wp_page_template', sanitize_file_name( $argv[3] ?? '' ) ?: 'default' );
		break;
	case 'languages':
		echo wp_json_encode( function_exists( 'pll_languages_list' ) ? array_combine( pll_languages_list( array( 'fields' => 'slug' ) ), pll_languages_list( array( 'fields' => 'locale' ) ) ) : array() );
		break;
	case 'language':
		pll_set_post_language( $page, (string) ( $argv[3] ?? '' ) );
		break;
	case 'speak':
		update_user_meta( (int) get_user_by( 'login', ZOLA_TEST_LOGIN )?->ID, 'locale', sanitize_text_field( $argv[2] ?? '' ) );
		break;
	case 'images':
		$user = get_user_by( 'login', ZOLA_TEST_LOGIN );
		if ( ! $user ) {
			fwrite( STDERR, "Run create first.\n" );
			exit( 1 );
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$ids = array();
		for ( $i = 1; $i <= max( 1, min( 10, (int) ( $argv[2] ?? 3 ) ) ); $i++ ) {
			$upload = wp_upload_bits( 'zola-builder-test-' . $i . '.png', null, (string) file_get_contents( ZOLA_DIR . '/assets/img/logo/logo.png' ) );
			$id     = wp_insert_attachment( array( 'post_title' => 'Test picture ' . $i, 'post_excerpt' => 'Caption ' . $i, 'post_mime_type' => 'image/png', 'post_author' => $user->ID, 'post_status' => 'inherit' ), $upload['file'] );
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
			update_post_meta( $id, '_wp_attachment_image_alt', 'Picture ' . $i );
			$ids[] = $id;
		}
		echo wp_json_encode( $ids );
		break;
	case 'forget-sends':
		zola_tests_forget_sends();
		break;
	case 'delete':
		zola_tests_delete();
		break;
	default:
		fwrite( STDERR, "Unknown command.\n" );
		exit( 1 );
}
