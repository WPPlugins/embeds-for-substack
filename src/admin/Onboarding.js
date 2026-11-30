/**
 * Setup step 2: get a widget on the site. Pick one you have or create one,
 * then add it to a page (lands in the editor) or switch a popup on.
 */
import { __ } from '@wordpress/i18n';
import { useState } from '@wordpress/element';

import { useSupascribe } from '../blocks/shared/data';
import CreateWidget from '../common/CreateWidget';
import PlaceWidget from '../common/PlaceWidget';
import { WidgetPreview } from '../common/preview';
import { Icon, TypeTile } from '../common/icons';
import { typeInfo } from '../common/labels';

export default function Onboarding( { doneUrl } ) {
	const { data, loading, error, refresh } = useSupascribe();
	const [ step, setStep ] = useState( 'choose' );
	const [ widget, setWidget ] = useState( null );

	if ( loading && ! data ) {
		return (
			<div className="sp-loading">
				{ __( 'Loading your widgets…', 'embeds-for-substack' ) }
			</div>
		);
	}
	if ( error && ! data ) {
		return (
			<div className="sp-error" role="alert">
				{ __(
					'Could not load your Supascribe widgets.',
					'embeds-for-substack'
				) }{ ' ' }
				<button type="button" className="sp-link" onClick={ refresh }>
					{ __( 'Try again', 'embeds-for-substack' ) }
				</button>
			</div>
		);
	}

	const widgets = ( data && data.widgets ) || [];
	const current =
		widget && ( widgets.find( ( w ) => w.gid === widget.gid ) || widget );
	const go = ( w ) => {
		setWidget( w );
		setStep( 'place' );
	};
	const finish = ( kind, res ) => {
		if ( kind === 'page' && res && res.editUrl ) {
			window.location.assign( res.editUrl );
		} else {
			window.location.assign( doneUrl );
		}
	};

	if ( step === 'place' && current ) {
		return (
			<div className="sp-onboarding">
				<button
					type="button"
					className="sp-back"
					onClick={ () => setStep( 'choose' ) }
				>
					<Icon name="back" />{ ' ' }
					{ __( 'Pick a different widget', 'embeds-for-substack' ) }
				</button>
				<h2 className="supascribe-wizard__title">
					{ __( 'Put it on your site', 'embeds-for-substack' ) }
				</h2>
				<div className="sp-selected">
					<TypeTile type={ current.type } />
					<span>
						<strong>{ current.name }</strong>
						<span className="sp-muted">
							{ typeInfo( current.type ).label } ·{ ' ' }
							{ current.newsletter }
						</span>
					</span>
					<span className="supascribe-pill is-success">
						{ __( 'Live', 'embeds-for-substack' ) }
					</span>
				</div>
				{ current.type !== 'popup' && (
					<div className="sp-onboarding__preview">
						<WidgetPreview data={ data } widget={ current } />
					</div>
				) }
				<PlaceWidget widget={ current } canSitewide onDone={ finish } />
			</div>
		);
	}

	if ( step === 'create' || ! widgets.length ) {
		return (
			<div className="sp-onboarding">
				{ widgets.length > 0 && (
					<button
						type="button"
						className="sp-back"
						onClick={ () => setStep( 'choose' ) }
					>
						<Icon name="back" />{ ' ' }
						{ __(
							'Use a widget I already have',
							'embeds-for-substack'
						) }
					</button>
				) }
				<h2 className="supascribe-wizard__title">
					{ widgets.length
						? __( 'Create a widget', 'embeds-for-substack' )
						: __(
								'Create your first widget',
								'embeds-for-substack'
						  ) }
				</h2>
				<p className="supascribe-wizard__lede">
					{ __(
						'Takes one click. You can tweak the text and colours after.',
						'embeds-for-substack'
					) }
				</p>
				<CreateWidget data={ data } onCreated={ go } />
			</div>
		);
	}

	return (
		<div className="sp-onboarding">
			<h2 className="supascribe-wizard__title">
				{ __( 'Add a widget to your site', 'embeds-for-substack' ) }
			</h2>
			<p className="supascribe-wizard__lede">
				{ __(
					'Pick one of your widgets, or create a new one.',
					'embeds-for-substack'
				) }
			</p>
			<div className="sp-cards">
				{ widgets.map( ( w ) => (
					<button
						key={ w.gid }
						type="button"
						className="sp-card"
						onClick={ () => go( w ) }
					>
						<TypeTile type={ w.type } />
						<span className="sp-card__text">
							<strong>{ w.name }</strong>
							<span>{ typeInfo( w.type ).label }</span>
						</span>
						{ w.live ? (
							<span className="supascribe-pill is-success">
								{ __( 'Live', 'embeds-for-substack' ) }
							</span>
						) : (
							<span className="supascribe-pill">
								{ __( 'Not published', 'embeds-for-substack' ) }
							</span>
						) }
						<span className="sp-card__go" aria-hidden="true">
							<Icon name="arrow" />
						</span>
					</button>
				) ) }
				{ data.canCreate && (
					<button
						type="button"
						className="sp-card sp-card--new"
						onClick={ () => setStep( 'create' ) }
					>
						<span className="supascribe-type">
							<Icon name="plus" />
						</span>
						<span className="sp-card__text">
							<strong>
								{ __(
									'Create a new widget',
									'embeds-for-substack'
								) }
							</strong>
							<span>
								{ __(
									'Subscribe form, post feed or popup',
									'embeds-for-substack'
								) }
							</span>
						</span>
						<span className="sp-card__go" aria-hidden="true">
							<Icon name="arrow" />
						</span>
					</button>
				) }
			</div>
		</div>
	);
}
