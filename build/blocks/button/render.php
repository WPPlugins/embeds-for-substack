<?php
/**
 * Server render for supascribe/button.
 *
 * @package Supascribe
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$supascribe_id      = isset( $attributes['widgetId'] ) ? (string) $attributes['widgetId'] : '';
$supascribe_text    = isset( $attributes['text'] ) ? (string) $attributes['text'] : '';
$supascribe_justify = isset( $attributes['justify'] ) ? (string) $attributes['justify'] : 'left';

$supascribe_style = 'display:block;width:fit-content;cursor:pointer;';
if ( 'center' === $supascribe_justify ) {
	$supascribe_style .= 'margin-left:auto;margin-right:auto;';
} elseif ( 'right' === $supascribe_justify ) {
	$supascribe_style .= 'margin-left:auto;';
}

$supascribe_attrs = get_block_wrapper_attributes(
	array(
		'class' => 'wp-element-button supascribe-button',
		'style' => $supascribe_style,
	)
);

$supascribe_html = Supascribe_Render::button( $supascribe_id, $supascribe_text, $supascribe_attrs );

Supascribe_Render::allow_layout_css( true );
echo wp_kses( $supascribe_html, Supascribe_Render::allowed_html() );
Supascribe_Render::allow_layout_css( false );
