<?php
/**
 * Admin screens: settings and status page, notices, quick actions.
 *
 * @package Supascribe
 */

defined( 'ABSPATH' ) || exit;

/**
 * The Supascribe screen in wp-admin.
 */
class Supascribe_Admin {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'admin_notices', array( __CLASS__, 'global_notices' ) );
		add_action( 'admin_post_supascribe_refresh', array( __CLASS__, 'handle_refresh' ) );
		add_action( 'admin_post_supascribe_create_page', array( __CLASS__, 'handle_create_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
		add_action( 'save_post', array( __CLASS__, 'flush_usage' ) );
	}

	/**
	 * Admin menu.
	 */
	public static function menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( (string) file_get_contents( SUPASCRIBE_DIR . 'assets/menu-icon.svg' ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Admin menu icons must be a base64 data URI; local file.

		add_menu_page(
			__( 'Supascribe', 'embeds-for-substack' ),
			__( 'Supascribe', 'embeds-for-substack' ),
			'manage_options',
			'supascribe',
			array( __CLASS__, 'render_page' ),
			$icon,
			58
		);
		add_submenu_page(
			'supascribe',
			__( 'Supascribe', 'embeds-for-substack' ),
			__( 'Overview', 'embeds-for-substack' ),
			'manage_options',
			'supascribe',
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Is this one of our screens?
	 *
	 * @return bool
	 */
	public static function is_our_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && false !== strpos( (string) $screen->id, 'supascribe' );
	}

	/**
	 * Body classes for our screens (the wizard runs full screen).
	 *
	 * @param string $classes Space-separated classes.
	 * @return string
	 */
	public static function body_class( $classes ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only screen check.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'supascribe' === $page ) {
			$classes .= ' supascribe-screen';
		} elseif ( 'supascribe-setup' === $page ) {
			$classes .= ' supascribe-screen supascribe-fullscreen';
		}
		return $classes;
	}

	/**
	 * Inline SVG icon markup.
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'subscribe' => '<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 7.5 8.5 6 8.5-6"/>',
			'feed'      => '<rect x="3" y="4" width="18" height="16" rx="2.5"/><path d="M7 9h10M7 13h7M7 17h4"/>',
			'popup'     => '<rect x="3" y="4" width="18" height="16" rx="2.5"/><rect x="7.5" y="8.5" width="9" height="7" rx="1.5"/>',
			'page'      => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h4"/>',
			'refresh'   => '<path d="M20 12a8 8 0 1 1-2.34-5.66L20 8.5"/><path d="M20 4v4.5h-4.5"/>',
			'external'  => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/>',
			'copy'      => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 0 1 2-2h8"/>',
			'plus'      => '<path d="M12 5v14M5 12h14"/>',
			'check'     => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
			'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
			'edit'      => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
		);
		if ( ! isset( $paths[ $name ] ) ) {
			return '';
		}
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $paths[ $name ] . '</svg>';
	}

	/**
	 * Echo an icon.
	 *
	 * @param string $name Icon name.
	 */
	public static function the_icon( $name ) {
		echo wp_kses(
			self::icon( $name ),
			array(
				'svg'  => array(
					'viewbox'         => true,
					'fill'            => true,
					'stroke'          => true,
					'stroke-width'    => true,
					'stroke-linecap'  => true,
					'stroke-linejoin' => true,
					'aria-hidden'     => true,
					'focusable'       => true,
				),
				'rect' => array(
					'x'      => true,
					'y'      => true,
					'width'  => true,
					'height' => true,
					'rx'     => true,
				),
				'path' => array( 'd' => true ),
			)
		);
	}

	/**
	 * Coloured tile with the icon for a widget type.
	 *
	 * @param string $type Widget type.
	 */
	public static function type_tile( $type ) {
		$type = in_array( $type, array( 'subscribe', 'feed', 'popup' ), true ) ? $type : 'subscribe';
		echo '<span class="supascribe-type supascribe-type--' . esc_attr( $type ) . '">';
		self::the_icon( $type );
		echo '</span>';
	}

	/**
	 * CSS and JS for our screens only.
	 */
	public static function assets() {
		if ( ! self::is_our_screen() ) {
			return;
		}
		wp_enqueue_style( 'supascribe-admin', SUPASCRIBE_URL . 'admin/css/admin.css', array(), SUPASCRIBE_VERSION );

		// The create / place / quick-edit app (built from src/admin).
		$asset_file = SUPASCRIBE_DIR . 'build/admin/index.asset.php';
		if ( Supascribe_Connection::is_connected() && file_exists( $asset_file ) ) {
			$asset = include $asset_file;
			wp_enqueue_script( 'supascribe-admin-app', SUPASCRIBE_URL . 'build/admin/index.js', $asset['dependencies'], $asset['version'], array( 'in_footer' => true ) );
			wp_enqueue_style( 'supascribe-admin-app', SUPASCRIBE_URL . 'build/admin/index.css', array( 'supascribe-admin' ), $asset['version'] );
			wp_set_script_translations( 'supascribe-admin-app', 'embeds-for-substack', SUPASCRIBE_DIR . 'languages' );
		}
		wp_enqueue_script( 'supascribe-admin', SUPASCRIBE_URL . 'admin/js/admin.js', array( 'wp-api-fetch' ), SUPASCRIBE_VERSION, array( 'in_footer' => true ) );

		$status = Supascribe_REST::status( new WP_REST_Request( 'GET', '/supascribe/v1/status' ) )->get_data();
		wp_add_inline_script(
			'supascribe-admin',
			'window.supascribeAdmin = ' . wp_json_encode(
				array(
					'fingerprint' => isset( $status['fingerprint'] ) ? $status['fingerprint'] : '',
					'connected'   => Supascribe_Connection::is_connected(),
					'i18n'        => array(
						'copied'            => __( 'Copied', 'embeds-for-substack' ),
						'confirmDisconnect' => __( 'Disconnect Supascribe? Your widgets will stop showing on this site until you reconnect.', 'embeds-for-substack' ),
					),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * One-off notice stored during a redirect.
	 */
	public static function flash_notice() {
		$key    = 'supascribe_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! is_array( $notice ) ) {
			return;
		}
		delete_transient( $key );
		$type = in_array( $notice['type'], array( 'success', 'error', 'info', 'warning' ), true ) ? $notice['type'] : 'info';
		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $type ),
			esc_html( $notice['message'] )
		);
	}

	/**
	 * Site-wide admin notices (reconnect needed). Never on our own screens,
	 * which show the state inline.
	 */
	public static function global_notices() {
		if ( self::is_our_screen() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( Supascribe_Connection::needs_reconnect() ) {
			printf(
				'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'Supascribe needs you to reconnect this site. Your widgets keep working in the meantime.', 'embeds-for-substack' ),
				esc_url( admin_url( 'admin.php?page=supascribe' ) ),
				esc_html__( 'Reconnect', 'embeds-for-substack' )
			);
		}
	}

	/**
	 * Clear caches and go back.
	 */
	public static function handle_refresh() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'embeds-for-substack' ), 403 );
		}
		check_admin_referer( 'supascribe_refresh' );
		Supascribe_API::get_account( true );
		Supascribe_API::get_widgets( true );
		delete_transient( 'supascribe_usage' );
		wp_safe_redirect( admin_url( 'admin.php?page=supascribe' ) );
		exit;
	}

	/**
	 * Quick action: create a draft "Newsletter" page with the first live
	 * subscribe form and feed, then open it in the editor.
	 */
	public static function handle_create_page() {
		if ( ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'embeds-for-substack' ), 403 );
		}
		check_admin_referer( 'supascribe_create_page' );

		$subscribe = self::first_widget( 'subscribe' );
		$feed      = self::first_widget( 'feed' );

		$content  = '<!-- wp:heading {"textAlign":"center"} --><h2 class="wp-block-heading has-text-align-center">' . esc_html__( 'Get the newsletter', 'embeds-for-substack' ) . '</h2><!-- /wp:heading -->';
		$content .= '<!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center">' . esc_html__( 'New posts straight to your inbox. No spam, unsubscribe any time.', 'embeds-for-substack' ) . '</p><!-- /wp:paragraph -->';
		$content .= '<!-- wp:supascribe/subscribe ' . wp_json_encode( array( 'widgetId' => $subscribe ? $subscribe['gid'] : '' ) ) . ' /-->';
		if ( $feed ) {
			$content .= '<!-- wp:heading {"textAlign":"center","level":3} --><h3 class="wp-block-heading has-text-align-center">' . esc_html__( 'Latest posts', 'embeds-for-substack' ) . '</h3><!-- /wp:heading -->';
			$content .= '<!-- wp:supascribe/feed ' . wp_json_encode( array( 'widgetId' => $feed['gid'] ) ) . ' /-->';
		}

		$post_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'draft',
				'post_title'   => __( 'Newsletter', 'embeds-for-substack' ),
				'post_content' => wp_slash( $content ),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			wp_die( esc_html( $post_id->get_error_message() ) );
		}
		wp_safe_redirect( admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' ) );
		exit;
	}

	/**
	 * First widget of a type, preferring live ones.
	 *
	 * @param string $type Widget type.
	 * @return array|null
	 */
	public static function first_widget( $type ) {
		$fallback = null;
		foreach ( Supascribe_API::known_widgets() as $w ) {
			if ( isset( $w['type'] ) && $type === $w['type'] ) {
				if ( ! empty( $w['live'] ) ) {
					return $w;
				}
				$fallback = $fallback ? $fallback : $w;
			}
		}
		return $fallback;
	}

	/**
	 * Suggested privacy policy text (Settings > Privacy).
	 */
	public static function privacy_policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		wp_add_privacy_policy_content(
			__( 'Supascribe', 'embeds-for-substack' ),
			wp_kses_post(
				wpautop(
					__( 'This site uses Supascribe to show newsletter signup forms, popups and post feeds. When you subscribe, the email address you enter is sent to Supascribe and to the newsletter\'s Substack publication to create your subscription. Supascribe also records widget views, clicks and signups, with the page address and a random session id, to measure performance. Signup events include the email address entered. The widgets keep small counters in your browser storage, for example so a popup you closed is not shown again. See the Supascribe privacy policy: https://supascribe.com/resources/privacy-policy', 'embeds-for-substack' )
				)
			)
		);
	}

	/**
	 * Posts and pages that use each widget (cached).
	 *
	 * @return array<string,array<int,array{id:int,title:string}>> Keyed by widget id.
	 */
	public static function usage() {
		$cached = get_transient( 'supascribe_usage' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$usage = array();
		foreach ( array( 'wp:supascribe/', '[supascribe' ) as $needle ) {
			$query = new WP_Query(
				array(
					's'                      => $needle,
					'post_type'              => 'any',
					'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
					'posts_per_page'         => 100,
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
				)
			);
			foreach ( $query->posts as $post ) {
				foreach ( self::ids_in_content( $post->post_content ) as $id ) {
					$usage[ $id ][ $post->ID ] = array(
						'id'    => $post->ID,
						'title' => get_the_title( $post ),
					);
				}
			}
		}

		set_transient( 'supascribe_usage', $usage, 10 * MINUTE_IN_SECONDS );
		return $usage;
	}

	/**
	 * Widget ids referenced by blocks and shortcodes in content.
	 *
	 * @param string $content Post content.
	 * @return string[]
	 */
	private static function ids_in_content( $content ) {
		$ids = array();
		if ( preg_match_all( '/<!-- wp:supascribe\/[a-z]+ (\{.*?\}) \/?-->/', $content, $m ) ) {
			foreach ( $m[1] as $json ) {
				$attrs = json_decode( $json, true );
				if ( ! empty( $attrs['widgetId'] ) ) {
					$ids[] = (string) $attrs['widgetId'];
				}
			}
		}
		if ( preg_match_all( '/\[supascribe(?:_button)?[^\]]*\bid=["\']?([A-Za-z0-9_-]+)/', $content, $m ) ) {
			$ids = array_merge( $ids, $m[1] );
		}
		return array_unique( $ids );
	}

	/**
	 * Invalidate the usage cache when content changes.
	 */
	public static function flush_usage() {
		delete_transient( 'supascribe_usage' );
	}

	/**
	 * Human label for a widget type.
	 *
	 * @param string $type Type.
	 * @return string
	 */
	public static function type_label( $type ) {
		$labels = array(
			'subscribe' => __( 'Subscribe form', 'embeds-for-substack' ),
			'feed'      => __( 'Post feed', 'embeds-for-substack' ),
			'popup'     => __( 'Popup', 'embeds-for-substack' ),
		);
		return isset( $labels[ $type ] ) ? $labels[ $type ] : ucfirst( $type );
	}

	/**
	 * Top bar shared by our screens.
	 */
	public static function topbar() {
		$connected = Supascribe_Connection::is_connected();
		?>
		<div class="supascribe-topbar">
			<h1 class="supascribe-brand">
				<img src="<?php echo esc_url( SUPASCRIBE_URL . 'assets/logo.svg' ); ?>" alt="" width="22" height="26" />
				<?php esc_html_e( 'Supascribe', 'embeds-for-substack' ); ?>
			</h1>
			<div class="supascribe-topbar__end">
				<?php if ( $connected && Supascribe_Connection::needs_reconnect() ) : ?>
					<span class="supascribe-pill is-warning"><?php esc_html_e( 'Reconnect needed', 'embeds-for-substack' ); ?></span>
				<?php elseif ( $connected ) : ?>
					<span class="supascribe-pill is-success"><?php esc_html_e( 'Connected', 'embeds-for-substack' ); ?></span>
					<a class="supascribe-btn supascribe-btn--sm" href="<?php echo esc_url( Supascribe_Plugin::app_link( '/dashboard/embeds' ) ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Open Supascribe', 'embeds-for-substack' ); ?>
						<?php self::the_icon( 'external' ); ?>
						<span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'embeds-for-substack' ); ?></span>
					</a>
				<?php else : ?>
					<span class="supascribe-pill"><?php esc_html_e( 'Not connected', 'embeds-for-substack' ); ?></span>
				<?php endif; ?>
			</div>
		</div>
		<hr class="wp-header-end" />
		<?php
	}

	/**
	 * The "Connect to Supascribe" panel (used here and in the wizard).
	 *
	 * @param string $destination wizard|settings.
	 */
	public static function connect_panel( $destination ) {
		$reconnect = Supascribe_Connection::needs_reconnect();
		?>
		<div class="supascribe-connect">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="supascribe_connect" />
				<input type="hidden" name="return" value="<?php echo esc_attr( $destination ); ?>" />
				<?php wp_nonce_field( 'supascribe_connect' ); ?>
				<button type="submit" class="supascribe-btn supascribe-btn--brand supascribe-btn--lg supascribe-btn--block supascribe-connect-button">
					<?php echo $reconnect ? esc_html__( 'Reconnect to Supascribe', 'embeds-for-substack' ) : esc_html__( 'Connect to Supascribe', 'embeds-for-substack' ); ?>
					<?php self::the_icon( 'arrow' ); ?>
				</button>
			</form>
			<p class="supascribe-connect__note">
				<?php esc_html_e( 'New to Supascribe? Create a free account on the next screen and you come straight back here.', 'embeds-for-substack' ); ?>
			</p>

			<details class="supascribe-apikey">
				<summary><?php esc_html_e( 'Use an API key instead', 'embeds-for-substack' ); ?></summary>
				<p>
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: link to the Supascribe integrations page. */
							esc_html__( 'If your host blocks the connect button, create a key under %s and paste it here.', 'embeds-for-substack' ),
							'<a href="' . esc_url( Supascribe_Plugin::app_link( '/dashboard/integrations' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Supascribe > Integrations > WordPress', 'embeds-for-substack' ) . '</a>'
						),
						array(
							'a' => array(
								'href'   => true,
								'target' => true,
								'rel'    => true,
							),
						)
					);
					?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="supascribe-apikey-form">
					<input type="hidden" name="action" value="supascribe_connect_key" />
					<input type="hidden" name="return" value="<?php echo esc_attr( $destination ); ?>" />
					<?php wp_nonce_field( 'supascribe_connect_key' ); ?>
					<label class="screen-reader-text" for="supascribe-api-key"><?php esc_html_e( 'API key', 'embeds-for-substack' ); ?></label>
					<input type="password" id="supascribe-api-key" name="api_key" placeholder="ssk_…" autocomplete="off" spellcheck="false" required />
					<button type="submit" class="supascribe-btn"><?php esc_html_e( 'Connect with key', 'embeds-for-substack' ); ?></button>
				</form>
			</details>
		</div>
		<?php
	}

	/**
	 * Status pill for a widget.
	 *
	 * @param array $w Widget.
	 */
	public static function status_pill( array $w ) {
		if ( ! empty( $w['live'] ) ) {
			printf( '<span class="supascribe-pill is-success">%s</span>', esc_html__( 'Live', 'embeds-for-substack' ) );
			if ( ! empty( $w['hasUnpublishedChanges'] ) ) {
				printf( '<span class="supascribe-widget__note">%s</span>', esc_html__( 'Unpublished edits', 'embeds-for-substack' ) );
			}
		} else {
			printf( '<span class="supascribe-pill">%s</span>', esc_html__( 'Not published', 'embeds-for-substack' ) );
		}
	}

	/**
	 * Render the main screen.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap supascribe-admin">
			<?php self::topbar(); ?>
			<div class="supascribe-container">
				<?php self::flash_notice(); ?>
				<?php settings_errors(); ?>
				<?php if ( ! Supascribe_Connection::is_connected() ) : ?>
					<?php self::render_hero(); ?>
				<?php else : ?>
					<?php self::render_connected(); ?>
				<?php endif; ?>
			</div>
			<div id="supascribe-overview-app"></div>
		</div>
		<?php
	}

	/**
	 * Welcome card when the site is not connected.
	 */
	private static function render_hero() {
		?>
		<section class="supascribe-card supascribe-hero">
			<div class="supascribe-hero__copy">
				<span class="supascribe-eyebrow"><?php esc_html_e( 'Substack on WordPress', 'embeds-for-substack' ); ?></span>
				<h2><?php esc_html_e( 'Put your Substack on your site', 'embeds-for-substack' ); ?></h2>
				<p><?php esc_html_e( 'Embed your Substack subscribe form, post feed or popup on any page. Connect once, then add them as native blocks.', 'embeds-for-substack' ); ?></p>
				<ul class="supascribe-ticks">
					<li><?php esc_html_e( 'Subscribe forms that add readers straight to your Substack list', 'embeds-for-substack' ); ?></li>
					<li><?php esc_html_e( 'Popups on the pages you choose, or across the whole site', 'embeds-for-substack' ); ?></li>
					<li><?php esc_html_e( 'Post feeds that keep your latest Substack posts on your site', 'embeds-for-substack' ); ?></li>
				</ul>
				<?php self::connect_panel( 'settings' ); ?>
			</div>
			<div class="supascribe-hero__art" aria-hidden="true">
				<div class="sp-art-page">
					<div class="sp-art-line sp-art-line--title"></div>
					<div class="sp-art-line"></div>
					<div class="sp-art-line" style="width:80%"></div>
					<div class="sp-art-form"><span></span><b></b></div>
					<div class="sp-art-post"><div><div class="sp-art-line" style="width:70%"></div><div class="sp-art-line" style="width:90%"></div></div><i></i></div>
					<div class="sp-art-post"><div><div class="sp-art-line" style="width:60%"></div><div class="sp-art-line" style="width:85%"></div></div><i></i></div>
				</div>
				<div class="sp-art-popup">
					<div class="sp-art-line sp-art-line--title"></div>
					<div class="sp-art-line"></div>
					<div class="sp-art-line" style="width:70%"></div>
					<b></b>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * Screen body when connected.
	 */
	private static function render_connected() {
		$account   = Supascribe_API::get_account();
		$data      = Supascribe_API::get_widgets();
		$widgets   = is_array( $data ) && isset( $data['widgets'] ) ? $data['widgets'] : Supascribe_API::known_widgets();
		$usage     = self::usage();
		$plan      = is_array( $account ) && isset( $account['plan'] ) ? $account['plan'] : array();
		$email     = is_array( $account ) && isset( $account['account']['email'] ) ? $account['account']['email'] : '';
		$method    = Supascribe_Connection::method();
		$used      = isset( $plan['widgetsUsed'] ) ? (int) $plan['widgetsUsed'] : count( $widgets );
		$limit     = isset( $plan['widgetLimit'] ) && null !== $plan['widgetLimit'] ? (int) $plan['widgetLimit'] : 0;
		$percent   = $limit ? min( 100, (int) round( $used / max( 1, $limit ) * 100 ) ) : 8;
		$is_top    = isset( $plan['id'] ) && 'pro' === $plan['id'];
		$can_write = ! empty( $account['connection']['canWrite'] );
		?>
		<?php if ( is_wp_error( $account ) || is_wp_error( $data ) ) : ?>
			<div class="notice notice-warning inline"><p><?php echo esc_html( is_wp_error( $account ) ? $account->get_error_message() : $data->get_error_message() ); ?></p></div>
		<?php endif; ?>

		<?php if ( is_array( $data ) && ! empty( $data['suspended'] ) ) : ?>
			<div class="notice notice-error inline"><p>
				<?php esc_html_e( 'Your Supascribe account is over its free limits, so widgets are paused for visitors.', 'embeds-for-substack' ); ?>
				<a href="<?php echo esc_url( self::upgrade_url( $account ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to turn them back on', 'embeds-for-substack' ); ?></a>
			</p></div>
		<?php endif; ?>

		<div class="supascribe-stack">
			<?php if ( Supascribe_Connection::needs_reconnect() ) : ?>
				<section class="supascribe-card supascribe-card--warning">
					<div class="supascribe-card__body">
						<h2><?php esc_html_e( 'Reconnect needed', 'embeds-for-substack' ); ?></h2>
						<p><?php esc_html_e( 'Supascribe no longer accepts this site\'s credentials. Your widgets keep showing; reconnect so you can manage them here.', 'embeds-for-substack' ); ?></p>
						<div style="max-width:380px"><?php self::connect_panel( 'settings' ); ?></div>
					</div>
				</section>
			<?php endif; ?>

			<section class="supascribe-card" aria-label="<?php esc_attr_e( 'Account', 'embeds-for-substack' ); ?>">
				<div class="supascribe-summary">
					<div class="supascribe-who">
						<span class="supascribe-avatar" aria-hidden="true"><?php echo esc_html( $email ? substr( $email, 0, 1 ) : 'S' ); ?></span>
						<span style="min-width:0">
							<span class="supascribe-who__email"><?php echo $email ? esc_html( $email ) : esc_html__( 'Your Supascribe account', 'embeds-for-substack' ); ?></span>
							<span class="supascribe-who__meta"><?php echo 'api_key' === $method ? esc_html__( 'Connected with an API key', 'embeds-for-substack' ) : esc_html__( 'Connected with one-click connect', 'embeds-for-substack' ); ?></span>
						</span>
					</div>
					<div class="supascribe-plan">
						<div class="supascribe-plan__row">
							<span class="supascribe-plan__name" data-supascribe-plan><?php echo esc_html( isset( $plan['name'] ) ? $plan['name'] : '—' ); ?></span>
							<span class="supascribe-muted supascribe-small"><?php esc_html_e( 'plan', 'embeds-for-substack' ); ?></span>
							<span class="supascribe-plan__usage">
								<?php
								if ( $limit ) {
									/* translators: 1: widgets used, 2: widget limit. */
									echo esc_html( sprintf( __( '%1$d of %2$d widgets', 'embeds-for-substack' ), $used, $limit ) );
								} else {
									/* translators: %d: widgets used. */
									echo esc_html( sprintf( _n( '%d widget, no limit', '%d widgets, no limit', $used, 'embeds-for-substack' ), $used ) );
								}
								?>
							</span>
						</div>
						<div class="supascribe-meter" role="presentation"><span style="width:<?php echo esc_attr( (string) $percent ); ?>%"></span></div>
					</div>
					<div class="supascribe-actions">
						<?php if ( ! $is_top ) : ?>
							<a class="supascribe-btn supascribe-btn--primary" href="<?php echo esc_url( self::upgrade_url( $account ) ); ?>" target="_blank" rel="noopener noreferrer" data-supascribe-upgrade>
								<?php echo empty( $plan['isPaid'] ) ? esc_html__( 'Upgrade', 'embeds-for-substack' ) : esc_html__( 'Change plan', 'embeds-for-substack' ); ?>
							</a>
						<?php endif; ?>
						<a class="supascribe-btn" href="<?php echo esc_url( Supascribe_Plugin::app_link( '/dashboard/account' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Billing', 'embeds-for-substack' ); ?></a>
					</div>
				</div>
			</section>

			<div class="supascribe-grid">
				<div class="supascribe-stack">
					<section class="supascribe-card" aria-labelledby="supascribe-widgets-title">
						<div class="supascribe-card__head">
							<div>
								<h2 id="supascribe-widgets-title"><?php esc_html_e( 'Your widgets', 'embeds-for-substack' ); ?></h2>
								<p><?php esc_html_e( 'Published widgets show to visitors wherever you place them.', 'embeds-for-substack' ); ?></p>
							</div>
							<div class="supascribe-actions">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="supascribe-inline-form">
									<input type="hidden" name="action" value="supascribe_refresh" />
									<?php wp_nonce_field( 'supascribe_refresh' ); ?>
									<button type="submit" class="supascribe-btn supascribe-btn--sm supascribe-btn--ghost" title="<?php esc_attr_e( 'Refresh', 'embeds-for-substack' ); ?>"><?php self::the_icon( 'refresh' ); ?><?php esc_html_e( 'Refresh', 'embeds-for-substack' ); ?></button>
								</form>
								<?php if ( $can_write ) : ?>
									<button type="button" class="supascribe-btn supascribe-btn--sm supascribe-btn--primary" data-supascribe-action="create"><?php self::the_icon( 'plus' ); ?><?php esc_html_e( 'New widget', 'embeds-for-substack' ); ?></button>
								<?php else : ?>
									<a class="supascribe-btn supascribe-btn--sm" href="<?php echo esc_url( Supascribe_Plugin::app_link( '/dashboard/embeds', array( 'create-embed' => 'true' ) ) ); ?>" target="_blank" rel="noopener noreferrer"><?php self::the_icon( 'plus' ); ?><?php esc_html_e( 'New widget', 'embeds-for-substack' ); ?></a>
								<?php endif; ?>
							</div>
						</div>

						<?php if ( empty( $widgets ) ) : ?>
							<div class="supascribe-empty">
								<span class="supascribe-empty__icons"><?php self::type_tile( 'subscribe' ); ?><?php self::type_tile( 'popup' ); ?><?php self::type_tile( 'feed' ); ?></span>
								<h3><?php esc_html_e( 'No widgets yet', 'embeds-for-substack' ); ?></h3>
								<p><?php esc_html_e( 'Design a subscribe form, popup or post feed on Supascribe. It shows up here as soon as you publish it.', 'embeds-for-substack' ); ?></p>
								<?php if ( $can_write ) : ?>
									<button type="button" class="supascribe-btn supascribe-btn--primary" data-supascribe-action="create"><?php esc_html_e( 'Create your first widget', 'embeds-for-substack' ); ?></button>
								<?php else : ?>
									<a class="supascribe-btn supascribe-btn--primary" href="<?php echo esc_url( Supascribe_Plugin::app_link( '/dashboard/embeds', array( 'create-embed' => 'true' ) ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Create your first widget', 'embeds-for-substack' ); ?></a>
								<?php endif; ?>
							</div>
						<?php else : ?>
							<ul class="supascribe-widgets">
							<?php
							$settings = Supascribe_Settings::get();
							foreach ( $widgets as $w ) :
								$gid       = (string) $w['gid'];
								$placed    = isset( $usage[ $gid ] ) ? $usage[ $gid ] : array();
								$shortcode = 'popup' === $w['type'] ? '[supascribe_button id="' . $gid . '"]' . __( 'Subscribe', 'embeds-for-substack' ) . '[/supascribe_button]' : '[supascribe id="' . $gid . '"]';
								$sitewide  = 'popup' === $w['type'] && ! empty( $settings['popup_enabled'] ) && $settings['popup_widget'] === $gid;
								?>
								<li class="supascribe-widget">
									<?php self::type_tile( $w['type'] ); ?>
									<div class="supascribe-widget__main">
										<span class="supascribe-widget__name"><?php echo esc_html( $w['name'] ); ?></span>
										<span class="supascribe-widget__meta">
											<?php echo esc_html( self::type_label( $w['type'] ) ); ?>
											<?php if ( ! empty( $w['newsletter']['domain'] ) ) : ?>
												· <?php echo esc_html( $w['newsletter']['domain'] ); ?>
											<?php endif; ?>
										</span>
										<span class="supascribe-widget__where">
											<?php if ( $sitewide ) : ?>
												<span class="supascribe-chip supascribe-chip--accent"><?php esc_html_e( 'Site-wide popup', 'embeds-for-substack' ); ?></span>
											<?php endif; ?>
											<?php foreach ( array_slice( $placed, 0, 3 ) as $pp ) : ?>
												<a class="supascribe-chip" href="<?php echo esc_url( (string) get_edit_post_link( $pp['id'] ) ); ?>"><?php self::the_icon( 'page' ); ?><?php echo esc_html( $pp['title'] ? $pp['title'] : __( '(no title)', 'embeds-for-substack' ) ); ?></a>
											<?php endforeach; ?>
											<?php if ( count( $placed ) > 3 ) : ?>
												<span class="supascribe-chip">
													<?php
													/* translators: %d: number of other posts. */
													echo esc_html( sprintf( __( '+%d more', 'embeds-for-substack' ), count( $placed ) - 3 ) );
													?>
												</span>
											<?php endif; ?>
											<?php if ( ! $placed && ! $sitewide ) : ?>
												<span class="supascribe-widget__unplaced"><?php esc_html_e( 'Not on your site yet', 'embeds-for-substack' ); ?></span>
											<?php endif; ?>
										</span>
									</div>
									<div class="supascribe-widget__status"><?php self::status_pill( $w ); ?></div>
									<div class="supascribe-widget__actions">
										<button type="button" class="supascribe-btn supascribe-btn--sm" data-supascribe-action="place" data-widget="<?php echo esc_attr( $gid ); ?>">
											<?php esc_html_e( 'Add to site', 'embeds-for-substack' ); ?>
										</button>
										<?php if ( $can_write ) : ?>
											<button type="button" class="supascribe-btn supascribe-btn--sm supascribe-btn--ghost" data-supascribe-action="edit" data-widget="<?php echo esc_attr( $gid ); ?>" title="<?php esc_attr_e( 'Quick edit', 'embeds-for-substack' ); ?>">
												<?php self::the_icon( 'edit' ); ?>
												<span class="screen-reader-text"><?php esc_html_e( 'Quick edit', 'embeds-for-substack' ); ?></span>
											</button>
										<?php endif; ?>
										<button type="button" class="supascribe-btn supascribe-btn--sm supascribe-btn--ghost supascribe-copy" data-copy="<?php echo esc_attr( $shortcode ); ?>" title="<?php esc_attr_e( 'Copy shortcode', 'embeds-for-substack' ); ?>">
											<?php self::the_icon( 'copy' ); ?>
											<span class="screen-reader-text"><?php esc_html_e( 'Copy shortcode', 'embeds-for-substack' ); ?> <?php echo esc_html( $shortcode ); ?></span>
										</button>
										<a class="supascribe-btn supascribe-btn--sm supascribe-btn--ghost" href="<?php echo esc_url( $w['editUrl'] ); ?>" target="_blank" rel="noopener noreferrer" title="<?php esc_attr_e( 'Edit on Supascribe', 'embeds-for-substack' ); ?>">
											<?php self::the_icon( 'external' ); ?>
											<span class="screen-reader-text"><?php esc_html_e( 'Edit on Supascribe (opens in a new tab)', 'embeds-for-substack' ); ?></span>
										</a>
									</div>
								</li>
							<?php endforeach; ?>
							</ul>
						<?php endif; ?>
					</section>

					<?php self::render_popup_settings( $widgets ); ?>
				</div>

				<aside class="supascribe-stack">
					<section class="supascribe-card">
						<div class="supascribe-card__body">
							<h2 style="margin:0 0 14px;font-size:15px"><?php esc_html_e( 'Add a widget to a page', 'embeds-for-substack' ); ?></h2>
							<ol class="supascribe-howto">
								<li><?php esc_html_e( 'Edit any post or page.', 'embeds-for-substack' ); ?></li>
								<li>
									<?php
									echo wp_kses(
										sprintf(
											/* translators: %s: the search term, in bold. */
											esc_html__( 'Click + and search for %s.', 'embeds-for-substack' ),
											'<strong>Substack</strong>'
										),
										array( 'strong' => array() )
									);
									?>
								</li>
								<li><?php esc_html_e( 'Pick a widget. It previews live as you edit.', 'embeds-for-substack' ); ?></li>
							</ol>
							<?php if ( current_user_can( 'publish_pages' ) ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="supascribe_create_page" />
									<?php wp_nonce_field( 'supascribe_create_page' ); ?>
									<button type="submit" class="supascribe-btn supascribe-btn--block"><?php self::the_icon( 'page' ); ?><?php esc_html_e( 'Create a newsletter page for me', 'embeds-for-substack' ); ?></button>
								</form>
							<?php endif; ?>
							<p class="supascribe-muted supascribe-small" style="margin:14px 0 0"><?php esc_html_e( 'Using a page builder or the classic editor? Copy a widget\'s shortcode from the list.', 'embeds-for-substack' ); ?></p>
						</div>
					</section>
					<section class="supascribe-card">
						<div class="supascribe-card__body">
							<h2 style="margin:0 0 10px;font-size:15px"><?php esc_html_e( 'Help', 'embeds-for-substack' ); ?></h2>
							<ul class="supascribe-links">
								<li><a href="<?php echo esc_url( Supascribe_Plugin::app_link( '/dashboard/integrations' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Connected sites and API keys', 'embeds-for-substack' ); ?></a></li>
								<li><a href="<?php echo esc_url( 'https://wordpress.org/support/plugin/embeds-for-substack/' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support forum', 'embeds-for-substack' ); ?></a></li>
								<li><a href="<?php echo esc_url( admin_url( 'admin.php?page=supascribe-setup' ) ); ?>"><?php esc_html_e( 'Run the setup again', 'embeds-for-substack' ); ?></a></li>
							</ul>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="supascribe-inline-form" data-supascribe-disconnect>
								<input type="hidden" name="action" value="supascribe_disconnect" />
								<?php wp_nonce_field( 'supascribe_disconnect' ); ?>
								<button type="submit" class="supascribe-btn supascribe-btn--sm supascribe-btn--ghost supascribe-btn--danger" style="margin:10px 0 0 -11px"><?php esc_html_e( 'Disconnect this site', 'embeds-for-substack' ); ?></button>
							</form>
						</div>
					</section>
				</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Upgrade link (deep link to plans on supascribe.com).
	 *
	 * @param array|WP_Error $account Account data.
	 * @return string
	 */
	public static function upgrade_url( $account ) {
		if ( is_array( $account ) && ! empty( $account['urls']['upgrade'] ) ) {
			return $account['urls']['upgrade'];
		}
		return Supascribe_Plugin::app_link( '/dashboard/overview', array( 'plans' => 'open' ) );
	}

	/**
	 * Site-wide popup settings form.
	 *
	 * @param array $widgets Widgets.
	 */
	public static function render_popup_settings( array $widgets ) {
		$s      = Supascribe_Settings::get();
		$popups = array_filter(
			$widgets,
			static function ( $w ) {
				return isset( $w['type'] ) && 'popup' === $w['type'];
			}
		);
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" class="supascribe-card supascribe-popup-card" aria-labelledby="supascribe-popup-title">
			<?php settings_fields( 'supascribe' ); ?>
			<div class="supascribe-card__head">
				<div>
					<h2 id="supascribe-popup-title"><?php esc_html_e( 'Site-wide popup', 'embeds-for-substack' ); ?></h2>
					<p><?php esc_html_e( 'Show a popup across your site without editing any pages.', 'embeds-for-substack' ); ?></p>
				</div>
				<?php if ( $popups ) : ?>
					<label class="supascribe-switch" for="supascribe-popup-enabled">
						<input type="checkbox" id="supascribe-popup-enabled" name="supascribe_settings[popup_enabled]" value="1" <?php checked( $s['popup_enabled'] ); ?> />
						<span class="screen-reader-text"><?php esc_html_e( 'Show a popup site-wide', 'embeds-for-substack' ); ?></span>
					</label>
				<?php endif; ?>
			</div>

			<?php if ( empty( $popups ) ) : ?>
				<div class="supascribe-card__body">
					<p class="supascribe-muted" style="margin:0">
						<?php esc_html_e( 'You have no popups yet.', 'embeds-for-substack' ); ?>
						<a href="<?php echo esc_url( Supascribe_Plugin::app_link( '/dashboard/embeds', array( 'create-embed' => 'true' ) ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Create one on Supascribe', 'embeds-for-substack' ); ?></a>
					</p>
				</div>
			<?php else : ?>
				<div class="supascribe-card__body">
					<div class="supascribe-fields">
						<div class="supascribe-field">
							<label for="supascribe-popup-widget"><?php esc_html_e( 'Popup', 'embeds-for-substack' ); ?></label>
							<select id="supascribe-popup-widget" name="supascribe_settings[popup_widget]">
								<option value=""><?php esc_html_e( 'Choose a popup…', 'embeds-for-substack' ); ?></option>
								<?php foreach ( $popups as $p ) : ?>
									<option value="<?php echo esc_attr( $p['gid'] ); ?>" <?php selected( $s['popup_widget'], (string) $p['gid'] ); ?>>
										<?php echo esc_html( $p['name'] . ( empty( $p['live'] ) ? ' (' . __( 'not published', 'embeds-for-substack' ) . ')' : '' ) ); ?>
									</option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="supascribe-field">
							<label for="supascribe-popup-show-on"><?php esc_html_e( 'Show on', 'embeds-for-substack' ); ?></label>
							<select id="supascribe-popup-show-on" name="supascribe_settings[popup_show_on]">
								<?php foreach ( Supascribe_Settings::show_on_choices() as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $s['popup_show_on'], $value ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="supascribe-field">
							<label for="supascribe-popup-exclude"><?php esc_html_e( 'Never show on', 'embeds-for-substack' ); ?></label>
							<input type="text" id="supascribe-popup-exclude" name="supascribe_settings[popup_exclude]" value="<?php echo esc_attr( $s['popup_exclude'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. 12, 48', 'embeds-for-substack' ); ?>" />
							<p class="supascribe-field__help"><?php esc_html_e( 'Post or page IDs, separated by commas.', 'embeds-for-substack' ); ?></p>
						</div>
						<div class="supascribe-field">
							<span class="supascribe-field__label"><?php esc_html_e( 'Logged-in visitors', 'embeds-for-substack' ); ?></span>
							<label class="supascribe-check" for="supascribe-popup-hide-logged-in">
								<input type="checkbox" id="supascribe-popup-hide-logged-in" name="supascribe_settings[popup_hide_for_logged_in]" value="1" <?php checked( $s['popup_hide_for_logged_in'] ); ?> />
								<span><?php esc_html_e( 'Hide the popup from logged-in users, including you', 'embeds-for-substack' ); ?></span>
							</label>
						</div>
					</div>
				</div>
				<div class="supascribe-card__foot">
					<span class="supascribe-muted supascribe-small"><?php esc_html_e( 'When it opens (delay, scroll, exit intent) is set on Supascribe.', 'embeds-for-substack' ); ?></span>
					<button type="submit" class="supascribe-btn supascribe-btn--primary"><?php esc_html_e( 'Save popup settings', 'embeds-for-substack' ); ?></button>
				</div>
			<?php endif; ?>
		</form>
		<?php
	}
}
