/**
 * Overview screen actions: New widget, Quick edit and Add to page open
 * dialogs on top of the server-rendered list. The list reloads after a change.
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useState } from '@wordpress/element';

import { useSupascribe } from '../blocks/shared/data';
import CreateWidget from '../common/CreateWidget';
import PlaceWidget from '../common/PlaceWidget';
import QuickEdit from '../common/QuickEdit';
import Dialog from '../common/Dialog';
import { Icon } from '../common/icons';

export default function Overview() {
	const { data } = useSupascribe();
	const [ action, setAction ] = useState( null );
	const [ changed, setChanged ] = useState( false );

	useEffect( () => {
		const onClick = ( e ) => {
			const el = e.target.closest( '[data-supascribe-action]' );
			if ( ! el ) {
				return;
			}
			e.preventDefault();
			setChanged( false );
			setAction( {
				kind: el.getAttribute( 'data-supascribe-action' ),
				id: el.getAttribute( 'data-widget' ) || '',
			} );
		};
		document.addEventListener( 'click', onClick );
		return () => document.removeEventListener( 'click', onClick );
	}, [] );

	if ( ! action ) {
		return null;
	}

	const close = () => {
		setAction( null );
		if ( changed ) {
			window.location.reload();
		}
	};
	const widgets = ( data && data.widgets ) || [];
	const widget = widgets.find(
		( w ) => w.gid === action.id || w.id === action.id
	);

	if ( ! data ) {
		return (
			<Dialog
				title={ __( 'Loading…', 'embeds-for-substack' ) }
				onClose={ close }
			>
				<div className="sp-loading">
					{ __( 'Loading your widgets…', 'embeds-for-substack' ) }
				</div>
			</Dialog>
		);
	}

	if ( action.kind === 'edit' && widget ) {
		return (
			<Dialog title={ widget.name } onClose={ close } drawer wide>
				<QuickEdit
					data={ data }
					widget={ widget }
					onSaved={ () => setChanged( true ) }
				/>
			</Dialog>
		);
	}

	if ( action.kind === 'place' && widget ) {
		return (
			<Dialog
				title={ __( 'Add to your site', 'embeds-for-substack' ) }
				onClose={ close }
			>
				<PlaceWidget
					widget={ widget }
					canSitewide
					onDone={ ( kind, res ) => {
						if ( kind === 'page' && res && res.editUrl ) {
							window.location.assign( res.editUrl );
						} else {
							window.location.reload();
						}
					} }
				/>
			</Dialog>
		);
	}

	if ( action.kind === 'create' ) {
		if ( action.created ) {
			return (
				<Dialog
					title={ __( 'Your widget is live', 'embeds-for-substack' ) }
					onClose={ close }
				>
					<p className="sp-success">
						<Icon name="check" />{ ' ' }
						{ __(
							'Created and published. Now put it on your site:',
							'embeds-for-substack'
						) }
					</p>
					<PlaceWidget
						widget={ action.created }
						canSitewide
						onDone={ ( kind, res ) => {
							if ( kind === 'page' && res && res.editUrl ) {
								window.location.assign( res.editUrl );
							} else {
								window.location.reload();
							}
						} }
					/>
				</Dialog>
			);
		}
		return (
			<Dialog
				title={ __( 'New widget', 'embeds-for-substack' ) }
				onClose={ close }
			>
				<CreateWidget
					data={ data }
					onCreated={ ( w ) => {
						setChanged( true );
						setAction( { kind: 'create', created: w } );
					} }
					onCancel={ close }
				/>
			</Dialog>
		);
	}

	return null;
}
