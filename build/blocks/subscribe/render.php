<?php
/**
 * Server render for supascribe/subscribe.
 *
 * @package Supascribe
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$supascribe_id      = isset( $attributes['widgetId'] ) ? (string) $attributes['widgetId'] : '';
$supascribe_justify = isset( $attributes['justify'] ) ? (string) $attributes['justify'] : 'left';

$supascribe_html = Supascribe_Render::widget( $supascribe_id, 'subscribe', get_block_wrapper_attributes(), $supascribe_justify );

Supascribe_Render::allow_layout_css( true );
echo wp_kses( $supascribe_html, Supascribe_Render::allowed_html() );
Supascribe_Render::allow_layout_css( false );
