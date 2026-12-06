<?php
/**
 * WP Consent API integration.
 *
 * @package Crumbguard
 */

namespace Crumbguard;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the plugin with the WP Consent API plugin when it is installed.
 *
 * The browser side (consent.js) calls wp_set_consent(); this side only declares the plugin and the opt-in model.
 */
class Wp_Consent_Api {

	/**
	 * Test-only presence override.
	 *
	 * @var bool|null
	 */
	private static $presence_override = null;

	/**
	 * Hook in when the API is present.
	 */
	public function register(): void {
		if ( ! self::active() ) {
			return;
		}
		add_filter( 'wp_consent_api_registered_' . plugin_basename( CRUMBGUARD_FILE ), array( $this, 'registered' ) );
		add_filter( 'wp_get_consent_type', array( $this, 'consent_type' ) );
	}

	/**
	 * Registered with the API once live, and on scan requests.
	 *
	 * @param mixed $registered Current value.
	 * @return bool
	 */
	public function registered( $registered ): bool {
		return self::applies() ? true : (bool) $registered;
	}

	/**
	 * Visitors opt in: nothing beyond necessary runs before consent.
	 * Before the first scan there is no banner, so other plugins are left as they are,
	 * except on scan requests, which must see what runs before consent.
	 *
	 * @param mixed $type Current type.
	 * @return mixed
	 */
	public function consent_type( $type ) {
		return self::applies() ? 'optin' : $type;
	}

	/**
	 * Whether consent is managed on this request.
	 *
	 * The scan check is the query argument only, without the session check in Context::scan_mode():
	 * this filter can run before the user is known, and resolving scan mode then would cache a wrong
	 * answer. A forged argument only makes other plugins wait for consent, which is the safe side.
	 *
	 * @return bool
	 */
	private static function applies(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Presence only; makes consent stricter.
		return Settings::is_live() || isset( $_GET['crumbguard_scan'] );
	}

	/**
	 * Whether the WP Consent API plugin is present.
	 *
	 * @return bool
	 */
	public static function active(): bool {
		if ( null !== self::$presence_override ) {
			return self::$presence_override;
		}
		return function_exists( 'wp_set_consent' ) || class_exists( 'WP_CONSENT_API' );
	}

	/**
	 * Override the presence check.
	 *
	 * @internal Tests only.
	 *
	 * @param bool|null $present Presence, or null to clear.
	 */
	public static function set_presence_override( ?bool $present ): void {
		self::$presence_override = $present;
	}
}
