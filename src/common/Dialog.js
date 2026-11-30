/**
 * Minimal accessible dialog (centered, or a drawer from the right).
 */
import { __ } from '@wordpress/i18n';
import { useEffect, useRef } from '@wordpress/element';
import { Icon } from './icons';

export default function Dialog( { title, onClose, children, drawer, wide } ) {
	const panel = useRef();

	useEffect( () => {
		const doc = panel.current ? panel.current.ownerDocument : document;
		const previous = doc.activeElement;
		const onKey = ( e ) => {
			if ( e.key === 'Escape' ) {
				onClose();
			}
		};
		document.addEventListener( 'keydown', onKey );
		document.body.classList.add( 'sp-dialog-open' );
		const first =
			panel.current &&
			panel.current.querySelector(
				'input, select, textarea, button:not(.sp-dialog__close)'
			);
		if ( first ) {
			first.focus();
		}
		return () => {
			document.removeEventListener( 'keydown', onKey );
			document.body.classList.remove( 'sp-dialog-open' );
			if ( previous && previous.focus ) {
				previous.focus();
			}
		};
		// Mount-only: onClose is read when Escape is pressed.
		// eslint-disable-next-line react-hooks/exhaustive-deps
	}, [] );

	return (
		<div className={ 'sp-dialog' + ( drawer ? ' sp-dialog--drawer' : '' ) }>
			<div
				className="sp-dialog__backdrop"
				onClick={ onClose }
				aria-hidden="true"
			/>
			<div
				className={ 'sp-dialog__panel' + ( wide ? ' is-wide' : '' ) }
				role="dialog"
				aria-modal="true"
				aria-label={ title }
				ref={ panel }
			>
				<div className="sp-dialog__head">
					<h2>{ title }</h2>
					<button
						type="button"
						className="sp-dialog__close supascribe-btn supascribe-btn--sm supascribe-btn--ghost"
						onClick={ onClose }
						aria-label={ __( 'Close', 'embeds-for-substack' ) }
					>
						<Icon name="close" />
					</button>
				</div>
				<div className="sp-dialog__body">{ children }</div>
			</div>
		</div>
	);
}
