<?php
/**
 * Plugin Name:       Cokama Health Check
 * Plugin URI:        https://iworks.ie/wp-tools/health-check/
 * Description:       Read-only site health checks with plain-English fixes, disk and dead-weight finder, and a shareable report. Never changes your site.
 * Version:           1.2.20
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            iWorks Ireland
 * Author URI:        https://iworks.ie/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cokama-health-check
 * Domain Path:       /languages
 *
 * @package Cokama\HealthCheck
 */

defined( 'ABSPATH' ) || exit;

define( 'COKAMA_HC_VERSION', '1.2.20' );
define( 'COKAMA_HC_FILE', __FILE__ );
define( 'COKAMA_HC_PATH', plugin_dir_path( __FILE__ ) );
define( 'COKAMA_HC_URL', plugin_dir_url( __FILE__ ) );
define( 'COKAMA_HC_MIN_PHP', '7.4' );
define( 'COKAMA_HC_MIN_WP', '6.5' );

/**
 * Admin notice when requirements are not met.
 *
 * @param string $message Notice text.
 * @return void
 */
function cokama_hc_requirements_notice( $message ) {
	add_action(
		'admin_notices',
		static function () use ( $message ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
		}
	);
}

if ( version_compare( PHP_VERSION, COKAMA_HC_MIN_PHP, '<' ) ) {
	cokama_hc_requirements_notice(
		sprintf(
			/* translators: 1: required PHP version, 2: current PHP version */
			__( 'Cokama Health Check requires PHP %1$s or higher. This site is running PHP %2$s.', 'cokama-health-check' ),
			COKAMA_HC_MIN_PHP,
			PHP_VERSION
		)
	);
	return;
}

global $wp_version;
if ( isset( $wp_version ) && version_compare( $wp_version, COKAMA_HC_MIN_WP, '<' ) ) {
	cokama_hc_requirements_notice(
		sprintf(
			/* translators: 1: required WordPress version, 2: current WordPress version */
			__( 'Cokama Health Check requires WordPress %1$s or higher. This site is running WordPress %2$s.', 'cokama-health-check' ),
			COKAMA_HC_MIN_WP,
			$wp_version
		)
	);
	return;
}

$cokama_hc_prefixed = COKAMA_HC_PATH . 'vendor-prefixed/autoload.php';
if ( ! is_readable( $cokama_hc_prefixed ) ) {
	cokama_hc_requirements_notice(
		__( 'Cokama Health Check is missing its vendor-prefixed library. Run composer install, or install the release zip from wordpress.org.', 'cokama-health-check' )
	);
	return;
}
require_once $cokama_hc_prefixed;

$cokama_hc_autoload = COKAMA_HC_PATH . 'vendor/autoload.php';
if ( is_readable( $cokama_hc_autoload ) ) {
	require_once $cokama_hc_autoload;
} else {
	spl_autoload_register(
		static function ( $class_name ) {
			$prefix = 'Cokama\\HealthCheck\\';
			if ( 0 !== strpos( $class_name, $prefix ) ) {
				return;
			}
			$relative = substr( $class_name, strlen( $prefix ) );
			$file     = COKAMA_HC_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( '\Cokama\HealthCheck\Vendor\Cokama\Core\Core' ) ) {
			cokama_hc_requirements_notice(
				__( 'Cokama Health Check could not load its shared tools library.', 'cokama-health-check' )
			);
			return;
		}
		// Boot after init so __() / translate() are not called too early (WP 6.7+).
		add_action(
			'init',
			static function () {
				\Cokama\HealthCheck\Plugin::instance()->boot();
			},
			5
		);
	},
	5
);
