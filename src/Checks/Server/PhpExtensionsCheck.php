<?php
/**
 * Required / recommended PHP extensions.
 *
 * @package Cokama\HealthCheck
 */

namespace Cokama\HealthCheck\Checks\Server;

use Cokama\HealthCheck\Vendor\Cokama\Core\Checks\Check;
use Cokama\HealthCheck\Vendor\Cokama\Core\Checks\Result;

/**
 * Extension presence.
 */
final class PhpExtensionsCheck implements Check {

	/** @return string */
	public function id() {
		return 'php_extensions';
	}

	/** @return string */
	public function label() {
		return __( 'PHP extensions', 'cokama-health-check' );
	}

	/** @return string */
	public function group() {
		return 'server';
	}

	/** @return Result */
	public function run() {
		$required    = array( 'json', 'openssl', 'mbstring', 'curl', 'zlib' );
		$recommended = array( 'zip', 'intl', 'exif' );
		$missing_req = array();
		$missing_rec = array();

		foreach ( $required as $ext ) {
			if ( ! extension_loaded( $ext ) ) {
				$missing_req[] = $ext;
			}
		}
		foreach ( $recommended as $ext ) {
			if ( ! extension_loaded( $ext ) ) {
				$missing_rec[] = $ext;
			}
		}
		$has_image = extension_loaded( 'imagick' ) || extension_loaded( 'gd' );
		if ( ! $has_image ) {
			$missing_rec[] = 'imagick/gd';
		}

		$why  = __( 'Extensions unlock features WordPress and plugins expect: HTTPS requests, zip installs, image processing, and international text.', 'cokama-health-check' );
		$fix  = __( 'Ask your host to enable the missing PHP extensions listed here, then reload this page.', 'cokama-health-check' );
		$data = array(
			'missing_required'    => $missing_req,
			'missing_recommended' => $missing_rec,
		);

		if ( ! empty( $missing_req ) ) {
			return Result::critical(
				$this->label(),
				sprintf(
					/* translators: %s: comma-separated extension list */
					__( 'Required extensions missing: %s.', 'cokama-health-check' ),
					implode( ', ', $missing_req )
				),
				array(
					'why'  => $why,
					'fix'  => $fix,
					'data' => $data,
				)
			);
		}
		if ( ! empty( $missing_rec ) ) {
			return Result::recommended(
				$this->label(),
				sprintf(
					/* translators: %s: comma-separated extension list */
					__( 'Recommended extensions missing: %s.', 'cokama-health-check' ),
					implode( ', ', $missing_rec )
				),
				array(
					'why'  => $why,
					'fix'  => $fix,
					'data' => $data,
				)
			);
		}
		return Result::good(
			$this->label(),
			__( 'All required and recommended PHP extensions are loaded.', 'cokama-health-check' ),
			array(
				'why'  => $why,
				'fix'  => __( 'No action needed.', 'cokama-health-check' ),
				'data' => $data,
			)
		);
	}
}
