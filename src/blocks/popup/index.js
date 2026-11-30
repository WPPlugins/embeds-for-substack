import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';

import metadata from './block.json';
import { createWidgetEdit } from '../shared/widget-block';
import { PopupIcon } from '../shared/icons';
import '../shared/editor.scss';

const TRIGGERS = {
	time: __( 'after a short delay', 'embeds-for-substack' ),
	scroll: __(
		'when the reader scrolls down the page',
		'embeds-for-substack'
	),
	mouseleave: __(
		'when the reader is about to leave',
		'embeds-for-substack'
	),
	click: __(
		'when a Subscribe Button for Substack is clicked',
		'embeds-for-substack'
	),
	manual: __( 'when your own code opens it', 'embeds-for-substack' ),
};

registerBlockType( metadata.name, {
	icon: { src: PopupIcon, foreground: '#ff4d00' },
	edit: createWidgetEdit( {
		type: 'popup',
		title: __( 'Popup for Substack', 'embeds-for-substack' ),
		instructions: __(
			'Pick a popup to show on this page. To show one on every page, use Supascribe > Site-wide popup instead.',
			'embeds-for-substack'
		),
		renderNote: ( widget ) => (
			<p className="supascribe-popup-note">
				<span className="supascribe-popup-note__tag">
					{ __( 'Popup', 'embeds-for-substack' ) }
				</span>
				<span>
					{ __( 'Visitors see this', 'embeds-for-substack' ) }{ ' ' }
					{ TRIGGERS[ widget.trigger ] || TRIGGERS.time }.
				</span>
			</p>
		),
	} ),
	save: () => null,
} );
