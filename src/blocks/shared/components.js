/**
 * Editor UI shared by the Supascribe blocks.
 */
import { __, sprintf } from '@wordpress/i18n';
import {
	Button,
	ExternalLink,
	Notice,
	PanelBody,
	Placeholder,
	SelectControl,
	Spinner,
} from '@wordpress/components';
import { InspectorControls } from '@wordpress/block-editor';
import { useState } from '@wordpress/element';

import CreateWidget from '../../common/CreateWidget';

import { widgetsOfType } from './data';
import { BrandIcon } from './icons';

const TYPE_LABELS = {
	subscribe: __( 'subscribe form', 'embeds-for-substack' ),
	feed: __( 'post feed', 'embeds-for-substack' ),
	popup: __( 'popup', 'embeds-for-substack' ),
};

function optionLabel( widget ) {
	return widget.live
		? widget.name
		: sprintf(
				/* translators: %s: widget name. */
				__( '%s (not published)', 'embeds-for-substack' ),
				widget.name
		  );
}

/**
 * Picker shown inside the block placeholder and the sidebar.
 *
 * @param {Object}   props
 * @param {Object}   props.data     Widget data.
 * @param {string}   props.type     Widget type.
 * @param {string}   props.value    Selected gid.
 * @param {Function} props.onChange Change handler.
 * @param {string}   props.label    Field label.
 */
export function WidgetSelect( { data, type, value, onChange, label } ) {
	const widgets = widgetsOfType( data, type );
	return (
		<SelectControl
			__nextHasNoMarginBottom
			label={ label }
			value={ value }
			options={ [
				{
					value: '',
					label: sprintf(
						/* translators: %s: widget type, e.g. "subscribe form". */
						__( 'Choose a %s…', 'embeds-for-substack' ),
						TYPE_LABELS[ type ]
					),
				},
				...widgets.map( ( w ) => ( {
					value: w.gid,
					label: optionLabel( w ),
				} ) ),
			] }
			onChange={ onChange }
		/>
	);
}

/**
 * Empty, loading, disconnected and picker states.
 *
 * @param {Object}   props
 * @param {string}   props.title        Block title.
 * @param {string}   props.type         Widget type.
 * @param {Object}   props.state        Result of useSupascribe().
 * @param {string}   props.value        Selected gid.
 * @param {Function} props.onChange     Change handler.
 * @param {string}   props.instructions Help text.
 */
export function WidgetPlaceholder( {
	title,
	type,
	state,
	value,
	onChange,
	instructions,
} ) {
	const { data, error, loading, refresh } = state;
	const [ creating, setCreating ] = useState( false );
	const created = ( widget ) => {
		setCreating( false );
		if ( widget && widget.gid ) {
			onChange( widget.gid );
		}
	};

	if ( loading && ! data ) {
		return (
			<Placeholder
				icon={ BrandIcon }
				label={ title }
				className="supascribe-placeholder"
			>
				<Spinner />
			</Placeholder>
		);
	}

	if ( error ) {
		return (
			<Placeholder
				icon={ BrandIcon }
				label={ title }
				className="supascribe-placeholder"
				instructions={ __(
					'Could not load your Supascribe widgets.',
					'embeds-for-substack'
				) }
			>
				<Button variant="secondary" onClick={ refresh }>
					{ __( 'Try again', 'embeds-for-substack' ) }
				</Button>
			</Placeholder>
		);
	}

	if ( ! data || ! data.connected ) {
		return (
			<Placeholder
				icon={ BrandIcon }
				label={ title }
				className="supascribe-placeholder"
				instructions={ __(
					'Connect your Supascribe account to add widgets. It takes one click, and you can create a free account on the way.',
					'embeds-for-substack'
				) }
			>
				<Button
					variant="primary"
					href={ data ? data.setupUrl : '#' }
					target="_blank"
				>
					{ __( 'Connect Supascribe', 'embeds-for-substack' ) }
				</Button>
				<Button variant="tertiary" onClick={ refresh }>
					{ __( 'I’ve connected, refresh', 'embeds-for-substack' ) }
				</Button>
			</Placeholder>
		);
	}

	const widgets = widgetsOfType( data, type );

	if ( data.canCreate && ( creating || ! widgets.length ) ) {
		return (
			<Placeholder
				icon={ BrandIcon }
				label={ title }
				className="supascribe-placeholder"
				instructions={
					widgets.length
						? __(
								'Create a new one. It goes live with a clean default design.',
								'embeds-for-substack'
						  )
						: sprintf(
								/* translators: %s: widget type, e.g. "subscribe form". */
								__(
									'You don’t have a %s yet. Create one in a click.',
									'embeds-for-substack'
								),
								TYPE_LABELS[ type ]
						  )
				}
			>
				<CreateWidget
					data={ data }
					fixedType={ type }
					compact
					onCreated={ created }
					onCancel={
						widgets.length ? () => setCreating( false ) : undefined
					}
				/>
			</Placeholder>
		);
	}

	if ( ! widgets.length ) {
		return (
			<Placeholder
				icon={ BrandIcon }
				label={ title }
				className="supascribe-placeholder"
				instructions={ sprintf(
					/* translators: %s: widget type, e.g. "subscribe form". */
					__(
						'You don’t have a %s yet. Create one on Supascribe and it shows up here.',
						'embeds-for-substack'
					),
					TYPE_LABELS[ type ]
				) }
			>
				<Button
					variant="primary"
					href={ data.createUrl }
					target="_blank"
				>
					{ __( 'Create on Supascribe', 'embeds-for-substack' ) }
				</Button>
				<Button
					variant="tertiary"
					onClick={ refresh }
					isBusy={ loading }
				>
					{ __( 'Refresh', 'embeds-for-substack' ) }
				</Button>
			</Placeholder>
		);
	}

	return (
		<Placeholder
			icon={ BrandIcon }
			label={ title }
			instructions={ instructions }
			className="supascribe-placeholder"
		>
			<div className="supascribe-placeholder__row">
				<WidgetSelect
					data={ data }
					type={ type }
					value={ value }
					onChange={ onChange }
					label={ __( 'Widget', 'embeds-for-substack' ) }
				/>
			</div>
			<div className="supascribe-placeholder__links">
				{ data.canCreate ? (
					<Button
						variant="link"
						onClick={ () => setCreating( true ) }
					>
						{ __( 'Create a new one', 'embeds-for-substack' ) }
					</Button>
				) : (
					<ExternalLink href={ data.createUrl }>
						{ __( 'Create a new one', 'embeds-for-substack' ) }
					</ExternalLink>
				) }
			</div>
		</Placeholder>
	);
}

/**
 * Sidebar settings shared by all widget blocks.
 *
 * @param {Object}   props
 * @param {Object}   props.state    Result of useSupascribe().
 * @param {string}   props.type     Widget type.
 * @param {Object}   props.widget   Selected widget, if any.
 * @param {string}   props.value    Selected gid.
 * @param {Function} props.onChange Change handler.
 * @param {Element}  props.children Extra controls.
 */
export function WidgetInspector( {
	state,
	type,
	widget,
	value,
	onChange,
	children,
} ) {
	const { data, loading, refresh } = state;
	return (
		<InspectorControls>
			<PanelBody
				title={ __( 'Supascribe widget', 'embeds-for-substack' ) }
			>
				{ data && data.connected && (
					<WidgetSelect
						data={ data }
						type={ type }
						value={ value }
						onChange={ onChange }
						label={ __( 'Widget', 'embeds-for-substack' ) }
					/>
				) }
				{ widget && ! widget.live && (
					<Notice status="warning" isDismissible={ false }>
						{ __(
							'Not published yet. Visitors will not see it until you publish it on Supascribe.',
							'embeds-for-substack'
						) }
					</Notice>
				) }
				{ widget && widget.live && widget.hasUnpublishedChanges && (
					<Notice status="info" isDismissible={ false }>
						{ __(
							'This widget has edits on Supascribe that are not published yet. The preview shows the live version.',
							'embeds-for-substack'
						) }
					</Notice>
				) }
				<p className="supascribe-inspector__links">
					{ widget && widget.editUrl && (
						<ExternalLink href={ widget.editUrl }>
							{ __(
								'Edit design on Supascribe',
								'embeds-for-substack'
							) }
						</ExternalLink>
					) }
				</p>
				<Button
					variant="secondary"
					size="small"
					onClick={ refresh }
					isBusy={ loading }
				>
					{ __( 'Refresh widgets', 'embeds-for-substack' ) }
				</Button>
				{ children }
			</PanelBody>
		</InspectorControls>
	);
}

export { WidgetPreview } from '../../common/preview';
