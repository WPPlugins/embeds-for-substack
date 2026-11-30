/**
 * Calls to the plugin's own REST routes (tokens never reach the browser).
 */
import apiFetch from '@wordpress/api-fetch';
import { fetchWidgets } from '../blocks/shared/data';

export function createWidget( { type, newsletter = '', name = '' } ) {
	return apiFetch( {
		path: '/supascribe/v1/widgets/create',
		method: 'POST',
		data: { type, newsletter, name },
	} ).then( ( res ) => fetchWidgets( true ).then( () => res.widget ) );
}

export function updateWidget( id, fields, name = '' ) {
	return apiFetch( {
		path: '/supascribe/v1/widgets/' + encodeURIComponent( id ) + '/edit',
		method: 'POST',
		data: { fields, name },
	} ).then( ( res ) => fetchWidgets( true ).then( () => res.widget ) );
}

export function placeWidget( widget, postId, title = '' ) {
	return apiFetch( {
		path: '/supascribe/v1/place',
		method: 'POST',
		data: { widget, post_id: postId || 0, title },
	} );
}

export function setSitewidePopup( widget, showOn = 'everywhere' ) {
	return apiFetch( {
		path: '/supascribe/v1/sitewide-popup',
		method: 'POST',
		data: { widget, show_on: showOn },
	} );
}

/**
 * Recent or matching posts and pages for the page picker.
 *
 * @param {string} search Search text.
 * @return {Promise<Array>} Items with id, title, subtype.
 */
export function searchContent( search ) {
	const query = new URLSearchParams( {
		type: 'post',
		subtype: 'page,post',
		per_page: '8',
	} );
	if ( search ) {
		query.set( 'search', search );
	}
	return apiFetch( { path: '/wp/v2/search?' + query.toString() } );
}

/**
 * Human error text from an apiFetch rejection.
 *
 * @param {Object} error Error.
 * @return {string} Message.
 */
export function errorMessage( error ) {
	if ( error && error.message ) {
		return error.message;
	}
	return 'Something went wrong. Please try again.';
}
