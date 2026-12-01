<?php
/**
 * Uninstall cleanup for Cokama SMTP.
 *
 * @package Cokama\SMTP
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

wp_clear_scheduled_hook( 'cokama_smtp_daily' );

// Email log table (one per site on multisite).
$cokama_smtp_drop_log = static function () use ( $wpdb ) {
	$table = $wpdb->prefix . 'cokama_smtp_log';
	$wpdb->query( "DROP TABLE IF EXISTS {$table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name from $wpdb->prefix.
};

$cokama_smtp_prefix = 'cokama_smtp_';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$cokama_smtp_options = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( $cokama_smtp_prefix ) . '%'
	)
);

if ( is_array( $cokama_smtp_options ) ) {
	foreach ( $cokama_smtp_options as $cokama_smtp_option ) {
		delete_option( $cokama_smtp_option );
	}
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$cokama_smtp_transients = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_' . $cokama_smtp_prefix ) . '%',
		$wpdb->esc_like( '_transient_timeout_' . $cokama_smtp_prefix ) . '%'
	)
);

if ( is_array( $cokama_smtp_transients ) ) {
	foreach ( $cokama_smtp_transients as $cokama_smtp_transient_option ) {
		if ( 0 === strpos( $cokama_smtp_transient_option, '_transient_timeout_' ) ) {
			$cokama_smtp_key = substr( $cokama_smtp_transient_option, strlen( '_transient_timeout_' ) );
			delete_transient( $cokama_smtp_key );
			continue;
		}
		if ( 0 === strpos( $cokama_smtp_transient_option, '_transient_' ) ) {
			$cokama_smtp_key = substr( $cokama_smtp_transient_option, strlen( '_transient_' ) );
			delete_transient( $cokama_smtp_key );
		}
	}
}

if ( is_multisite() ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
	$cokama_smtp_site_options = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
			$wpdb->esc_like( $cokama_smtp_prefix ) . '%'
		)
	);
	if ( is_array( $cokama_smtp_site_options ) ) {
		foreach ( $cokama_smtp_site_options as $cokama_smtp_site_option ) {
			delete_site_option( $cokama_smtp_site_option );
		}
	}
}

// User meta (last test address).
delete_metadata( 'user', 0, 'cokama_smtp_test_to', '', true );

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids' ) ) as $cokama_smtp_site_id ) {
		switch_to_blog( (int) $cokama_smtp_site_id );
		$cokama_smtp_drop_log();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$cokama_smtp_site_opts = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'cokama_smtp_' ) . '%', $wpdb->esc_like( '_transient_cokama_smtp_' ) . '%', $wpdb->esc_like( '_transient_timeout_cokama_smtp_' ) . '%' ) );
		foreach ( (array) $cokama_smtp_site_opts as $cokama_smtp_opt ) {
			delete_option( $cokama_smtp_opt );
		}
		wp_clear_scheduled_hook( 'cokama_smtp_daily' );
		restore_current_blog();
	}
} else {
	$cokama_smtp_drop_log();
}
