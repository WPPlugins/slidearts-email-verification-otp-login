<?php
/**
 * Uninstall: remove options and known transients.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wcve_settings' );
delete_option( 'wcve_logs_db_version' );
delete_metadata( 'user', 0, 'wcve_verified_emails', '', true );
wp_clear_scheduled_hook( 'wcve_purge_logs' );

global $wpdb;
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_wcve_%' OR option_name LIKE '_transient_timeout_wcve_%' OR option_name LIKE '_site_transient_wcve_%' OR option_name LIKE '_site_transient_timeout_wcve_%' OR option_name LIKE 'wcve\_lock\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'wcve_logs' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.NotPrepared
