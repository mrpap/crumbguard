<?php
/**
 * Uninstall: remove tables, options, transients and cron.
 *
 * @package Crumbguard
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared

$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'crumbguard_items' ) );
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'crumbguard_consent_log' ) );

delete_option( 'crumbguard_settings' );
delete_option( 'crumbguard_db_version' );
delete_option( 'crumbguard_frontend_cache' );
delete_option( 'crumbguard_frontend_gen' );
delete_option( 'crumbguard_scan_epoch' );

// Update checker state.
delete_site_option( 'external_updates-crumbguard' );
delete_option( 'external_updates-crumbguard' );

$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_crumbguard_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_crumbguard_' ) . '%'
	)
);

wp_clear_scheduled_hook( 'crumbguard_daily' );
wp_clear_scheduled_hook( 'puc_cron_check_updates-crumbguard' );
