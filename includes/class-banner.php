<?php
/**
 * Consent banner and preferences modal.
 *
 * @package Crumbguard
 */

namespace Crumbguard;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the banner markup, enqueues its assets and prints the browser config.
 *
 * Everything here is the same for every visitor, so full-page caches stay correct.
 */
class Banner {

	const DEFAULT_ACCENT = '#2F4BC7';

	/**
	 * Dark text for light accents.
	 */
	const INK_DARK = '#1c1f1a';

	/**
	 * Light text for dark accents.
	 */
	const INK_LIGHT = '#ffffff';

	/**
	 * Categories a visitor can switch on, in canonical order.
	 */
	const CONSENT_CATEGORIES = array( 'preferences', 'statistics', 'marketing' );

	/**
	 * Banner layouts: a card at the top, middle or bottom, or a full-width bar at the top or bottom.
	 */
	const LAYOUTS = array( 'card-top', 'card-middle', 'card-bottom', 'bar-top', 'bar-bottom' );

	/**
	 * Settings-button corners.
	 */
	const POSITIONS = array( 'bottom-left', 'bottom-right', 'top-left', 'top-right' );

	/**
	 * Attributes that keep the blocker and JS optimisers (Cloudflare Rocket Loader, LiteSpeed,
	 * Autoptimize, WP Rocket and others) from deferring, combining or minifying our scripts.
	 */
	const OPTIMIZER_OPT_OUTS = 'data-crumbguard-ignore data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1" nowprocket';

	/**
	 * Ids of our own script tags.
	 */
	const OWN_SCRIPT_IDS = array( 'crumbguard-consent-js', 'crumbguard-consent-js-before', 'crumbguard-scan-agent-js' );

	/**
	 * Handles of our own scripts.
	 */
	const OWN_HANDLES = array( 'crumbguard-consent', 'crumbguard-scan-agent' );

	/**
	 * Patterns WP Rocket must neither delay nor combine.
	 */
	const ROCKET_EXCLUSIONS = array( 'crumbguard/assets/js/', 'crumbguard-consent', 'CrumbguardConfig' );

	/**
	 * Hook in.
	 */
	public function register(): void {
		add_action( 'wp_footer', array( $this, 'print_banner' ), 5 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'wp_script_attributes', array( $this, 'mark_own_script' ) );
		add_filter( 'wp_inline_script_attributes', array( $this, 'mark_own_script' ) );
		add_filter( 'script_loader_tag', array( $this, 'mark_own_tag' ), 10, 2 );
		add_filter( 'rocket_delay_js_exclusions', array( $this, 'rocket_exclusions' ) );
		add_filter( 'rocket_exclude_js', array( $this, 'rocket_exclusions' ) );
	}

	/**
	 * Enqueue the consent script, its config and the styles on front-end pages.
	 *
	 * Scan mode still loads them (consent.js activates everything in 'accepted') and adds the scan agent in the head.
	 */
	public function enqueue(): void {
		if ( ! Context::is_frontend_page() ) {
			return;
		}
		wp_enqueue_style( 'crumbguard-consent', CRUMBGUARD_URL . 'assets/css/consent.css', array(), CRUMBGUARD_VERSION );
		wp_add_inline_style( 'crumbguard-consent', '.crumbguard-blocked-embed,.crumbguard-blocked-widget{' . self::accent_vars() . '}' );

		wp_enqueue_script( 'crumbguard-consent', CRUMBGUARD_URL . 'assets/js/consent.js', array(), CRUMBGUARD_VERSION, true );
		$json = wp_json_encode( self::config(), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		wp_add_inline_script( 'crumbguard-consent', 'window.CrumbguardConfig=' . ( is_string( $json ) ? $json : '{}' ) . ';', 'before' );

		if ( null !== Context::scan_mode() ) {
			// In the head, so it strips the scan token from the address bar before other scripts run.
			wp_enqueue_script( 'crumbguard-scan-agent', CRUMBGUARD_URL . 'assets/js/scan-agent.js', array(), CRUMBGUARD_VERSION, false );
		}
	}

	/**
	 * Keep the blocker away from our own script tags.
	 *
	 * @param array $attributes Script tag attributes.
	 * @return array
	 */
	public function mark_own_script( $attributes ) {
		if ( is_array( $attributes ) && isset( $attributes['id'] ) && in_array( $attributes['id'], self::OWN_SCRIPT_IDS, true ) ) {
			$attributes['data-crumbguard-ignore'] = true;
			$attributes['data-cfasync']           = 'false';
			$attributes['data-no-optimize']       = '1';
			$attributes['data-no-defer']          = '1';
			$attributes['data-no-minify']         = '1';
			$attributes['nowprocket']             = true;
		}
		return $attributes;
	}

	/**
	 * Add the opt-out attributes to our script tags (and their inline config) when a theme or
	 * plugin printed them without the attribute filters.
	 *
	 * @param string $tag    Script HTML, inline before/after scripts included.
	 * @param string $handle Script handle.
	 * @return string
	 */
	public function mark_own_tag( $tag, $handle ) {
		if ( ! is_string( $tag ) || ! in_array( $handle, self::OWN_HANDLES, true ) ) {
			return $tag;
		}
		$result = preg_replace_callback(
			'#<script\b([^>]*)>#i',
			static function ( $m ) {
				return false !== stripos( $m[1], 'data-cfasync' ) ? $m[0] : '<script ' . self::OPTIMIZER_OPT_OUTS . $m[1] . '>';
			},
			$tag
		);
		return is_string( $result ) ? $result : $tag;
	}

	/**
	 * Keep WP Rocket from delaying or combining our scripts.
	 *
	 * @param mixed $patterns Excluded patterns.
	 * @return mixed
	 */
	public function rocket_exclusions( $patterns ) {
		if ( ! is_array( $patterns ) ) {
			return $patterns;
		}
		return array_values( array_unique( array_merge( $patterns, self::ROCKET_EXCLUSIONS ) ) );
	}

	/**
	 * Print the markup in the footer of front-end pages, except in scan mode.
	 */
	public function print_banner(): void {
		if ( ! Context::is_frontend_page() || null !== Context::scan_mode() ) {
			return;
		}
		echo $this->render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Template escapes every value.
	}

	/**
	 * The banner, modal and settings button markup.
	 *
	 * @return string
	 */
	public function render(): string {
		$texts    = Texts::banner();
		$in_use   = array_column( self::categories(), 'key' );
		$optional = array_values( array_intersect( self::CONSENT_CATEGORIES, $in_use ) );

		$policy_url  = Policy_Page::url();
		$policy_html = esc_html( Texts::banner_text( $optional ) );
		if ( '' !== $policy_url ) {
			$policy_html .= ' ' . sprintf( '<a class="crumbguard-link" href="%s">%s</a>', esc_url( $policy_url ), esc_html( $texts['policy_link'] ) );
		}

		// Every category is listed; only those in use can be switched on.
		$grouped = ( new Item_Repository() )->declared_grouped();
		$rows    = array();
		foreach ( array_merge( array( 'necessary' ), self::CONSENT_CATEGORIES ) as $key ) {
			$used   = in_array( $key, $in_use, true );
			$items  = $used && isset( $grouped[ $key ] ) ? self::modal_items( $grouped[ $key ] ) : array();
			$rows[] = array(
				'key'         => $key,
				'label'       => Texts::category_label( $key ),
				'description' => Texts::category_description( $key ),
				'locked'      => 'necessary' === $key,
				'used'        => $used,
				'items'       => $items,
				'summary'     => $items ? Texts::show_items( count( $items ) ) : '',
			);
		}

		$crumbguard_data = array(
			'texts'       => $texts,
			'style'       => self::accent_vars(),
			'policy_html' => wp_kses(
				$policy_html,
				array(
					'a' => array(
						'class' => true,
						'href'  => true,
					),
				)
			),
			'rows'        => $rows,
			'some_used'   => (bool) $optional,
			'modal_intro' => Texts::modal_intro( (bool) $optional ),
			'position'    => self::position(),
			'layout'      => self::layout(),
			'show_button' => (bool) Settings::get( 'show_button' ),
		);

		ob_start();
		include CRUMBGUARD_PATH . 'templates/banner.php';
		return (string) ob_get_clean();
	}

	/**
	 * Name, provider and duration (or kind) of a category's declared items, for the modal.
	 *
	 * @param array[] $items Rows from Item_Repository::declared_grouped().
	 * @return array<int, array{name:string, provider:string, detail:string}>
	 */
	private static function modal_items( array $items ): array {
		$out = array();
		foreach ( $items as $item ) {
			$type   = isset( $item['type'] ) ? (string) $item['type'] : 'cookie';
			$detail = 'domain' === $type
				? Texts::type_label( 'domain' )
				: Duration::label( Duration::decode( isset( $item['duration'] ) ? $item['duration'] : null ) );
			$out[]  = array(
				'name'     => (string) $item['name'],
				'provider' => isset( $item['provider'] ) ? (string) $item['provider'] : '',
				'detail'   => $detail,
			);
		}
		return $out;
	}

	/**
	 * Config for consent.js. No per-visitor data (scanMode is set only on uncached scan requests).
	 *
	 * @return array
	 */
	public static function config(): array {
		$placeholders = array();
		foreach ( self::CONSENT_CATEGORIES as $category ) {
			// consent.js replaces {service} with the blocked service's name.
			$placeholders[ $category ] = Texts::placeholder( '{service}', $category );
		}
		$labels = array();
		foreach ( Item_Repository::CATEGORIES as $category ) {
			$labels[ $category ] = Texts::category_label( $category );
		}

		$data         = ( new Item_Repository() )->frontend_data();
		$cookie_names = $data['cookie_names'];
		$api_class    = __NAMESPACE__ . '\\Wp_Consent_Api';

		return array(
			'version'      => (int) Settings::get( 'consent_version' ),
			'rest'         => rest_url( 'crumbguard/v1/consent' ),
			'policyUrl'    => Policy_Page::url(),
			'lang'         => Language::current(),
			'categories'   => self::categories(),
			'cookieNames'  => $cookie_names ? $cookie_names : new \stdClass(),
			'strings'      => array(
				'placeholder'    => $placeholders,
				'consentBox'     => Texts::consent_box(),
				'categoryLabels' => $labels,
			),
			'position'     => self::position(),
			'wpConsentApi' => class_exists( $api_class ) && call_user_func( array( $api_class, 'active' ) ),
			// Only non-null on scan requests, which are never cached.
			'scanMode'     => Context::scan_mode(),
		);
	}

	/**
	 * Categories shown to visitors: necessary always, then those in use. Never unclassified.
	 *
	 * @return array<int, array{key:string, count:int}>
	 */
	public static function categories(): array {
		$in_use = Settings::get( 'categories_in_use' );
		$in_use = is_array( $in_use ) ? $in_use : array();
		$data   = ( new Item_Repository() )->frontend_data();
		$counts = $data['counts'];
		$out    = array(
			array(
				'key'   => 'necessary',
				'count' => isset( $counts['necessary'] ) ? $counts['necessary'] : 0,
			),
		);
		foreach ( self::CONSENT_CATEGORIES as $category ) {
			if ( in_array( $category, $in_use, true ) ) {
				$out[] = array(
					'key'   => $category,
					'count' => isset( $counts[ $category ] ) ? $counts[ $category ] : 0,
				);
			}
		}
		return $out;
	}

	/**
	 * Settings button side.
	 *
	 * @return string left or right.
	 */
	private static function position(): string {
		return self::normalise_position( Settings::get( 'button_position' ) );
	}

	/**
	 * A settings-button corner; plain left and right mean the bottom corners.
	 *
	 * @param mixed $value Stored or posted value.
	 * @return string One of POSITIONS.
	 */
	public static function normalise_position( $value ): string {
		if ( 'left' === $value || 'right' === $value ) {
			return 'bottom-' . $value;
		}
		return in_array( $value, self::POSITIONS, true ) ? $value : 'bottom-left';
	}

	/**
	 * Banner layout.
	 *
	 * @return string One of LAYOUTS.
	 */
	public static function layout(): string {
		$layout = Settings::get( 'banner_layout' );
		return in_array( $layout, self::LAYOUTS, true ) ? $layout : 'card-bottom';
	}

	/**
	 * Sanitised accent colour, default when invalid.
	 *
	 * @return string
	 */
	public static function accent(): string {
		$color = Settings::get( 'accent_color' );
		$color = is_string( $color ) ? sanitize_hex_color( $color ) : null;
		return $color ? $color : self::DEFAULT_ACCENT;
	}

	/**
	 * CSS custom properties for the accent, a readable text colour on it, and a readable accent for text on white.
	 *
	 * @return string
	 */
	public static function accent_vars(): string {
		$accent = self::accent();
		return '--crumbguard-accent:' . $accent . ';--crumbguard-accent-ink:' . self::ink( $accent ) . ';--crumbguard-accent-text:' . self::accent_text( $accent );
	}

	/**
	 * The accent when it is readable as text on white (WCAG contrast 4.5:1), else a darker shade of it,
	 * else near-black.
	 *
	 * @param string $hex #rgb or #rrggbb.
	 * @return string
	 */
	public static function accent_text( string $hex ): string {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-fA-F]{6}$/', $hex ) ) {
			return self::INK_DARK;
		}
		$rgb = array_map( 'hexdec', str_split( $hex, 2 ) );
		for ( $step = 0; $step < 12; $step++ ) {
			$candidate = vsprintf( '%02x%02x%02x', $rgb );
			if ( 1.05 / ( self::luminance( $candidate ) + 0.05 ) >= 4.5 ) {
				return '#' . ( 0 === $step ? $hex : $candidate );
			}
			foreach ( $rgb as $i => $channel ) {
				$rgb[ $i ] = (int) floor( $channel * 0.85 );
			}
		}
		return self::INK_DARK;
	}

	/**
	 * White or near-black, whichever contrasts more with the colour (WCAG relative luminance).
	 *
	 * @param string $hex #rgb or #rrggbb.
	 * @return string
	 */
	public static function ink( string $hex ): string {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( ! preg_match( '/^[0-9a-fA-F]{6}$/', $hex ) ) {
			return self::INK_LIGHT;
		}
		$luminance = self::luminance( $hex );
		$dark      = self::luminance( ltrim( self::INK_DARK, '#' ) );
		$on_light  = 1.05 / ( $luminance + 0.05 );
		$on_dark   = ( $luminance + 0.05 ) / ( $dark + 0.05 );
		return $on_light >= $on_dark ? self::INK_LIGHT : self::INK_DARK;
	}

	/**
	 * Relative luminance of a six-digit hex colour.
	 *
	 * @param string $hex rrggbb.
	 * @return float
	 */
	private static function luminance( string $hex ): float {
		$channels = array();
		foreach ( str_split( $hex, 2 ) as $pair ) {
			$c          = hexdec( $pair ) / 255;
			$channels[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
		}
		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}
}
