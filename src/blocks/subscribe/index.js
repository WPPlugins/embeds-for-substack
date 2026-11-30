import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

import metadata from './block.json';
import { createWidgetEdit } from '../shared/widget-block';
import { SubscribeIcon } from '../shared/icons';
import '../shared/editor.scss';

registerBlockType( metadata.name, {
	icon: { src: SubscribeIcon, foreground: '#ff4d00' },
	edit: createWidgetEdit( {
		type: 'subscribe',
		alignable: true,
		title: __( 'Subscribe Form for Substack', 'embeds-for-substack' ),
		instructions: __(
			'Pick a subscribe form. New readers go straight to your Substack list.',
			'embeds-for-substack'
		),
	} ),
	save: () => null,
} );
