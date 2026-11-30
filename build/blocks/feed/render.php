<?php
/**
 * Server render for supascribe/feed.
 *
 * @package Supascribe
 *
 * @var array $attributes Block attributes.
 */

defined( 'ABSPATH' ) || exit;

$supascribe_id = isset( $attributes['widgetId'] ) ? (string) $attributes['widgetId'] : '';

$supascribe_html = Supascribe_Render::widget( $supascribe_id, 'feed', get_block_wrapper_attributes() );

Supascribe_Render::allow_layout_css( true );
echo wp_kses( $supascribe_html, Supascribe_Render::allowed_html() );
Supascribe_Render::allow_layout_css( false );
