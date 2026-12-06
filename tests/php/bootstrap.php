<?php
/**
 * PHPUnit bootstrap.
 *
 * @package Crumbguard
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound,WordPress.PHP.DiscouragedPHPFunctions.runtime_configuration_putenv

$crumbguard_root = dirname( __DIR__, 2 );

require_once $crumbguard_root . '/vendor/autoload.php';

putenv( 'WP_PHPUNIT__TESTS_CONFIG=' . __DIR__ . '/wp-tests-config.php' );

$crumbguard_wp_phpunit = $crumbguard_root . '/vendor/wp-phpunit/wp-phpunit';

require_once $crumbguard_wp_phpunit . '/includes/functions.php';

tests_add_filter(
	'muplugins_loaded',
	static function () use ( $crumbguard_root ) {
		// Optional: load Elementor so the integration test can run (CRUMBGUARD_ELEMENTOR_PATH=/path/to/elementor.php).
		$crumbguard_elementor = getenv( 'CRUMBGUARD_ELEMENTOR_PATH' );
		if ( $crumbguard_elementor && is_readable( $crumbguard_elementor ) ) {
			require $crumbguard_elementor;
		}
		require $crumbguard_root . '/crumbguard.php';
	}
);

require $crumbguard_wp_phpunit . '/includes/bootstrap.php';

// Most tests exercise a live site: mark one finished scan. Tests about the pre-scan state clear it.
\Crumbguard\Settings::set(
	'last_scan',
	array(
		'time'   => '2026-01-01T00:00:00+00:00',
		'pages'  => 1,
		'failed' => 0,
	)
);
