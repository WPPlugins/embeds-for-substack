<?php
/**
 * Plugin Name:       Embeds for Substack: Subscribe Form, Feed & Popup by Supascribe
 * Plugin URI:        https://supascribe.com/docs/embed-substack-on-wordpress
 * Description:       Embed your Substack subscribe form, post feed and popup on WordPress. Native blocks that match your site, connected in one click.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Supascribe
 * Author URI:        https://supascribe.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       embeds-for-substack
 *
 * @package Supascribe
 */

defined( 'ABSPATH' ) || exit;

define( 'SUPASCRIBE_VERSION', '1.0.0' );
define( 'SUPASCRIBE_FILE', __FILE__ );
define( 'SUPASCRIBE_DIR', plugin_dir_path( __FILE__ ) );
define( 'SUPASCRIBE_URL', plugin_dir_url( __FILE__ ) );

require_once SUPASCRIBE_DIR . 'includes/class-supascribe-plugin.php';
require_once SUPASCRIBE_DIR . 'includes/class-supascribe-api.php';
require_once SUPASCRIBE_DIR . 'includes/class-supascribe-connection.php';
require_once SUPASCRIBE_DIR . 'includes/class-supascribe-settings.php';
require_once SUPASCRIBE_DIR . 'includes/class-supascribe-render.php';
require_once SUPASCRIBE_DIR . 'includes/class-supascribe-blocks.php';
require_once SUPASCRIBE_DIR . 'includes/class-supascribe-shortcodes.php';
require_once SUPASCRIBE_DIR . 'includes/class-supascribe-rest.php';
require_once SUPASCRIBE_DIR . 'includes/class-supascribe-admin.php';
require_once SUPASCRIBE_DIR . 'includes/class-supascribe-onboarding.php';

register_activation_hook( __FILE__, array( 'Supascribe_Plugin', 'activate' ) );

add_action( 'plugins_loaded', array( 'Supascribe_Plugin', 'instance' ) );
