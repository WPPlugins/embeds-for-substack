import { registerBlockType } from '@wordpress/blocks';
import { __ } from '@wordpress/i18n';
import { useEffect } from '@wordpress/element';
import {
	AlignmentControl,
	BlockControls,
	RichText,
	useBlockProps,
} from '@wordpress/block-editor';
import { Notice } from '@wordpress/components';

import metadata from './block.json';
import { findWidget, useSupascribe, widgetsOfType } from '../shared/data';
import { WidgetInspector, WidgetPlaceholder } from '../shared/components';
import { ButtonIcon } from '../shared/icons';
import '../shared/editor.scss';

function justifyStyle( justify ) {
	if ( justify === 'center' ) {
		return { marginLeft: 'auto', marginRight: 'auto' };
	}
	if ( justify === 'right' ) {
		return { marginLeft: 'auto' };
	}
	return {};
}

function Edit( { attributes, setAttributes } ) {
	const state = useSupascribe();
	const { data } = state;
	const { widgetId, text, justify } = attributes;
	const widget = widgetId ? findWidget( data, widgetId ) : null;
	const popups = widgetsOfType( data, 'popup' );
	const onlyOption = popups.length === 1 ? popups[ 0 ].gid : '';

	useEffect( () => {
		if ( ! widgetId && onlyOption ) {
			setAttributes( { widgetId: onlyOption } );
		}
	}, [ widgetId, onlyOption, setAttributes ] );

	const ready = !! ( widget && data && data.connected );
	// One useBlockProps call per render, always: hook order must not change
	// when the block switches from placeholder to button.
	const blockProps = useBlockProps(
		ready
			? {
					className: 'wp-element-button supascribe-button',
					style: {
						display: 'block',
						width: 'fit-content',
						...justifyStyle( justify ),
					},
			  }
			: {}
	);
	const onChange = ( value ) => setAttributes( { widgetId: value } );

	if ( ! ready ) {
		return (
			<div { ...blockProps }>
				<WidgetPlaceholder
					title={ __(
						'Subscribe Button for Substack',
						'embeds-for-substack'
					) }
					type="popup"
					state={ state }
					value={ widgetId }
					onChange={ onChange }
					instructions={ __(
						'Choose the popup this button opens.',
						'embeds-for-substack'
					) }
				/>
			</div>
		);
	}

	return (
		<>
			<BlockControls group="block">
				<AlignmentControl
					value={ justify }
					onChange={ ( value ) =>
						setAttributes( { justify: value || 'left' } )
					}
				/>
			</BlockControls>
			<WidgetInspector
				state={ state }
				type="popup"
				widget={ widget }
				value={ widgetId }
				onChange={ onChange }
			>
				{ widget.trigger && widget.trigger !== 'click' && (
					<Notice status="warning" isDismissible={ false }>
						{ __(
							'This popup opens on its own timer. On Supascribe, set its trigger to "On click" so this button opens it.',
							'embeds-for-substack'
						) }
					</Notice>
				) }
			</WidgetInspector>
			<RichText
				{ ...blockProps }
				tagName="div"
				aria-label={ __( 'Button text', 'embeds-for-substack' ) }
				placeholder={ __( 'Subscribe', 'embeds-for-substack' ) }
				value={ text }
				onChange={ ( value ) => setAttributes( { text: value } ) }
				withoutInteractiveFormatting
				allowedFormats={ [] }
			/>
		</>
	);
}

registerBlockType( metadata.name, {
	icon: { src: ButtonIcon, foreground: '#ff4d00' },
	edit: Edit,
	save: () => null,
} );
