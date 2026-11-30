/**
 * Default @wordpress/scripts config (blocks from block.json) plus the admin app.
 */
const path = require( 'path' );
const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );

module.exports = {
	...defaultConfig,
	entry: {
		...( typeof defaultConfig.entry === 'function' ? defaultConfig.entry() : defaultConfig.entry ),
		'admin/index': path.resolve( __dirname, 'src/admin/index.js' ),
	},
};
