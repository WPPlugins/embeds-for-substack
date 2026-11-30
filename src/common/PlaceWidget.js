/**
 * Put a widget on the site: add it to an existing page or post, start a new
 * page with it, copy its shortcode, or (popups) switch it on site-wide.
 */
import { __, sprintf } from '@wordpress/i18n';
import { useEffect, useRef, useState } from '@wordpress/element';

import {
	errorMessage,
	placeWidget,
	searchContent,
	setSitewidePopup,
} from './api';
import { Icon } from './icons';

function decode( html ) {
	const el = document.createElement( 'textarea' );
	el.innerHTML = html || '';
	return el.value;
}

function PagePicker( { widget, onPlaced } ) {
	const [ search, setSearch ] = useState( '' );
	const [ results, setResults ] = useState( null );
	const [ chosen, setChosen ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( null );
	const timer = useRef();

	useEffect( () => {
		window.clearTimeout( timer.current );
		timer.current = window.setTimeout(
			() => {
				searchContent( search )
					.then( setResults )
					.catch( () => setResults( [] ) );
			},
			search ? 250 : 0
		);
		return () => window.clearTimeout( timer.current );
	}, [ search ] );

	const isChosen = ( r ) =>
		!! chosen && String( chosen.id ) === String( r.id );

	const submit = () => {
		if ( ! chosen ) {
			return;
		}
		setBusy( true );
		setError( null );
		placeWidget( widget.gid, chosen.id )
			.then( ( res ) => {
				onPlaced( res );
			} )
			.catch( ( e ) => {
				setBusy( false );
				setError( e );
			} );
	};

	let label = __( 'Choose a page', 'embeds-for-substack' );
	if ( chosen ) {
		label = sprintf(
			/* translators: %s: page or post title. */
			__( 'Add to “%s”', 'embeds-for-substack' ),
			decode( chosen.title ) || __( '(no title)', 'embeds-for-substack' )
		);
	}

	return (
		<div className="sp-picker">
			<div className="sp-search">
				<Icon name="search" />
				<input
					type="search"
					className="sp-input"
					placeholder={ __(
						'Search your pages and posts',
						'embeds-for-substack'
					) }
					aria-label={ __(
						'Search your pages and posts',
						'embeds-for-substack'
					) }
					value={ search }
					onChange={ ( e ) => setSearch( e.target.value ) }
				/>
			</div>
			<div
				className="sp-options"
				role="radiogroup"
				aria-label={ __( 'Where to add it', 'embeds-for-substack' ) }
			>
				{ results === null && (
					<p className="sp-muted sp-pad">
						{ __( 'Loading your pages…', 'embeds-for-substack' ) }
					</p>
				) }
				{ results && results.length === 0 && (
					<p className="sp-muted sp-pad">
						{ search
							? __(
									'Nothing found. Try another word.',
									'embeds-for-substack'
							  )
							: __(
									'No pages or posts yet. Add the block in the editor, or copy the shortcode below.',
									'embeds-for-substack'
							  ) }
					</p>
				) }
				{ ( results || [] ).map( ( r ) => (
					<label
						key={ r.id }
						htmlFor={ 'sp-place-' + r.id }
						className={
							'sp-option' +
							( isChosen( r ) ? ' is-selected' : '' )
						}
					>
						<input
							id={ 'sp-place-' + r.id }
							type="radio"
							name="sp-place"
							checked={ isChosen( r ) }
							onChange={ () => setChosen( r ) }
						/>
						<span className="sp-option__icon">
							<Icon name="page" />
						</span>
						<span className="sp-option__main">
							<strong>
								{ decode( r.title ) ||
									__( '(no title)', 'embeds-for-substack' ) }
							</strong>
							<span className="sp-option__meta">
								{ r.subtype === 'page'
									? __( 'Page', 'embeds-for-substack' )
									: __( 'Post', 'embeds-for-substack' ) }
							</span>
						</span>
					</label>
				) ) }
			</div>
			{ error && (
				<div className="sp-error" role="alert">
					{ errorMessage( error ) }
				</div>
			) }
			<div className="sp-row sp-row--end">
				<button
					type="button"
					className="supascribe-btn supascribe-btn--primary"
					onClick={ submit }
					disabled={ busy || ! chosen }
				>
					{ busy ? __( 'Adding…', 'embeds-for-substack' ) : label }
					{ ! busy && <Icon name="arrow" /> }
				</button>
			</div>
			<p className="sp-hint">
				{ __(
					'It goes at the end of the page, then the editor opens so you can move it.',
					'embeds-for-substack'
				) }
			</p>
		</div>
	);
}

function Shortcode( { widget } ) {
	const [ copied, setCopied ] = useState( false );
	if ( ! widget.shortcode ) {
		return null;
	}
	const copy = () => {
		const done = () => {
			setCopied( true );
			window.setTimeout( () => setCopied( false ), 1500 );
		};
		if ( window.navigator.clipboard && window.isSecureContext ) {
			window.navigator.clipboard
				.writeText( widget.shortcode )
				.then( done );
		} else {
			const field = document.createElement( 'textarea' );
			field.value = widget.shortcode;
			document.body.appendChild( field );
			field.select();
			document.execCommand( 'copy' );
			document.body.removeChild( field );
			done();
		}
	};
	return (
		<div className="sp-shortcode">
			<span className="sp-label">
				{ __(
					'Using a page builder or the classic editor?',
					'embeds-for-substack'
				) }
			</span>
			<div className="sp-shortcode__row">
				<code>{ widget.shortcode }</code>
				<button
					type="button"
					className="supascribe-btn supascribe-btn--sm"
					onClick={ copy }
				>
					<Icon name={ copied ? 'check' : 'copy' } />
					{ copied
						? __( 'Copied', 'embeds-for-substack' )
						: __( 'Copy shortcode', 'embeds-for-substack' ) }
				</button>
			</div>
			{ widget.type !== 'feed' && (
				<p className="sp-hint">
					{ __(
						'To centre it, add align="center" inside the brackets.',
						'embeds-for-substack'
					) }
				</p>
			) }
		</div>
	);
}

/**
 * @param {Object}   props
 * @param {Object}   props.widget      Widget to place.
 * @param {boolean}  props.canSitewide Whether this user may change site settings.
 * @param {Function} props.onDone      Called with ('page', result) | ('sitewide').
 */
export default function PlaceWidget( { widget, canSitewide, onDone } ) {
	const [ mode, setMode ] = useState(
		widget.type === 'popup' && canSitewide ? 'choose' : 'page'
	);
	const [ busy, setBusy ] = useState( false );
	const [ error, setError ] = useState( null );

	const onPlaced = ( res ) => onDone( 'page', res );

	if ( mode === 'choose' ) {
		const sitewide = () => {
			setBusy( true );
			setError( null );
			setSitewidePopup( widget.gid, 'everywhere' )
				.then( () => onDone( 'sitewide' ) )
				.catch( ( e ) => {
					setBusy( false );
					setError( e );
				} );
		};
		return (
			<div className="sp-place">
				<div className="sp-choices">
					<button
						type="button"
						className="sp-choice is-primary"
						onClick={ sitewide }
						disabled={ busy }
					>
						<span className="sp-option__icon">
							<Icon name="globe" />
						</span>
						<span>
							<strong>
								{ busy
									? __(
											'Turning it on…',
											'embeds-for-substack'
									  )
									: __(
											'Show it across my site',
											'embeds-for-substack'
									  ) }
							</strong>
							<span>
								{ __(
									'Recommended. No page edits needed; it opens on its own.',
									'embeds-for-substack'
								) }
							</span>
						</span>
					</button>
					<button
						type="button"
						className="sp-choice"
						onClick={ () => setMode( 'page' ) }
						disabled={ busy }
					>
						<span className="sp-option__icon">
							<Icon name="page" />
						</span>
						<span>
							<strong>
								{ __(
									'Only on one page',
									'embeds-for-substack'
								) }
							</strong>
							<span>
								{ __(
									'Add it to a page or post you pick.',
									'embeds-for-substack'
								) }
							</span>
						</span>
					</button>
				</div>
				{ error && (
					<div className="sp-error" role="alert">
						{ errorMessage( error ) }
					</div>
				) }
			</div>
		);
	}

	return (
		<div className="sp-place">
			<PagePicker widget={ widget } onPlaced={ onPlaced } />
			<Shortcode widget={ widget } />
		</div>
	);
}
