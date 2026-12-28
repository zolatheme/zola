<?php
/**
 * Checks for the fields a Contact Form can be given, where its messages go,
 * and the Messages screen with its privacy tools. Included by content.php,
 * which defines $html. Mail is caught, never sent, and every message kept
 * here is deleted at the end.
 *
 * @package Zola
 */

if ( 'cli' !== PHP_SAPI ) {
	exit;
}

$fields = '[zola_form_field label="Size" type="select" choices="S, M, L" required="1"][/zola_form_field]'
	. '[zola_form_field label="Extras" type="checkboxes" choices="Gift wrap,Card"][/zola_form_field]'
	. '[zola_form_field label="Agree" type="checkbox" required="1"][/zola_form_field]'
	. '[zola_form_field label="Note" type="textarea" width="half" placeholder="A few words"][/zola_form_field]';

// The fields on the page.
$out = $html( '[zola_form keep="dashboard"]' . $fields . '[/zola_form]' );
zola_check( 'fields: numbered in order, a list of choices sent as a list', str_contains( $out, 'name="field_1" required' ) && 2 === substr_count( $out, 'name="field_2[]"' ) && str_contains( $out, 'name="field_3"' ) && str_contains( $out, 'name="field_4"' ) && ! str_contains( $out, 'zola_field' ), $out );
zola_check( 'fields: a drop-down list with an empty first choice', str_contains( $out, '<option value="">' ) && str_contains( $out, '<option>S</option><option>M</option><option>L</option></select>' ), $out );
zola_check( 'fields: choices are grouped under their label', str_contains( $out, '<fieldset class="zola-el-form__field zola-el-form__field--checkboxes"><legend>Extras</legend>' ), $out );
zola_check( 'fields: width and hint', str_contains( $out, 'zola-el-form__field--textarea is-half' ) && str_contains( $out, 'placeholder="A few words"' ), $out );
zola_check( 'fields: they come before the message', strpos( $out, 'name="field_4"' ) < strpos( $out, 'name="message"' ), $out );
preg_match( '~name="_zola_form" value="([^"]+)"~', $out, $found );
$sealed = (string) ( $found[1] ?? '' );
$opened = zola_form_open( $sealed );
zola_check( 'fields: what they ask travels sealed with the form', 4 === count( $opened['fields'] ?? array() ) && array( 'S', 'M', 'L' ) === ( $opened['fields'][0]['choices'] ?? null ) && 'dashboard' === ( $opened['keep'] ?? '' ) );

$out = $html( '[zola_form][zola_form_field label="Pick" type="radio"][/zola_form_field][zola_form_field label="Hidden" required="1" hide_mobile="1"][/zola_form_field][/zola_form]' );
zola_check( 'fields: a list with nothing to choose becomes a text box', str_contains( $out, 'name="field_1" type="text"' ), $out );
zola_check( 'fields: one hidden on some screens is never required', ! str_contains( $out, 'name="field_2" type="text" maxlength="500" required' ) && str_contains( $out, 'name="field_2"' ), $out );

$out = $html( '[zola_form][zola_form_field label="&lt;script&gt;alert(1)&lt;/script&gt;" type="select" choices="a&quot; onfocus=&quot;alert(1),b"][/zola_form_field][/zola_form]' );
zola_check( 'fields: labels and choices cannot add markup', ! str_contains( $out, '<script' ) && ! preg_match( '~"\s+onfocus=~', $out ), $out );

$request_uri            = $_SERVER['REQUEST_URI'] ?? null;
$_SERVER['REQUEST_URI'] = (string) wp_parse_url( home_url( '/contact/' ), PHP_URL_PATH ) . '?a=1&zola_form=sent&zola_form_id=x';
zola_check( 'form: it knows its own page, also when WordPress lives in a folder', home_url( '/contact/?a=1' ) === zola_form_current_url(), zola_form_current_url() );
$_SERVER['REQUEST_URI'] = $request_uri;

zola_check( 'message box: optional, or not asked', ! str_contains( $html( '[zola_form message="optional"][/zola_form]' ), 'name="message" rows="6" maxlength="5000" required' ) && ! str_contains( $html( '[zola_form message="none"][/zola_form]' ), 'name="message"' ) );

// What each kind of field accepts.
$value = 'zola_form_field_value';
$pick  = array( 'type' => 'select', 'choices' => array( 'S', 'M' ), 'required' => true );
zola_check( 'answer: a choice must be one of the choices', 'M' === $value( $pick, 'M' ) && null === $value( $pick, 'XL' ) && null === $value( $pick, '' ) && null === $value( $pick, array( 'M' ) ) );
$many = array( 'type' => 'checkboxes', 'choices' => array( 'A', 'B', 'C' ) );
zola_check( 'answer: several choices, in their own order, nothing else', 'A, C' === $value( $many, array( 'C', 'A' ) ) && '' === $value( $many, null ) && null === $value( $many, array( 'A', 'Z' ) ) && null === $value( $many + array( 'required' => true ), array() ) );
zola_check( 'answer: a tick box', __( 'Yes', 'zola' ) === $value( array( 'type' => 'checkbox' ), '1' ) && __( 'No', 'zola' ) === $value( array( 'type' => 'checkbox' ), null ) && null === $value( array( 'type' => 'checkbox', 'required' => true ), '' ) && null === $value( array( 'type' => 'checkbox' ), 'yes' ) );
zola_check( 'answer: email, web address, number and date are checked', null === $value( array( 'type' => 'email' ), 'nope' ) && null === $value( array( 'type' => 'url' ), 'javascript:alert(1)' ) && 'https://example.com' === $value( array( 'type' => 'url' ), 'https://example.com' ) && null === $value( array( 'type' => 'number' ), '12abc' ) && '-1.5' === $value( array( 'type' => 'number' ), '-1.5' ) && null === $value( array( 'type' => 'date' ), '2026-02-30' ) && '2026-02-28' === $value( array( 'type' => 'date' ), '2026-02-28' ) );
zola_check( 'answer: empty is fine unless required, and length is limited', '' === $value( array( 'type' => 'email' ), '' ) && null === $value( array( 'type' => 'text', 'required' => true ), '  ' ) && null === $value( array( 'type' => 'text' ), str_repeat( 'x', 501 ) ) && null !== $value( array( 'type' => 'textarea' ), str_repeat( 'x', 4000 ) ) );
zola_check( 'answer: text loses its tags', 'Hi' === $value( array( 'type' => 'text' ), '<b>Hi</b>' ) );

// Sending.
$mails = array();
$mail  = true;
$catch = static function ( $result, $message ) use ( &$mails, &$mail ) {
	$mails[] = $message;
	return $mail;
};
add_filter( 'pre_wp_mail', $catch, 10, 2 );
$kept = array();
$keep = static function ( $id, $post ) use ( &$kept ) {
	if ( ZOLA_MESSAGE_TYPE === $post->post_type ) {
		$kept[] = $id;
	}
};
add_action( 'wp_insert_post', $keep, 10, 2 );
$limit = 'zola_form_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) . wp_salt( 'nonce' ) );
$form  = static function ( string $atts ) use ( $html, &$fields ): string {
	preg_match( '~name="_zola_form" value="([^"]+)"~', $html( '[zola_form ' . $atts . ']' . $fields . '[/zola_form]' ), $found );
	return (string) ( $found[1] ?? '' );
};
$send  = static function ( string $sealed, array $change = array() ) use ( $limit ): WP_REST_Response {
	delete_transient( $limit );
	$request = new WP_REST_Request( 'POST', '/zola/v1/form' );
	$request->set_header( 'X-Zola-Form', '1' );
	$request->set_body_params( $change + array(
		'_zola_form'    => $sealed,
		'_zola_form_id' => 'zola-form-test',
		'_zola_time'    => zola_form_stamp( time() - 10 ),
		'_zola_back'    => home_url( '/contact/' ),
		'name'          => 'Ann',
		'email'         => 'zola-test-form@example.invalid',
		'message'       => 'Hello',
		'field_1'       => 'M',
		'field_2'       => array( 'Card', 'Gift wrap' ),
		'field_3'       => '1',
	) );
	return rest_do_request( $request );
};

$both   = $form( 'to="team@example.com"' );
$answer = $send( $both );
$body   = (string) ( $mails[0]['message'] ?? '' );
zola_check( 'send: the answers are in the email', 200 === $answer->get_status() && str_contains( $body, "Size: M\n" ) && str_contains( $body, 'Extras: Gift wrap, Card' ) && str_contains( $body, 'Agree: ' . __( 'Yes', 'zola' ) ) && ! str_contains( $body, 'Note:' ), $body . wp_json_encode( $answer->get_data() ) );
$data = $kept ? zola_messages_data( $kept[0] ) : array();
zola_check( 'send: and in the kept copy', 1 === count( $kept ) && 'Ann' === ( $data['name'] ?? '' ) && 'Size' === ( $data['fields'][0]['label'] ?? '' ) && 'M' === ( $data['fields'][0]['value'] ?? '' ) && home_url( '/contact/' ) === ( $data['page'] ?? '' ) && '1' === get_post_meta( $kept[0], '_zola_unread', true ) );

$answer = $send( $both, array( 'field_1' => 'XL' ) );
zola_check( 'send: a choice that was not offered is refused, naming the field', 400 === $answer->get_status() && str_contains( (string) ( $answer->get_data()['message'] ?? '' ), 'Size' ) && 1 === count( $kept ), wp_json_encode( $answer->get_data() ) );
$answer = $send( $both, array( 'field_3' => '' ) );
zola_check( 'send: a required tick box must be ticked', 400 === $answer->get_status() && 1 === count( $mails ) );
$answer = $send( $both, array( 'field_2' => 'Card' ) );
zola_check( 'send: one choice sent as text is still read', 200 === $answer->get_status() && 2 === count( $mails ) && str_contains( (string) ( end( $mails )['message'] ?? '' ), "Extras: Card\n" ) );

$count  = count( $mails );
$answer = $send( $form( 'keep="dashboard" message="none"' ), array( 'message' => '' ) );
$last   = end( $kept );
zola_check( 'keep: to the dashboard only sends no email', 200 === $answer->get_status() && $count === count( $mails ) && 'none' === get_post_meta( $last, '_zola_mailed', true ), wp_json_encode( $answer->get_data() ) );
$stored = count( $kept );
$answer = $send( $form( 'keep="email"' ) );
zola_check( 'keep: by email only keeps nothing', 200 === $answer->get_status() && $stored === count( $kept ) && $count + 1 === count( $mails ) );

// What a form can be: a name for it, no name asked, one line, and hints inside.
$line = $html( '[zola_form title="Letters" ask_name="none" message="none" columns="line" labels="inside" consent="1" agree="Yes, write to me" keep="email"][zola_form_field label="Plan" type="select" choices="A,B" required="1"][/zola_form_field][/zola_form]' );
zola_check( 'one line: an email address alone, its label inside it', ! str_contains( $line, 'name="name"' ) && str_contains( $line, 'zola-el-form--line zola-el-form--inside' ) && 1 === preg_match( '~<input placeholder="' . preg_quote( __( 'Email', 'zola' ), '~' ) . ' \*"[^>]* name="email"~', $line ), $line );
zola_check( 'one line: a list shows its label as its first line', str_contains( $line, '<option value="">Plan *</option>' ), $line );
zola_check( 'one line: the button comes before what goes under it', strpos( $line, 'type="submit"' ) < strpos( $line, 'name="consent"' ) && strpos( $line, 'name="consent"' ) < strpos( $line, 'role="status"' ), $line );
zola_check( 'consent: in words of one’s own', str_contains( $line, 'Yes, write to me' ) && ! str_contains( $line, __( 'I agree that my details are kept to answer my message.', 'zola' ) ), $line );
$count  = count( $mails );
$sealed = $form( 'title="Letters" ask_name="none" message="none" keep="both"' );
$answer = $send( $sealed, array( 'name' => 'Not asked', 'message' => 'Not asked' ) );
$data   = zola_messages_data( end( $kept ) );
$last   = end( $mails );
zola_check( 'no name asked: none is taken, and a reply goes to the address alone', 200 === $answer->get_status() && '' === $data['name'] && '' === $data['message'] && ! str_contains( $last['message'], 'Not asked' ) && array( 'Reply-To: <zola-test-form@example.invalid>' ) === $last['headers'], wp_json_encode( $last ) );
zola_check( 'the form’s name is kept with its message', 'Letters' === $data['form'] && 'Letters' === get_post_meta( end( $kept ), '_zola_form_name', true ) && in_array( 'Letters', zola_messages_forms(), true ) );
$listed = get_posts( array( 'post_type' => ZOLA_MESSAGE_TYPE, 'post_status' => 'private', 'fields' => 'ids', 'posts_per_page' => -1 ) + zola_messages_form_query( 'Letters' ) );
zola_check( 'messages: those of one form alone', in_array( end( $kept ), $listed, true ) && ! in_array( $kept[0], $listed, true ) );
$answer = $send( $form( 'ask_name="optional" message="none"' ), array( 'name' => '', 'email' => 'x' ) );
zola_check( 'the error names only what is asked for', __( 'Please fill in a valid email address.', 'zola' ) === ( $answer->get_data()['message'] ?? '' ) );

// A field that waits for the answer to one before it.
$fields_kept = $fields;
$fields      = '[zola_form_field label="Size" type="select" choices="S, M, Other"][/zola_form_field]'
	. '[zola_form_field label="Which" required="1" when="Size = Other"][/zola_form_field]'
	. '[zola_form_field label="Why" type="radio" choices="X,Y" required="1" when="Which"][/zola_form_field]'
	. '[zola_form_field label="Lost" when="Nothing like it"][/zola_form_field]';
$out = $html( '[zola_form]' . $fields . '[/zola_form]' );
zola_check( 'waiting: the page says for what, and it is not required until then', str_contains( $out, 'data-is="Other" data-when="1"' ) && str_contains( $out, 'data-is="" data-when="2"' ) && 2 === substr_count( $out, 'data-when=' ) && 3 === substr_count( $out, 'data-required' ) && 0 === preg_match( '~name="field_[23]"[^>]* required[ >]~', $out ), $out );
$waits  = $form( 'keep="dashboard"' );
$answer = $send( $waits, array( 'field_1' => 'M', 'field_2' => 'Sneaked in', 'field_3' => '' ) );
$data   = zola_messages_data( end( $kept ) );
zola_check( 'waiting: one that was not shown is not required, and nothing is taken for it', 200 === $answer->get_status() && array( 'Size', 'Lost' ) === array_column( $data['fields'], 'label' ), wp_json_encode( $data ) );
$answer = $send( $waits, array( 'field_1' => 'Other', 'field_2' => '' ) );
zola_check( 'waiting: once shown it is required', 400 === $answer->get_status() && str_contains( $answer->get_data()['message'], 'Which' ) );
$answer = $send( $waits, array( 'field_1' => 'Other', 'field_2' => 'XXL', 'field_3' => 'Y' ) );
zola_check( 'waiting: one after another', 200 === $answer->get_status() && array( 'Other', 'XXL', 'Y', '' ) === array_column( zola_messages_data( end( $kept ) )['fields'], 'value' ), wp_json_encode( $answer->get_data() ) );
$fields = '[zola_form_field label="Gone" show_if="visitor out" required="1"][/zola_form_field][zola_form_field label="Here"][/zola_form_field]';
$answer = $send( $form( 'keep="dashboard"' ), array( 'field_1' => 'Hi' ) );
zola_check( 'a field left out by its display conditions is not asked for', 200 === $answer->get_status() && array( array( 'label' => 'Here', 'value' => 'Hi' ) ) === zola_messages_data( end( $kept ) )['fields'], wp_json_encode( $answer->get_data() ) );
$fields = $fields_kept;
zola_check( 'answer: a time of day', '09:30' === $value( array( 'type' => 'time' ), '09:30' ) && null === $value( array( 'type' => 'time' ), '24:00' ) && null === $value( array( 'type' => 'time' ), '9:30' ) );

// After sending: another page, and a thank-you.
$answer = $send( $form( 'keep="dashboard" goto="https://example.com/thanks"' ) );
zola_check( 'after: the page to go to comes with the answer', 'https://example.com/thanks' === $answer->get_data()['goto'] );
$answer = $send( $form( 'keep="dashboard"' ), array( 'goto' => 'https://evil.example', '_zola_back' => 'https://evil.example' ) );
zola_check( 'after: never from what was sent', '' === $answer->get_data()['goto'] );
$forget = static fn(): bool => delete_transient( 'zola_reply_' . md5( 'zola-test-form@example.invalid' . wp_salt( 'nonce' ) ) );
$forget();
$count  = count( $mails );
$thanks = $form( 'keep="dashboard" reply="1" reply_subject="Hi {name}" reply_text="Dear {name}, from {site}."' );
$send( $thanks );
$last = end( $mails );
zola_check( 'thank-you: to the sender, in the owner’s words', $count + 1 === count( $mails ) && 'zola-test-form@example.invalid' === $last['to'] && 'Hi Ann' === $last['subject'] && 'Dear Ann, from ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . '.' === $last['message'], wp_json_encode( $last ) );
$send( $thanks );
zola_check( 'thank-you: one an hour to an address', $count + 1 === count( $mails ) );
$forget();
$send( $form( 'keep="dashboard" reply="1"' ), array( 'name' => 'Buy at www.spam.example now', 'message' => 'Spam text' ) );
$last = end( $mails );
zola_check( 'thank-you: carries nothing that was sent', $count + 2 === count( $mails ) && ! str_contains( $last['subject'] . $last['message'], 'spam' ) && ! str_contains( $last['message'], 'Spam text' ) && ! str_contains( $last['message'], '{' ), wp_json_encode( $last ) );
$forget();

// Where messages go when a form names nobody, and how long they are kept.
zola_with_theme_mods( array( 'zola_form_to' => 'desk@example.com' ), static function () use ( $send, $form, &$mails ): void {
	$send( $form( 'keep="email"' ) );
	$first = end( $mails )['to'];
	$send( $form( 'keep="email" to="team@example.com"' ) );
	zola_check( 'to: the site’s address, unless the form has its own', 'desk@example.com' === $first && 'team@example.com' === end( $mails )['to'] );
} );
$send( $form( 'keep="dashboard"' ) );
$old = end( $kept );
wp_update_post( array( 'ID' => $old, 'post_date' => '2020-01-01 10:00:00', 'post_date_gmt' => '2020-01-01 10:00:00', 'edit_date' => true ) );
$tidy = has_action( 'zola_messages_tidy', 'zola_messages_tidy' );
zola_messages_tidy();
zola_check( 'old messages: kept while the site sets no limit', false !== $tidy && null !== get_post( $old ) );
$others = count( get_posts( array( 'post_type' => ZOLA_MESSAGE_TYPE, 'post_status' => array( 'private', 'trash' ), 'fields' => 'ids', 'posts_per_page' => -1, 'exclude' => $kept ) ) );
if ( 0 === $others ) {
	zola_with_theme_mods( array( 'zola_messages_days' => 30 ), 'zola_messages_tidy' );
	zola_check( 'old messages: deleted after the days set, newer ones stay', null === get_post( $old ) && null !== get_post( $kept[0] ) );
}
wp_delete_post( $old, true );
// Changing its date counted it a second time.
$kept   = array_values( array_diff( $kept, array( $old ) ) );
$stored = count( $kept );

$mail   = false;
$answer = $send( $both );
zola_check( 'keep: when email fails the kept copy still counts, and says so', 200 === $answer->get_status() && 'failed' === get_post_meta( end( $kept ), '_zola_mailed', true ) );
$answer = $send( $form( 'keep="email"' ) );
zola_check( 'keep: by email only, a failed email is an error', 500 === $answer->get_status() );
$mail = true;

$answer = $send( $form( 'message="optional"' ), array( 'message' => '', 'name' => '' ) );
zola_check( 'send: without a message box the error names only name and email', 400 === $answer->get_status() && __( 'Please fill in your name and a valid email address.', 'zola' ) === ( $answer->get_data()['message'] ?? '' ) );
$answer = $send( $both, array( '_zola_form' => array( 'x' ), 'name' => array( 'x' ) ) );
zola_check( 'send: lists where text belongs are refused quietly', 400 === $answer->get_status() );
$answer = $send( $both, array( 'website' => array( 'spam' ) ) );
zola_check( 'send: a trap filled with a list still catches the robot', 200 === $answer->get_status() && count( $kept ) === $stored + 1 );

// The Messages screen.
$type = get_post_type_object( ZOLA_MESSAGE_TYPE );
zola_check( 'messages: private, out of the site and the REST API', $type && ! $type->public && ! $type->publicly_queryable && ! $type->show_in_rest && ! is_post_type_viewable( $type ) && 'private' === get_post_status( $kept[0] ) );
zola_check( 'messages: nobody writes one by hand', 'do_not_allow' === $type->cap->create_posts && 'edit_others_posts' === $type->cap->edit_posts );
$people = array();
foreach ( array( 'author', 'editor' ) as $role ) {
	$people[ $role ] = wp_insert_user( array( 'user_login' => 'zola-test-' . $role, 'user_pass' => wp_generate_password( 32 ), 'user_email' => 'zola-test-' . $role . '@example.invalid', 'role' => $role ) );
}
zola_check( 'messages: an editor can read and delete one, an author cannot', user_can( $people['editor'], 'edit_post', $kept[0] ) && user_can( $people['editor'], 'delete_post', $kept[0] ) && ! user_can( $people['author'], 'edit_post', $kept[0] ) && ! user_can( $people['author'], $type->cap->edit_posts ) );
wp_set_current_user( $people['editor'] );
zola_check( 'messages: new ones are counted', zola_messages_unread_count() >= 1 );
$editor_csv = zola_messages_csv_allowed();
zola_check( 'messages csv: the button is offered once a message is kept', zola_messages_exist() );
wp_set_current_user( $people['author'] );
zola_check( 'messages csv: an editor may download them, an author may not', $editor_csv && ! zola_messages_csv_allowed() );
wp_set_current_user( 0 );
zola_check( 'messages csv: nor anyone signed out', ! zola_messages_csv_allowed() );
require_once ABSPATH . 'wp-admin/includes/user.php';
foreach ( $people as $id ) {
	wp_delete_user( $id );
}
$rows = zola_messages_rows( $kept[0] );
zola_check( 'messages: every detail shows, with the fields', 'Ann' === ( $rows[ __( 'Name', 'zola' ) ] ?? '' ) && 'Gift wrap, Card' === ( $rows['Extras'] ?? '' ) && 'Hello' === ( $rows[ __( 'Message', 'zola' ) ] ?? '' ) );
$csv    = zola_messages_csv_table( array( $kept[0] ) );
$column = static fn( string $label ): int => (int) array_search( $label, $csv[0], true );
zola_check( 'messages csv: a heading row with a column per field, then the message', 2 === count( $csv ) && $column( 'Size' ) && $column( 'Extras' ) && 'Ann' === $csv[1][ $column( __( 'Name', 'zola' ) ) ] && 'Gift wrap, Card' === $csv[1][ $column( 'Extras' ) ] && 'Hello' === $csv[1][ $column( __( 'Message', 'zola' ) ) ] && count( $csv[0] ) === count( $csv[1] ), wp_json_encode( $csv ) );
$csv_rows = array( array( 'plain', 'a, b', 'say "hi"', "two\nlines", 'ภาษาไทย', '', "'=1+1", 'tab	in' ), $csv[0] );
$csv_temp = fopen( 'php://temp', 'w+' );
foreach ( $csv_rows as $csv_row ) {
	fputcsv( $csv_temp, $csv_row, ',', '"', '' );
}
rewind( $csv_temp );
zola_check( 'messages csv: each row is written as PHP’s own CSV writer would', stream_get_contents( $csv_temp ) === implode( '', array_map( 'zola_messages_csv_line', $csv_rows ) ) );
fclose( $csv_temp );
zola_check( 'messages csv: text a spreadsheet would run as a formula stays text', "'=HYPERLINK(1)" === zola_messages_csv_cell( '=HYPERLINK(1)' ) && "'@SUM(1)" === zola_messages_csv_cell( '@SUM(1)' ) && "'+66 81" === zola_messages_csv_cell( '+66 81' ) && "'-1" === zola_messages_csv_cell( '-1' ) && 'ภาษาไทย = ok' === zola_messages_csv_cell( 'ภาษาไทย = ok' ) && '' === zola_messages_csv_cell( '' ) );
zola_check( 'messages csv: the button is offered on the Messages list only', false !== has_action( 'manage_posts_extra_tablenav', 'zola_messages_csv_button' ) && false !== has_action( 'admin_post_zola_messages_csv', 'zola_messages_csv_download' ) && false === has_action( 'admin_post_nopriv_zola_messages_csv' ) );

// Privacy tools.
$export = zola_messages_export( 'zola-test-form@example.invalid' );
$names  = array_column( array_merge( ...array_column( $export['data'], 'data' ) ), 'name' );
zola_check( 'privacy: messages are exported by email address', count( $export['data'] ) === count( $kept ) && $export['done'] && in_array( 'Size', $names, true ) );
zola_check( 'privacy: the tools are registered', isset( apply_filters( 'wp_privacy_personal_data_exporters', array() )['zola-messages'], apply_filters( 'wp_privacy_personal_data_erasers', array() )['zola-messages'] ) );
$erase = zola_messages_erase( 'zola-test-form@example.invalid' );
zola_check( 'privacy: and erased', $erase['items_removed'] && $erase['done'] && ! get_post( $kept[0] ) && array() === zola_messages_export( 'zola-test-form@example.invalid' )['data'] );

remove_filter( 'pre_wp_mail', $catch );
remove_action( 'wp_insert_post', $keep );
delete_transient( $limit );
foreach ( $kept as $id ) {
	wp_delete_post( $id, true );
}
