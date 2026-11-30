import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

import metadata from './block.json';
import { createWidgetEdit } from '../shared/widget-block';
import { FeedIcon } from '../shared/icons';
import '../shared/editor.scss';

registerBlockType( metadata.name, {
	icon: { src: FeedIcon, foreground: '#ff4d00' },
	edit: createWidgetEdit( {
		type: 'feed',
		title: __( 'Post Feed for Substack', 'embeds-for-substack' ),
		instructions: __(
			'Pick a post feed. It stays in sync with your Substack automatically.',
			'embeds-for-substack'
		),
	} ),
	save: () => null,
} );
