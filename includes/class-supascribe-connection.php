<?php
/**
 * Connecting a site to a Supascribe account.
 *
 * Primary path: OAuth 2.0 authorization code flow with PKCE (S256). The
 * plugin is a public client, so it never holds a client secret. Fallback for
 * locked-down hosts: paste an API key created in the Supascribe dashboard.
 *
 * The connection belongs to the site, not to the WordPress user who clicked
 * Connect, so it keeps working when admins change.
 *
 * @package Supascribe
 */

defined( 'ABSPATH' ) || exit;

/**
 * Connection state, OAuth flow and token lifecycle.
 */
class Supascribe_Connection {

	const OPTION    = 'supascribe_connection';
	const CLIENT_ID = 'supascribe-wordpress';
	const SCOPES    = 'account:read widgets:read widgets:write';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_post_supascribe_connect', array( __CLASS__, 'start_oauth' ) );
		add_action( 'admin_post_supascribe_connect_key', array( __CLASS__, 'handle_api_key' ) );
		add_action( 'admin_post_supascribe_disconnect', array( __CLASS__, 'handle_disconnect' ) );
		add_action( 'admin_init', array( __CLASS__, 'maybe_handle_callback' ) );
		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_app_host' ) );
	}

	/**
	 * Stored connection data.
	 *
	 * @return array
	 */
	public static function get() {
		$data = get_option( self::OPTION, array() );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Whether the site is linked to an account. Widgets render while this is
	 * true, even if the token later needs refreshing.
	 *
	 * @return bool
	 */
	public static function is_connected() {
		$data = self::get();
		return ! empty( $data['user_id'] );
	}

	/**
	 * Whether the stored credentials were rejected and need a reconnect.
	 *
	 * @return bool
	 */
	public static function needs_reconnect() {
		$data = self::get();
		return ! empty( $data['needs_reconnect'] );
	}

	/**
	 * Public Supascribe account id used by the loader script.
	 *
	 * @return string
	 */
	public static function user_id() {
		$data = self::get();
		return isset( $data['user_id'] ) ? (string) $data['user_id'] : '';
	}

	/**
	 * Connection method: oauth or api_key.
	 *
	 * @return string
	 */
	public static function method() {
		$data = self::get();
		return isset( $data['method'] ) ? (string) $data['method'] : '';
	}

	/**
	 * Persist connection data (never autoloaded: it holds secrets).
	 *
	 * @param array $data Data to store.
	 */
	private static function save( array $data ) {
		update_option( self::OPTION, $data, false );
	}

	/**
	 * Let wp_safe_redirect() send admins to the Supascribe consent screen.
	 *
	 * @param string[] $hosts Allowed hosts.
	 * @return string[]
	 */
	public static function allow_app_host( $hosts ) {
		$host = wp_parse_url( Supascribe_Plugin::app_url(), PHP_URL_HOST );
		if ( $host ) {
			$hosts[] = $host;
		}
		return $hosts;
	}

	/**
	 * Where Supascribe sends the admin back to. A nonce in the URL protects
	 * the callback; the one-time state value binds it to this flow.
	 *
	 * @return string
	 */
	private static function redirect_uri() {
		return add_query_arg(
			array(
				'page'              => 'supascribe',
				'supascribe_action' => 'oauth_callback',
				'_wpnonce'          => wp_create_nonce( 'supascribe_oauth_callback' ),
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Base64url without padding.
	 *
	 * @param string $bytes Raw bytes.
	 * @return string
	 */
	private static function base64url( $bytes ) {
		return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PKCE (RFC 7636) requires base64url.
	}

	/**
	 * Step 1: send the admin to Supascribe to log in or sign up and approve.
	 */
	public static function start_oauth() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to connect Supascribe.', 'embeds-for-substack' ), 403 );
		}
		check_admin_referer( 'supascribe_connect' );

		$destination = isset( $_POST['return'] ) && 'wizard' === sanitize_key( wp_unslash( $_POST['return'] ) ) ? 'wizard' : 'settings';

		$verifier     = wp_generate_password( 64, false, false );
		$state        = wp_generate_password( 32, false, false );
		$redirect_uri = self::redirect_uri();
		$admin        = wp_parse_url( admin_url() );
		$site_origin  = $admin['scheme'] . '://' . $admin['host'] . ( isset( $admin['port'] ) ? ':' . $admin['port'] : '' );

		set_transient(
			'supascribe_oauth_' . $state,
			array(
				'verifier'     => $verifier,
				'user'         => get_current_user_id(),
				'redirect_uri' => $redirect_uri,
				'return'       => $destination,
			),
			20 * MINUTE_IN_SECONDS
		);

		$url = add_query_arg(
			rawurlencode_deep(
				array(
					'client_id'             => self::CLIENT_ID,
					'response_type'         => 'code',
					'redirect_uri'          => $redirect_uri,
					'scope'                 => self::SCOPES,
					'state'                 => $state,
					'code_challenge'        => self::base64url( hash( 'sha256', $verifier, true ) ),
					'code_challenge_method' => 'S256',
					'site_url'              => $site_origin,
					'site_name'             => wp_strip_all_tags( html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) ),
				)
			),
			Supascribe_Plugin::app_url() . '/oauth/authorize'
		);

		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Step 2: Supascribe redirects back with ?code&state. Exchange the code.
	 */
	public static function maybe_handle_callback() {
		if ( ! isset( $_GET['supascribe_action'] ) || 'oauth_callback' !== $_GET['supascribe_action'] ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'supascribe_oauth_callback' ) ) {
			self::finish( 'settings', 'error', __( 'That connection link has expired. Please try connecting again.', 'embeds-for-substack' ) );
		}

		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$flow  = $state ? get_transient( 'supascribe_oauth_' . $state ) : false;
		if ( $state ) {
			delete_transient( 'supascribe_oauth_' . $state );
		}
		if ( ! is_array( $flow ) || get_current_user_id() !== (int) $flow['user'] ) {
			self::finish( 'settings', 'error', __( 'That connection attempt expired. Please try connecting again.', 'embeds-for-substack' ) );
		}

		if ( isset( $_GET['error'] ) ) {
			self::finish( $flow['return'], 'info', __( 'Connection cancelled. Connect whenever you are ready.', 'embeds-for-substack' ) );
		}

		$code = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		if ( '' === $code ) {
			self::finish( $flow['return'], 'error', __( 'Supascribe did not return an authorization code.', 'embeds-for-substack' ) );
		}

		$tokens = self::token_request(
			array(
				'grant_type'    => 'authorization_code',
				'code'          => $code,
				'redirect_uri'  => $flow['redirect_uri'],
				'code_verifier' => $flow['verifier'],
			)
		);

		if ( is_wp_error( $tokens ) || empty( $tokens['access_token'] ) || empty( $tokens['user_id'] ) ) {
			self::finish( $flow['return'], 'error', __( 'We could not finish connecting to Supascribe. Please try again.', 'embeds-for-substack' ) );
		}

		self::store_tokens( $tokens, 'oauth' );
		self::after_connect();
		self::finish( $flow['return'], 'success', __( 'Connected to Supascribe.', 'embeds-for-substack' ), 'widget' );
	}

	/**
	 * Fallback: connect with an API key from the Supascribe dashboard.
	 */
	public static function handle_api_key() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to connect Supascribe.', 'embeds-for-substack' ), 403 );
		}
		check_admin_referer( 'supascribe_connect_key' );

		$destination = isset( $_POST['return'] ) && 'wizard' === sanitize_key( wp_unslash( $_POST['return'] ) ) ? 'wizard' : 'settings';
		$key         = isset( $_POST['api_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) ) : '';

		if ( ! preg_match( '/^ssk_[A-Za-z0-9_-]{30,76}$/', $key ) ) {
			self::finish( $destination, 'error', __( 'That does not look like a Supascribe API key. Keys start with ssk_.', 'embeds-for-substack' ), 'connect' );
		}

		$response = wp_remote_get(
			Supascribe_Plugin::api_url() . '/api/v1/me',
			array(
				'timeout'    => 15,
				'user-agent' => Supascribe_API::user_agent(),
				'headers'    => array( 'Authorization' => 'Bearer ' . $key ),
			)
		);
		$body     = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $body ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) || empty( $body['account']['id'] ) ) {
			self::finish( $destination, 'error', __( 'Supascribe did not accept that API key. Check it and try again.', 'embeds-for-substack' ), 'connect' );
		}

		self::save(
			array(
				'method'       => 'api_key',
				'user_id'      => sanitize_text_field( $body['account']['id'] ),
				'api_key'      => $key,
				'connected_at' => time(),
			)
		);
		self::after_connect();
		self::finish( $destination, 'success', __( 'Connected to Supascribe.', 'embeds-for-substack' ), 'widget' );
	}

	/**
	 * Disconnect from the settings screen.
	 */
	public static function handle_disconnect() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to disconnect Supascribe.', 'embeds-for-substack' ), 403 );
		}
		check_admin_referer( 'supascribe_disconnect' );
		self::disconnect();
		self::finish( 'settings', 'info', __( 'Disconnected. Supascribe widgets no longer load on this site.', 'embeds-for-substack' ) );
	}

	/**
	 * Revoke remote credentials (best effort) and forget everything locally.
	 */
	public static function disconnect() {
		$data = self::get();
		if ( ! empty( $data['refresh_token'] ) ) {
			wp_remote_post(
				Supascribe_Plugin::api_url() . '/api/oauth/revoke',
				array(
					'timeout'    => 5,
					'user-agent' => Supascribe_API::user_agent(),
					'headers'    => array( 'Content-Type' => 'application/json' ),
					'body'       => wp_json_encode( array( 'refresh_token' => $data['refresh_token'] ) ),
				)
			);
		}
		delete_option( self::OPTION );
		Supascribe_API::flush();
	}

	/**
	 * Authorization header value for API calls, refreshing if needed.
	 *
	 * @return string|WP_Error
	 */
	public static function authorization_header() {
		$data = self::get();
		if ( empty( $data['user_id'] ) ) {
			return new WP_Error( 'supascribe_not_connected', __( 'Supascribe is not connected.', 'embeds-for-substack' ) );
		}
		if ( 'api_key' === $data['method'] ) {
			return 'Bearer ' . $data['api_key'];
		}
		if ( empty( $data['access_token'] ) || (int) $data['access_expires'] < time() + 60 ) {
			if ( ! self::refresh_access_token() ) {
				return new WP_Error( 'supascribe_unauthorized', __( 'Supascribe needs you to reconnect this site.', 'embeds-for-substack' ) );
			}
			$data = self::get();
		}
		return 'Bearer ' . $data['access_token'];
	}

	/**
	 * Use the refresh token to get a new access token.
	 *
	 * @param bool $force Refresh even if the current token looks valid.
	 * @return bool
	 */
	public static function refresh_access_token( $force = false ) {
		$data = self::get();
		if ( 'oauth' !== ( isset( $data['method'] ) ? $data['method'] : '' ) || empty( $data['refresh_token'] ) ) {
			return false;
		}
		if ( ! $force && ! empty( $data['access_token'] ) && (int) $data['access_expires'] > time() + 60 ) {
			return true;
		}

		$tokens = self::token_request(
			array(
				'grant_type'    => 'refresh_token',
				'refresh_token' => $data['refresh_token'],
			)
		);

		if ( is_wp_error( $tokens ) ) {
			if ( 'supascribe_invalid_grant' === $tokens->get_error_code() ) {
				self::mark_needs_reconnect();
			}
			return false;
		}

		self::store_tokens( $tokens, 'oauth' );
		return true;
	}

	/**
	 * Flag that credentials were rejected. Widgets keep rendering.
	 */
	public static function mark_needs_reconnect() {
		$data = self::get();
		if ( ! empty( $data['user_id'] ) && empty( $data['needs_reconnect'] ) ) {
			$data['needs_reconnect'] = true;
			self::save( $data );
		}
	}

	/**
	 * POST to the token endpoint.
	 *
	 * @param array $params Form params (client_id is added).
	 * @return array|WP_Error
	 */
	private static function token_request( array $params ) {
		$response = wp_remote_post(
			Supascribe_Plugin::api_url() . '/api/oauth/token',
			array(
				'timeout'    => 15,
				'user-agent' => Supascribe_API::user_agent(),
				'body'       => array_merge( array( 'client_id' => self::CLIENT_ID ), $params ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $body ) ) {
			$error = is_array( $body ) && isset( $body['error'] ) ? sanitize_key( $body['error'] ) : 'http_' . $code;
			return new WP_Error( 'supascribe_' . $error, $error );
		}
		return $body;
	}

	/**
	 * Save a token response.
	 *
	 * @param array  $tokens Token endpoint response.
	 * @param string $method Connection method.
	 */
	private static function store_tokens( array $tokens, $method ) {
		$data = self::get();
		$new  = array(
			'method'         => $method,
			'user_id'        => isset( $tokens['user_id'] ) ? sanitize_text_field( $tokens['user_id'] ) : ( isset( $data['user_id'] ) ? $data['user_id'] : '' ),
			'access_token'   => sanitize_text_field( $tokens['access_token'] ),
			'access_expires' => time() + ( isset( $tokens['expires_in'] ) ? absint( $tokens['expires_in'] ) : 3600 ),
			'refresh_token'  => isset( $tokens['refresh_token'] ) ? sanitize_text_field( $tokens['refresh_token'] ) : ( isset( $data['refresh_token'] ) ? $data['refresh_token'] : '' ),
			'connected_at'   => time(),
		);
		if ( isset( $data['connected_at'], $data['user_id'] ) && $data['user_id'] === $new['user_id'] ) {
			$new['connected_at'] = $data['connected_at'];
		}
		self::save( $new );
	}

	/**
	 * Warm caches right after connecting so the next screen is instant.
	 */
	private static function after_connect() {
		Supascribe_API::flush();
		Supascribe_API::get_account( true );
		Supascribe_API::get_widgets( true );
	}

	/**
	 * Redirect back to the wizard or settings screen with a notice.
	 *
	 * @param string $destination  wizard|settings.
	 * @param string $type    success|error|info.
	 * @param string $message Notice text.
	 * @param string $step    Wizard step to land on.
	 */
	private static function finish( $destination, $type, $message, $step = '' ) {
		set_transient(
			'supascribe_notice_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			MINUTE_IN_SECONDS
		);
		if ( 'wizard' === $destination ) {
			$url = admin_url( 'admin.php?page=supascribe-setup' . ( $step ? '&step=' . rawurlencode( $step ) : '' ) );
		} else {
			$url = admin_url( 'admin.php?page=supascribe' );
		}
		wp_safe_redirect( $url );
		exit;
	}
}
