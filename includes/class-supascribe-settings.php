<?php
/**
 * Site settings (site-wide popup) via the Settings API.
 *
 * @package Supascribe
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers and sanitizes the supascribe_settings option.
 */
class Supascribe_Settings {

	const OPTION = 'supascribe_settings';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'popup_enabled'            => false,
			'popup_widget'             => '',
			'popup_show_on'            => 'everywhere',
			'popup_exclude'            => '',
			'popup_hide_for_logged_in' => false,
		);
	}

	/**
	 * Current settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	/**
	 * Register the setting with a strict sanitizer.
	 */
	public static function register() {
		register_setting(
			'supascribe',
			self::OPTION,
			array(
				'type'              => 'object',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => self::defaults(),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Where a site-wide popup may appear.
	 *
	 * @return array<string,string>
	 */
	public static function show_on_choices() {
		return array(
			'everywhere' => __( 'Every page', 'embeds-for-substack' ),
			'posts'      => __( 'Blog posts only', 'embeds-for-substack' ),
			'pages'      => __( 'Pages only', 'embeds-for-substack' ),
			'home'       => __( 'Homepage only', 'embeds-for-substack' ),
		);
	}

	/**
	 * Sanitize submitted settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();

		$out['popup_enabled']            = ! empty( $input['popup_enabled'] );
		$out['popup_hide_for_logged_in'] = ! empty( $input['popup_hide_for_logged_in'] );

		$widget              = isset( $input['popup_widget'] ) ? preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $input['popup_widget'] ) : '';
		$out['popup_widget'] = substr( $widget, 0, 64 );

		$show_on              = isset( $input['popup_show_on'] ) ? sanitize_key( $input['popup_show_on'] ) : 'everywhere';
		$out['popup_show_on'] = array_key_exists( $show_on, self::show_on_choices() ) ? $show_on : 'everywhere';

		$ids                  = isset( $input['popup_exclude'] ) ? wp_parse_id_list( (string) $input['popup_exclude'] ) : array();
		$out['popup_exclude'] = implode( ', ', array_slice( array_filter( $ids ), 0, 200 ) );

		if ( $out['popup_enabled'] && '' === $out['popup_widget'] ) {
			$out['popup_enabled'] = false;
			add_settings_error( self::OPTION, 'supascribe_no_popup', __( 'Choose a popup to show it site-wide.', 'embeds-for-substack' ) );
		}

		return $out;
	}
}
