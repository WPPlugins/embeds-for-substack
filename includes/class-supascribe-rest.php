<?php
/**
 * Internal REST routes used by the block editor and settings screen.
 *
 * These proxy cached data from Supascribe; tokens never reach the browser.
 *
 * @package Supascribe
 */

defined( 'ABSPATH' ) || exit;

/**
 * Routes under /wp-json/supascribe/v1.
 */
class Supascribe_REST {

	const NS = 'supascribe/v1';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Register routes.
	 */
	public static function routes() {
		register_rest_route(
			self::NS,
			'/widgets',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'widgets' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
				'args'                => array(
					'refresh' => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/widgets/create',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'create' ),
				'permission_callback' => array( __CLASS__, 'can_create' ),
				'args'                => array(
					'type'       => array(
						'type'     => 'string',
						'enum'     => array( 'subscribe', 'feed', 'popup' ),
						'required' => true,
					),
					'newsletter' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'name'       => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/widgets/(?P<id>[A-Za-z0-9_-]{1,64})/edit',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'update' ),
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'args'                => array(
					'fields' => array(
						'type'    => 'object',
						'default' => array(),
					),
					'name'   => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/place',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'place' ),
				'permission_callback' => static function ( WP_REST_Request $request ) {
					$post_id = (int) $request->get_param( 'post_id' );
					return $post_id ? current_user_can( 'edit_post', $post_id ) : current_user_can( 'publish_pages' );
				},
				'args'                => array(
					'widget'  => array(
						'type'              => 'string',
						'required'          => true,
						'sanitize_callback' => array( 'Supascribe_Render', 'clean_id' ),
					),
					'post_id' => array(
						'type'    => 'integer',
						'default' => 0,
					),
					'title'   => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/sitewide-popup',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'sitewide_popup' ),
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'args'                => array(
					'widget'  => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => array( 'Supascribe_Render', 'clean_id' ),
					),
					'show_on' => array(
						'type'    => 'string',
						'enum'    => array( 'everywhere', 'posts', 'pages', 'home' ),
						'default' => 'everywhere',
					),
				),
			)
		);

		register_rest_route(
			self::NS,
			'/status',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'status' ),
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
				'args'                => array(
					'refresh' => array(
						'type'    => 'boolean',
						'default' => false,
					),
				),
			)
		);
	}

	/**
	 * Who may create widgets (it uses up the account's plan).
	 *
	 * @return bool
	 */
	public static function can_create() {
		return current_user_can( 'publish_pages' );
	}

	/**
	 * Turn a WP_Error from the API into a REST error with a useful status.
	 *
	 * @param WP_Error $error Error.
	 * @return WP_Error
	 */
	private static function api_error( WP_Error $error ) {
		$data   = $error->get_error_data();
		$status = is_array( $data ) && ! empty( $data['status'] ) ? (int) $data['status'] : 502;
		return new WP_Error(
			$error->get_error_code(),
			$error->get_error_message(),
			array(
				'status'     => $status >= 400 && $status < 600 ? $status : 502,
				'field'      => is_array( $data ) && isset( $data['field'] ) ? $data['field'] : '',
				'upgradeUrl' => is_array( $data ) && isset( $data['upgradeUrl'] ) ? $data['upgradeUrl'] : '',
			)
		);
	}

	/**
	 * Create a widget.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function create( WP_REST_Request $request ) {
		if ( ! Supascribe_Connection::is_connected() ) {
			return new WP_Error( 'supascribe_not_connected', __( 'Connect Supascribe first.', 'embeds-for-substack' ), array( 'status' => 400 ) );
		}
		$newsletter = strtolower( trim( (string) $request->get_param( 'newsletter' ) ) );
		$newsletter = preg_replace( '#^https?://#', '', $newsletter );
		$newsletter = preg_replace( '#/.*$#', '', (string) $newsletter );

		$widget = Supascribe_API::create_widget( (string) $request->get_param( 'type' ), (string) $newsletter, (string) $request->get_param( 'name' ) );
		if ( is_wp_error( $widget ) ) {
			return self::api_error( $widget );
		}
		$shaped = self::shape( array( $widget ) );
		return rest_ensure_response( array( 'widget' => $shaped ? $shaped[0] : null ) );
	}

	/**
	 * Quick-edit a widget.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function update( WP_REST_Request $request ) {
		$fields = $request->get_param( 'fields' );
		$clean  = array();
		if ( is_array( $fields ) ) {
			foreach ( $fields as $key => $value ) {
				$key = sanitize_key( $key );
				if ( is_array( $value ) ) {
					$clean[ $key ] = array_values( array_map( 'sanitize_key', $value ) );
				} elseif ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
					$clean[ $key ] = $value;
				} else {
					$clean[ $key ] = sanitize_textarea_field( (string) $value );
				}
			}
		}
		// Map WordPress-sanitized keys back to the API's camelCase names.
		$names = array( 'buttontext', 'placeholder', 'successmessage', 'theme', 'layout', 'show', 'title', 'description', 'trigger', 'delayseconds', 'scrollpercentage' );
		$camel = array( 'buttonText', 'placeholder', 'successMessage', 'theme', 'layout', 'show', 'title', 'description', 'trigger', 'delaySeconds', 'scrollPercentage' );
		$out   = array();
		foreach ( $clean as $key => $value ) {
			$i = array_search( $key, $names, true );
			if ( false !== $i ) {
				$out[ $camel[ $i ] ] = $value;
			}
		}

		$widget = Supascribe_API::update_widget( (string) $request->get_param( 'id' ), $out, (string) $request->get_param( 'name' ) );
		if ( is_wp_error( $widget ) ) {
			return self::api_error( $widget );
		}
		$shaped = self::shape( array( $widget ) );
		return rest_ensure_response( array( 'widget' => $shaped ? $shaped[0] : null ) );
	}

	/**
	 * Add a widget's block to the end of a post or page, or to a new draft page.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function place( WP_REST_Request $request ) {
		$widget = Supascribe_API::find_widget( (string) $request->get_param( 'widget' ) );
		if ( ! $widget || empty( $widget['gid'] ) ) {
			return new WP_Error( 'supascribe_unknown_widget', __( 'That widget was not found. Refresh and try again.', 'embeds-for-substack' ), array( 'status' => 404 ) );
		}
		$block   = self::block_markup( $widget );
		$post_id = (int) $request->get_param( 'post_id' );

		if ( $post_id ) {
			$post = get_post( $post_id );
			if ( ! $post ) {
				return new WP_Error( 'supascribe_unknown_post', __( 'That page was not found.', 'embeds-for-substack' ), array( 'status' => 404 ) );
			}
			$result = wp_update_post(
				array(
					'ID'           => $post_id,
					'post_content' => wp_slash( rtrim( $post->post_content ) . "\n\n" . $block ),
				),
				true
			);
		} else {
			$title  = (string) $request->get_param( 'title' );
			$result = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => '' !== $title ? $title : __( 'Newsletter', 'embeds-for-substack' ),
					'post_content' => wp_slash( $block ),
				),
				true
			);
		}

		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'supascribe_place_failed', $result->get_error_message(), array( 'status' => 500 ) );
		}
		delete_transient( 'supascribe_usage' );
		return rest_ensure_response(
			array(
				'postId'  => (int) $result,
				'editUrl' => get_edit_post_link( (int) $result, 'raw' ),
				'viewUrl' => get_permalink( (int) $result ),
			)
		);
	}

	/**
	 * Block comment for a widget.
	 *
	 * @param array $widget Widget.
	 * @return string
	 */
	private static function block_markup( array $widget ) {
		$type = in_array( $widget['type'], array( 'subscribe', 'feed', 'popup' ), true ) ? $widget['type'] : 'subscribe';
		return '<!-- wp:supascribe/' . $type . ' ' . wp_json_encode( array( 'widgetId' => (string) $widget['gid'] ) ) . ' /-->';
	}

	/**
	 * Turn the site-wide popup on (with a widget) or off (empty widget).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function sitewide_popup( WP_REST_Request $request ) {
		$gid      = (string) $request->get_param( 'widget' );
		$settings = Supascribe_Settings::get();

		$settings['popup_enabled'] = '' !== $gid;
		if ( '' !== $gid ) {
			$settings['popup_widget']  = $gid;
			$settings['popup_show_on'] = (string) $request->get_param( 'show_on' );
		}
		update_option( Supascribe_Settings::OPTION, Supascribe_Settings::sanitize( $settings ) );
		return rest_ensure_response( array( 'settings' => Supascribe_Settings::get() ) );
	}

	/**
	 * Widgets for the block editor pickers and previews.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function widgets( WP_REST_Request $request ) {
		$base = array(
			'connected'      => Supascribe_Connection::is_connected(),
			'needsReconnect' => Supascribe_Connection::needs_reconnect(),
			'setupUrl'       => admin_url( 'admin.php?page=supascribe-setup' ),
			'settingsUrl'    => admin_url( 'admin.php?page=supascribe' ),
			'createUrl'      => Supascribe_Plugin::app_link( '/dashboard/embeds', array( 'create-embed' => 'true' ) ),
			'previewLoader'  => '',
			'userId'         => '',
			'widgets'        => array(),
			'error'          => '',
			'canCreate'      => false,
			'canEdit'        => false,
			'newsletters'    => array(),
			'quota'          => null,
			'upgradeUrl'     => '',
			'sitewidePopup'  => '',
		);

		if ( ! $base['connected'] ) {
			return rest_ensure_response( $base );
		}

		$user_id               = Supascribe_Connection::user_id();
		$base['userId']        = $user_id;
		$base['previewLoader'] = Supascribe_Plugin::loader_base_url() . '/' . rawurlencode( $user_id ) . '.js?preview=true';

		$account = Supascribe_API::get_account( (bool) $request->get_param( 'refresh' ) );
		if ( is_array( $account ) ) {
			$writable           = ! empty( $account['connection']['canWrite'] );
			$base['canCreate']  = $writable && self::can_create();
			$base['canEdit']    = $writable && current_user_can( 'manage_options' );
			$base['upgradeUrl'] = Supascribe_Admin::upgrade_url( $account );
			$base['quota']      = array(
				'limit' => isset( $account['plan']['widgetLimit'] ) ? $account['plan']['widgetLimit'] : null,
				'used'  => isset( $account['plan']['widgetsUsed'] ) ? (int) $account['plan']['widgetsUsed'] : 0,
			);
			$pubs               = isset( $account['account']['publications'] ) && is_array( $account['account']['publications'] ) ? $account['account']['publications'] : array();
			foreach ( $pubs as $pub ) {
				if ( ! empty( $pub['domain'] ) ) {
					$base['newsletters'][] = array(
						'domain' => (string) $pub['domain'],
						'title'  => isset( $pub['title'] ) ? (string) $pub['title'] : '',
					);
				}
			}
		}
		$popup                 = Supascribe_Settings::get();
		$base['sitewidePopup'] = ! empty( $popup['popup_enabled'] ) ? (string) $popup['popup_widget'] : '';

		$data = Supascribe_API::get_widgets( (bool) $request->get_param( 'refresh' ) );
		if ( is_wp_error( $data ) ) {
			$base['error']   = $data->get_error_message();
			$base['widgets'] = self::shape( Supascribe_API::known_widgets() );
		} else {
			$base['widgets'] = self::shape( isset( $data['widgets'] ) ? $data['widgets'] : array() );
		}
		return rest_ensure_response( $base );
	}

	/**
	 * Account + widgets for the settings screen's live refresh.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function status( WP_REST_Request $request ) {
		$force   = (bool) $request->get_param( 'refresh' );
		$account = Supascribe_Connection::is_connected() ? Supascribe_API::get_account( $force ) : null;
		$widgets = Supascribe_Connection::is_connected() ? Supascribe_API::get_widgets( $force ) : null;

		$plan = is_array( $account ) && isset( $account['plan']['id'] ) ? $account['plan']['id'] : '';
		$live = array();
		if ( is_array( $widgets ) && isset( $widgets['widgets'] ) ) {
			foreach ( $widgets['widgets'] as $w ) {
				$live[] = $w['gid'] . ':' . ( empty( $w['live'] ) ? 0 : 1 );
			}
		}

		return rest_ensure_response(
			array(
				'connected'      => Supascribe_Connection::is_connected(),
				'needsReconnect' => Supascribe_Connection::needs_reconnect(),
				'plan'           => $plan,
				// A short fingerprint lets the page reload only when something changed.
				'fingerprint'    => md5( $plan . '|' . implode( ',', $live ) ),
			)
		);
	}

	/**
	 * Keep only what the editor needs.
	 *
	 * @param array $widgets Raw widgets.
	 * @return array
	 */
	private static function shape( array $widgets ) {
		$out = array();
		foreach ( $widgets as $w ) {
			if ( empty( $w['gid'] ) || empty( $w['type'] ) ) {
				continue;
			}
			$out[] = array(
				'id'                    => (string) $w['id'],
				'gid'                   => (string) $w['gid'],
				'type'                  => (string) $w['type'],
				'name'                  => isset( $w['name'] ) ? (string) $w['name'] : '',
				'live'                  => ! empty( $w['live'] ),
				'hasUnpublishedChanges' => ! empty( $w['hasUnpublishedChanges'] ),
				'trigger'               => isset( $w['trigger'] ) ? $w['trigger'] : null,
				'newsletter'            => isset( $w['newsletter']['domain'] ) ? (string) $w['newsletter']['domain'] : '',
				'editUrl'               => isset( $w['editUrl'] ) ? esc_url_raw( $w['editUrl'] ) : '',
				'preview'               => isset( $w['preview'] ) ? $w['preview'] : null,
				'quick'                 => isset( $w['quick'] ) && is_array( $w['quick'] ) ? $w['quick'] : null,
				'customTheme'           => ! empty( $w['customTheme'] ),
				'shortcode'             => 'popup' === $w['type']
					? '[supascribe_button id="' . $w['gid'] . '"]' . __( 'Subscribe', 'embeds-for-substack' ) . '[/supascribe_button]'
					: '[supascribe id="' . $w['gid'] . '"]',
			);
		}
		return $out;
	}
}
