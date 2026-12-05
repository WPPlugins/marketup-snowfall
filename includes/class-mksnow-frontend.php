<?php
/**
 * Front end: decides whether to load and passes the settings to the script.
 *
 * @package MarketUp_Snowfall
 */

defined( 'ABSPATH' ) || exit;

/**
 * Front-end loader.
 */
class MKSNOW_Frontend {

	const HANDLE = 'marketup-snowfall';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_filter( 'script_loader_tag', array( __CLASS__, 'script_tag' ), 10, 2 );
		add_filter( 'wp_inline_script_attributes', array( __CLASS__, 'inline_attributes' ) );
	}

	/**
	 * Admins can preview off-season with ?mksnow_preview=1.
	 *
	 * @return bool
	 */
	public static function is_preview() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only preview flag.
		return isset( $_GET['mksnow_preview'] ) && current_user_can( 'manage_options' );
	}

	/**
	 * Should this request load the effect?
	 *
	 * @param array $s Settings.
	 * @return bool
	 */
	public static function should_load( $s ) {
		if ( is_admin() || is_feed() || is_embed() || is_customize_preview() || wp_doing_ajax() ) {
			return false;
		}
		if ( ! self::is_preview() && ! MKSNOW_Settings::is_active() ) {
			return false;
		}
		if ( ! empty( $s['hide_woo'] ) && function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
			return false;
		}
		if ( '' !== $s['exclude_ids'] && is_singular() ) {
			$ids = array_map( 'absint', explode( ',', $s['exclude_ids'] ) );
			if ( in_array( (int) get_queried_object_id(), $ids, true ) ) {
				return false;
			}
		}
		return (bool) apply_filters( 'mksnow_should_load', true, $s );
	}

	/**
	 * Enqueue the script and its settings.
	 */
	public static function enqueue() {
		$s = MKSNOW_Settings::get();
		if ( ! self::should_load( $s ) ) {
			return;
		}

		$file = MKSNOW_PATH . 'assets/js/snowfall.js';
		wp_enqueue_script(
			self::HANDLE,
			MKSNOW_URL . 'assets/js/snowfall.js',
			array(),
			MKSNOW_VERSION . '.' . ( file_exists( $file ) ? filemtime( $file ) : 0 ),
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);

		$music = ! empty( $s['music'] );
		$cfg   = array(
			'style'       => $s['style'],
			'flakes'      => (int) $s['flakes'],
			'flakesMob'   => (int) $s['flakes_mobile'],
			'size'        => $s['size'],
			'speed'       => $s['speed'],
			'wind'        => $s['wind'],
			'color'       => $s['color'],
			'outline'     => (bool) $s['outline'],
			'opacity'     => (int) $s['opacity'] / 100,
			'showMobile'  => (bool) $s['show_mobile'],
			'snowToggle'  => (bool) $s['snow_toggle'],
			'music'       => $music,
			'autoplay'    => $music && ! empty( $s['autoplay'] ),
			'musicUrls'   => $music && 'custom' === $s['music_source'] ? array_values( array_filter( explode( "\n", $s['music_urls'] ) ) ) : array(),
			'songs'       => 'all' === $s['song'] ? array_keys( MKSNOW_Settings::songs() ) : array( $s['song'] ),
			'volume'      => (int) $s['volume'] / 100,
			'position'    => $s['position'],
			'offset'      => (int) $s['offset'],
			'i18n'        => array(
				'play'     => __( 'Play Christmas music', 'marketup-snowfall' ),
				'stop'     => __( 'Stop the music', 'marketup-snowfall' ),
				'snowOff'  => __( 'Stop the snow', 'marketup-snowfall' ),
				'snowOn'   => __( 'Let it snow', 'marketup-snowfall' ),
				'controls' => __( 'Christmas effects', 'marketup-snowfall' ),
			),
		);
		$cfg = apply_filters( 'mksnow_config', $cfg, $s );

		wp_add_inline_script( self::HANDLE, 'window.mksnowConfig=' . wp_json_encode( $cfg ) . ';', 'before' );
	}

	/**
	 * Keep the script out of Cloudflare Rocket Loader and other optimisers.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Handle.
	 * @return string
	 */
	public static function script_tag( $tag, $handle ) {
		if ( self::HANDLE !== $handle ) {
			return $tag;
		}
		return str_replace( ' src=', ' data-cfasync="false" data-no-optimize="1" data-no-minify="1" nowprocket src=', $tag );
	}

	/**
	 * Same for the inline settings tag.
	 *
	 * @param array $attrs Attributes.
	 * @return array
	 */
	public static function inline_attributes( $attrs ) {
		if ( isset( $attrs['id'] ) && 0 === strpos( $attrs['id'], self::HANDLE . '-js-' ) ) {
			$attrs['data-cfasync']     = 'false';
			$attrs['data-no-optimize'] = '1';
			$attrs['nowprocket']       = true;
		}
		return $attrs;
	}
}
