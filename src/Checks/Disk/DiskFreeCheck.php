<?php
/**
 * Free disk space.
 *
 * @package Cokama\HealthCheck
 */

namespace Cokama\HealthCheck\Checks\Disk;

use Cokama\HealthCheck\Support\Bytes;
use Cokama\HealthCheck\Support\Thresholds;
use Cokama\HealthCheck\Vendor\Cokama\Core\Checks\Check;
use Cokama\HealthCheck\Vendor\Cokama\Core\Checks\Result;

/**
 * disk_free_space around ABSPATH.
 */
final class DiskFreeCheck implements Check {

	/** @return string */
	public function id() {
		return 'disk_free';
	}

	/** @return string */
	public function label() {
		return __( 'Free disk space', 'cokama-health-check' );
	}

	/** @return string */
	public function group() {
		return 'disk';
	}

	/** @return Result */
	public function run() {
		$path = defined( 'ABSPATH' ) ? ABSPATH : '/';
		$free = function_exists( 'disk_free_space' ) ? @disk_free_space( $path ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		$why  = __( 'When the disk fills up, WordPress cannot write uploads, caches, or updates, and the site can go down.', 'cokama-health-check' );
		$fix  = __( 'Ask your host for more disk space, remove unused backups and large media, and run the Disk & dead weight scan in this plugin to find heavy folders. Never delete files without a backup.', 'cokama-health-check' );

		if ( false === $free ) {
			return Result::info(
				$this->label(),
				__( 'Could not read free disk space on this host.', 'cokama-health-check' ),
				array(
					'why'  => $why,
					'fix'  => $fix,
					'data' => array( 'available' => false ),
				)
			);
		}

		$free = (int) $free;
		$rec  = (int) Thresholds::get( 'disk_free_recommended' );
		$crit = (int) Thresholds::get( 'disk_free_critical' );
		$desc = sprintf(
			/* translators: %s: formatted free space */
			__( 'About %s free on the disk that holds WordPress.', 'cokama-health-check' ),
			Bytes::format( $free )
		);
		$data = array( 'bytes' => $free );

		if ( $free < $crit ) {
			return Result::critical(
				$this->label(),
				$desc,
				array(
					'why'  => $why,
					'fix'  => $fix,
					'data' => $data,
				)
			);
		}
		if ( $free < $rec ) {
			return Result::recommended(
				$this->label(),
				$desc,
				array(
					'why'  => $why,
					'fix'  => $fix,
					'data' => $data,
				)
			);
		}
		return Result::good(
			$this->label(),
			$desc,
			array(
				'why'  => $why,
				'fix'  => __( 'No action needed.', 'cokama-health-check' ),
				'data' => $data,
			)
		);
	}
}
