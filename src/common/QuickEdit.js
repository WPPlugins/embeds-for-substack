/**
 * Quick edit: the essentials for each widget type, with a live preview.
 * Saving republishes the widget so the change is live straight away.
 * Everything else lives in the full designer on Supascribe.
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useMemo, useState } from '@wordpress/element';

import { errorMessage, updateWidget } from './api';
import {
	applyQuick,
	FEED_LAYOUTS,
	FEED_PARTS,
	POPUP_TRIGGERS,
	SUBSCRIBE_THEMES,
} from './quick';
import { WidgetPreview } from './preview';
import { Icon } from './icons';

function Text( { id, label, value, onChange, max, multiline } ) {
	const Tag = multiline ? 'textarea' : 'input';
	return (
		<div className="sp-field">
			<label className="sp-label" htmlFor={ id }>
				{ label }
			</label>
			<Tag
				id={ id }
				className="sp-input"
				type={ multiline ? undefined : 'text' }
				rows={ multiline ? 3 : undefined }
				value={ value || '' }
				maxLength={ max }
				onChange={ ( e ) => onChange( e.target.value ) }
			/>
		</div>
	);
}

function Segmented( { id, label, options, value, onChange } ) {
	return (
		<fieldset className="sp-field">
			<legend className="sp-label">{ label }</legend>
			<div className="sp-segmented">
				{ options.map( ( o ) => (
					<label
						key={ o.value }
						htmlFor={ id + '-' + o.value }
						className={ value === o.value ? 'is-selected' : '' }
					>
						<input
							id={ id + '-' + o.value }
							name={ id }
							type="radio"
							checked={ value === o.value }
							onChange={ () => onChange( o.value ) }
						/>
						{ o.color && (
							<span
								className="sp-swatch"
								style={ { background: o.color } }
							/>
						) }
						{ o.label }
					</label>
				) ) }
			</div>
		</fieldset>
	);
}

function Fields( { widget, values, set } ) {
	const v = values;
	if ( widget.type === 'subscribe' ) {
		return (
			<>
				<Text
					id="sp-q-button"
					label={ __( 'Button text', 'embeds-for-substack' ) }
					value={ v.buttonText }
					max={ 40 }
					onChange={ ( x ) => set( 'buttonText', x ) }
				/>
				<Text
					id="sp-q-placeholder"
					label={ __(
						'Email box placeholder',
						'embeds-for-substack'
					) }
					value={ v.placeholder }
					max={ 60 }
					onChange={ ( x ) => set( 'placeholder', x ) }
				/>
				<Text
					id="sp-q-success"
					label={ __(
						'Message after signing up',
						'embeds-for-substack'
					) }
					value={ v.successMessage }
					max={ 200 }
					onChange={ ( x ) => set( 'successMessage', x ) }
				/>
				{ widget.customTheme ? (
					<p className="sp-hint">
						{ __(
							'This form uses custom colours. Change them in the full designer.',
							'embeds-for-substack'
						) }
					</p>
				) : (
					<Segmented
						id="sp-q-theme"
						label={ __( 'Colour', 'embeds-for-substack' ) }
						options={ SUBSCRIBE_THEMES }
						value={ v.theme }
						onChange={ ( x ) => set( 'theme', x ) }
					/>
				) }
			</>
		);
	}
	if ( widget.type === 'feed' ) {
		const show = v.show || [];
		const toggle = ( part ) =>
			set(
				'show',
				show.includes( part )
					? show.filter( ( p ) => p !== part )
					: [ ...show, part ]
			);
		return (
			<>
				<Segmented
					id="sp-q-layout"
					label={ __( 'Layout', 'embeds-for-substack' ) }
					options={ FEED_LAYOUTS }
					value={ v.layout }
					onChange={ ( x ) => set( 'layout', x ) }
				/>
				<fieldset className="sp-field">
					<legend className="sp-label">
						{ __( 'Show on each post', 'embeds-for-substack' ) }
					</legend>
					<div className="sp-checks">
						{ FEED_PARTS.map( ( p ) => (
							<label
								key={ p.value }
								htmlFor={ 'sp-q-part-' + p.value }
								className="sp-checkbox"
							>
								<input
									id={ 'sp-q-part-' + p.value }
									type="checkbox"
									checked={ show.includes( p.value ) }
									onChange={ () => toggle( p.value ) }
								/>
								{ p.label }
							</label>
						) ) }
					</div>
				</fieldset>
			</>
		);
	}
	return (
		<>
			<Text
				id="sp-q-title"
				label={ __( 'Title', 'embeds-for-substack' ) }
				value={ v.title }
				max={ 120 }
				onChange={ ( x ) => set( 'title', x ) }
			/>
			<Text
				id="sp-q-desc"
				label={ __( 'Description', 'embeds-for-substack' ) }
				value={ v.description }
				max={ 300 }
				multiline
				onChange={ ( x ) => set( 'description', x ) }
			/>
			<Text
				id="sp-q-button"
				label={ __( 'Button text', 'embeds-for-substack' ) }
				value={ v.buttonText }
				max={ 40 }
				onChange={ ( x ) => set( 'buttonText', x ) }
			/>
			<div className="sp-field">
				<label className="sp-label" htmlFor="sp-q-trigger">
					{ __( 'When it opens', 'embeds-for-substack' ) }
				</label>
				<select
					id="sp-q-trigger"
					className="sp-input"
					value={ v.trigger }
					onChange={ ( e ) => set( 'trigger', e.target.value ) }
				>
					{ POPUP_TRIGGERS.map( ( t ) => (
						<option key={ t.value } value={ t.value }>
							{ t.label }
						</option>
					) ) }
				</select>
			</div>
			{ v.trigger === 'time' && (
				<div className="sp-field">
					<label className="sp-label" htmlFor="sp-q-delay">
						{ __( 'Delay (seconds)', 'embeds-for-substack' ) }
					</label>
					<input
						id="sp-q-delay"
						className="sp-input sp-input--short"
						type="number"
						min="0"
						max="120"
						value={ v.delaySeconds }
						onChange={ ( e ) =>
							set( 'delaySeconds', e.target.value )
						}
					/>
				</div>
			) }
			{ v.trigger === 'scroll' && (
				<div className="sp-field">
					<label className="sp-label" htmlFor="sp-q-scroll">
						{ __(
							'After scrolling (% of the page)',
							'embeds-for-substack'
						) }
					</label>
					<input
						id="sp-q-scroll"
						className="sp-input sp-input--short"
						type="number"
						min="0"
						max="100"
						value={ v.scrollPercentage }
						onChange={ ( e ) =>
							set( 'scrollPercentage', e.target.value )
						}
					/>
				</div>
			) }
		</>
	);
}

/**
 * @param {Object}   props
 * @param {Object}   props.data    Response from /supascribe/v1/widgets.
 * @param {Object}   props.widget  Widget to edit.
 * @param {Function} props.onSaved Called with the updated widget.
 */
export default function QuickEdit( { data, widget, onSaved } ) {
	const [ name, setName ] = useState( widget.name );
	const [ values, setValues ] = useState( widget.quick || {} );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( null );
	const [ saved, setSaved ] = useState( false );
	const [ previewValues, setPreviewValues ] = useState( values );

	// Re-render the preview a moment after typing stops, not on every key.
	useEffect( () => {
		const t = window.setTimeout( () => setPreviewValues( values ), 400 );
		return () => window.clearTimeout( t );
	}, [ values ] );

	const payload = useMemo( () => {
		if ( ! widget.preview ) {
			return null;
		}
		return {
			...widget.preview,
			settings: applyQuick(
				widget.type,
				widget.preview.settings,
				previewValues
			),
		};
	}, [ widget, previewValues ] );

	const set = ( key, value ) => {
		setSaved( false );
		setValues( ( prev ) => ( { ...prev, [ key ]: value } ) );
	};

	const save = ( event ) => {
		event.preventDefault();
		setBusy( true );
		setError( null );
		const fields = { ...values };
		if ( widget.type === 'subscribe' && widget.customTheme ) {
			delete fields.theme;
		}
		if ( widget.type === 'popup' ) {
			fields.delaySeconds = Number( fields.delaySeconds || 0 );
			fields.scrollPercentage = Number( fields.scrollPercentage || 0 );
		}
		updateWidget( widget.id, fields, name !== widget.name ? name : '' )
			.then( ( updated ) => {
				setBusy( false );
				setSaved( true );
				if ( onSaved ) {
					onSaved( updated );
				}
			} )
			.catch( ( e ) => {
				setBusy( false );
				setError( e );
			} );
	};

	return (
		<form className="sp-quick" onSubmit={ save }>
			<div className="sp-quick__preview">
				<span className="sp-label">
					{ __( 'Preview', 'embeds-for-substack' ) }
				</span>
				<div className="sp-quick__frame">
					<WidgetPreview
						data={ data }
						widget={ widget }
						payload={ payload }
					/>
				</div>
			</div>
			<div className="sp-quick__fields">
				<Text
					id="sp-q-name"
					label={ __(
						'Name (only you see this)',
						'embeds-for-substack'
					) }
					value={ name }
					max={ 80 }
					onChange={ ( x ) => {
						setSaved( false );
						setName( x );
					} }
				/>
				<Fields widget={ widget } values={ values } set={ set } />
				{ error && (
					<div className="sp-error" role="alert">
						{ errorMessage( error ) }
					</div>
				) }
				<div className="sp-row">
					<button
						type="submit"
						className="supascribe-btn supascribe-btn--primary"
						disabled={ busy }
					>
						{ busy
							? __( 'Saving…', 'embeds-for-substack' )
							: __( 'Save and publish', 'embeds-for-substack' ) }
					</button>
					{ saved && (
						<span className="sp-saved" role="status">
							<Icon name="check" />{ ' ' }
							{ __( 'Live on your site', 'embeds-for-substack' ) }
						</span>
					) }
				</div>
				<p className="sp-hint">
					{ __(
						'Want different colours, fonts or images?',
						'embeds-for-substack'
					) }{ ' ' }
					<a
						href={ widget.editUrl }
						target="_blank"
						rel="noopener noreferrer"
					>
						{ __(
							'Open the full designer',
							'embeds-for-substack'
						) }
					</a>
				</p>
			</div>
		</form>
	);
}
