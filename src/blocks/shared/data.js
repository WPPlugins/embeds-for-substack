/**
 * Shared widget data for all Supascribe blocks in the editor.
 *
 * One request serves every block on the page. When the author comes back
 * to the editor tab (say, after creating a widget on supascribe.com), the
 * list refreshes on its own.
 */
import apiFetch from '@wordpress/api-fetch';
import { useCallback, useEffect, useState } from '@wordpress/element';

let cache = null;
let inflight = null;
let lastFetch = 0;
const listeners = new Set();

export function fetchWidgets( refresh = false ) {
	if ( ! refresh && cache ) {
		return Promise.resolve( cache );
	}
	if ( inflight ) {
		return inflight;
	}
	lastFetch = Date.now();
	inflight = apiFetch( {
		path: '/supascribe/v1/widgets' + ( refresh ? '?refresh=1' : '' ),
	} )
		.then( ( data ) => {
			cache = data;
			inflight = null;
			listeners.forEach( ( listener ) => listener( data ) );
			return data;
		} )
		.catch( ( error ) => {
			inflight = null;
			throw error;
		} );
	return inflight;
}

let focusBound = false;
function bindFocusRefresh() {
	if ( focusBound || typeof window === 'undefined' ) {
		return;
	}
	focusBound = true;
	window.addEventListener( 'focus', () => {
		if ( listeners.size && Date.now() - lastFetch > 15000 ) {
			fetchWidgets( true ).catch( () => {} );
		}
	} );
}

export function useSupascribe() {
	const [ data, setData ] = useState( cache );
	const [ error, setError ] = useState( null );
	const [ loading, setLoading ] = useState( ! cache );

	useEffect( () => {
		bindFocusRefresh();
		listeners.add( setData );
		if ( ! cache ) {
			fetchWidgets()
				.then( setData )
				.catch( setError )
				.finally( () => setLoading( false ) );
		}
		return () => listeners.delete( setData );
	}, [] );

	const refresh = useCallback( () => {
		setLoading( true );
		setError( null );
		return fetchWidgets( true )
			.catch( setError )
			.finally( () => setLoading( false ) );
	}, [] );

	return { data, error, loading, refresh };
}

/**
 * Widgets of one type, live ones first.
 *
 * @param {Object} data Response from /supascribe/v1/widgets.
 * @param {string} type subscribe|feed|popup.
 * @return {Array} Widgets.
 */
export function widgetsOfType( data, type ) {
	const list = ( data && data.widgets ) || [];
	return list
		.filter( ( w ) => w.type === type )
		.sort( ( a, b ) => Number( b.live ) - Number( a.live ) );
}

export function findWidget( data, id ) {
	const list = ( data && data.widgets ) || [];
	return list.find( ( w ) => w.gid === id || w.id === id ) || null;
}
