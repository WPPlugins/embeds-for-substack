/**
 * Edit component shared by the subscribe, feed and popup blocks.
 */
import { __ } from '@wordpress/i18n';
import {
	AlignmentControl,
	BlockControls,
	useBlockProps,
} from '@wordpress/block-editor';
import { useEffect } from '@wordpress/element';

import { findWidget, useSupascribe, widgetsOfType } from './data';
import {
	WidgetInspector,
	WidgetPlaceholder,
	WidgetPreview,
} from './components';

export function createWidgetEdit( {
	type,
	title,
	instructions,
	renderNote,
	alignable,
} ) {
	return function Edit( { attributes, setAttributes } ) {
		const state = useSupascribe();
		const { data } = state;
		const blockProps = useBlockProps();
		const { widgetId, justify } = attributes;

		// Pre-select when the account has exactly one widget of this type.
		const options = widgetsOfType( data, type );
		const widget = widgetId ? findWidget( data, widgetId ) : null;
		const onlyOption = options.length === 1 ? options[ 0 ].gid : '';
		useEffect( () => {
			if ( ! widgetId && onlyOption ) {
				setAttributes( { widgetId: onlyOption } );
			}
		}, [ widgetId, onlyOption, setAttributes ] );

		const onChange = ( value ) => setAttributes( { widgetId: value } );

		return (
			<div { ...blockProps }>
				{ alignable && (
					<BlockControls group="block">
						<AlignmentControl
							value={ justify }
							onChange={ ( value ) =>
								setAttributes( { justify: value || 'left' } )
							}
						/>
					</BlockControls>
				) }
				<WidgetInspector
					state={ state }
					type={ type }
					widget={ widget }
					value={ widgetId }
					onChange={ onChange }
				/>
				{ widget && data && data.connected ? (
					<>
						{ renderNote && renderNote( widget ) }
						<WidgetPreview
							data={ data }
							widget={ widget }
							align={ alignable ? justify : '' }
						/>
					</>
				) : (
					<WidgetPlaceholder
						title={ title }
						type={ type }
						state={ state }
						value={ widgetId }
						onChange={ onChange }
						instructions={
							widgetId && data && data.connected
								? __(
										'This widget is no longer on your Supascribe account. Pick another.',
										'embeds-for-substack'
								  )
								: instructions
						}
					/>
				) }
			</div>
		);
	};
}
