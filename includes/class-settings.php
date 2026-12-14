<?php
/**
 * Settings store.
 *
 * @package Crumbguard
 */

namespace Crumbguard;

use InvalidArgumentException;

defined( 'ABSPATH' ) || exit;

/**
 * Static accessor for the single settings option.
 */
class Settings {

	const OPTION = 'crumbguard_settings';

	/**
	 * Default values, computed at call time.
	 *
	 * @return array
	 */
	public static function defaults(): array {
		return array(
			'company_name'       => get_bloginfo( 'name' ),
			'org_number'         => '',
			'contact_email'      => get_option( 'admin_email' ),
			'policy_page_id'     => 0,
			'accent_color'       => '#2F4BC7',
			'banner_layout'      => 'card-bottom',
			'show_button'        => true,
			'button_position'    => 'bottom-left',
			'gtm_category'       => 'statistics',
			'manual_rules'       => array(),
			'consent_version'    => 1,
			'categories_in_use'  => array( 'necessary' ),
			'last_scan'          => array(),
			'went_live'          => false,
			'rescan_recommended' => false,
		);
	}

	/**
	 * All settings, stored values merged over defaults.
	 *
	 * @return array
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		$defaults = self::defaults();
		return array_merge( $defaults, array_intersect_key( $stored, $defaults ) );
	}

	/**
	 * Whether the plugin is live: a scan has read at least one page, now or before.
	 * Until then nothing reaches visitors (no banner, no blocking), so a fresh install
	 * never blocks content it cannot yet offer consent for. Once live it stays live:
	 * a later scan that fails everywhere never switches protection off.
	 *
	 * @param array|null $settings Settings array; the stored settings when omitted.
	 * @return bool
	 */
	public static function is_live( ?array $settings = null ): bool {
		$settings = null === $settings ? self::all() : $settings;
		if ( ! empty( $settings['went_live'] ) ) {
			return true;
		}
		return self::scan_read_a_page( isset( $settings['last_scan'] ) ? $settings['last_scan'] : array() );
	}

	/**
	 * Whether a last_scan value read at least one page.
	 *
	 * @param mixed $scan A last_scan value.
	 * @return bool
	 */
	public static function scan_read_a_page( $scan ): bool {
		if ( ! is_array( $scan ) || empty( $scan['time'] ) ) {
			return false;
		}
		$pages  = isset( $scan['pages'] ) ? (int) $scan['pages'] : 0;
		$failed = isset( $scan['failed'] ) ? (int) $scan['failed'] : 0;
		return $pages > $failed;
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key Setting key.
	 * @throws InvalidArgumentException For unknown keys.
	 * @return mixed
	 */
	public static function get( string $key ) {
		$all = self::all();
		if ( ! array_key_exists( $key, $all ) ) {
			throw new InvalidArgumentException( 'Unknown setting: ' . esc_html( $key ) );
		}
		return $all[ $key ];
	}

	/**
	 * Store one setting.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Value.
	 * @throws InvalidArgumentException For unknown keys.
	 */
	public static function set( string $key, $value ): void {
		if ( ! array_key_exists( $key, self::defaults() ) ) {
			throw new InvalidArgumentException( 'Unknown setting: ' . esc_html( $key ) );
		}
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		$stored[ $key ] = $value;
		update_option( self::OPTION, $stored );
	}
}
