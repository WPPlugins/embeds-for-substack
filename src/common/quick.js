/**
 * Quick-edit fields. Mirrors applyQuickEdit() on the server so previews can
 * show unsaved changes; the server re-validates everything on save.
 */
import { __ } from '@wordpress/i18n';

export const SUBSCRIBE_THEMES = [
	{
		value: 'purple',
		label: __( 'Purple', 'embeds-for-substack' ),
		color: '#7a5af8',
	},
	{
		value: 'orange',
		label: __( 'Orange', 'embeds-for-substack' ),
		color: '#ff6b00',
	},
	{
		value: 'green',
		label: __( 'Green', 'embeds-for-substack' ),
		color: '#16b364',
	},
];

export const FEED_PARTS = [
	{ value: 'image', label: __( 'Image', 'embeds-for-substack' ) },
	{ value: 'subtitle', label: __( 'Subtitle', 'embeds-for-substack' ) },
	{ value: 'author', label: __( 'Author', 'embeds-for-substack' ) },
	{ value: 'date', label: __( 'Date', 'embeds-for-substack' ) },
	{ value: 'reactions', label: __( 'Likes', 'embeds-for-substack' ) },
	{ value: 'comments', label: __( 'Comments', 'embeds-for-substack' ) },
	{ value: 'premium', label: __( 'Paid badge', 'embeds-for-substack' ) },
];

export const FEED_LAYOUTS = [
	{ value: 'left', label: __( 'Image left', 'embeds-for-substack' ) },
	{ value: 'center', label: __( 'Stacked', 'embeds-for-substack' ) },
	{ value: 'right', label: __( 'Image right', 'embeds-for-substack' ) },
];

export const POPUP_TRIGGERS = [
	{ value: 'time', label: __( 'After a delay', 'embeds-for-substack' ) },
	{
		value: 'scroll',
		label: __( 'When the reader scrolls', 'embeds-for-substack' ),
	},
	{
		value: 'mouseleave',
		label: __( 'When the reader is about to leave', 'embeds-for-substack' ),
	},
	{
		value: 'click',
		label: __(
			'Only when a Subscribe Button is clicked',
			'embeds-for-substack'
		),
	},
];

const ALL_PARTS = [
	'image',
	'title',
	'subtitle',
	'author',
	'premium',
	'date',
	'reactions',
	'comments',
];

/**
 * Settings with quick edits applied (for previews).
 *
 * @param {string} type     Widget type.
 * @param {Object} settings Current settings.
 * @param {Object} v        Quick values.
 * @return {Object} New settings.
 */
export function applyQuick( type, settings, v ) {
	const s = JSON.parse( JSON.stringify( settings || {} ) );
	if ( type === 'subscribe' ) {
		s.buttonText = v.buttonText;
		s.placeholder = v.placeholder;
		s.successMessage = v.successMessage;
		if ( v.theme ) {
			s.theme = v.theme;
		}
		return s;
	}
	if ( type === 'feed' ) {
		s.layout = v.layout;
		s.hidden = ALL_PARTS.filter(
			( p ) => p !== 'title' && ! ( v.show || [] ).includes( p )
		);
		return s;
	}
	s.popup = {
		...( s.popup || {} ),
		title: v.title,
		description: v.description,
		trigger: v.trigger,
	};
	s.popup.delay = Number( v.delaySeconds || 0 ) * 1000;
	s.popup.scrollPercentage = Number( v.scrollPercentage || 0 );
	s.subscribe = { ...( s.subscribe || {} ), buttonText: v.buttonText };
	return s;
}
