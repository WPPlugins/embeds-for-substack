/**
 * Create a widget without leaving WordPress: pick a type, confirm the
 * Substack, done. It is published straight away with Supascribe's defaults.
 */
import { __, sprintf } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

import { createWidget, errorMessage } from './api';
import { TYPES, typeInfo } from './labels';
import { Icon, TypeTile } from './icons';

/**
 * @param {Object}   props
 * @param {Object}   props.data        Response from /supascribe/v1/widgets.
 * @param {string}   [props.fixedType] Only create this type (block editor).
 * @param {Function} props.onCreated   Called with the new widget.
 * @param {Function} [props.onCancel]  Shows a Cancel button when set.
 * @param {boolean}  [props.compact]   Tighter layout for the block editor.
 */
export default function CreateWidget( {
	data,
	fixedType,
	onCreated,
	onCancel,
	compact,
} ) {
	const newsletters = ( data && data.newsletters ) || [];
	const [ type, setType ] = useState( fixedType || 'subscribe' );
	const [ newsletter, setNewsletter ] = useState(
		newsletters.length ? newsletters[ 0 ].domain : ''
	);
	const [ editing, setEditing ] = useState( ! newsletters.length );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( null );

	const quota = data && data.quota;
	const full =
		quota &&
		quota.limit !== null &&
		quota.limit !== undefined &&
		quota.used >= quota.limit;

	if ( data && ! data.canCreate ) {
		return (
			<div className="sp-create sp-create--locked">
				<p>
					{ __(
						'Create widgets on Supascribe and they show up here.',
						'embeds-for-substack'
					) }
				</p>
				<a
					className="supascribe-btn"
					href={ data.createUrl }
					target="_blank"
					rel="noopener noreferrer"
				>
					{ __( 'Create on Supascribe', 'embeds-for-substack' ) }{ ' ' }
					<Icon name="external" />
				</a>
			</div>
		);
	}

	if ( full ) {
		return (
			<div className="sp-create sp-create--full">
				<p className="sp-create__title">
					{ sprintf(
						/* translators: %d: widget limit. */
						__(
							'Your plan includes %d widgets, and they are all in use.',
							'embeds-for-substack'
						),
						quota.limit
					) }
				</p>
				<p className="sp-muted">
					{ __(
						'Upgrade for more, or reuse one of the widgets you already have.',
						'embeds-for-substack'
					) }
				</p>
				<div className="sp-row">
					<a
						className="supascribe-btn supascribe-btn--primary"
						href={ data.upgradeUrl }
						target="_blank"
						rel="noopener noreferrer"
					>
						{ __( 'Upgrade plan', 'embeds-for-substack' ) }
					</a>
					{ onCancel && (
						<button
							type="button"
							className="supascribe-btn"
							onClick={ onCancel }
						>
							{ __( 'Back', 'embeds-for-substack' ) }
						</button>
					) }
				</div>
			</div>
		);
	}

	const submit = ( event ) => {
		event.preventDefault();
		setBusy( true );
		setError( null );
		createWidget( { type, newsletter } )
			.then( ( widget ) => {
				setBusy( false );
				onCreated( widget );
			} )
			.catch( ( e ) => {
				setBusy( false );
				setError( e );
			} );
	};

	const info = typeInfo( type );

	return (
		<form
			className={ 'sp-create' + ( compact ? ' sp-create--compact' : '' ) }
			onSubmit={ submit }
		>
			{ ! fixedType && (
				<fieldset className="sp-types">
					<legend className="sp-label">
						{ __(
							'What do you want to add?',
							'embeds-for-substack'
						) }
					</legend>
					{ TYPES.map( ( t ) => (
						<label
							key={ t.value }
							htmlFor={ 'sp-type-' + t.value }
							className={
								'sp-type' +
								( type === t.value ? ' is-selected' : '' )
							}
						>
							<input
								id={ 'sp-type-' + t.value }
								type="radio"
								name="sp-type"
								value={ t.value }
								checked={ type === t.value }
								onChange={ () => setType( t.value ) }
							/>
							<TypeTile type={ t.value } />
							<span className="sp-type__text">
								<strong>{ t.label }</strong>
								<span>{ t.description }</span>
							</span>
							<span className="sp-type__check" aria-hidden="true">
								<Icon name="check" />
							</span>
						</label>
					) ) }
				</fieldset>
			) }

			<div className="sp-field">
				<label className="sp-label" htmlFor="sp-newsletter">
					{ __( 'Your Substack', 'embeds-for-substack' ) }
				</label>
				{ editing ? (
					<input
						id="sp-newsletter"
						className="sp-input"
						type="text"
						value={ newsletter }
						placeholder="yourname.substack.com"
						onChange={ ( e ) => setNewsletter( e.target.value ) }
						autoComplete="off"
						spellCheck="false"
						required
					/>
				) : (
					<div className="sp-newsletter">
						<Icon name="globe" />
						{ newsletters.length < 2 && (
							<strong>{ newsletter }</strong>
						) }
						{ newsletters.length > 1 ? (
							<select
								aria-label={ __(
									'Choose a Substack',
									'embeds-for-substack'
								) }
								value={ newsletter }
								onChange={ ( e ) =>
									setNewsletter( e.target.value )
								}
							>
								{ newsletters.map( ( n ) => (
									<option key={ n.domain } value={ n.domain }>
										{ n.title
											? n.title + ' (' + n.domain + ')'
											: n.domain }
									</option>
								) ) }
							</select>
						) : null }
						<button
							type="button"
							className="sp-link"
							onClick={ () => setEditing( true ) }
						>
							{ __( 'Change', 'embeds-for-substack' ) }
						</button>
					</div>
				) }
			</div>

			{ error && (
				<div className="sp-error" role="alert">
					{ errorMessage( error ) }
					{ error.data && error.data.upgradeUrl && (
						<>
							{ ' ' }
							<a
								href={ error.data.upgradeUrl }
								target="_blank"
								rel="noopener noreferrer"
							>
								{ __( 'Upgrade plan', 'embeds-for-substack' ) }
							</a>
						</>
					) }
				</div>
			) }

			<div className="sp-row">
				<button
					type="submit"
					className="supascribe-btn supascribe-btn--primary"
					disabled={ busy || ! newsletter.trim() }
				>
					{ busy
						? __( 'Creating…', 'embeds-for-substack' )
						: info.create }
				</button>
				{ onCancel && (
					<button
						type="button"
						className="supascribe-btn supascribe-btn--ghost"
						onClick={ onCancel }
					>
						{ __( 'Cancel', 'embeds-for-substack' ) }
					</button>
				) }
			</div>
			<p className="sp-hint">
				{ __(
					'It goes live with a clean default design. You can change the text and colours right after.',
					'embeds-for-substack'
				) }
			</p>
		</form>
	);
}
