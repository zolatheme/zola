<?php
/**
 * Checks for Price Table, Team Member, Countdown, Map, Hotspot and the
 * Contact Form, including what the form route accepts. Included by
 * content.php, which defines $html. Mail is caught, never sent.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

// Option types.
$when = array( 'type' => 'datetime' );
zola_check( 'datetime: a real date and time is kept', '2030-01-31T09:30' === zola_builder_sanitize_value( $when, '2030-01-31T09:30' ) );
zola_check( 'datetime: impossible or other forms are dropped', '' === zola_builder_sanitize_value( $when, '2026-02-30T10:00' ) . zola_builder_sanitize_value( $when, '2030-01-31 09:30' ) . zola_builder_sanitize_value( $when, '2030-01-31T09:30Z' ) );
zola_check( 'email: only an address is kept', 'a@example.com' === zola_builder_sanitize_value( array( 'type' => 'email' ), 'a@example.com' ) && '' === zola_builder_sanitize_value( array( 'type' => 'email' ), 'nope<script>' ) );

// Price Table.
$out = $html( '[zola_price_table title="Pro" price="990" period="/ month" featured="1" badge="Popular" button="Buy" link="#"]<ul><li>A</li></ul>[/zola_price_table]' );
zola_check( 'price table: name, price, list and button', str_contains( $out, 'zola-el-price__title">Pro<' ) && str_contains( $out, '990</span>' ) && str_contains( $out, '<li>A</li>' ) && str_contains( $out, 'zola-el-button--primary" href="#">Buy</a>' ), $out );
zola_check( 'price table: a featured plan is marked', str_contains( $out, 'is-featured' ) && str_contains( $out, '>Popular<' ), $out );
$out = $html( '[zola_price_table title="x" button="Buy" link="javascript:alert(1)"]<script>alert(1)</script>[/zola_price_table]' );
zola_check( 'price table: no script and no bad link', ! str_contains( $out, '<script' ) && ! str_contains( $out, 'javascript:' ) && ! str_contains( $out, '>Buy<' ), $out );

// Team Member.
$out = $html( '[zola_team name="Ann" role="CEO" email="ann@example.com" linkedin="https://www.linkedin.com/in/ann" x="javascript:alert(1)"]<p>Bio</p>[/zola_team]' );
zola_check( 'team: name, role, about and links', str_contains( $out, 'zola-el-team__name">Ann<' ) && str_contains( $out, '>CEO<' ) && str_contains( $out, '<p>Bio</p>' ) && str_contains( $out, 'href="https://www.linkedin.com/in/ann"' ), $out );
zola_check( 'team: the email address is not printed plainly', str_contains( $out, 'mailto:' ) && ! str_contains( $out, 'ann@example.com' ), $out );
zola_check( 'team: a bad link is dropped', ! str_contains( $out, 'javascript:' ) && 2 === substr_count( $out, '<li>' ), $out );
zola_check( 'team: nothing filled in shows nothing', '' === trim( $html( '[zola_team][/zola_team]' ) ) );

// Countdown.
$future = wp_date( 'Y-m-d\TH:i', time() + 2 * DAY_IN_SECONDS + 3 * HOUR_IN_SECONDS + 120 );
$out    = $html( '[zola_countdown date="' . $future . '"]Started[/zola_countdown]' );
zola_check( 'countdown: the time left is printed for no-script visitors', (bool) preg_match( '~data-unit="days">2<.*data-unit="hours">03<~s', $out ), $out );
zola_check( 'countdown: it is a timer with the end in a time tag', str_contains( $out, 'role="timer"' ) && str_contains( $out, '<time class="zola-el-countdown__units" datetime="' ) && str_contains( $out, '__done" hidden>Started<' ), $out );
$out = $html( '[zola_countdown date="2020-01-01T10:00" seconds=""]Started[/zola_countdown]' );
zola_check( 'countdown: a past date shows the message', str_contains( $out, 'is-done' ) && str_contains( $out, '__done">Started<' ) && ! str_contains( $out, 'data-unit="seconds"' ), $out );
zola_check( 'countdown: no date shows nothing', '' === trim( $html( '[zola_countdown date="soon"]x[/zola_countdown]' ) ) );

// Map.
$out = $html( '[zola_map address="Siam Paragon, Bangkok" height="300px" height_m="200px"][/zola_map]' );
zola_check( 'map: nothing is loaded before the visitor asks', ! str_contains( $out, '<iframe' ) && str_contains( $out, 'data-embed="https://maps.google.com/maps?q=Siam%20Paragon%2C%20Bangkok' ), $out );
zola_check( 'map: with no script the cover opens the map service', str_contains( $out, 'href="https://www.google.com/maps/search/?api=1&#038;query=Siam%20Paragon' ), $out );
zola_check( 'map: heights per device', str_contains( $out, '--zb-map-h:300px' ) && str_contains( $out, '--zb-map-h-m:200px' ), $out );
$out = $html( '[zola_map address="x&quot; onload=&quot;alert(1)" load="visible"][/zola_map]' );
zola_check( 'map: the address cannot break out of its attribute', str_contains( $out, '<iframe' ) && ! preg_match( '~"\s+onload=~', $out ) && str_contains( $out, 'loading="lazy"' ), $out );

// Hotspot.
$image = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'numberposts' => 1, 'fields' => 'ids' ) );
if ( $image ) {
	$out = $html( '[zola_hotspot id="' . $image[0] . '"][zola_hotspot_point x="80" y="70" title="Here"]<p>Text</p>[/zola_hotspot_point][zola_hotspot_point x="10" y="10"][/zola_hotspot_point][/zola_hotspot]' );
	zola_check( 'hotspot: the points sit on the image', str_contains( $out, 'zola-el-hotspot__img' ) && 2 === substr_count( $out, '<details class="zola-el-hotspot__point' ) && str_contains( $out, '--zb-x:80%;--zb-y:70%' ), $out );
	zola_check( 'hotspot: a point near the edge opens inward', str_contains( $out, 'zola-el-hotspot__point is-left is-up' ), $out );
	zola_check( 'hotspot: every point has a name for screen readers', 2 === substr_count( $out, 'screen-reader-text' ), $out );
}
zola_check( 'hotspot: without an image visitors see nothing', '' === trim( $html( '[zola_hotspot][zola_hotspot_point][/zola_hotspot_point][/zola_hotspot]' ) ) );
$preview = zola_builder_render_preview( zola_builder_sanitize_tree( zola_builder_parse_content( '[zola_hotspot][zola_hotspot_point x="20"][/zola_hotspot_point][/zola_hotspot][zola_map address="Bangkok" load="visible"][/zola_map]' ) ) );
zola_check( 'editor: a hotspot with no image yet still shows its points', str_contains( $preview, 'zola-el-hotspot--empty' ) && str_contains( $preview, '--zb-x:20%' ), $preview );
zola_check( 'editor: a map that loads on sight waits for a click there', ! str_contains( $preview, '<iframe' ) && str_contains( $preview, 'zola-el-map__start' ), $preview );
zola_check( 'editor: rendering for it ends with the render', ! zola_builder_is_preview() );

// Contact Form.
$out = $html( '[zola_form to="team@example.com" consent="1" phone="1"][/zola_form]' );
zola_check( 'form: fields with labels, and required ones marked', 4 === substr_count( $out, ' required' ) && str_contains( $out, 'type="email"' ) && str_contains( $out, 'type="tel"' ) && 5 === substr_count( $out, '<label for=' ), $out );
zola_check( 'form: the address it sends to is not in the page', ! str_contains( $out, 'team@example.com' ) && ! str_contains( $out, 'team&#64;' ), $out );
zola_check( 'form: it posts to its route, also with no script', str_contains( $out, 'method="post" action="' . esc_url( rest_url( 'zola/v1/form' ) ) . '"' ) );
preg_match( '~name="_zola_form" value="([^"]+)"~', $out, $found );
$sealed = $found[1] ?? '';
zola_check( 'form: its settings open again only untouched', 'team@example.com' === ( zola_form_open( $sealed )['to'] ?? '' ) && null === zola_form_open( substr( $sealed, 0, -3 ) . 'AAA' ) && null === zola_form_open( 'x' ) );

$mails = array();
$catch = static function ( $result, $mail ) use ( &$mails ) {
	$mails[] = $mail;
	return true;
};
add_filter( 'pre_wp_mail', $catch, 10, 2 );
// Messages the form keeps in the dashboard are deleted at the end.
$kept = array();
$keep = static function ( $id, $post ) use ( &$kept ) {
	if ( ZOLA_MESSAGE_TYPE === $post->post_type ) {
		$kept[] = $id;
	}
};
add_action( 'wp_insert_post', $keep, 10, 2 );
$limit = 'zola_form_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) . wp_salt( 'nonce' ) );
delete_transient( $limit );
$send = static function ( array $change = array(), bool $script = true ) use ( $sealed ): WP_REST_Response {
	$request = new WP_REST_Request( 'POST', '/zola/v1/form' );
	if ( $script ) {
		$request->set_header( 'X-Zola-Form', '1' );
	}
	$request->set_body_params( $change + array(
		'_zola_form'    => $sealed,
		'_zola_form_id' => 'zola-form-test',
		'_zola_time'    => zola_form_stamp( time() - 10 ),
		'_zola_back'    => home_url( '/' ),
		'name'          => "Ann\r\nBcc: x@evil.example",
		'email'         => 'ann@example.com',
		'message'       => 'Hello',
		'phone'         => '081',
		'consent'       => '1',
	) );
	return rest_do_request( $request );
};
$answer = $send();
zola_check( 'form: a good message is sent to the stored address', 200 === $answer->get_status() && 1 === count( $mails ) && 'team@example.com' === $mails[0]['to'], wp_json_encode( $answer->get_data() ) );
zola_check( 'form: it is also kept in the dashboard, marked as emailed', 1 === count( $kept ) && 'sent' === get_post_meta( $kept[0], '_zola_mailed', true ) && 'private' === get_post_status( $kept[0] ) );
zola_check( 'form: the reply goes to the visitor, in one header line', 1 === count( $mails[0]['headers'] ?? array() ) && ! preg_match( '/[\r\n]/', $mails[0]['headers'][0] ?? '' ) && str_ends_with( $mails[0]['headers'][0] ?? '', '<ann@example.com>' ) );
$codes = array(
	'changed settings' => array( array( '_zola_form' => substr( $sealed, 0, -3 ) . 'AAA' ), 400 ),
	'a forged time'    => array( array( '_zola_time' => ( time() - 60 ) . '.0000000000000000' ), 400 ),
	'sent too soon'    => array( array( '_zola_time' => zola_form_stamp( time() ) ), 429 ),
	'no consent'       => array( array( 'consent' => '' ), 400 ),
	'a bad email'      => array( array( 'email' => 'nope' ), 400 ),
	'no message'       => array( array( 'message' => ' ' ), 400 ),
);
foreach ( $codes as $what => $case ) {
	$answer = $send( $case[0] );
	zola_check( "form: $what is refused", $case[1] === $answer->get_status() && 1 === count( $mails ), $answer->get_status() . ' ' . wp_json_encode( $answer->get_data() ) );
}
$answer = $send( array( 'website' => 'spam' ) );
zola_check( 'form: a filled trap field looks sent but sends nothing', 200 === $answer->get_status() && 1 === count( $mails ) );
$answer = $send( array( 'website' => 'spam', '_zola_lang' => 'en_US' ) );
zola_check( 'form: it answers in the language of its page', 'Thank you. Your message has been sent.' === ( $answer->get_data()['message'] ?? '' ) && __( 'Thank you. Your message has been sent.', 'zola' ) === zola_form_thanks( array() ) );
$answer = $send( array( 'website' => 'spam', '_zola_lang' => '../../evil' ) );
zola_check( 'form: an unknown language is ignored', 200 === $answer->get_status() && __( 'Thank you. Your message has been sent.', 'zola' ) === ( $answer->get_data()['message'] ?? '' ) );
$answer = $send( array( '_zola_back' => 'https://evil.example/' ), false );
zola_check( 'form: with no script it goes back to the site, never elsewhere', 303 === $answer->get_status() && str_starts_with( $answer->get_headers()['Location'] ?? '', home_url( '/' ) ), $answer->get_headers()['Location'] ?? '' );
for ( $i = 0; $i < 6; $i++ ) {
	$answer = $send();
}
zola_check( 'form: one visitor can send only a few in a row', 429 === $answer->get_status() && count( $mails ) <= 5, (string) count( $mails ) );
zola_check( 'form: refused messages are not kept', count( $kept ) === count( $mails ), count( $kept ) . ' kept, ' . count( $mails ) . ' mailed' );
delete_transient( $limit );
remove_filter( 'pre_wp_mail', $catch );
remove_action( 'wp_insert_post', $keep );
foreach ( $kept as $id ) {
	wp_delete_post( $id, true );
}
