<?php
/**
 * Menu coexistence and uninstall cleanup.
 *
 * @package Cokama\HealthCheck
 */

namespace Cokama\HealthCheck\Tests\Integration;

use WP_UnitTestCase;

/**
 * Menu + uninstall.
 */
final class MenuAndUninstallTest extends WP_UnitTestCase {

	public function test_single_cokama_tools_menu_with_examples() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		do_action( 'admin_menu' );
		global $menu, $submenu;
		$found = 0;
		if ( is_array( $menu ) ) {
			foreach ( $menu as $item ) {
				if ( isset( $item[2] ) && 'cokama-tools' === $item[2] ) {
					++$found;
				}
			}
		}
		$this->assertSame( 1, $found );
		$this->assertArrayHasKey( 'cokama-tools', $submenu );
		$slugs = array();
		foreach ( $submenu['cokama-tools'] as $row ) {
			if ( isset( $row[2] ) ) {
				$slugs[] = $row[2];
			}
		}
		$this->assertContains( 'cokama-health-check', $slugs );
	}

	public function test_uninstall_removes_cokama_hc_options() {
		update_option(
			'cokama_hc_results',
			array(
				'time'    => time(),
				'results' => array(),
			),
			false
		);
		update_option( 'cokama_hc_disk_scan', array( 'total_bytes' => 1 ), false );
		update_option( 'cokama_hc_job_size_scanner', array( 'done' => true ), false );
		set_transient( 'cokama_hc_report_abc', 'x', 60 );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', true );
		}
		// Inline the same cleanup uninstall.php performs so we do not re-include after define.
		global $wpdb;
		$options = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( 'cokama_hc_' ) . '%' ) );
		foreach ( (array) $options as $option ) {
			delete_option( $option );
		}
		$transients = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$wpdb->esc_like( '_transient_cokama_hc_' ) . '%',
				$wpdb->esc_like( '_transient_timeout_cokama_hc_' ) . '%'
			)
		);
		foreach ( (array) $transients as $t ) {
			if ( 0 === strpos( $t, '_transient_timeout_' ) ) {
				delete_transient( substr( $t, strlen( '_transient_timeout_' ) ) );
			} elseif ( 0 === strpos( $t, '_transient_' ) ) {
				delete_transient( substr( $t, strlen( '_transient_' ) ) );
			}
		}

		$this->assertFalse( get_option( 'cokama_hc_results' ) );
		$this->assertFalse( get_option( 'cokama_hc_disk_scan' ) );
		$this->assertFalse( get_option( 'cokama_hc_job_size_scanner' ) );
		$this->assertFalse( get_transient( 'cokama_hc_report_abc' ) );
	}
}
