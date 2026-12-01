<?php
/**
 * PHPUnit bootstrap.
 *
 * @package Cokama\HealthCheck
 */

$cokama_hc_root = dirname( __DIR__ );

require_once $cokama_hc_root . '/vendor/autoload.php';

$cokama_hc_prefixed = $cokama_hc_root . '/vendor-prefixed/autoload.php';
if ( is_readable( $cokama_hc_prefixed ) ) {
	require_once $cokama_hc_prefixed;
}

$cokama_hc_suite = getenv( 'COKAMA_HC_TESTSUITE' );
if ( ! $cokama_hc_suite ) {
	$cokama_hc_suite = 'unit';
}

if ( 'integration' === $cokama_hc_suite ) {
	$cokama_hc_wp_tests = getenv( 'WP_TESTS_DIR' );
	if ( ! $cokama_hc_wp_tests ) {
		$cokama_hc_wp_tests = $cokama_hc_root . '/tests/wordpress/wordpress-tests-lib';
	}
	if ( ! is_readable( $cokama_hc_wp_tests . '/includes/functions.php' ) ) {
		fwrite( STDERR, "WP test suite not found at {$cokama_hc_wp_tests}. Run bin/install-wp-tests.sh first.\n" );
		exit( 1 );
	}
	require_once $cokama_hc_wp_tests . '/includes/functions.php';

	tests_add_filter(
		'muplugins_loaded',
		static function () use ( $cokama_hc_root ) {
			$plugin = $cokama_hc_root . '/cokama-health-check.php';
			if ( is_readable( $plugin ) ) {
				require $plugin;
			}
			$ex1 = dirname( $cokama_hc_root ) . '/cokama-tools-core/examples/cokama-example-one/cokama-example-one.php';
			$ex2 = dirname( $cokama_hc_root ) . '/cokama-tools-core/examples/cokama-example-two/cokama-example-two.php';
			if ( is_readable( $ex1 ) ) {
				require $ex1;
			}
			if ( is_readable( $ex2 ) ) {
				require $ex2;
			}
		}
	);

	require_once $cokama_hc_wp_tests . '/includes/bootstrap.php';
}
