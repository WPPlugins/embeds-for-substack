/**
 * Supascribe admin screens.
 *
 * - Copy shortcodes.
 * - Confirm before disconnecting.
 * - When the admin comes back to this tab (for example after upgrading or
 *   publishing a widget on supascribe.com), re-check status and reload if
 *   the plan or any widget's live state changed.
 */
( function () {
	'use strict';

	const config = window.supascribeAdmin || {};
	const i18n = config.i18n || {};

	document.addEventListener( 'click', function ( event ) {
		const button = event.target.closest( '.supascribe-copy' );
		if ( ! button ) {
			return;
		}
		const text = button.getAttribute( 'data-copy' ) || '';
		const done = function () {
			const original = button.innerHTML;
			button.textContent = i18n.copied || 'Copied';
			window.setTimeout( function () {
				button.innerHTML = original;
			}, 1500 );
		};
		if ( window.navigator.clipboard && window.isSecureContext ) {
			window.navigator.clipboard.writeText( text ).then( done );
		} else {
			const field = document.createElement( 'textarea' );
			field.value = text;
			document.body.appendChild( field );
			field.select();
			document.execCommand( 'copy' );
			document.body.removeChild( field );
			done();
		}
	} );

	document.addEventListener( 'submit', function ( event ) {
		if ( event.target.matches( '[data-supascribe-disconnect]' ) ) {
			// eslint-disable-next-line no-alert
			if ( ! window.confirm( i18n.confirmDisconnect || 'Disconnect?' ) ) {
				event.preventDefault();
			}
		}
	} );

	if ( ! config.connected || ! window.wp || ! window.wp.apiFetch ) {
		return;
	}

	let lastCheck = Date.now();
	let checking = false;

	function recheck() {
		if ( checking || document.visibilityState !== 'visible' ) {
			return;
		}
		if ( Date.now() - lastCheck < 5000 ) {
			return;
		}
		checking = true;
		lastCheck = Date.now();
		window.wp
			.apiFetch( { path: '/supascribe/v1/status?refresh=1' } )
			.then( function ( status ) {
				if (
					status &&
					status.fingerprint &&
					status.fingerprint !== config.fingerprint
				) {
					window.location.reload();
				}
			} )
			.catch( function () {} )
			.then( function () {
				checking = false;
			} );
	}

	document.addEventListener( 'visibilitychange', recheck );
	window.addEventListener( 'focus', recheck );
} )();
