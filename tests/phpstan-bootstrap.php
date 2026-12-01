<?php
/**
 * PHPStan bootstrap stubs.
 *
 * @package Cokama\HealthCheck
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/wordpress/' );
}
if ( ! defined( 'COKAMA_HC_VERSION' ) ) {
	define( 'COKAMA_HC_VERSION', '1.2.20' );
}
if ( ! defined( 'COKAMA_HC_FILE' ) ) {
	define( 'COKAMA_HC_FILE', '/tmp/cokama-health-check/cokama-health-check.php' );
}
if ( ! defined( 'COKAMA_HC_PATH' ) ) {
	define( 'COKAMA_HC_PATH', '/tmp/cokama-health-check/' );
}
if ( ! defined( 'COKAMA_HC_URL' ) ) {
	define( 'COKAMA_HC_URL', 'https://example.com/wp-content/plugins/cokama-health-check/' );
}
if ( ! defined( 'COKAMA_HC_MIN_PHP' ) ) {
	define( 'COKAMA_HC_MIN_PHP', '7.4' );
}
if ( ! defined( 'COKAMA_HC_MIN_WP' ) ) {
	define( 'COKAMA_HC_MIN_WP', '6.5' );
}

if ( ! class_exists( '\Cokama\HealthCheck\Vendor\Cokama\Core\Core' ) && is_readable( dirname( __DIR__ ) . '/vendor-prefixed/autoload.php' ) ) {
	require_once dirname( __DIR__ ) . '/vendor-prefixed/autoload.php';
}
