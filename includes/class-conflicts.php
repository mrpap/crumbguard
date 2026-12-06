<?php
/**
 * Detects other consent plugins and scanned CMPs.
 *
 * @package Crumbguard
 */

namespace Crumbguard;

use Crumbguard\Admin\Menu;

defined( 'ABSPATH' ) || exit;

/**
 * Loud, non-dismissible notice when another consent solution is present.
 */
class Conflicts {

	const TRANSIENT = 'crumbguard_conflict_on_activation';

	/**
	 * Plugin directory slug => label.
	 */
	const SLUGS = array(
		'cookiebot'                   => 'Cookiebot',
		'usercentrics-cmp'            => 'Usercentrics',
		'usercentrics'                => 'Usercentrics',
		'cookie-law-info'             => 'CookieYes / GDPR Cookie Consent',
		'complianz-gdpr'              => 'Complianz',
		'complianz-gdpr-premium'      => 'Complianz',
		'cookie-notice'               => 'Cookie Notice',
		'borlabs-cookie'              => 'Borlabs Cookie',
		'real-cookie-banner'          => 'Real Cookie Banner',
		'real-cookie-banner-pro'      => 'Real Cookie Banner',
		'iubenda-cookie-law-solution' => 'iubenda',
		'gdpr-cookie-compliance'      => 'Moove GDPR Cookie Compliance',
		'uk-cookie-consent'           => 'Termly',
	);

	/**
	 * Hook the notice.
	 */
	public function register(): void {
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
		add_action( 'network_admin_notices', array( $this, 'render_notice' ) );
	}

	/**
	 * Labels of conflicting plugins and scanned CMPs, de-duplicated, stable order.
	 *
	 * @return string[]
	 */
	public static function detect(): array {
		return array_values( array_unique( array_merge( self::plugin_labels(), self::scan_labels() ) ) );
	}

	/**
	 * Labels of active conflicting plugins.
	 *
	 * @return string[]
	 */
	private static function plugin_labels(): array {
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}

		$labels = array();
		foreach ( $active as $plugin ) {
			if ( ! is_string( $plugin ) ) {
				continue;
			}
			$dir = strstr( $plugin, '/', true );
			if ( false !== $dir && isset( self::SLUGS[ $dir ] ) ) {
				$labels[] = self::SLUGS[ $dir ];
			}
		}

		return array_values( array_unique( $labels ) );
	}

	/**
	 * Labels of consent tools the last scan found on the site's pages.
	 *
	 * @return string[]
	 */
	private static function scan_labels(): array {
		$labels = array();
		$scan   = Settings::get( 'last_scan' );
		if ( is_array( $scan ) && ! empty( $scan['cmp_detected'] ) ) {
			foreach ( (array) $scan['cmp_detected'] as $label ) {
				if ( is_string( $label ) && '' !== $label ) {
					$labels[] = $label;
				}
			}
		}
		return array_values( array_unique( $labels ) );
	}

	/**
	 * Site-relative paths of the pages where the last scan found a consent tool.
	 *
	 * @param string $label Consent tool label.
	 * @return string[]
	 */
	private static function scan_paths( string $label ): array {
		$scan  = Settings::get( 'last_scan' );
		$pages = is_array( $scan ) && isset( $scan['cmp_pages'][ $label ] ) && is_array( $scan['cmp_pages'][ $label ] ) ? $scan['cmp_pages'][ $label ] : array();
		$paths = array();
		foreach ( $pages as $url ) {
			$path    = wp_parse_url( (string) $url, PHP_URL_PATH );
			$paths[] = is_string( $path ) && '' !== $path ? $path : '/';
		}
		return array_values( array_unique( $paths ) );
	}

	/**
	 * Remember a conflict at activation so the next plugins.php load shows it.
	 */
	public static function on_activation(): void {
		if ( array() !== self::detect() ) {
			set_transient( self::TRANSIENT, 1, HOUR_IN_SECONDS );
		}
	}

	/**
	 * Print the notice on plugins.php and this plugin's pages.
	 */
	public function render_notice(): void {
		if ( ! current_user_can( 'activate_plugins' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}
		if ( ! in_array( $screen->id, array( 'plugins', 'plugins-network' ), true ) && ! in_array( $screen->id, Menu::screen_ids(), true ) ) {
			return;
		}

		$plugins = self::plugin_labels();
		if ( array() === $plugins && array() === self::scan_labels() ) {
			return;
		}
		// A tool that is still active as a plugin gets the plugin message; a leftover script gets told where it is.
		foreach ( array_diff( self::scan_labels(), $plugins ) as $label ) {
			$paths = self::scan_paths( $label );
			printf(
				'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s</p></div>',
				sprintf(
					/* translators: %s: consent tool name, for example Cookiebot. */
					esc_html__( 'Crumbguard conflicts with %s.', 'crumbguard' ),
					esc_html( $label )
				),
				esc_html(
					array() !== $paths
						? sprintf(
							/* translators: 1: consent tool name, 2: list of page paths. */
							__( '%1$s\'s script was found during the scan on: %2$s. Remove it (for example an HTML widget, the theme or Google Tag Manager) and scan again.', 'crumbguard' ),
							$label,
							implode( ', ', $paths )
						)
						: sprintf(
							/* translators: %s: consent tool name. */
							__( '%s\'s script was found during the scan. Remove it (for example an HTML widget, the theme or Google Tag Manager) and scan again.', 'crumbguard' ),
							$label
						)
				)
			);
		}
		if ( array() === $plugins ) {
			delete_transient( self::TRANSIENT );
			return;
		}
		$list = wp_sprintf_l( '%l', array_map( 'esc_html', $plugins ) );

		printf(
			'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s</p></div>',
			sprintf(
				/* translators: %s: list of plugin names. */
				esc_html__( 'Crumbguard conflicts with %s.', 'crumbguard' ),
				$list // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Labels are escaped above.
			),
			sprintf(
				/* translators: %s: list of plugin names. */
				esc_html__( 'Two cookie plugins will show two banners and block scripts unpredictably. Deactivate and delete %s, then run a new scan.', 'crumbguard' ),
				$list // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Labels are escaped above.
			)
		);

		delete_transient( self::TRANSIENT );
	}
}
