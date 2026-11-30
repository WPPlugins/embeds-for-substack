<?php
/**
 * Supascribe API client.
 *
 * Only ever called from wp-admin, the block editor (via our REST routes) and
 * WP-Cron. Front-end page views never make a remote request: widgets render
 * from the public loader script using the connected account id.
 *
 * @package Supascribe
 */

defined( 'ABSPATH' ) || exit;

/**
 * Thin wrapper around the Supascribe HTTP API with caching.
 */
class Supascribe_API {

	const ACCOUNT_OPTION = 'supascribe_account_cache';
	const WIDGETS_OPTION = 'supascribe_widgets_cache';
	const ACCOUNT_TTL    = 10 * MINUTE_IN_SECONDS;
	const WIDGETS_TTL    = 5 * MINUTE_IN_SECONDS;

	/**
	 * Perform an authenticated API request.
	 *
	 * @param string     $method HTTP method.
	 * @param string     $path   Path beginning with /api/.
	 * @param array|null $body   JSON body for writes.
	 * @param bool       $retry  Whether to retry once after refreshing a rejected token.
	 * @return array|WP_Error Decoded JSON body.
	 */
	public static function request( $method, $path, $body = null, $retry = true ) {
		$auth = Supascribe_Connection::authorization_header();
		if ( is_wp_error( $auth ) ) {
			return $auth;
		}

		$args = array(
			'method'     => $method,
			'timeout'    => null === $body ? 15 : 30,
			'user-agent' => self::user_agent(),
			'headers'    => array(
				'Authorization' => $auth,
				'Accept'        => 'application/json',
			),
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = wp_json_encode( $body );
		}

		$response = wp_remote_request( Supascribe_Plugin::api_url() . $path, $args );

		if ( is_wp_error( $response ) ) {
			return new WP_Error(
				'supascribe_unreachable',
				__( 'Could not reach Supascribe. Your widgets keep working; we will try again shortly.', 'embeds-for-substack' ),
				$response->get_error_message()
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( 401 === $code ) {
			if ( $retry && Supascribe_Connection::refresh_access_token( true ) ) {
				return self::request( $method, $path, $body, false );
			}
			Supascribe_Connection::mark_needs_reconnect();
			return new WP_Error( 'supascribe_unauthorized', __( 'Supascribe needs you to reconnect this site.', 'embeds-for-substack' ) );
		}

		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			// Errors the plugin can explain (limit reached, read-only key, bad field).
			if ( is_array( $data ) && ! empty( $data['error'] ) && ! empty( $data['error_description'] ) ) {
				return new WP_Error(
					'supascribe_' . sanitize_key( $data['error'] ),
					(string) $data['error_description'],
					array(
						'status'     => $code,
						'field'      => isset( $data['field'] ) ? sanitize_key( $data['field'] ) : '',
						'upgradeUrl' => isset( $data['upgradeUrl'] ) ? esc_url_raw( $data['upgradeUrl'] ) : '',
					)
				);
			}
			return new WP_Error(
				'supascribe_api_error',
				/* translators: %d: HTTP status code. */
				sprintf( __( 'Supascribe returned an unexpected response (HTTP %d).', 'embeds-for-substack' ), $code )
			);
		}

		return $data;
	}

	/**
	 * User agent for outgoing requests.
	 *
	 * @return string
	 */
	public static function user_agent() {
		return 'Supascribe-WordPress/' . SUPASCRIBE_VERSION . '; WordPress/' . get_bloginfo( 'version' );
	}

	/**
	 * Account, plan and links for the connected user.
	 *
	 * @param bool $force Skip the cache.
	 * @return array|WP_Error
	 */
	public static function get_account( $force = false ) {
		return self::cached( self::ACCOUNT_OPTION, self::ACCOUNT_TTL, '/api/v1/me', $force );
	}

	/**
	 * Widgets on the connected account.
	 *
	 * @param bool $force Skip the cache.
	 * @return array|WP_Error Array with keys userId, suspended, widgets.
	 */
	public static function get_widgets( $force = false ) {
		return self::cached( self::WIDGETS_OPTION, self::WIDGETS_TTL, '/api/v1/widgets', $force );
	}

	/**
	 * Create a widget on Supascribe (published straight away).
	 *
	 * @param string $type       subscribe|feed|popup.
	 * @param string $newsletter Substack address, or empty for the account's own.
	 * @param string $name       Optional name.
	 * @return array|WP_Error The new widget.
	 */
	public static function create_widget( $type, $newsletter = '', $name = '' ) {
		$body = array( 'type' => $type );
		if ( '' !== $newsletter ) {
			$body['newsletter'] = $newsletter;
		}
		if ( '' !== $name ) {
			$body['name'] = $name;
		}
		$result = self::request( 'POST', '/api/v1/widgets', $body );
		return self::after_write( $result );
	}

	/**
	 * Quick-edit a widget and republish it.
	 *
	 * @param string $id     Widget dashboard id.
	 * @param array  $fields Allowed quick-edit fields.
	 * @param string $name   New name, or empty to keep it.
	 * @return array|WP_Error The updated widget.
	 */
	public static function update_widget( $id, array $fields, $name = '' ) {
		$body = array( 'fields' => $fields );
		if ( '' !== $name ) {
			$body['name'] = $name;
		}
		$result = self::request( 'PATCH', '/api/v1/widgets/' . rawurlencode( $id ), $body );
		return self::after_write( $result );
	}

	/**
	 * Refresh caches after a write and return the widget from the response.
	 *
	 * @param array|WP_Error $result API response.
	 * @return array|WP_Error
	 */
	private static function after_write( $result ) {
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		self::get_widgets( true );
		self::get_account( true );
		delete_transient( 'supascribe_usage' );
		return isset( $result['widget'] ) && is_array( $result['widget'] ) ? $result['widget'] : new WP_Error( 'supascribe_api_error', __( 'Supascribe did not return the widget.', 'embeds-for-substack' ) );
	}

	/**
	 * Can this connection create and edit widgets? Older API keys are read-only.
	 *
	 * @return bool
	 */
	public static function can_write() {
		$account = self::get_account();
		if ( ! is_array( $account ) ) {
			return false;
		}
		// Servers without the flag predate writes.
		return ! empty( $account['connection']['canWrite'] );
	}

	/**
	 * Last known widgets, without any network request. Used on the front end.
	 *
	 * @return array[] List of widgets (possibly empty).
	 */
	public static function known_widgets() {
		$cache = get_option( self::WIDGETS_OPTION );
		if ( is_array( $cache ) && isset( $cache['data']['widgets'] ) && is_array( $cache['data']['widgets'] ) ) {
			return $cache['data']['widgets'];
		}
		return array();
	}

	/**
	 * Find a widget by its public id (gid) or dashboard id, from cache only.
	 *
	 * @param string $id Widget id.
	 * @return array|null
	 */
	public static function find_widget( $id ) {
		$id = (string) $id;
		foreach ( self::known_widgets() as $widget ) {
			if ( isset( $widget['gid'] ) && (string) $widget['gid'] === $id ) {
				return $widget;
			}
			if ( isset( $widget['id'] ) && (string) $widget['id'] === $id ) {
				return $widget;
			}
		}
		return null;
	}

	/**
	 * Clear all cached remote data.
	 */
	public static function flush() {
		delete_option( self::ACCOUNT_OPTION );
		delete_option( self::WIDGETS_OPTION );
	}

	/**
	 * Fetch with a stale-while-error cache stored in a non-autoloaded option.
	 *
	 * An option (not a transient) so an object-cache flush or a failed
	 * request never leaves the status page empty: we serve the last good copy.
	 *
	 * @param string $option Option name.
	 * @param int    $ttl    Freshness window in seconds.
	 * @param string $path   API path.
	 * @param bool   $force  Skip freshness check.
	 * @return array|WP_Error
	 */
	private static function cached( $option, $ttl, $path, $force ) {
		$cache = get_option( $option );
		$fresh = is_array( $cache ) && isset( $cache['fetched_at'], $cache['data'] ) && ( time() - (int) $cache['fetched_at'] ) < $ttl;

		if ( $fresh && ! $force ) {
			return $cache['data'];
		}

		$data = self::request( 'GET', $path );
		if ( is_wp_error( $data ) ) {
			if ( is_array( $cache ) && isset( $cache['data'] ) && 'supascribe_unauthorized' !== $data->get_error_code() ) {
				return $cache['data'];
			}
			return $data;
		}

		update_option(
			$option,
			array(
				'fetched_at' => time(),
				'data'       => $data,
			),
			false
		);
		return $data;
	}
}
