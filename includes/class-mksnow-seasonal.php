<?php
/**
 * Seasonal content: show or hide any element by CSS class, following the
 * same dates as the snow.
 *
 *   snowfall-christmas  – only shown during the season
 *   snowfall-normal     – only shown outside the season
 *
 * Elementor elements are removed on the server (their images are never
 * loaded). Anything else with the class (blocks, theme markup) is hidden
 * with CSS.
 *
 * @package MarketUp_Snowfall
 */

defined( 'ABSPATH' ) || exit;

/**
 * Seasonal content.
 */
class MKSNOW_Seasonal {

	const IN_SEASON  = 'snowfall-christmas';
	const OFF_SEASON = 'snowfall-normal';

	/**
	 * Cached state for this request.
	 *
	 * @var bool|null
	 */
	private static $on = null;

	/**
	 * Hooks.
	 */
	public static function init() {
		foreach ( array( 'container', 'section', 'column', 'widget' ) as $type ) {
			add_filter( "elementor/frontend/{$type}/should_render", array( __CLASS__, 'elementor_should_render' ), 10, 2 );
		}
		// Never let Elementor's element cache keep the wrong version.
		add_filter( 'elementor/element/is_dynamic_content', array( __CLASS__, 'elementor_is_dynamic' ), 10, 2 );
		add_action( 'wp_head', array( __CLASS__, 'print_css' ), 5 );
	}

	/**
	 * Is it the season right now (or an admin preview)?
	 *
	 * @return bool
	 */
	public static function is_on() {
		if ( null === self::$on ) {
			self::$on = MKSNOW_Frontend::is_preview() || MKSNOW_Settings::is_active();
		}
		return self::$on;
	}

	/**
	 * The class that must be hidden right now.
	 *
	 * @return string
	 */
	private static function hidden_class() {
		return self::is_on() ? self::OFF_SEASON : self::IN_SEASON;
	}

	/**
	 * Inside the Elementor editor everything stays visible, so both versions can be edited.
	 *
	 * @return bool
	 */
	private static function is_elementor_editor() {
		if ( ! class_exists( '\Elementor\Plugin' ) || empty( \Elementor\Plugin::$instance ) ) {
			return false;
		}
		$el = \Elementor\Plugin::$instance;
		return ( isset( $el->editor ) && $el->editor->is_edit_mode() ) || ( isset( $el->preview ) && $el->preview->is_preview_mode() );
	}

	/**
	 * Classes set on an Elementor element (Advanced → CSS Classes).
	 *
	 * @param object $element Elementor element.
	 * @return array
	 */
	private static function element_classes( $element ) {
		if ( ! is_object( $element ) || ! method_exists( $element, 'get_settings' ) ) {
			return array();
		}
		$key = 'widget' === $element->get_type() ? '_css_classes' : 'css_classes';
		$raw = $element->get_settings( $key );
		return is_string( $raw ) ? preg_split( '/\s+/', trim( $raw ) ) : array();
	}

	/**
	 * Elementor: skip elements that belong to the other season.
	 *
	 * @param bool   $should_render Current decision.
	 * @param object $element       Elementor element.
	 * @return bool
	 */
	public static function elementor_should_render( $should_render, $element ) {
		if ( ! $should_render || self::is_elementor_editor() ) {
			return $should_render;
		}
		return ! in_array( self::hidden_class(), self::element_classes( $element ), true );
	}

	/**
	 * Elementor: seasonal elements must not be served from the element cache.
	 *
	 * @param bool  $is_dynamic Current value.
	 * @param array $raw_data   Element data.
	 * @return bool
	 */
	public static function elementor_is_dynamic( $is_dynamic, $raw_data ) {
		if ( $is_dynamic || empty( $raw_data['settings'] ) ) {
			return $is_dynamic;
		}
		$classes = ( $raw_data['settings']['css_classes'] ?? '' ) . ' ' . ( $raw_data['settings']['_css_classes'] ?? '' );
		return false !== strpos( $classes, self::IN_SEASON ) || false !== strpos( $classes, self::OFF_SEASON );
	}

	/**
	 * CSS fallback for content that is not built with Elementor.
	 */
	public static function print_css() {
		if ( self::is_elementor_editor() ) {
			return;
		}
		printf( '<style id="mksnow-seasonal">.%s{display:none!important}</style>' . "\n", esc_html( self::hidden_class() ) );
	}
}
