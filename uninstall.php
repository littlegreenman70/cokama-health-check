<?php
/**
 * Uninstall cleanup for Cokama Health Check.
 *
 * @package Cokama\HealthCheck
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$cokama_hc_prefix = 'cokama_hc_';

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$cokama_hc_options = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( $cokama_hc_prefix ) . '%'
	)
);

if ( is_array( $cokama_hc_options ) ) {
	foreach ( $cokama_hc_options as $cokama_hc_option ) {
		delete_option( $cokama_hc_option );
	}
}

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
$cokama_hc_transients = $wpdb->get_col(
	$wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_' . $cokama_hc_prefix ) . '%',
		$wpdb->esc_like( '_transient_timeout_' . $cokama_hc_prefix ) . '%'
	)
);

if ( is_array( $cokama_hc_transients ) ) {
	foreach ( $cokama_hc_transients as $cokama_hc_transient_option ) {
		if ( 0 === strpos( $cokama_hc_transient_option, '_transient_timeout_' ) ) {
			$cokama_hc_key = substr( $cokama_hc_transient_option, strlen( '_transient_timeout_' ) );
			delete_transient( $cokama_hc_key );
			continue;
		}
		if ( 0 === strpos( $cokama_hc_transient_option, '_transient_' ) ) {
			$cokama_hc_key = substr( $cokama_hc_transient_option, strlen( '_transient_' ) );
			delete_transient( $cokama_hc_key );
		}
	}
}

if ( is_multisite() ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
	$cokama_hc_site_options = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s",
			$wpdb->esc_like( $cokama_hc_prefix ) . '%'
		)
	);
	if ( is_array( $cokama_hc_site_options ) ) {
		foreach ( $cokama_hc_site_options as $cokama_hc_site_option ) {
			delete_site_option( $cokama_hc_site_option );
		}
	}
}
