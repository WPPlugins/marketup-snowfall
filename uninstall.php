<?php
/**
 * Uninstall: remove the plugin's options.
 *
 * @package MarketUp_Snowfall
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'mksnow_settings' );
delete_option( 'mksnow_last_state' );
wp_clear_scheduled_hook( 'mksnow_season_check' );
