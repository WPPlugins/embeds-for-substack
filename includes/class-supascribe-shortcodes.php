<?php
/**
 * Shortcodes for classic editor, page builders and widgets.
 *
 *   [supascribe id="WIDGET_ID"]                 Any widget (type is detected).
 *   [supascribe id="FORM_ID" align="center"]    Subscribe form, centred (or right).
 *   [supascribe_button id="POPUP_ID" align="center"]Join[/supascribe_button]
 *
 * @package Supascribe
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the shortcodes.
 */
class Supascribe_Shortcodes {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_shortcode( 'supascribe', array( __CLASS__, 'widget' ) );
		add_shortcode( 'supascribe_button', array( __CLASS__, 'button' ) );
	}

	/**
	 * [supascribe id="" type="" align=""]
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function widget( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'    => '',
				'type'  => '',
				'align' => '',
			),
			$atts,
			'supascribe'
		);
		$type = in_array( $atts['type'], Supascribe_Render::TYPES, true ) ? $atts['type'] : '';
		return Supascribe_Render::widget( $atts['id'], $type, '', self::align( $atts['align'] ) );
	}

	/**
	 * [supascribe_button id="" text="" align=""]Label[/supascribe_button]
	 *
	 * @param array|string $atts    Attributes.
	 * @param string|null  $content Enclosed label.
	 * @return string
	 */
	public static function button( $atts, $content = null ) {
		$atts  = shortcode_atts(
			array(
				'id'    => '',
				'text'  => '',
				'align' => '',
			),
			$atts,
			'supascribe_button'
		);
		$text  = '' !== (string) $content ? $content : $atts['text'];
		$align = self::align( $atts['align'] );
		$style = 'display:block;width:fit-content;cursor:pointer;';
		if ( 'center' === $align ) {
			$style .= 'margin-left:auto;margin-right:auto;';
		} elseif ( 'right' === $align ) {
			$style .= 'margin-left:auto;';
		}
		$button_attrs = $align ? 'class="wp-element-button supascribe-button" style="' . esc_attr( $style ) . '"' : '';
		return Supascribe_Render::button( $atts['id'], esc_html( wp_strip_all_tags( $text ) ), $button_attrs );
	}

	/**
	 * Normalise an align attribute.
	 *
	 * @param string $value Raw value.
	 * @return string center, right or empty (left).
	 */
	private static function align( $value ) {
		$value = strtolower( trim( (string) $value ) );
		if ( 'centre' === $value ) {
			$value = 'center';
		}
		return in_array( $value, array( 'center', 'right' ), true ) ? $value : '';
	}
}
