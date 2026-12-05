<?php
/**
 * Page-cache and optimisation-plugin compatibility.
 *
 * 1. Keeps the snowfall script out of "delay JS", combine/minify and Cloudflare
 *    Rocket Loader, so the snow starts without waiting for a tap or scroll.
 * 2. Cached pages are built before the season starts, so the snow would only
 *    appear after the next cache clear. An hourly check purges the page cache
 *    the moment the season starts or ends.
 *
 * @package MarketUp_Snowfall
 */

defined( 'ABSPATH' ) || exit;

/**
 * Cache helper.
 */
class MKSNOW_Cache {

	const CRON  = 'mksnow_season_check';
	const STATE = 'mksnow_last_state';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( self::CRON, array( __CLASS__, 'season_check' ) );

		// WP Rocket.
		add_filter( 'rocket_delay_js_exclusions', array( __CLASS__, 'exclude_patterns' ) );
		add_filter( 'rocket_exclude_js', array( __CLASS__, 'exclude_paths' ) );
		add_filter( 'rocket_exclude_defer_js', array( __CLASS__, 'exclude_paths' ) );
		// LiteSpeed Cache.
		add_filter( 'litespeed_optm_js_defer_exc', array( __CLASS__, 'exclude_patterns' ) );
		add_filter( 'litespeed_optimize_js_excludes', array( __CLASS__, 'exclude_patterns' ) );
		// Autoptimize.
		add_filter( 'autoptimize_filter_js_exclude', array( __CLASS__, 'autoptimize_exclude' ) );

		// The schedule changed, so cached pages may now be wrong.
		add_action( 'update_option_' . MKSNOW_Settings::OPTION, array( __CLASS__, 'settings_saved' ) );
		add_action( 'add_option_' . MKSNOW_Settings::OPTION, array( __CLASS__, 'settings_saved' ) );

		// Self-heal the cron event if it went missing (e.g. after a migration).
		add_action(
			'admin_init',
			function () {
				if ( ! wp_next_scheduled( self::CRON ) ) {
					wp_schedule_event( time() + 300, 'hourly', self::CRON );
				}
			}
		);
	}

	/**
	 * Delay-JS style exclusions (substring / regex patterns).
	 *
	 * @param mixed $list Existing list.
	 * @return array
	 */
	public static function exclude_patterns( $list ) {
		$list   = is_array( $list ) ? $list : array();
		$list[] = 'marketup-snowfall';
		$list[] = 'mksnowConfig';
		return $list;
	}

	/**
	 * Path exclusions (WP Rocket minify / defer).
	 *
	 * @param mixed $list Existing list.
	 * @return array
	 */
	public static function exclude_paths( $list ) {
		$list   = is_array( $list ) ? $list : array();
		$list[] = wp_make_link_relative( MKSNOW_URL ) . '(.*).js';
		return $list;
	}

	/**
	 * Autoptimize keeps a comma separated string.
	 *
	 * @param string $list Existing list.
	 * @return string
	 */
	public static function autoptimize_exclude( $list ) {
		return trim( (string) $list . ', marketup-snowfall, mksnowConfig', ', ' );
	}

	/**
	 * Hourly: did the season start or end? Then purge the page cache once.
	 */
	public static function season_check() {
		$now  = MKSNOW_Settings::is_active() ? 'on' : 'off';
		$last = get_option( self::STATE, '' );
		if ( $now !== $last ) {
			update_option( self::STATE, $now, false );
			if ( '' !== $last ) {
				self::purge_all();
			}
		}
	}

	/**
	 * Settings saved.
	 */
	public static function settings_saved() {
		update_option( self::STATE, MKSNOW_Settings::is_active() ? 'on' : 'off', false );
		self::purge_all();
	}

	/**
	 * Purge whatever page cache is installed. Every call is guarded, so a
	 * missing plugin is simply skipped.
	 */
	public static function purge_all() {
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'rocket_clean_minify' ) ) {
			rocket_clean_minify( 'js' );
		}
		do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Calls that plugin's own purge hook.
		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}
		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}
		if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
			sg_cachepress_purge_cache();
		}
		if ( class_exists( '\FlyingPress\Purge' ) && method_exists( '\FlyingPress\Purge', 'purge_everything' ) ) {
			\FlyingPress\Purge::purge_everything();
		}
		do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Calls that plugin's own purge hook.
		do_action( 'rt_nginx_helper_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Calls that plugin's own purge hook.
		do_action( 'mksnow_purge_cache' );
	}

	/**
	 * Activation: schedule the check and show the effect straight away if in season.
	 */
	public static function activate() {
		if ( ! wp_next_scheduled( self::CRON ) ) {
			wp_schedule_event( time() + 300, 'hourly', self::CRON );
		}
		update_option( self::STATE, MKSNOW_Settings::is_active() ? 'on' : 'off', false );
		if ( MKSNOW_Settings::is_active() ) {
			self::purge_all();
		}
	}

	/**
	 * Deactivation: stop the check and remove the snow from cached pages.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON );
		delete_option( self::STATE );
		self::purge_all();
	}
}
