<?php
/**
 * WordPress test-suite configuration.
 *
 * @package Crumbguard
 */

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound,WordPress.WP.GlobalVariablesOverride.Prohibited

define( 'ABSPATH', dirname( __DIR__ ) . '/.wp-core/' );

define( 'WP_DEBUG', true );

define( 'DB_NAME', getenv( 'CRUMBGUARD_DB_NAME' ) ? getenv( 'CRUMBGUARD_DB_NAME' ) : 'crumbguard_tests' );
define( 'DB_USER', getenv( 'CRUMBGUARD_DB_USER' ) ? getenv( 'CRUMBGUARD_DB_USER' ) : 'root' );
define( 'DB_PASSWORD', getenv( 'CRUMBGUARD_DB_PASS' ) ? getenv( 'CRUMBGUARD_DB_PASS' ) : '' );
define( 'DB_HOST', getenv( 'CRUMBGUARD_DB_HOST' ) ? getenv( 'CRUMBGUARD_DB_HOST' ) : '127.0.0.1' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

define( 'AUTH_KEY', 'crumbguard-tests' );
define( 'SECURE_AUTH_KEY', 'crumbguard-tests' );
define( 'LOGGED_IN_KEY', 'crumbguard-tests' );
define( 'NONCE_KEY', 'crumbguard-tests' );
define( 'AUTH_SALT', 'crumbguard-tests' );
define( 'SECURE_AUTH_SALT', 'crumbguard-tests' );
define( 'LOGGED_IN_SALT', 'crumbguard-tests' );
define( 'NONCE_SALT', 'crumbguard-tests' );

$table_prefix = 'wptests_'; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

define( 'WP_TESTS_DOMAIN', 'example.org' );
define( 'WP_TESTS_EMAIL', 'admin@example.org' );
define( 'WP_TESTS_TITLE', 'Test Blog' );
define( 'WP_PHP_BINARY', 'php' );
define( 'WPLANG', '' );
