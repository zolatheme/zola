<?php
/**
 * The Form element of the Zola Builder: a contact form sent by email.
 *
 * Where a message goes is never taken from the request. The form's settings
 * travel in the page sealed with a key from the site's salts, so a visitor
 * can neither read the address nor change it. A hidden field, a short wait
 * and a limit per visitor keep most automated messages out. The form posts
 * to a REST route, so it also works with no script; assets/js/builder/extra.js
 * sends it in place and shows the answer.
 *
 * Name, email and, unless turned off, a message are always asked. Any other
 * field is a Form Field inside the form; its settings travel sealed too, so
 * what is sent is checked against the form as it was shown. Messages go by
 * email, into the dashboard (inc/builder/messages.php), or both.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Register the Form element. */
function zola_builder_register_form_element(): void {
	zola_builder_register_element( 'zola_form', array(
		'title'     => __( 'Contact Form', 'zola' ),
		'icon'      => 'email-alt',
		'container' => true,
		'children'  => array( 'zola_form_field' ),
		'drop_hint' => false,
		'help'      => __( 'Name and email are always asked. Fields you add come before the message.', 'zola' ),
		'options'   => array(
			'to'       => array( 'type' => 'email', 'label' => __( 'Send messages to (empty: the site’s admin email)', 'zola' ) ),
			'subject'  => array( 'type' => 'text', 'label' => __( 'Email subject', 'zola' ) ),
			'phone'    => array( 'type' => 'toggle', 'label' => __( 'Ask for a phone number', 'zola' ) ),
			'topic'    => array( 'type' => 'toggle', 'label' => __( 'Ask for a subject', 'zola' ) ),
			'message'  => array( 'type' => 'select', 'label' => __( 'Message box', 'zola' ), 'default' => 'required', 'choices' => array( 'required' => __( 'Required', 'zola' ), 'optional' => __( 'Optional', 'zola' ), 'none' => __( 'Not asked', 'zola' ) ), 'control' => 'buttons' ),
			'consent'  => array( 'type' => 'toggle', 'label' => __( 'Ask visitors to accept the privacy policy', 'zola' ) ),
			'button'   => array( 'type' => 'text', 'label' => __( 'Button label', 'zola' ) ),
			'thanks'   => array( 'type' => 'text', 'label' => __( 'Shown after sending', 'zola' ) ),
			'columns'  => array( 'type' => 'select', 'label' => __( 'Name and email', 'zola' ), 'default' => 'side', 'choices' => array( 'side' => __( 'Side by side', 'zola' ), 'stack' => __( 'One under the other', 'zola' ) ), 'control' => 'buttons' ),
			'keep'     => array( 'type' => 'select', 'label' => __( 'Where messages go', 'zola' ), 'default' => 'both', 'choices' => array( 'both' => __( 'By email and to the dashboard', 'zola' ), 'email' => __( 'By email only', 'zola' ), 'dashboard' => __( 'To the dashboard only', 'zola' ) ) ),
		),
		'styles'    => array( 'zola-builder-extra' ),
		'scripts'   => array( 'zola-builder-extra' ),
		'render'    => 'zola_builder_render_form',
	) );

	zola_builder_register_element( 'zola_form_field', array(
		'title'   => __( 'Form Field', 'zola' ),
		'icon'    => 'feedback',
		'listed'  => false,
		'parents' => array( 'zola_form' ),
		'options' => array(
			'label'       => array( 'type' => 'text', 'label' => __( 'Label', 'zola' ) ),
			'type'        => array( 'type' => 'select', 'label' => __( 'Kind of answer', 'zola' ), 'default' => 'text', 'choices' => zola_form_field_types() ),
			'choices'     => array( 'type' => 'text', 'label' => __( 'Choices, separated by commas (for lists and choices)', 'zola' ) ),
			'required'    => array( 'type' => 'toggle', 'label' => __( 'Required', 'zola' ) ),
			'placeholder' => array( 'type' => 'text', 'label' => __( 'Hint inside the field', 'zola' ) ),
			'width'       => array( 'type' => 'select', 'label' => __( 'Width', 'zola' ), 'default' => 'full', 'choices' => array( 'full' => __( 'Full', 'zola' ), 'half' => __( 'Half', 'zola' ) ), 'control' => 'buttons' ),
		),
		'preset'  => array( 'atts' => array( 'label' => __( 'New field', 'zola' ) ) ),
		'styles'  => array( 'zola-builder-extra' ),
		'render'  => 'zola_builder_render_form_field',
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

/* ---------- fields of the visitor's choosing ---------- */

/** The kinds of answer a Form Field can ask for. */
function zola_form_field_types(): array {
	return array(
		'text'       => __( 'Short text', 'zola' ),
		'textarea'   => __( 'Long text', 'zola' ),
		'email'      => __( 'Email', 'zola' ),
		'tel'        => __( 'Phone', 'zola' ),
		'url'        => __( 'Web address', 'zola' ),
		'number'     => __( 'Number', 'zola' ),
		'date'       => __( 'Date', 'zola' ),
		'select'     => __( 'Drop-down list', 'zola' ),
		'radio'      => __( 'One of several choices', 'zola' ),
		'checkboxes' => __( 'Any of several choices', 'zola' ),
		'checkbox'   => __( 'A single tick box', 'zola' ),
	);
}

/**
 * What a field asks for, read from its options. The page and the check of
 * what is sent both use this, so they cannot disagree.
 */
function zola_form_field_spec( array $atts ): array {
	$type     = $atts['type'];
	$listed   = in_array( $type, array( 'select', 'radio', 'checkboxes' ), true );
	$choices  = $listed ? array_slice( array_values( array_unique( array_filter( array_map( 'trim', explode( ',', $atts['choices'] ) ), 'strlen' ) ) ), 0, 50 ) : array();
	// A field hidden on some screens could not be filled in there, so it is never required.
	$hidden = '' !== $atts['hide_desktop'] . $atts['hide_tablet'] . $atts['hide_mobile'];
	return array(
		// A list with nothing to choose from becomes a box to type in.
		'type'     => $listed && ! $choices ? 'text' : $type,
		'label'    => '' === $atts['label'] ? __( 'Field', 'zola' ) : $atts['label'],
		'required' => '' !== $atts['required'] && ! $hidden,
		'choices'  => $choices,
	);
}

/**
 * One field. Its name is a stand-in until the form numbers its fields in
 * order, which is how what is sent is matched with what was asked.
 */
function zola_builder_render_form_field( array $atts ): string {
	$spec     = zola_form_field_spec( $atts );
	$type     = $spec['type'];
	$id       = wp_unique_id( 'zola-field-' );
	$name     = 'zola_field:' . $id;
	$required = $spec['required'] ? ' required' : '';
	$label    = esc_html( $spec['label'] ) . ( $spec['required'] ? ' <span class="zola-el-form__required" aria-hidden="true">*</span>' : '' );
	$class    = 'zola-el-form__field zola-el-form__field--' . $type . ( 'half' === $atts['width'] ? ' is-half' : '' );
	$hint     = '' === $atts['placeholder'] ? '' : ' placeholder="' . esc_attr( $atts['placeholder'] ) . '"';

	if ( 'radio' === $type || 'checkboxes' === $type ) {
		$items = '';
		foreach ( $spec['choices'] as $choice ) {
			$items .= sprintf(
				'<label class="zola-el-form__choice"><input type="%s" name="%s" value="%s"%s> %s</label>',
				'radio' === $type ? 'radio' : 'checkbox',
				'radio' === $type ? $name : $name . '[]',
				esc_attr( $choice ),
				'radio' === $type ? $required : '',
				esc_html( $choice )
			);
		}
		return sprintf( '<fieldset class="%s"><legend>%s</legend>%s</fieldset>', esc_attr( $class ), $label, $items );
	}
	if ( 'checkbox' === $type ) {
		return sprintf( '<p class="%1$s"><input id="%2$s" name="%3$s" type="checkbox" value="1"%4$s> <label for="%2$s">%5$s</label></p>', esc_attr( $class ), esc_attr( $id ), esc_attr( $name ), $required, $label );
	}

	if ( 'select' === $type ) {
		$options = '<option value="">' . esc_html( '' === $atts['placeholder'] ? __( 'Choose one', 'zola' ) : $atts['placeholder'] ) . '</option>';
		foreach ( $spec['choices'] as $choice ) {
			$options .= '<option>' . esc_html( $choice ) . '</option>';
		}
		$control = sprintf( '<select id="%s" name="%s"%s>%s</select>', esc_attr( $id ), esc_attr( $name ), $required, $options );
	} elseif ( 'textarea' === $type ) {
		$control = sprintf( '<textarea id="%s" name="%s" rows="4" maxlength="5000"%s%s></textarea>', esc_attr( $id ), esc_attr( $name ), $required, $hint );
	} else {
		$extra = array(
			'email'  => ' autocomplete="off" maxlength="200"',
			'tel'    => ' autocomplete="off" maxlength="50"',
			'url'    => ' maxlength="500"',
			'number' => ' step="any"',
			'date'   => '',
		);
		$control = sprintf( '<input id="%s" name="%s" type="%s"%s%s%s>', esc_attr( $id ), esc_attr( $name ), esc_attr( $type ), $extra[ $type ] ?? ' maxlength="500"', $required, $hint );
	}
	return sprintf( '<p class="%s"><label for="%s">%s</label>%s</p>', esc_attr( $class ), esc_attr( $id ), $label, $control );
}

/**
 * Number the fields in the order they come: field_1, field_2 … Every field
 * has at least one control, and all the controls of one share its stand-in.
 */
function zola_form_number_fields( string $html ): string {
	$tags    = new WP_HTML_Tag_Processor( $html );
	$numbers = array();
	while ( $tags->next_tag() ) {
		if ( preg_match( '/^zola_field:([\w-]+)(\[\])?$/', (string) $tags->get_attribute( 'name' ), $found ) ) {
			$numbers[ $found[1] ] ??= count( $numbers ) + 1;
			$tags->set_attribute( 'name', 'field_' . $numbers[ $found[1] ] . ( $found[2] ?? '' ) );
		}
	}
	return $tags->get_updated_html();
}

/**
 * The answer to one field, cleaned and ready to show, or null when it does
 * not fit what was asked.
 *
 * @param array $spec What the field asked for, from zola_form_field_spec().
 * @param mixed $raw  What was sent.
 */
function zola_form_field_value( array $spec, $raw ): ?string {
	$type     = (string) ( $spec['type'] ?? 'text' );
	$choices  = array_map( 'strval', (array) ( $spec['choices'] ?? array() ) );
	$required = ! empty( $spec['required'] );

	if ( 'checkboxes' === $type ) {
		$picked = null === $raw ? array() : (array) $raw;
		foreach ( $picked as $one ) {
			if ( ! is_string( $one ) || ! in_array( $one, $choices, true ) ) {
				return null;
			}
		}
		// In the order of the choices, whatever order they came in.
		$value = implode( ', ', array_values( array_intersect( $choices, $picked ) ) );
		return $required && '' === $value ? null : $value;
	}
	if ( null !== $raw && ! is_string( $raw ) ) {
		return null;
	}
	$raw = trim( (string) $raw );

	switch ( $type ) {
		case 'checkbox':
			if ( '' !== $raw && '1' !== $raw ) {
				return null;
			}
			return $required && '' === $raw ? null : ( '' === $raw ? __( 'No', 'zola' ) : __( 'Yes', 'zola' ) );
		case 'select':
		case 'radio':
			$value = in_array( $raw, $choices, true ) || '' === $raw ? $raw : null;
			break;
		case 'email':
			$value = '' === $raw || is_email( $raw ) ? sanitize_email( $raw ) : null;
			break;
		case 'url':
			$value = esc_url_raw( $raw, array( 'http', 'https' ) );
			$value = '' !== $raw && '' === $value ? null : $value;
			break;
		case 'number':
			$value = '' === $raw || is_numeric( $raw ) ? $raw : null;
			break;
		case 'date':
			$date  = DateTime::createFromFormat( '!Y-m-d', $raw );
			$value = '' === $raw || ( $date && $date->format( 'Y-m-d' ) === $raw ) ? $raw : null;
			break;
		case 'textarea':
			$value = sanitize_textarea_field( $raw );
			break;
		default:
			$value = sanitize_text_field( $raw );
	}
	$max = array(
		'textarea' => 5000,
		'tel'      => 50,
	);
	if ( null === $value || mb_strlen( $value ) > ( $max[ $type ] ?? 500 ) ) {
		return null;
	}
	return $required && '' === $value ? null : $value;
}

/* ---------- the form ---------- */

function zola_builder_render_form( array $atts, string $inner = '', string $tag = '', array $node = array() ): string {
	$field_options = zola_builder_get_element( 'zola_form_field' )['options'] ?? array();
	$asked         = array();
	foreach ( $node['children'] ?? array() as $child ) {
		if ( 'zola_form_field' === $child['tag'] ) {
			$asked[] = zola_form_field_spec( zola_builder_parse_atts( $field_options, $child['atts'] ) );
		}
	}
	$settings = array(
		'to'      => $atts['to'],
		'subject' => $atts['subject'],
		'phone'   => '' !== $atts['phone'],
		'topic'   => '' !== $atts['topic'],
		'consent' => '' !== $atts['consent'],
		'thanks'  => $atts['thanks'],
		'message' => $atts['message'],
		'keep'    => $atts['keep'],
		'fields'  => $asked,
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
	$fields .= zola_form_number_fields( $inner );
	if ( 'none' !== $settings['message'] ) {
		$needed  = 'required' === $settings['message'];
		$fields .= $field( 'message', __( 'Message', 'zola' ), sprintf( '<textarea id="%s-message" name="message" rows="6" maxlength="5000"%s></textarea>', esc_attr( $uid ), $needed ? ' required' : '' ), $needed );
	}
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

/**
 * The page the form is on, without the answer of an earlier send. The
 * request's path already holds the folder WordPress may live in, so it goes
 * after the site's scheme and host only, never after its home address.
 */
function zola_form_current_url(): string {
	$path   = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
	$home   = wp_parse_url( home_url() );
	$origin = ( $home['scheme'] ?? 'https' ) . '://' . ( $home['host'] ?? '' ) . ( isset( $home['port'] ) ? ':' . $home['port'] : '' );
	return remove_query_arg( array( 'zola_form', 'zola_form_id' ), $origin . '/' . ltrim( $path, '/' ) );
}

function zola_form_thanks( array $settings ): string {
	$thanks = (string) ( $settings['thanks'] ?? '' );
	return '' === $thanks ? __( 'Thank you. Your message has been sent.', 'zola' ) : $thanks;
}

function zola_form_error_text( string $code ): string {
	$texts = array(
		'missing' => __( 'Please fill in your name, a valid email address and a message.', 'zola' ),
		'contact' => __( 'Please fill in your name and a valid email address.', 'zola' ),
		'field'   => __( 'Please check the fields you filled in and send it again.', 'zola' ),
		'consent' => __( 'Please accept the privacy policy to send your message.', 'zola' ),
		'busy'    => __( 'Too many messages were sent from here. Please try again in a few minutes.', 'zola' ),
		'fast'    => __( 'That was very quick. Please wait a moment and send it again.', 'zola' ),
	);
	return $texts[ $code ] ?? __( 'Your message could not be sent. Please try again later.', 'zola' );
}

/** One value sent with the form, as text; a list where text belongs counts as nothing. */
function zola_form_text( WP_REST_Request $request, string $key ): string {
	$value = $request->get_param( $key );
	return is_scalar( $value ) ? (string) $value : '';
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
	$locale   = sanitize_text_field( zola_form_text( $request, '_zola_lang' ) );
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
	$settings = zola_form_open( zola_form_text( $request, '_zola_form' ) );
	$form_id  = sanitize_key( zola_form_text( $request, '_zola_form_id' ) );
	if ( null === $settings ) {
		return zola_form_answer( $request, $form_id, 'error', 400 );
	}

	// A person never fills in the hidden field. Tell the robot it worked.
	$trap = $request->get_param( 'website' );
	if ( is_array( $trap ) || '' !== trim( (string) $trap ) ) {
		return zola_form_answer( $request, $form_id, 'sent', 200, $settings );
	}

	$stamp = explode( '.', zola_form_text( $request, '_zola_time' ) );
	if ( 2 !== count( $stamp ) || ! hash_equals( zola_form_stamp( (int) $stamp[0] ), implode( '.', $stamp ) ) ) {
		return zola_form_answer( $request, $form_id, 'error', 400 );
	}
	if ( time() - (int) $stamp[0] < 3 ) {
		return zola_form_answer( $request, $form_id, 'fast', 429 );
	}

	// Forms sealed before the message box could be changed always asked for one.
	$asks    = (string) ( $settings['message'] ?? 'required' );
	$name    = sanitize_text_field( zola_form_text( $request, 'name' ) );
	$email   = sanitize_email( zola_form_text( $request, 'email' ) );
	$message = 'none' === $asks ? '' : sanitize_textarea_field( zola_form_text( $request, 'message' ) );
	$phone   = empty( $settings['phone'] ) ? '' : sanitize_text_field( zola_form_text( $request, 'phone' ) );
	$topic   = empty( $settings['topic'] ) ? '' : sanitize_text_field( zola_form_text( $request, 'topic' ) );
	if ( '' === $name || ! is_email( $email ) || ( 'required' === $asks && '' === $message ) || mb_strlen( $name ) > 200 || mb_strlen( $message ) > 5000 || mb_strlen( $phone ) > 50 || mb_strlen( $topic ) > 200 ) {
		return zola_form_answer( $request, $form_id, 'required' === $asks ? 'missing' : 'contact', 400 );
	}

	// The fields added to the form, matched by their place in it.
	$answers = array();
	foreach ( array_values( (array) ( $settings['fields'] ?? array() ) ) as $index => $spec ) {
		$value = zola_form_field_value( (array) $spec, $request->get_param( 'field_' . ( $index + 1 ) ) );
		if ( null === $value ) {
			/* translators: %s: the label of a form field. */
			return zola_form_answer( $request, $form_id, 'field', 400, array(), sprintf( __( 'Please check “%s” and send it again.', 'zola' ), (string) ( $spec['label'] ?? '' ) ) );
		}
		$answers[] = array(
			'label' => (string) ( $spec['label'] ?? '' ),
			'value' => $value,
		);
	}

	if ( ! empty( $settings['consent'] ) && '1' !== zola_form_text( $request, 'consent' ) ) {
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
	foreach ( $answers as $answer ) {
		if ( '' !== $answer['value'] ) {
			$lines[] = $answer['label'] . ': ' . $answer['value'];
		}
	}
	$page    = wp_validate_redirect( esc_url_raw( zola_form_text( $request, '_zola_back' ) ), home_url( '/' ) );
	$lines[] = __( 'Page', 'zola' ) . ': ' . $page;
	if ( '' !== $message ) {
		$lines[] = '';
		$lines[] = $message;
	}

	$data = compact( 'name', 'email', 'phone', 'topic', 'message' ) + array( 'fields' => $answers );
	$keep = (string) ( $settings['keep'] ?? 'both' );

	// Kept first, so a message the site cannot email is still not lost.
	$stored = 'email' === $keep ? 0 : zola_messages_store( $data + array(
		'subject' => $subject,
		'page'    => $page,
		'to'      => 'dashboard' === $keep ? '' : $to,
	) );

	$by_email = 'dashboard' !== $keep;
	/**
	 * Filters whether a message from a Zola Builder form is sent by email.
	 * Return false after keeping it elsewhere to skip the email.
	 */
	$send   = $by_email && (bool) apply_filters( 'zola_form_send_email', true, $data, $settings );
	$mailed = $send ? wp_mail( $to, $subject, implode( "\n", $lines ), array( 'Reply-To: ' . trim( (string) preg_replace( '/[\r\n"<>,;:@]+/', ' ', $name ) ) . ' <' . $email . '>' ) ) : $by_email;
	if ( $stored ) {
		update_post_meta( $stored, '_zola_mailed', $send ? ( $mailed ? 'sent' : 'failed' ) : 'none' );
	}
	if ( ! $stored && ! $mailed ) {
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
function zola_form_answer( WP_REST_Request $request, string $form_id, string $result, int $status, array $settings = array(), string $text = '' ): WP_REST_Response {
	if ( '' === $text ) {
		$text = 'sent' === $result ? zola_form_thanks( $settings ) : zola_form_error_text( $result );
	}
	if ( '1' === $request->get_header( 'x_zola_form' ) ) {
		return new WP_REST_Response( array( 'ok' => 'sent' === $result, 'message' => $text ), $status );
	}
	$back     = wp_validate_redirect( esc_url_raw( zola_form_text( $request, '_zola_back' ) ), home_url( '/' ) );
	$response = new WP_REST_Response( null, 303 );
	$response->header( 'Location', add_query_arg( array( 'zola_form' => $result, 'zola_form_id' => $form_id ), $back ) . ( '' === $form_id ? '' : '#' . $form_id ) );
	return $response;
}
