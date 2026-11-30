/**
 * Small line icons used by the admin app and blocks (match the PHP icons).
 */
const PATHS = {
	subscribe: (
		<>
			<rect x="3" y="5" width="18" height="14" rx="2.5" />
			<path d="m3.5 7.5 8.5 6 8.5-6" />
		</>
	),
	feed: (
		<>
			<rect x="3" y="4" width="18" height="16" rx="2.5" />
			<path d="M7 9h10M7 13h7M7 17h4" />
		</>
	),
	popup: (
		<>
			<rect x="3" y="4" width="18" height="16" rx="2.5" />
			<rect x="7.5" y="8.5" width="9" height="7" rx="1.5" />
		</>
	),
	page: (
		<>
			<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" />
			<path d="M14 3v5h5M9 13h6M9 17h4" />
		</>
	),
	plus: <path d="M12 5v14M5 12h14" />,
	check: <path d="m5 12.5 4.5 4.5L19 7.5" />,
	arrow: <path d="M5 12h14M13 6l6 6-6 6" />,
	back: <path d="M19 12H5M11 6l-6 6 6 6" />,
	close: <path d="M6 6l12 12M18 6 6 18" />,
	copy: (
		<>
			<rect x="9" y="9" width="11" height="11" rx="2" />
			<path d="M5 15V6a2 2 0 0 1 2-2h8" />
		</>
	),
	external: (
		<>
			<path d="M14 4h6v6M20 4l-9 9" />
			<path d="M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4" />
		</>
	),
	search: (
		<>
			<circle cx="11" cy="11" r="6.5" />
			<path d="m20 20-4.2-4.2" />
		</>
	),
	edit: (
		<>
			<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16z" />
			<path d="m13.5 6.5 4 4" />
		</>
	),
	globe: (
		<>
			<circle cx="12" cy="12" r="8.5" />
			<path d="M3.5 12h17M12 3.5c2.5 2.6 3.5 5.4 3.5 8.5s-1 5.9-3.5 8.5c-2.5-2.6-3.5-5.4-3.5-8.5s1-5.9 3.5-8.5z" />
		</>
	),
};

export function Icon( { name } ) {
	return (
		<svg
			viewBox="0 0 24 24"
			fill="none"
			stroke="currentColor"
			strokeWidth="1.8"
			strokeLinecap="round"
			strokeLinejoin="round"
			aria-hidden="true"
			focusable="false"
			className="sp-icon"
		>
			{ PATHS[ name ] || null }
		</svg>
	);
}

export function TypeTile( { type } ) {
	return (
		<span className={ 'supascribe-type supascribe-type--' + type }>
			<Icon name={ type } />
		</span>
	);
}
