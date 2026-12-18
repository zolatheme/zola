<?php
/**
 * The Form element of the Zola Builder: a contact form sent by email.
 *
 * Where a message goes is never taken from the request. The form's settings
 * travel in the page sealed with a key from the site's salts, so a visitor
 * can neither read the address nor change it. A hidden field, a short wait
 * and a limit per visitor keep most automated messages out. The form posts
 * to a REST route, so it also works with no script; builder-extra.js sends
 * it in place and shows the answer.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Form element. */
function zola_builder_register_form_element(): void {
	zola_builder_register_element( 'zola_form', array(
		'title'   => __( 'Contact Form', 'zola' ),
		'icon'    => 'email-alt',
		'options' => array(
			'to'       => array( 'type' => 'email', 'label' => __( 'Send messages to (empty: the site’s admin email)', 'zola' ) ),
			'subject'  => array( 'type' => 'text', 'label' => __( 'Email subject', 'zola' ) ),
			'phone'    => array( 'type' => 'toggle', 'label' => __( 'Ask for a phone number', 'zola' ) ),
			'topic'    => array( 'type' => 'toggle', 'label' => __( 'Ask for a subject', 'zola' ) ),
			'consent'  => array( 'type' => 'toggle', 'label' => __( 'Ask visitors to accept the privacy policy', 'zola' ) ),
			'button'   => array( 'type' => 'text', 'label' => __( 'Button label', 'zola' ) ),
			'thanks'   => array( 'type' => 'text', 'label' => __( 'Shown after sending', 'zola' ) ),
			'columns'  => array( 'type' => 'select', 'label' => __( 'Name and email', 'zola' ), 'default' => 'side', 'choices' => array( 'side' => __( 'Side by side', 'zola' ), 'stack' => __( 'One under the other', 'zola' ) ), 'control' => 'buttons' ),
		),
		'styles'  => array( 'zola-builder-extra' ),
		'scripts' => array( 'zola-builder-extra' ),
		'render'  => 'zola_builder_render_form',
	) );
}
add_action( 'init', 'zola_builder_register_form_element', 9 );

/** The key that seals a form's settings. */
function zola_form_key(): string {
	return hash( 'sha256', wp_salt( 'auth' ) . 'zola-form', true );
}

/** Seal settings so they can travel in the page. */
function zola_form_seal( array $settings ): string {
	$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	$box   = sodium_crypto_secretbox( (string) wp_json_encode( $settings ), $nonce, zola_form_key() );
	return rtrim( strtr( base64_encode( $nonce . $box ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- Packs binary for a form field.
}

/** Open sealed settings, or null when they were changed or made with another key. */
function zola_form_open( string $sealed ): ?array {
	$raw = base64_decode( strtr( $sealed, '-_', '+/' ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- Unpacks the form field made above.
	if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES ) {
		return null;
	}
	try {
		$json = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), zola_form_key() );
	} catch ( SodiumException $error ) {
		return null;
	}
	$settings = false === $json ? null : json_decode( $json, true );
	return is_array( $settings ) ? $settings : null;
}

/** A signed time stamp, so a message sent seconds after the page loaded can be told apart. */
function zola_form_stamp( int $time ): string {
	return $time . '.' . substr( hash_hmac( 'sha256', (string) $time, zola_form_key() ), 0, 16 );
}

function zola_builder_render_form( array $atts ): string {
	$settings = array(
		'to'      => $atts['to'],
		'subject' => $atts['subject'],
		'phone'   => '' !== $atts['phone'],
		'topic'   => '' !== $atts['topic'],
		'consent' => '' !== $atts['consent'],
		'thanks'  => $atts['thanks'],
	);
	$sealed  = zola_form_seal( $settings );
	// The same on every load, so the answer to a send finds its form again; a twin on one page gets a number.
	static $ids = array();
	$form_id    = 'zola-form-' . substr( md5( (string) wp_json_encode( $settings ) ), 0, 8 );
	$ids[ $form_id ] = ( $ids[ $form_id ] ?? 0 ) + 1;
	if ( $ids[ $form_id ] > 1 ) {
		$form_id .= '-' . $ids[ $form_id ];
	}
	$uid     = wp_unique_id( 'zola-form-' );

	$field = static function ( string $name, string $label, string $control, bool $required = false ) use ( $uid ): string {
		return sprintf(
			'<p class="zola-el-form__field zola-el-form__field--%1$s"><label for="%2$s-%1$s">%3$s%4$s</label>%5$s</p>',
			esc_attr( $name ),
			esc_attr( $uid ),
			esc_html( $label ),
			$required ? ' <span class="zola-el-form__required" aria-hidden="true">*</span>' : '',
			$control
		);
	};
	$input = static function ( string $name, string $type, string $autocomplete, bool $required = false, int $max = 200 ) use ( $uid ): string {
		return sprintf( '<input id="%s-%s" name="%s" type="%s" autocomplete="%s" maxlength="%d"%s>', esc_attr( $uid ), esc_attr( $name ), esc_attr( $name ), esc_attr( $type ), esc_attr( $autocomplete ), $max, $required ? ' required' : '' );
	};

	$fields  = '<div class="zola-el-form__pair">';
	$fields .= $field( 'name', __( 'Name', 'zola' ), $input( 'name', 'text', 'name', true ), true );
	$fields .= $field( 'email', __( 'Email', 'zola' ), $input( 'email', 'email', 'email', true ), true );
	$fields .= '</div>';
	if ( $settings['phone'] ) {
		$fields .= $field( 'phone', __( 'Phone', 'zola' ), $input( 'phone', 'tel', 'tel', false, 50 ) );
	}
	if ( $settings['topic'] ) {
		$fields .= $field( 'topic', __( 'Subject', 'zola' ), $input( 'topic', 'text', 'off' ) );
	}
	$fields .= $field( 'message', __( 'Message', 'zola' ), sprintf( '<textarea id="%s-message" name="message" rows="6" maxlength="5000" required></textarea>', esc_attr( $uid ) ), true );
	if ( $settings['consent'] ) {
		$policy = get_privacy_policy_url();
		$text   = '' === $policy
			? esc_html__( 'I agree that my details are kept to answer my message.', 'zola' )
			/* translators: %s: link to the privacy policy. */
			: sprintf( esc_html__( 'I agree that my details are kept to answer my message, as the %s explains.', 'zola' ), '<a href="' . esc_url( $policy ) . '" target="_blank" rel="noopener">' . esc_html__( 'privacy policy', 'zola' ) . '</a>' );
		$fields .= sprintf( '<p class="zola-el-form__field zola-el-form__field--consent"><input id="%1$s-consent" name="consent" type="checkbox" value="1" required> <label for="%1$s-consent">%2$s</label></p>', esc_attr( $uid ), $text );
	}

	// The answer to a form sent with no script comes back in the address.
	$status = '';
	$result = isset( $_GET['zola_form'], $_GET['zola_form_id'] ) && $form_id === sanitize_key( wp_unslash( $_GET['zola_form_id'] ) ) ? sanitize_key( wp_unslash( $_GET['zola_form'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only picks a message to show.
	if ( 'sent' === $result ) {
		$status = zola_form_thanks( $settings );
	} elseif ( '' !== $result ) {
		$status = zola_form_error_text( $result );
	}

	return sprintf(
		'<form id="%1$s" class="zola-el-form zola-el-form--%2$s" method="post" action="%3$s">%4$s<input type="hidden" name="_zola_form" value="%5$s"><input type="hidden" name="_zola_form_id" value="%1$s"><input type="hidden" name="_zola_time" value="%6$s"><input type="hidden" name="_zola_back" value="%7$s"><input type="hidden" name="_zola_lang" value="%12$s"><p class="zola-el-form__trap" aria-hidden="true"><label>%8$s <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p><p class="zola-el-form__status%9$s" role="status" aria-live="polite">%10$s</p><p class="zola-el-form__actions"><button type="submit" class="zola-el-button zola-el-button--primary">%11$s</button></p></form>',
		esc_attr( $form_id ),
		esc_attr( $atts['columns'] ),
		esc_url( rest_url( 'zola/v1/form' ) ),
		$fields,
		esc_attr( $sealed ),
		esc_attr( zola_form_stamp( time() ) ),
		esc_url( zola_form_current_url() ),
		esc_html__( 'Leave this empty', 'zola' ),
		'' === $status ? '' : ( 'sent' === $result ? ' is-sent' : ' is-error' ),
		esc_html( $status ),
		esc_html( '' === $atts['button'] ? __( 'Send', 'zola' ) : $atts['button'] ),
		esc_attr( determine_locale() )
	);
}

/** The page the form is on, without the answer of an earlier send. */
function zola_form_current_url(): string {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	return remove_query_arg( array( 'zola_form', 'zola_form_id' ), home_url( $path ) );
}

function zola_form_thanks( array $settings ): string {
	$thanks = (string) ( $settings['thanks'] ?? '' );
	return '' === $thanks ? __( 'Thank you. Your message has been sent.', 'zola' ) : $thanks;
}

function zola_form_error_text( string $code ): string {
	$texts = array(
		'missing' => __( 'Please fill in your name, a valid email address and a message.', 'zola' ),
		'consent' => __( 'Please accept the privacy policy to send your message.', 'zola' ),
		'busy'    => __( 'Too many messages were sent from here. Please try again in a few minutes.', 'zola' ),
		'fast'    => __( 'That was very quick. Please wait a moment and send it again.', 'zola' ),
	);
	return $texts[ $code ] ?? __( 'Your message could not be sent. Please try again later.', 'zola' );
}

/** The route the form posts to. Anyone may send; what is sent is checked here. */
function zola_form_register_route(): void {
	register_rest_route( 'zola/v1', '/form', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'zola_form_receive',
	) );
}
add_action( 'rest_api_init', 'zola_form_register_route' );

/** Answer in the language of the page the form is on, if the site has it. */
function zola_form_receive( WP_REST_Request $request ): WP_REST_Response {
	$locale   = sanitize_text_field( (string) $request->get_param( '_zola_lang' ) );
	$switched = '' !== $locale && $locale !== determine_locale() && in_array( $locale, array_merge( array( 'en_US' ), get_available_languages() ), true ) && switch_to_locale( $locale );
	try {
		return zola_form_handle( $request );
	} finally {
		if ( $switched ) {
			restore_previous_locale();
		}
	}
}

/** Check a message and send it. */
function zola_form_handle( WP_REST_Request $request ): WP_REST_Response {
	$settings = zola_form_open( (string) $request->get_param( '_zola_form' ) );
	$form_id  = sanitize_key( (string) $request->get_param( '_zola_form_id' ) );
	if ( null === $settings ) {
		return zola_form_answer( $request, $form_id, 'error', 400 );
	}

	// A person never fills in the hidden field. Tell the robot it worked.
	if ( '' !== trim( (string) $request->get_param( 'website' ) ) ) {
		return zola_form_answer( $request, $form_id, 'sent', 200, $settings );
	}

	$stamp = explode( '.', (string) $request->get_param( '_zola_time' ) );
	if ( 2 !== count( $stamp ) || ! hash_equals( zola_form_stamp( (int) $stamp[0] ), implode( '.', $stamp ) ) ) {
		return zola_form_answer( $request, $form_id, 'error', 400 );
	}
	if ( time() - (int) $stamp[0] < 3 ) {
		return zola_form_answer( $request, $form_id, 'fast', 429 );
	}

	$name    = sanitize_text_field( (string) $request->get_param( 'name' ) );
	$email   = sanitize_email( (string) $request->get_param( 'email' ) );
	$message = sanitize_textarea_field( (string) $request->get_param( 'message' ) );
	$phone   = empty( $settings['phone'] ) ? '' : sanitize_text_field( (string) $request->get_param( 'phone' ) );
	$topic   = empty( $settings['topic'] ) ? '' : sanitize_text_field( (string) $request->get_param( 'topic' ) );
	if ( '' === $name || ! is_email( $email ) || '' === $message || mb_strlen( $name ) > 200 || mb_strlen( $message ) > 5000 || mb_strlen( $phone ) > 50 || mb_strlen( $topic ) > 200 ) {
		return zola_form_answer( $request, $form_id, 'missing', 400 );
	}
	if ( ! empty( $settings['consent'] ) && '1' !== (string) $request->get_param( 'consent' ) ) {
		return zola_form_answer( $request, $form_id, 'consent', 400 );
	}

	// A few messages per visitor in ten minutes.
	$visitor = 'zola_form_' . md5( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) . wp_salt( 'nonce' ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Only hashed.
	$count   = (int) get_transient( $visitor );
	/** Filters how many messages one visitor may send in ten minutes. */
	if ( $count >= (int) apply_filters( 'zola_form_limit', 5 ) ) {
		return zola_form_answer( $request, $form_id, 'busy', 429 );
	}
	set_transient( $visitor, $count + 1, 10 * MINUTE_IN_SECONDS );

	$to = is_email( (string) ( $settings['to'] ?? '' ) ) ? $settings['to'] : get_option( 'admin_email' );
	/* translators: %s: site name. */
	$subject = '' === (string) ( $settings['subject'] ?? '' ) ? sprintf( __( 'New message from %s', 'zola' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ) : $settings['subject'];
	if ( '' !== $topic ) {
		$subject .= ': ' . $topic;
	}
	$lines = array(
		__( 'Name', 'zola' ) . ': ' . $name,
		__( 'Email', 'zola' ) . ': ' . $email,
	);
	if ( '' !== $phone ) {
		$lines[] = __( 'Phone', 'zola' ) . ': ' . $phone;
	}
	$back    = esc_url_raw( (string) $request->get_param( '_zola_back' ) );
	$lines[] = __( 'Page', 'zola' ) . ': ' . wp_validate_redirect( $back, home_url( '/' ) );
	$lines[] = '';
	$lines[] = $message;

	$data = compact( 'name', 'email', 'phone', 'topic', 'message' );
	/**
	 * Filters whether a message from a Zola Builder form is sent by email.
	 * Return false after keeping it elsewhere to skip the email.
	 */
	$send = (bool) apply_filters( 'zola_form_send_email', true, $data, $settings );
	$sent = ! $send || wp_mail( $to, $subject, implode( "\n", $lines ), array( 'Reply-To: ' . trim( (string) preg_replace( '/[\r\n"<>,;:@]+/', ' ', $name ) ) . ' <' . $email . '>' ) );
	if ( ! $sent ) {
		return zola_form_answer( $request, $form_id, 'error', 500 );
	}
	/** Fires after a Zola Builder form message has been accepted. */
	do_action( 'zola_form_sent', $data, $settings );
	return zola_form_answer( $request, $form_id, 'sent', 200, $settings );
}

/**
 * The script asks for JSON; a form sent with no script is taken back to its
 * page with the result in the address.
 */
function zola_form_answer( WP_REST_Request $request, string $form_id, string $result, int $status, array $settings = array() ): WP_REST_Response {
	$text = 'sent' === $result ? zola_form_thanks( $settings ) : zola_form_error_text( $result );
	if ( '1' === $request->get_header( 'x_zola_form' ) ) {
		return new WP_REST_Response( array( 'ok' => 'sent' === $result, 'message' => $text ), $status );
	}
	$back     = wp_validate_redirect( esc_url_raw( (string) $request->get_param( '_zola_back' ) ), home_url( '/' ) );
	$response = new WP_REST_Response( null, 303 );
	$response->header( 'Location', add_query_arg( array( 'zola_form' => $result, 'zola_form_id' => $form_id ), $back ) . ( '' === $form_id ? '' : '#' . $form_id ) );
	return $response;
}
