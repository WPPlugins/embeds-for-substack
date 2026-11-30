<?php
/**
 * Plugin bootstrap.
 *
 * @package Supascribe
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wires every component together. One instance per request.
 */
final class Supascribe_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Supascribe_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get (and on first call, boot) the plugin.
	 *
	 * @return Supascribe_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}
		return self::$instance;
	}

	/**
	 * Register hooks for every component.
	 */
	private function boot() {
		Supascribe_Connection::init();
		Supascribe_Settings::init();
		Supascribe_Render::init();
		Supascribe_Blocks::init();
		Supascribe_Shortcodes::init();
		Supascribe_REST::init();

		if ( is_admin() ) {
			Supascribe_Admin::init();
			Supascribe_Onboarding::init();
		}

		add_filter( 'plugin_action_links_' . plugin_basename( SUPASCRIBE_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Activation: schedule the one-time redirect to the setup wizard.
	 *
	 * Skipped for network activation and bulk activation so we never hijack
	 * an admin who is activating many plugins at once.
	 *
	 * @param bool $network_wide Whether the plugin is being network activated.
	 */
	public static function activate( $network_wide = false ) {
		if ( $network_wide ) {
			return;
		}
		if ( ! Supascribe_Connection::is_connected() ) {
			set_transient( 'supascribe_activation_redirect', 1, 60 );
		}
	}

	/**
	 * Base URL of the Supascribe app (where people sign in and authorize).
	 *
	 * Overridable for local development with the SUPASCRIBE_APP_URL constant.
	 *
	 * @return string
	 */
	public static function app_url() {
		$url = defined( 'SUPASCRIBE_APP_URL' ) ? SUPASCRIBE_APP_URL : 'https://supascribe.com';
		/**
		 * Filters the Supascribe app URL.
		 *
		 * @param string $url App base URL, no trailing slash.
		 */
		return untrailingslashit( apply_filters( 'supascribe_app_url', $url ) );
	}

	/**
	 * Base URL for server-to-server API calls. Defaults to the app URL.
	 *
	 * @return string
	 */
	public static function api_url() {
		$url = defined( 'SUPASCRIBE_API_URL' ) ? SUPASCRIBE_API_URL : self::app_url();
		/**
		 * Filters the Supascribe API base URL used for server-side requests.
		 *
		 * @param string $url API base URL, no trailing slash.
		 */
		return untrailingslashit( apply_filters( 'supascribe_api_url', $url ) );
	}

	/**
	 * Base URL of the widget loader script.
	 *
	 * @return string
	 */
	public static function loader_base_url() {
		$url = defined( 'SUPASCRIBE_LOADER_URL' ) ? SUPASCRIBE_LOADER_URL : 'https://js.supascribe.com/v1/loader';
		/**
		 * Filters the widget loader base URL.
		 *
		 * @param string $url Loader base URL, no trailing slash.
		 */
		return untrailingslashit( apply_filters( 'supascribe_loader_base_url', $url ) );
	}

	/**
	 * Build a supascribe.com URL with campaign attribution.
	 *
	 * @param string $path Path on the app, starting with a slash.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function app_link( $path, $args = array() ) {
		$args = array_merge(
			array(
				'utm_source' => 'wordpress',
				'utm_medium' => 'plugin',
			),
			$args
		);
		return add_query_arg( $args, self::app_url() . $path );
	}

	/**
	 * Add "Settings" / "Set up" to the Plugins screen row.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		$label = Supascribe_Connection::is_connected() ? __( 'Settings', 'embeds-for-substack' ) : __( 'Set up', 'embeds-for-substack' );
		$page  = Supascribe_Connection::is_connected() ? 'supascribe' : 'supascribe-setup';
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=' . $page ) ),
				esc_html( $label )
			)
		);
		return $links;
	}
}
