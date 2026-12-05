<?php
/**
 * Settings storage, defaults, sanitising and the "is it snowing today?" rule.
 *
 * @package MarketUp_Snowfall
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings helper.
 */
class MKSNOW_Settings {

	const OPTION = 'mksnow_settings';

	/**
	 * Default settings. Chosen so the plugin can be activated on many sites
	 * through MainWP without visiting each settings page.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'       => 1,
			'schedule'      => 'dates',  // dates | always.
			'start'         => '12-01',  // MM-DD.
			'end'           => '01-07',  // MM-DD, may be earlier than start (wraps over new year).
			'style'         => 'mixed',  // dots | crystals | mixed.
			'flakes'        => 110,
			'flakes_mobile' => 45,
			'size'          => 'medium', // small | medium | large.
			'speed'         => 'normal', // slow | normal | fast.
			'wind'          => 'light',  // none | light | medium | strong.
			'color'         => '#ffffff',
			'outline'       => 1,        // Soft shadow so white flakes show on light pages.
			'opacity'       => 90,
			'show_mobile'   => 1,
			'snow_toggle'   => 1,        // Stop/start snow button (WCAG 2.2.2).
			'hide_woo'      => 1,        // No snow on cart / checkout / my account.
			'exclude_ids'   => '',
			'music'         => 1,
			'autoplay'      => 0,        // Start music on the visitor's first click/tap.
			'music_source'  => 'builtin', // builtin | custom.
			'song'          => 'all',    // all | jingle | wish | deck | silent | wenceslas.
			'music_urls'    => '',       // One MP3 URL per line.
			'volume'        => 35,
			'position'      => 'bottom-left', // bottom-left | bottom-right.
			'offset'        => 16,
		);
	}

	/**
	 * Built-in songs (all public domain). Keys match SONGS in snowfall.js.
	 *
	 * @return array
	 */
	public static function songs() {
		return array(
			'jingle'    => __( 'Jingle Bells', 'marketup-snowfall' ),
			'wish'      => __( 'We Wish You a Merry Christmas', 'marketup-snowfall' ),
			'deck'      => __( 'Deck the Halls', 'marketup-snowfall' ),
			'silent'    => __( 'Silent Night', 'marketup-snowfall' ),
			'wenceslas' => __( 'Good King Wenceslas', 'marketup-snowfall' ),
		);
	}

	/**
	 * Saved settings merged over defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();
		if ( empty( $saved['music_urls'] ) && ! empty( $saved['music_url'] ) ) {
			$saved['music_urls'] = $saved['music_url']; // 1.0.0 stored a single URL.
		}
		unset( $saved['music_url'] );
		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Is today inside the schedule (site timezone)?
	 *
	 * @param array|null $s Settings.
	 * @return bool
	 */
	public static function in_season( $s = null ) {
		$s = $s ? $s : self::get();
		if ( 'always' === $s['schedule'] ) {
			return true;
		}
		$today = wp_date( 'm-d' );
		if ( $s['start'] <= $s['end'] ) {
			return $today >= $s['start'] && $today <= $s['end'];
		}
		return $today >= $s['start'] || $today <= $s['end'];
	}

	/**
	 * Should the site show the effect right now (ignoring preview)?
	 *
	 * @return bool
	 */
	public static function is_active() {
		$s = self::get();
		return ! empty( $s['enabled'] ) && self::in_season( $s );
	}

	/**
	 * Sanitise a submitted settings array.
	 *
	 * @param mixed $in Raw input.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$d   = self::defaults();
		$in  = is_array( $in ) ? $in : array();
		$out = array();

		foreach ( array( 'enabled', 'outline', 'show_mobile', 'snow_toggle', 'hide_woo', 'music', 'autoplay' ) as $k ) {
			$out[ $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}

		$choices = array(
			'schedule'     => array( 'dates', 'always' ),
			'style'        => array( 'dots', 'crystals', 'mixed' ),
			'size'         => array( 'small', 'medium', 'large' ),
			'speed'        => array( 'slow', 'normal', 'fast' ),
			'wind'         => array( 'none', 'light', 'medium', 'strong' ),
			'music_source' => array( 'builtin', 'custom' ),
			'song'         => array_merge( array( 'all' ), array_keys( self::songs() ) ),
			'position'     => array( 'bottom-left', 'bottom-right' ),
		);
		foreach ( $choices as $k => $allowed ) {
			$v         = isset( $in[ $k ] ) ? sanitize_key( $in[ $k ] ) : '';
			$out[ $k ] = in_array( $v, $allowed, true ) ? $v : $d[ $k ];
		}

		foreach ( array( 'start', 'end' ) as $k ) {
			$m         = isset( $in[ $k . '_month' ] ) ? absint( $in[ $k . '_month' ] ) : 0;
			$day       = isset( $in[ $k . '_day' ] ) ? absint( $in[ $k . '_day' ] ) : 0;
			// Already-sanitised value (WordPress runs this twice on the very first save).
			if ( ! $m && isset( $in[ $k ] ) && preg_match( '/^(\d{2})-(\d{2})$/', (string) $in[ $k ], $mm ) ) {
				$m   = (int) $mm[1];
				$day = (int) $mm[2];
			}
			$out[ $k ] = ( $m >= 1 && $m <= 12 && $day >= 1 && $day <= 31 )
				? sprintf( '%02d-%02d', $m, min( $day, (int) gmdate( 't', gmmktime( 0, 0, 0, $m, 1, 2024 ) ) ) )
				: $d[ $k ];
		}

		$ranges = array(
			'flakes'        => array( 10, 400 ),
			'flakes_mobile' => array( 0, 200 ),
			'opacity'       => array( 20, 100 ),
			'volume'        => array( 1, 100 ),
			'offset'        => array( 0, 300 ),
		);
		foreach ( $ranges as $k => $r ) {
			$v         = isset( $in[ $k ] ) && '' !== $in[ $k ] ? (int) $in[ $k ] : $d[ $k ];
			$out[ $k ] = max( $r[0], min( $r[1], $v ) );
		}

		$color        = isset( $in['color'] ) ? sanitize_hex_color( $in['color'] ) : '';
		$out['color'] = $color ? $color : $d['color'];

		$raw = isset( $in['music_urls'] ) ? (string) $in['music_urls'] : '';
		if ( '' === trim( $raw ) && ! empty( $in['music_url'] ) ) {
			$raw = (string) $in['music_url']; // 1.0.0 stored a single URL.
		}
		$urls              = array_filter( array_map( 'esc_url_raw', array_map( 'trim', preg_split( '/[\r\n]+/', $raw ) ) ) );
		$out['music_urls'] = implode( "\n", array_slice( array_unique( $urls ), 0, 20 ) );
		if ( 'custom' === $out['music_source'] && '' === $out['music_urls'] ) {
			$out['music_source'] = 'builtin';
		}

		$ids                = isset( $in['exclude_ids'] ) ? preg_split( '/[\s,]+/', (string) $in['exclude_ids'] ) : array();
		$ids                = array_unique( array_filter( array_map( 'absint', $ids ) ) );
		$out['exclude_ids'] = implode( ', ', $ids );

		return $out;
	}
}
