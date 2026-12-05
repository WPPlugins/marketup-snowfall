<?php
/**
 * Settings → Snowfall page.
 *
 * @package MarketUp_Snowfall
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin page.
 */
class MKSNOW_Admin {

	const PAGE = 'marketup-snowfall';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MKSNOW_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Menu entry.
	 */
	public static function menu() {
		add_options_page(
			__( 'MarketUp Snowfall', 'marketup-snowfall' ),
			__( 'MarketUp Snowfall', 'marketup-snowfall' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Register the option.
	 */
	public static function register() {
		register_setting(
			'mksnow',
			MKSNOW_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'MKSNOW_Settings', 'sanitize' ),
				'default'           => MKSNOW_Settings::defaults(),
			)
		);
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">' . esc_html__( 'Settings', 'marketup-snowfall' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Colour picker + media library on our page only.
	 *
	 * @param string $hook Screen hook.
	 */
	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'mksnow-admin', MKSNOW_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), MKSNOW_VERSION, true );
		wp_localize_script(
			'mksnow-admin',
			'mksnowAdmin',
			array(
				'pick'   => __( 'Choose a song', 'marketup-snowfall' ),
				'use'    => __( 'Use this song', 'marketup-snowfall' ),
				'remove' => __( 'Remove', 'marketup-snowfall' ),
			)
		);
		wp_add_inline_style(
			'wp-color-picker',
			'.mksnow-status{display:flex;gap:14px;align-items:center;background:#fff;border:1px solid #dcdcde;border-left:4px solid #FF6C33;padding:12px 16px;margin:16px 0;max-width:860px}
			.mksnow-status strong{font-size:14px}.mksnow-dot{width:10px;height:10px;border-radius:50%;background:#a7aaad;flex:none}
			.mksnow-dot.on{background:#00a32a;box-shadow:0 0 0 4px rgba(0,163,42,.15)}
			.mksnow-wrap h2{margin-top:28px;padding-top:12px;border-top:1px solid #dcdcde;max-width:860px}
			.mksnow-wrap .description{max-width:640px}.mksnow-inline{display:flex;gap:6px;align-items:center;flex-wrap:wrap}
			.mksnow-brand{color:#FA4601;font-weight:600}
			.mksnow-classes{max-width:640px;margin:10px 0 4px}.mksnow-classes code{font-size:13px}
			.mksnow-wrap ol,.mksnow-tips{max-width:680px}.mksnow-tips{list-style:disc;margin-left:20px}.mksnow-wrap td h3{margin:18px 0 6px;font-size:14px}'
		);
	}

	/**
	 * Human date for an MM-DD value, e.g. "1 December".
	 *
	 * @param string $md MM-DD.
	 * @return string
	 */
	private static function md_label( $md ) {
		list( $m, $d ) = array_map( 'intval', explode( '-', $md ) );
		return date_i18n( 'j F', gmmktime( 12, 0, 0, $m, $d, 2024 ) );
	}

	/**
	 * Month + day selects.
	 *
	 * @param string $key   start | end.
	 * @param string $value MM-DD.
	 */
	private static function date_field( $key, $value ) {
		list( $m, $d ) = array_map( 'intval', explode( '-', $value ) );
		$name          = MKSNOW_Settings::OPTION;
		echo '<span class="mksnow-inline">';
		printf( '<select name="%s[%s_day]" aria-label="%s">', esc_attr( $name ), esc_attr( $key ), esc_attr__( 'Day', 'marketup-snowfall' ) );
		for ( $i = 1; $i <= 31; $i++ ) {
			printf( '<option value="%1$d"%2$s>%1$d</option>', (int) $i, selected( $d, $i, false ) );
		}
		echo '</select>';
		printf( '<select name="%s[%s_month]" aria-label="%s">', esc_attr( $name ), esc_attr( $key ), esc_attr__( 'Month', 'marketup-snowfall' ) );
		for ( $i = 1; $i <= 12; $i++ ) {
			printf( '<option value="%d"%s>%s</option>', (int) $i, selected( $m, $i, false ), esc_html( date_i18n( 'F', gmmktime( 12, 0, 0, $i, 1, 2024 ) ) ) );
		}
		echo '</select></span>';
	}

	/**
	 * Select helper.
	 *
	 * @param string $key     Setting key.
	 * @param string $value   Current value.
	 * @param array  $options value => label.
	 */
	private static function select( $key, $value, $options ) {
		printf( '<select id="mksnow-%1$s" name="%2$s[%1$s]">', esc_attr( $key ), esc_attr( MKSNOW_Settings::OPTION ) );
		foreach ( $options as $v => $label ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $v ), selected( $value, $v, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	/**
	 * Checkbox helper.
	 *
	 * @param string $key   Setting key.
	 * @param int    $value Current value.
	 * @param string $label Label.
	 */
	private static function checkbox( $key, $value, $label ) {
		printf(
			'<label><input type="checkbox" id="mksnow-%1$s" name="%2$s[%1$s]" value="1"%3$s> %4$s</label>',
			esc_attr( $key ),
			esc_attr( MKSNOW_Settings::OPTION ),
			checked( 1, (int) $value, false ),
			esc_html( $label )
		);
	}

	/**
	 * Number helper.
	 *
	 * @param string $key   Setting key.
	 * @param int    $value Current value.
	 * @param int    $min   Min.
	 * @param int    $max   Max.
	 * @param string $unit  Unit after the field.
	 */
	private static function number( $key, $value, $min, $max, $unit = '' ) {
		printf(
			'<input type="number" class="small-text" id="mksnow-%1$s" name="%2$s[%1$s]" value="%3$d" min="%4$d" max="%5$d"> %6$s',
			esc_attr( $key ),
			esc_attr( MKSNOW_Settings::OPTION ),
			(int) $value,
			(int) $min,
			(int) $max,
			esc_html( $unit )
		);
	}

	/**
	 * Page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s       = MKSNOW_Settings::get();
		$active  = MKSNOW_Settings::is_active();
		$name    = MKSNOW_Settings::OPTION;
		$preview = add_query_arg( 'mksnow_preview', '1', home_url( '/' ) );

		if ( ! $s['enabled'] ) {
			$state = __( 'Switched off. Nothing is shown to visitors.', 'marketup-snowfall' );
		} elseif ( $active ) {
			$state = 'always' === $s['schedule']
				? __( 'Snowing now, every day of the year.', 'marketup-snowfall' )
				/* translators: %s: end date, e.g. 7 January */
				: sprintf( __( 'Snowing now. It stops by itself after %s.', 'marketup-snowfall' ), self::md_label( $s['end'] ) );
		} else {
			/* translators: 1: start date, 2: end date */
			$state = sprintf( __( 'Waiting for the season. It snows from %1$s to %2$s.', 'marketup-snowfall' ), self::md_label( $s['start'] ), self::md_label( $s['end'] ) );
		}
		?>
		<div class="wrap mksnow-wrap">
			<h1><span class="mksnow-brand">MarketUp</span> <?php esc_html_e( 'Snowfall', 'marketup-snowfall' ); ?></h1>

			<div class="mksnow-status">
				<span class="mksnow-dot<?php echo $active ? ' on' : ''; ?>"></span>
				<div>
					<strong><?php echo esc_html( $state ); ?></strong><br>
					<a href="<?php echo esc_url( $preview ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview on the site', 'marketup-snowfall' ); ?></a>
					<span class="description"> — <?php esc_html_e( 'only you see the preview, even outside the season.', 'marketup-snowfall' ); ?></span>
				</div>
			</div>

			<form method="post" action="options.php">
				<?php settings_fields( 'mksnow' ); ?>

				<h2><?php esc_html_e( 'When', 'marketup-snowfall' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Snowfall', 'marketup-snowfall' ); ?></th>
						<td><?php self::checkbox( 'enabled', $s['enabled'], __( 'On', 'marketup-snowfall' ) ); ?></td>
					</tr>
					<tr>
						<th scope="row"><label for="mksnow-schedule"><?php esc_html_e( 'Schedule', 'marketup-snowfall' ); ?></label></th>
						<td>
							<?php
							self::select(
								'schedule',
								$s['schedule'],
								array(
									'dates'  => __( 'Only between two dates, every year', 'marketup-snowfall' ),
									'always' => __( 'Always', 'marketup-snowfall' ),
								)
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'From', 'marketup-snowfall' ); ?></th>
						<td><?php self::date_field( 'start', $s['start'] ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Until (inclusive)', 'marketup-snowfall' ); ?></th>
						<td>
							<?php self::date_field( 'end', $s['end'] ); ?>
							<p class="description"><?php esc_html_e( 'Uses the site timezone. The page cache (WP Rocket, LiteSpeed, W3TC, WP Super Cache, SiteGround, FlyingPress, Breeze, Nginx Helper) is cleared automatically when the season starts and ends. If Cloudflare caches whole pages, purge it on those days.', 'marketup-snowfall' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Snow', 'marketup-snowfall' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="mksnow-style"><?php esc_html_e( 'Flakes', 'marketup-snowfall' ); ?></label></th>
						<td>
							<?php
							self::select(
								'style',
								$s['style'],
								array(
									'mixed'    => __( 'Mixed: soft dots and crystals', 'marketup-snowfall' ),
									'dots'     => __( 'Soft dots', 'marketup-snowfall' ),
									'crystals' => __( 'Crystals', 'marketup-snowfall' ),
								)
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mksnow-flakes"><?php esc_html_e( 'Amount', 'marketup-snowfall' ); ?></label></th>
						<td>
							<?php self::number( 'flakes', $s['flakes'], 10, 400, __( 'on desktop', 'marketup-snowfall' ) ); ?>
							&nbsp;&nbsp;
							<?php self::number( 'flakes_mobile', $s['flakes_mobile'], 0, 200, __( 'on mobile', 'marketup-snowfall' ) ); ?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mksnow-size"><?php esc_html_e( 'Size, speed, wind', 'marketup-snowfall' ); ?></label></th>
						<td class="mksnow-inline">
							<?php
							self::select(
								'size',
								$s['size'],
								array(
									'small'  => __( 'Small', 'marketup-snowfall' ),
									'medium' => __( 'Medium', 'marketup-snowfall' ),
									'large'  => __( 'Large', 'marketup-snowfall' ),
								)
							);
							self::select(
								'speed',
								$s['speed'],
								array(
									'slow'   => __( 'Slow', 'marketup-snowfall' ),
									'normal' => __( 'Normal speed', 'marketup-snowfall' ),
									'fast'   => __( 'Fast', 'marketup-snowfall' ),
								)
							);
							self::select(
								'wind',
								$s['wind'],
								array(
									'none'   => __( 'No wind', 'marketup-snowfall' ),
									'light'  => __( 'Light breeze', 'marketup-snowfall' ),
									'medium' => __( 'Windy', 'marketup-snowfall' ),
									'strong' => __( 'Blizzard', 'marketup-snowfall' ),
								)
							);
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mksnow-color"><?php esc_html_e( 'Colour', 'marketup-snowfall' ); ?></label></th>
						<td>
							<input type="text" id="mksnow-color" class="mksnow-color" name="<?php echo esc_attr( $name ); ?>[color]" value="<?php echo esc_attr( $s['color'] ); ?>" data-default-color="#ffffff">
							<p><?php self::checkbox( 'outline', $s['outline'], __( 'Soft shadow, so white snow is visible on white pages', 'marketup-snowfall' ) ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mksnow-opacity"><?php esc_html_e( 'Opacity', 'marketup-snowfall' ); ?></label></th>
						<td><?php self::number( 'opacity', $s['opacity'], 20, 100, '%' ); ?></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Where', 'marketup-snowfall' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Pages', 'marketup-snowfall' ); ?></th>
						<td>
							<p><?php self::checkbox( 'show_mobile', $s['show_mobile'], __( 'Show the snow on phones', 'marketup-snowfall' ) ); ?></p>
							<p><?php self::checkbox( 'hide_woo', $s['hide_woo'], __( 'Hide on WooCommerce cart, checkout and account pages', 'marketup-snowfall' ) ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mksnow-exclude"><?php esc_html_e( 'Exclude pages', 'marketup-snowfall' ); ?></label></th>
						<td>
							<input type="text" id="mksnow-exclude" class="regular-text" name="<?php echo esc_attr( $name ); ?>[exclude_ids]" value="<?php echo esc_attr( $s['exclude_ids'] ); ?>" placeholder="12, 345">
							<p class="description"><?php esc_html_e( 'Page or post IDs, separated by commas (e.g. a booking page).', 'marketup-snowfall' ); ?></p>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Music & buttons', 'marketup-snowfall' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'Music button', 'marketup-snowfall' ); ?></th>
						<td>
							<?php self::checkbox( 'music', $s['music'], __( 'Show a button that plays Christmas music', 'marketup-snowfall' ) ); ?>
							<p class="description"><?php esc_html_e( 'A small music button appears in the corner. Visitors press it to play or stop the music.', 'marketup-snowfall' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Start automatically', 'marketup-snowfall' ); ?></th>
						<td>
							<?php self::checkbox( 'autoplay', $s['autoplay'], __( 'Try to start the music as soon as the page opens', 'marketup-snowfall' ) ); ?>
							<p class="description"><?php esc_html_e( 'Most browsers block sound until the visitor has interacted with the site, so in most cases the music will not start by itself. When the browser allows it, the music starts when the page opens. When it does not, nothing plays and the music starts only when the visitor presses the music button. Clicking anything else on the page never starts the music.', 'marketup-snowfall' ); ?></p>
							<p class="description"><?php esc_html_e( 'Visitors who stop the music with the button are remembered, and it will not start by itself for them again. Off by default: unexpected sound can annoy visitors.', 'marketup-snowfall' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mksnow-music_source"><?php esc_html_e( 'Song', 'marketup-snowfall' ); ?></label></th>
						<td>
							<?php
							self::select(
								'music_source',
								$s['music_source'],
								array(
									'builtin' => __( 'Built-in music box (no files, free to use)', 'marketup-snowfall' ),
									'custom'  => __( 'My own MP3 files from the Media Library', 'marketup-snowfall' ),
								)
							);
							?>
							<p class="mksnow-builtin-song">
								<?php
								self::select(
									'song',
									$s['song'],
									array_merge(
										array( 'all' => __( 'All songs, one after another', 'marketup-snowfall' ) ),
										MKSNOW_Settings::songs()
									)
								);
								?>
							</p>
							<p class="description mksnow-builtin-song"><?php esc_html_e( 'All built-in tunes are public domain. With "All songs", each page view continues with the next song.', 'marketup-snowfall' ); ?></p>
							<div class="mksnow-custom-song">
								<textarea id="mksnow-music_urls" class="large-text code" rows="4" name="<?php echo esc_attr( $name ); ?>[music_urls]" placeholder="https://…/song-1.mp3&#10;https://…/song-2.mp3"><?php echo esc_textarea( $s['music_urls'] ); ?></textarea>
								<p><button type="button" class="button mksnow-pick"><?php esc_html_e( 'Add songs from the Media Library', 'marketup-snowfall' ); ?></button></p>
								<p class="description"><?php esc_html_e( 'One file per line, played in order. Use only recordings you have the rights to: most recordings of carols are copyrighted even when the tune is not.', 'marketup-snowfall' ); ?></p>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mksnow-volume"><?php esc_html_e( 'Volume', 'marketup-snowfall' ); ?></label></th>
						<td><?php self::number( 'volume', $s['volume'], 1, 100, '%' ); ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Snow button', 'marketup-snowfall' ); ?></th>
						<td>
							<?php self::checkbox( 'snow_toggle', $s['snow_toggle'], __( 'Show a button that lets visitors stop the snow', 'marketup-snowfall' ) ); ?>
							<p class="description"><?php esc_html_e( 'Recommended: accessibility rules (WCAG 2.2.2) ask for a way to stop moving content.', 'marketup-snowfall' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="mksnow-position"><?php esc_html_e( 'Button position', 'marketup-snowfall' ); ?></label></th>
						<td class="mksnow-inline">
							<?php
							self::select(
								'position',
								$s['position'],
								array(
									'bottom-left'  => __( 'Bottom left', 'marketup-snowfall' ),
									'bottom-right' => __( 'Bottom right', 'marketup-snowfall' ),
								)
							);
							?>
							<?php self::number( 'offset', $s['offset'], 0, 300, __( 'px from the bottom', 'marketup-snowfall' ) ); ?>
						</td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Christmas-only content', 'marketup-snowfall' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><?php esc_html_e( 'How it works', 'marketup-snowfall' ); ?></th>
						<td>
							<p><?php esc_html_e( 'Show different content during the Christmas season, for example a festive hero banner, without editing the page every year. You only add a CSS class; the plugin shows or hides it on the same dates as the snow.', 'marketup-snowfall' ); ?></p>
							<table class="widefat striped mksnow-classes">
								<thead>
									<tr>
										<th><?php esc_html_e( 'CSS class', 'marketup-snowfall' ); ?></th>
										<th><?php esc_html_e( 'Shown', 'marketup-snowfall' ); ?></th>
										<th><?php esc_html_e( 'Hidden', 'marketup-snowfall' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<tr>
										<td><code>snowfall-christmas</code></td>
										<td>
											<?php
											/* translators: 1: start date, 2: end date */
											echo esc_html( sprintf( __( 'During the season (%1$s – %2$s)', 'marketup-snowfall' ), self::md_label( $s['start'] ), self::md_label( $s['end'] ) ) );
											?>
										</td>
										<td><?php esc_html_e( 'The rest of the year', 'marketup-snowfall' ); ?></td>
									</tr>
									<tr>
										<td><code>snowfall-normal</code></td>
										<td><?php esc_html_e( 'The rest of the year', 'marketup-snowfall' ); ?></td>
										<td><?php esc_html_e( 'During the season', 'marketup-snowfall' ); ?></td>
									</tr>
								</tbody>
							</table>

							<h3><?php esc_html_e( 'Example: a Christmas hero banner in Elementor', 'marketup-snowfall' ); ?></h3>
							<ol>
								<li><?php esc_html_e( 'Open the page in Elementor. Right-click the hero container → Duplicate.', 'marketup-snowfall' ); ?></li>
								<li><?php esc_html_e( 'In the copy, change the photos and text to the Christmas version.', 'marketup-snowfall' ); ?></li>
								<li><?php echo wp_kses( __( 'Select the Christmas copy → <strong>Advanced</strong> → <strong>CSS Classes</strong> → type <code>snowfall-christmas</code>', 'marketup-snowfall' ), array( 'strong' => array(), 'code' => array() ) ); ?></li>
								<li><?php echo wp_kses( __( 'Select the original hero → <strong>Advanced</strong> → <strong>CSS Classes</strong> → type <code>snowfall-normal</code>', 'marketup-snowfall' ), array( 'strong' => array(), 'code' => array() ) ); ?></li>
								<li><?php esc_html_e( 'Update the page. Visitors now see one hero at a time: the Christmas one during the season, the normal one the rest of the year. Every year, automatically.', 'marketup-snowfall' ); ?></li>
								<li>
									<?php esc_html_e( 'To check the Christmas version before the season, use', 'marketup-snowfall' ); ?>
									<a href="<?php echo esc_url( $preview ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Preview on the site', 'marketup-snowfall' ); ?></a>.
								</li>
							</ol>

							<p class="description"><?php esc_html_e( 'Tips:', 'marketup-snowfall' ); ?></p>
							<ul class="mksnow-tips">
								<li><?php esc_html_e( 'If the hero has separate desktop and mobile versions, add the class to both.', 'marketup-snowfall' ); ?></li>
								<li><?php esc_html_e( 'Inside the Elementor editor both versions stay visible, so you can change photos and text any time. Keep the class and it keeps working.', 'marketup-snowfall' ); ?></li>
								<li><?php esc_html_e( 'If an element already has other classes, add this one after a space, e.g. "my-hero snowfall-christmas".', 'marketup-snowfall' ); ?></li>
								<li><?php esc_html_e( 'It works on containers, sections, columns and single widgets, and on any other content (e.g. Gutenberg blocks → Advanced → Additional CSS class).', 'marketup-snowfall' ); ?></li>
								<li><?php esc_html_e( 'Hidden Elementor elements are not sent to the browser at all, so their photos do not slow the page down.', 'marketup-snowfall' ); ?></li>
								<li><?php esc_html_e( 'If you switch the snowfall off at the top of this page, the normal content is shown.', 'marketup-snowfall' ); ?></li>
							</ul>
						</td>
					</tr>
				</table>

				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
