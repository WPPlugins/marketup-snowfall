<?php
/**
 * Plugin Name:       MarketUp Snowfall
 * Description:       Light festive snowfall with an optional Christmas music button, plus Christmas-only content (e.g. a festive hero) by CSS class. Turns itself on and off by date, stays out of the way of clicks and works with page-cache and optimisation plugins.
 * Version:           1.5.0
 * Author:            MarketUp Media
 * Author URI:        https://marketup.gr
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       marketup-snowfall
 * Requires at least: 5.8
 * Requires PHP:      7.4
 *
 * @package MarketUp_Snowfall
 */

defined( 'ABSPATH' ) || exit;

define( 'MKSNOW_VERSION', '1.5.0' );
define( 'MKSNOW_FILE', __FILE__ );
define( 'MKSNOW_PATH', plugin_dir_path( __FILE__ ) );
define( 'MKSNOW_URL', plugin_dir_url( __FILE__ ) );

require_once MKSNOW_PATH . 'includes/class-mksnow-settings.php';
require_once MKSNOW_PATH . 'includes/class-mksnow-cache.php';
require_once MKSNOW_PATH . 'includes/class-mksnow-frontend.php';
require_once MKSNOW_PATH . 'includes/class-mksnow-seasonal.php';

if ( is_admin() ) {
	require_once MKSNOW_PATH . 'includes/class-mksnow-admin.php';
	MKSNOW_Admin::init();
}

MKSNOW_Frontend::init();
MKSNOW_Seasonal::init();
MKSNOW_Cache::init();

register_activation_hook( MKSNOW_FILE, array( 'MKSNOW_Cache', 'activate' ) );
register_deactivation_hook( MKSNOW_FILE, array( 'MKSNOW_Cache', 'deactivate' ) );
