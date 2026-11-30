import { __ } from '@wordpress/i18n';

export const TYPES = [
	{
		value: 'subscribe',
		label: __( 'Subscribe form', 'embeds-for-substack' ),
		description: __(
			'An email box that adds readers to your Substack.',
			'embeds-for-substack'
		),
		create: __( 'Create subscribe form', 'embeds-for-substack' ),
	},
	{
		value: 'feed',
		label: __( 'Post feed', 'embeds-for-substack' ),
		description: __(
			'Your latest Substack posts, always up to date.',
			'embeds-for-substack'
		),
		create: __( 'Create post feed', 'embeds-for-substack' ),
	},
	{
		value: 'popup',
		label: __( 'Popup', 'embeds-for-substack' ),
		description: __(
			'A signup popup on one page or the whole site.',
			'embeds-for-substack'
		),
		create: __( 'Create popup', 'embeds-for-substack' ),
	},
];

export function typeInfo( type ) {
	return TYPES.find( ( t ) => t.value === type ) || TYPES[ 0 ];
}
