<?php
/**
 * Zola > AI: turn on the connection for AI apps, how to connect one, the ones
 * that are connected with what each may do and did last, and a check of what
 * could be in the way. What it shows is kept in inc/extensions/ai/.
 *
 * @package Zola
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zola_ai_menu_page(): void {
	add_submenu_page( 'zola', __( 'AI', 'zola' ), __( 'AI', 'zola' ), 'manage_options', 'zola-ai', 'zola_render_ai_page' );
}
add_action( 'admin_menu', 'zola_ai_menu_page', 20 );

/** The screen's address. */
function zola_ai_screen_url( array $args = array() ): string {
	return add_query_arg( array( 'page' => 'zola-ai' ) + $args, admin_url( 'admin.php' ) );
}

/** What the buttons of the screen send. */
function zola_ai_screen_save(): void {
	check_admin_referer( 'zola_ai' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change these settings.', 'zola' ), '', array( 'response' => 403 ) );
	}
	$do = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
	$id = isset( $_POST['connection'] ) ? absint( wp_unslash( $_POST['connection'] ) ) : 0;
	if ( in_array( $do, array( 'on', 'off' ), true ) ) {
		zola_settings_save( 'modules', array( 'zola_ai' => 'on' === $do ) );
	} elseif ( 'end' === $do ) {
		zola_ai_disconnect( $id );
	} elseif ( 'save' === $do && zola_ai_connection( $id ) ) {
		require_once ZOLA_DIR . '/inc/extensions/ai/tools.php';
		$tools = isset( $_POST['tools'] ) && is_array( $_POST['tools'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['tools'] ) ) : array();
		zola_ai_allow( $id, array( 'write' => ! empty( $_POST['write'] ), 'delete' => ! empty( $_POST['delete'] ), 'off' => array_diff( array_keys( zola_ai_tools() ), $tools ) ) );
	}
	wp_safe_redirect( zola_ai_screen_url( array( 'saved' => 'end' === $do ? 'end' : 1 ) ) );
	exit;
}
add_action( 'admin_post_zola_ai', 'zola_ai_screen_save' );

/** The hidden fields every form here has. */
function zola_ai_form_start( int $connection = 0 ): void {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="zola_ai">' . ( $connection ? '<input type="hidden" name="connection" value="' . esc_attr( (string) $connection ) . '">' : '' );
	wp_nonce_field( 'zola_ai' );
}

/** Zola > AI. */
function zola_render_ai_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	require_once ZOLA_DIR . '/inc/extensions/ai/tools.php';
	$script = '/assets/js/admin/settings.js';
	wp_enqueue_script( 'zola-settings', ZOLA_URI . $script, array(), (string) filemtime( ZOLA_DIR . $script ), true );
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- These only choose what is shown.
	$saved = isset( $_GET['saved'] ) ? sanitize_key( wp_unslash( $_GET['saved'] ) ) : '';
	$check = isset( $_GET['check'] );
	// phpcs:enable
	?>
	<div class="wrap zola-admin-page zola-ai">
		<h1><?php esc_html_e( 'AI', 'zola' ); ?></h1>
		<p class="description"><?php esc_html_e( 'Let an AI app you already use, such as Claude or ChatGPT, build and change this site when you ask it to. The app works as you: it can never do more than you can, and only looks until you allow more.', 'zola' ); ?></p>
		<?php if ( '' !== $saved ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php echo 'end' === $saved ? esc_html__( 'Disconnected. The app cannot reach the site any more.', 'zola' ) : esc_html__( 'Settings saved.', 'zola' ); ?></p></div>
		<?php endif; ?>
		<?php zola_ai_form_start(); ?>
			<div class="zola-settings__panel zola-ai__switch">
				<p><b><?php echo zola_ai_on() ? esc_html__( 'AI apps can connect.', 'zola' ) : esc_html__( 'AI apps cannot connect.', 'zola' ); ?></b> <?php echo zola_ai_on() ? esc_html__( 'Turning this off stops every app at once; they work again when you turn it back on.', 'zola' ) : esc_html__( 'Nothing outside can use the site this way until you turn it on.', 'zola' ); ?></p>
				<button type="submit" class="button<?php echo zola_ai_on() ? '' : ' button-primary'; ?>" name="do" value="<?php echo zola_ai_on() ? 'off' : 'on'; ?>"><?php echo zola_ai_on() ? esc_html__( 'Turn off', 'zola' ) : esc_html__( 'Turn on', 'zola' ); ?></button>
			</div>
		</form>
		<?php
		if ( zola_ai_on() ) {
			zola_ai_connect_html();
			zola_ai_check_html( $check );
		}
		zola_ai_list_html();
		?>
	</div>
	<?php
}

/** A line to copy. */
function zola_ai_copy_html( string $id, string $label, string $value ): void {
	?>
	<label class="zola-settings__name" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
	<div class="zola-settings__link">
		<input type="text" class="regular-text code" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $value ); ?>" readonly dir="ltr">
		<button type="button" class="button" data-zola-copy="<?php echo esc_attr( $id ); ?>" data-done="<?php esc_attr_e( 'Copied', 'zola' ); ?>"><?php esc_html_e( 'Copy', 'zola' ); ?></button>
	</div>
	<?php
}

/** How to connect an app: the address, and the three ways. */
function zola_ai_connect_html(): void {
	$url = zola_ai_url();
	?>
	<h2><?php esc_html_e( 'Connect an app', 'zola' ); ?></h2>
	<div class="zola-settings__panel">
		<?php zola_ai_copy_html( 'zola-ai-url', __( 'The address of this site for AI apps', 'zola' ), $url ); ?>
		<details open>
			<summary><?php esc_html_e( 'Claude, ChatGPT and other AI apps', 'zola' ); ?></summary>
			<ol>
				<li><?php esc_html_e( 'In the app’s settings, open Connectors (some apps call them Apps or MCP servers) and add one of your own.', 'zola' ); ?></li>
				<li><?php esc_html_e( 'Paste the address above. Leave the fields for an ID and a secret empty.', 'zola' ); ?></li>
				<li><?php esc_html_e( 'The app opens this site: sign in, choose what it may do, and let it in.', 'zola' ); ?></li>
			</ol>
		</details>
		<details>
			<summary><?php esc_html_e( 'Code editors and the command line', 'zola' ); ?></summary>
			<?php
			zola_ai_copy_html( 'zola-ai-command', __( 'Claude Code: run this, then type /mcp to sign in', 'zola' ), 'claude mcp add --transport http zola ' . $url );
			zola_ai_copy_html( 'zola-ai-json', __( 'Cursor and others that take a file such as mcp.json', 'zola' ), (string) wp_json_encode( array( 'mcpServers' => array( 'zola' => array( 'url' => $url ) ) ), JSON_UNESCAPED_SLASHES ) );
			?>
		</details>
		<details>
			<summary><?php esc_html_e( 'An app that cannot open a sign-in page', 'zola' ); ?></summary>
			<p>
				<?php
				printf(
					/* translators: %s: a link to the profile. */
					esc_html__( 'Make an application password in %s and give it to the app with your user name (HTTP Basic). The app shows up below the first time it asks, and only looks until you allow more there.', 'zola' ),
					'<a href="' . esc_url( admin_url( 'profile.php#application-passwords-section' ) ) . '">' . esc_html__( 'your profile', 'zola' ) . '</a>'
				);
				?>
			</p>
		</details>
	</div>
	<?php
}

/** The apps that are connected. */
function zola_ai_list_html(): void {
	zola_ai_tidy();
	$connections = zola_ai_connections();
	echo '<h2>' . esc_html__( 'Connected apps', 'zola' ) . '</h2>';
	if ( ! $connections ) {
		echo '<p class="zola-settings__panel">' . esc_html__( 'None yet.', 'zola' ) . '</p>';
	}
	array_walk( $connections, static fn( WP_Post $connection ) => zola_ai_connection_html( $connection ) );
}

/** One connection: whose it is, what it may do and what it did. */
function zola_ai_connection_html( WP_Post $connection ): void {
	$may   = zola_ai_allowed( $connection );
	$app   = zola_ai_app( $connection );
	$user  = get_user_by( 'id', (int) $connection->post_author );
	$used  = (int) get_post_meta( $connection->ID, '_zola_ai_used', true );
	$about = array(
		/* translators: %s: the name of a person. */
		sprintf( __( 'Works as %s', 'zola' ), $user ? $user->display_name : '?' ),
		isset( $app['password'] ) ? __( 'with an application password', 'zola' ) : zola_ai_place( (string) ( $app['url'] ?? '' ) ),
		/* translators: %s: how long ago, such as "2 hours". */
		$used ? sprintf( __( 'last used %s ago', 'zola' ), human_time_diff( $used ) ) : __( 'not used yet', 'zola' ),
	);
	$box   = static fn( string $name, string $value, bool $on, string $label, string $more = '' ): string => sprintf( '<label><input type="checkbox" name="%1$s" value="%2$s"%3$s> <span>%4$s</span></label>', esc_attr( $name ), esc_attr( $value ), checked( $on, true, false ), '' === $more ? esc_html( $label ) : '<b>' . esc_html( $label ) . '</b> <span class="description">' . esc_html( $more ) . '</span>' );
	$tools = zola_ai_tools();
	$kinds = array( 'read' => __( 'To look', 'zola' ), 'write' => __( 'To make changes', 'zola' ), 'delete' => __( 'To delete', 'zola' ) );
	$open  = array_filter( $tools, static fn( array $tool, string $name ): bool => ! in_array( $name, $may['off'], true ) && ( 'read' === $tool['scope'] || $may[ $tool['scope'] ] ), ARRAY_FILTER_USE_BOTH );
	?>
	<section class="zola-settings__panel zola-ai__app" aria-labelledby="zola-ai-<?php echo esc_attr( (string) $connection->ID ); ?>">
		<h3 id="zola-ai-<?php echo esc_attr( (string) $connection->ID ); ?>"><?php echo esc_html( $connection->post_title ); ?></h3>
		<p class="description"><?php echo esc_html( implode( ' · ', $about ) ); ?></p>
		<?php zola_ai_form_start( $connection->ID ); ?>
			<?php
			echo $box( 'write', '1', $may['write'], __( 'May make changes', 'zola' ), __( 'Pages, pictures, menus, styles, settings and shop rules', 'zola' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in $box.
			echo $box( 'delete', '1', $may['delete'], __( 'May delete', 'zola' ), __( 'Only together with making changes. Pages go to the trash.', 'zola' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- As above.
			?>
			<details>
				<?php /* translators: 1: how many tools the app may use, 2: how many there are. */ ?>
				<summary><?php echo esc_html( sprintf( __( 'Tools: %1$d of %2$d', 'zola' ), count( $open ), count( $tools ) ) ); ?></summary>
				<?php foreach ( $kinds as $kind => $label ) : ?>
					<fieldset class="zola-ai__tools">
						<legend><?php echo esc_html( $label ); ?></legend>
						<?php
						foreach ( wp_list_filter( $tools, array( 'scope' => $kind ) ) as $name => $tool ) {
							echo $box( 'tools[]', $name, ! in_array( $name, $may['off'], true ), $tool['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- As above.
						}
						?>
					</fieldset>
				<?php endforeach; ?>
			</details>
			<?php zola_ai_log_html( $connection, $tools ); ?>
			<div class="zola-ai__buttons">
				<button type="submit" class="button button-primary" name="do" value="save"><?php esc_html_e( 'Save changes', 'zola' ); ?></button>
				<?php /* translators: %s: the name of an app. */ ?>
				<button type="submit" class="button button-link-delete" name="do" value="end" aria-label="<?php echo esc_attr( sprintf( __( 'Disconnect %s', 'zola' ), $connection->post_title ) ); ?>"><?php esc_html_e( 'Disconnect', 'zola' ); ?></button>
			</div>
		</form>
	</section>
	<?php
}

/** What a connection did last. */
function zola_ai_log_html( WP_Post $connection, array $tools ): void {
	$log = zola_ai_log( $connection );
	if ( ! $log ) {
		return;
	}
	echo '<details><summary>' . esc_html__( 'What it did last', 'zola' ) . '</summary><div class="zola-ai__log"><table class="widefat striped"><thead><tr><th scope="col">' . esc_html__( 'When', 'zola' ) . '</th><th scope="col">' . esc_html__( 'What', 'zola' ) . '</th><th scope="col">' . esc_html__( 'About', 'zola' ) . '</th><th scope="col">' . esc_html__( 'Result', 'zola' ) . '</th></tr></thead><tbody>';
	foreach ( $log as $call ) {
		echo '<tr><td>' . esc_html( (string) wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $call['time'] ) ) . '</td><td>' . esc_html( $tools[ $call['tool'] ]['title'] ?? $call['tool'] ) . '</td><td>' . esc_html( $call['about'] ) . '</td><td>' . ( $call['done'] ? esc_html__( 'Done', 'zola' ) : esc_html__( 'Not done', 'zola' ) ) . '</td></tr>';
	}
	echo '</tbody></table></div></details>';
}

/* ---------- what could be in the way ---------- */

/** The check, or the button for it: it asks this site over the network, as an app would. */
function zola_ai_check_html( bool $run ): void {
	echo '<h2>' . esc_html__( 'Is anything in the way?', 'zola' ) . '</h2><div class="zola-settings__panel">';
	if ( $run ) {
		echo '<ul class="zola-ai__checks">';
		foreach ( zola_ai_checks() as list( $ok, $words, $help ) ) {
			echo '<li><span class="zola-status zola-status--' . ( $ok ? 'ok' : 'notice' ) . '">' . ( $ok ? esc_html__( 'OK', 'zola' ) : esc_html__( 'Look here', 'zola' ) ) . '</span> <span>' . esc_html( $words ) . ( $ok ? '' : ' <span class="description">' . esc_html( $help ) . '</span>' ) . '</span></li>';
		}
		echo '</ul>';
	}
	echo '<a class="button" href="' . esc_url( zola_ai_screen_url( array( 'check' => 1 ) ) ) . '">' . ( $run ? esc_html__( 'Check again', 'zola' ) : esc_html__( 'Check now', 'zola' ) ) . '</a></div>';
}

/**
 * What an app needs from the site.
 *
 * @return array<int, array{0: bool, 1: string, 2: string}> Whether it is fine, what was looked at, and what to do when it is not.
 */
function zola_ai_checks(): array {
	$url    = zola_ai_url();
	$host   = (string) wp_parse_url( $url, PHP_URL_HOST );
	$ip     = gethostbyname( $host );
	$public = false !== filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	/** This filter is documented in wp-includes/class-wp-http-streams.php */
	$ssl    = apply_filters( 'https_local_ssl_verify', false ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress' own, for requests to this site itself.
	$ask    = static fn( string $address, array $headers = array() ) => wp_remote_request( $address, array( 'method' => $headers ? 'POST' : 'GET', 'timeout' => 10, 'redirection' => 0, 'sslverify' => $ssl, 'headers' => $headers, 'body' => $headers ? '{}' : null ) );
	$answer = $ask( $url, array( 'Content-Type' => 'application/json', 'Authorization' => 'Bearer zola-check' ) );
	$status = (int) wp_remote_retrieve_response_code( $answer );
	$says   = (string) wp_remote_retrieve_header( $answer, 'www-authenticate' );
	$about  = json_decode( wp_remote_retrieve_body( $ask( zola_ai_issuer() . '/.well-known/openid-configuration' ) ), true );
	$door   = (int) wp_remote_retrieve_response_code( $ask( zola_ai_connect_url() ) );
	return array(
		array( zola_ai_is_safe_here(), __( 'The site is opened over HTTPS, or runs on this computer', 'zola' ), __( 'Get a certificate from your host and change the address in Settings > General.', 'zola' ) ),
		array( $public, __( 'The site can be reached from the internet', 'zola' ), __( 'It answers on this computer or this network only. Apps on this computer can connect; apps that run on the web cannot.', 'zola' ) ),
		array( '' !== (string) get_option( 'permalink_structure' ), __( 'Addresses have names', 'zola' ), __( 'Choose anything but Plain in Settings > Permalinks.', 'zola' ) ),
		array( 401 === $status, __( 'The address for apps answers', 'zola' ), __( 'Something blocks it: a security plugin, a firewall, or a password in front of the whole site.', 'zola' ) ),
		array( str_contains( $says, 'zola/v1/oauth/resource' ), __( 'Apps are told where to sign in', 'zola' ), __( 'The server takes the WWW-Authenticate header out of the answer. Ask your host to let it through.', 'zola' ) ),
		array( str_contains( $says, 'invalid_token' ), __( 'The keys of apps arrive', 'zola' ), __( 'The server takes the Authorization header out of requests. Ask your host to let it through.', 'zola' ) ),
		array( is_array( $about ) && zola_ai_issuer() === ( $about['issuer'] ?? '' ) && 400 === $door, __( 'The page where you let an app in opens', 'zola' ), __( 'Save Settings > Permalinks once, and empty the page cache.', 'zola' ) ),
		array( wp_is_application_passwords_available(), __( 'Application passwords can be used', 'zola' ), __( 'Only needed for apps that cannot open a sign-in page. A security plugin may have turned them off.', 'zola' ) ),
	);
}
