/**
 * Admin app for the Supascribe screens.
 */
import { createRoot, render } from '@wordpress/element';
import domReady from '@wordpress/dom-ready';

import Onboarding from './Onboarding';
import Overview from './Overview';
import '../common/common.scss';

function mount( el, app ) {
	if ( createRoot ) {
		createRoot( el ).render( app );
	} else {
		render( app, el );
	}
}

domReady( () => {
	const onboarding = document.getElementById( 'supascribe-onboarding' );
	if ( onboarding ) {
		mount(
			onboarding,
			<Onboarding
				doneUrl={ onboarding.getAttribute( 'data-done-url' ) }
			/>
		);
	}
	const overview = document.getElementById( 'supascribe-overview-app' );
	if ( overview ) {
		mount( overview, <Overview /> );
	}
} );
