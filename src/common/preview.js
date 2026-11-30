/**
 * Live widget preview: the real widget, rendered by the real Supascribe
 * loader in a sandboxed frame. Analytics beacons are disabled so previews
 * never count as views, and the sandbox blocks form submission.
 */
import { SandBox } from '@wordpress/components';

/**
 * Preview markup for a widget payload.
 *
 * @param {string} userId  Account id.
 * @param {Object} widget  Widget (gid, type).
 * @param {Object} payload Widget payload (settings, theme).
 * @param {string} align   'center' or 'right', or empty for left.
 * @return {string} HTML.
 */
export function previewHtml( userId, widget, payload, align = '' ) {
	const config = {
		userId,
		embeds: {
			[ widget.gid ]: {
				...payload,
				id: widget.gid,
				type: widget.type,
				preview: true,
			},
		},
	};
	const json = JSON.stringify( config ).replace( /</g, '\\u003c' );
	const gid = String( widget.gid ).replace( /[^A-Za-z0-9_-]/g, '' );
	const type = String( widget.type ).replace( /[^a-z]/g, '' );
	const alignCss = { center: 'center', right: 'flex-end' }[ align ];
	return (
		( alignCss
			? '<style>[data-supascribe-embed-id]{display:flex;flex-direction:column;align-items:' +
			  alignCss +
			  '}</style>'
			: '' ) +
		'<script>try{navigator.sendBeacon=function(){return true;};}catch(e){}' +
		'window.__SUPASCRIBE_DATA=' +
		json +
		';</script>' +
		'<div data-supascribe-isolate data-supascribe-embed-id="' +
		gid +
		'" data-supascribe-' +
		type +
		'></div>'
	);
}

/**
 * @param {Object}  props
 * @param {Object}  props.data      Response from /supascribe/v1/widgets.
 * @param {Object}  props.widget    Widget.
 * @param {Object}  [props.payload] Payload override (unsaved quick edits).
 * @param {string}  [props.align]   'center' or 'right' to line up a subscribe form.
 * @param {boolean} [props.shield]  Cover the frame so clicks go to the block.
 */
export function WidgetPreview( {
	data,
	widget,
	payload,
	align = '',
	shield = true,
} ) {
	const body = payload || ( widget && widget.preview );
	if ( ! widget || ! body || ! data || ! data.previewLoader ) {
		return null;
	}
	return (
		<div className="supascribe-preview">
			<SandBox
				html={ previewHtml( data.userId, widget, body, align ) }
				scripts={ [ data.previewLoader ] }
				title={ widget.name }
				type="supascribe-preview"
			/>
			{ shield && <div className="supascribe-preview__shield" /> }
		</div>
	);
}
