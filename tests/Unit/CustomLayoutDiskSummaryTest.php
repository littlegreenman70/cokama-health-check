<?php
/**
 * Disk summary when uploads, plugins and themes live outside WP_CONTENT_DIR.
 *
 * @package Cokama\HealthCheck
 */

namespace Cokama\HealthCheck\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Cokama\HealthCheck\Checks\Disk\DeadWeightWebRootCheck;
use Cokama\HealthCheck\Support\DiskSummary;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Cokama\HealthCheck\Support\DiskSummary
 * @covers \Cokama\HealthCheck\Checks\Disk\DeadWeightWebRootCheck
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class CustomLayoutDiskSummaryTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		define( 'ABSPATH', '/srv/wordpress/' );
		define( 'WP_CONTENT_DIR', '/srv/content' );
		define( 'WP_PLUGIN_DIR', '/srv/plugins' );
		define( 'WPMU_PLUGIN_DIR', '/srv/mu-plugins' );
		Functions\when( 'wp_normalize_path' )->alias(
			static function ( $path ) {
				return str_replace( '\\', '/', (string) $path );
			}
		);
		Functions\when( 'wp_upload_dir' )->justReturn(
			array(
				'basedir' => '/srv/uploads',
			)
		);
		Functions\when( 'get_theme_root' )->justReturn( '/srv/themes' );
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( '__' )->returnArg( 1 );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_breakdown_finds_dirs_outside_content() {
		$tree = array(
			'path'     => '/srv/wordpress',
			'bytes'    => 900,
			'is_dir'   => true,
			'children' => array(
				array(
					'path'     => '/srv/content',
					'bytes'    => 100,
					'is_dir'   => true,
					'children' => array(),
				),
				array(
					'path'     => '/srv/uploads',
					'bytes'    => 400,
					'is_dir'   => true,
					'children' => array(),
				),
				array(
					'path'     => '/srv/plugins',
					'bytes'    => 200,
					'is_dir'   => true,
					'children' => array(),
				),
				array(
					'path'     => '/srv/themes',
					'bytes'    => 50,
					'is_dir'   => true,
					'children' => array(),
				),
				array(
					'path'     => '/srv/mu-plugins',
					'bytes'    => 25,
					'is_dir'   => true,
					'children' => array(),
				),
			),
		);

		$summary = DiskSummary::from_job(
			array(
				'total_bytes' => 900,
				'tree'        => $tree,
			)
		);

		$this->assertSame( 400, $summary['breakdown']['uploads'] );
		$this->assertSame( 225, $summary['breakdown']['plugins'] );
		$this->assertSame( 50, $summary['breakdown']['themes'] );
		$this->assertSame( 100, $summary['breakdown']['content'] );
		$this->assertSame( 100, $summary['breakdown']['other'] );
		$this->assertSame( 125, $summary['breakdown']['outside'] );
	}

	public function test_breakdown_measures_uploads_missing_from_tree() {
		$uploads = sys_get_temp_dir() . '/cokama-hc-up-' . uniqid( '', true );
		mkdir( $uploads, 0777, true );
		file_put_contents( $uploads . '/a.bin', str_repeat( 'u', 400 ) );
		Functions\when( 'wp_upload_dir' )->justReturn(
			array(
				'basedir' => $uploads,
			)
		);
		try {
			$summary = DiskSummary::from_job(
				array(
					'total_bytes' => 100,
					'tree'        => array(
						'path'     => '/srv/wordpress',
						'bytes'    => 100,
						'is_dir'   => true,
						'children' => array(),
					),
				)
			);
			$this->assertSame( 400, $summary['breakdown']['uploads'] );
			$this->assertSame( 500, $summary['total_bytes'] );
		} finally {
			unlink( $uploads . '/a.bin' );
			rmdir( $uploads );
		}
	}

	public function test_shallow_find_scans_custom_content_dir() {
		$root = sys_get_temp_dir() . '/cokama-hc-layout-' . uniqid( '', true );
		mkdir( $root, 0777, true );
		mkdir( $root . '-content', 0777, true );
		file_put_contents( $root . '/backup.sql', 'SELECT 1' );
		file_put_contents( $root . '-content/dump.sql', 'SELECT 2' );
		try {
			$found = DeadWeightWebRootCheck::shallow_find( $root, array( $root . '-content' ) );
			$paths = array_map(
				static function ( $row ) {
					return $row['path'];
				},
				$found
			);
			$this->assertContains( $root . '/backup.sql', $paths );
			$this->assertContains( $root . '-content/dump.sql', $paths );
			foreach ( $paths as $path ) {
				$this->assertStringNotContainsString( '/wp-content/', $path );
			}
		} finally {
			unlink( $root . '/backup.sql' );
			unlink( $root . '-content/dump.sql' );
			rmdir( $root . '-content' );
			rmdir( $root );
		}
	}
}
