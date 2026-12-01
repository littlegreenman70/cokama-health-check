<?php
/**
 * Summarise SizeScanner finish payload for UI and report.
 *
 * @package Cokama\HealthCheck
 */

namespace Cokama\HealthCheck\Support;

use Cokama\HealthCheck\Checks\Disk\DeadWeightWebRootCheck;

/**
 * Disk scan post-processing. Never deletes.
 *
 * Compatible with tools-core 1.0.1+ results (tree, top_files, dead_weight)
 * without relying on per-file nodes.
 */
final class DiskSummary {

	/**
	 * Build a summary from a finished job result (core 1.0.1 shape).
	 *
	 * Prefer passing `$state['result']` from the job option. A bare finish
	 * array is also accepted for tests and CLI.
	 *
	 * @param array<string,mixed> $payload Job finish array or state with result.
	 * @return array<string,mixed>
	 */
	public static function from_job( array $payload ) {
		$result = isset( $payload['result'] ) && is_array( $payload['result'] ) ? $payload['result'] : $payload;

		$total_bytes = isset( $result['total_bytes'] ) ? (int) $result['total_bytes'] : 0;
		$tree        = isset( $result['tree'] ) && is_array( $result['tree'] ) ? $result['tree'] : array();
		$top_files   = isset( $result['top_files'] ) && is_array( $result['top_files'] ) ? $result['top_files'] : array();
		$dead        = isset( $result['dead_weight'] ) && is_array( $result['dead_weight'] ) ? $result['dead_weight'] : array();
		if ( empty( $dead ) && isset( $result['dead_files'] ) && is_array( $result['dead_files'] ) ) {
			$dead = $result['dead_files'];
		}

		$overflow       = isset( $result['dead_files_overflow'] ) ? (int) $result['dead_files_overflow'] : 0;
		$overflow_bytes = isset( $result['dead_files_overflow_bytes'] ) ? (int) $result['dead_files_overflow_bytes'] : 0;

		list( $breakdown, $total_bytes ) = self::wp_content_breakdown_from_tree( $tree, $total_bytes );
		$top                             = self::top_folders_from_tree( $tree, 20 );
		$risks                           = self::web_root_risks_from_lists( $dead, $top_files );

		$dead_bytes = 0;
		$dead_items = array();
		foreach ( $dead as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$bytes       = isset( $item['bytes'] ) ? (int) $item['bytes'] : 0;
			$dead_bytes += $bytes;
			$reason      = '';
			if ( isset( $item['dead'] ) && is_array( $item['dead'] ) && isset( $item['dead']['reason'] ) ) {
				$reason = (string) $item['dead']['reason'];
			} elseif ( isset( $item['reason'] ) ) {
				$reason = (string) $item['reason'];
			}
			$dead_items[] = array(
				'path'   => isset( $item['path'] ) ? (string) $item['path'] : '',
				'bytes'  => $bytes,
				'reason' => $reason,
				'id'     => ( isset( $item['dead']['id'] ) ? (string) $item['dead']['id'] : ( isset( $item['id'] ) ? (string) $item['id'] : '' ) ),
			);
		}
		$dead_bytes += $overflow_bytes;

		return array(
			'time'                => time(),
			'total_bytes'         => $total_bytes,
			'total_files'         => isset( $result['total_files'] ) ? (int) $result['total_files'] : 0,
			'breakdown'           => $breakdown,
			'top_folders'         => $top,
			'top_files'           => $top_files,
			'dead_items'          => $dead_items,
			'dead_bytes'          => $dead_bytes,
			'dead_overflow'       => $overflow,
			'dead_overflow_bytes' => $overflow_bytes,
			'web_root_risks'      => $risks,
			'unreadable'          => isset( $result['unreadable'] ) ? $result['unreadable'] : array(),
			'unreadable_count'    => isset( $result['unreadable_count'] ) ? (int) $result['unreadable_count'] : 0,
		);
	}

	/**
	 * Path relative to the site root (ABSPATH), for display.
	 *
	 * @param string $path Absolute or relative path.
	 * @return string
	 */
	public static function relative_path( $path ) {
		$abs  = defined( 'ABSPATH' ) ? rtrim( wp_normalize_path( ABSPATH ), '/' ) : '';
		$path = rtrim( wp_normalize_path( (string) $path ), '/' );
		if ( '' === $abs ) {
			return $path;
		}
		if ( $path === $abs ) {
			return '.';
		}
		$prefix = $abs . '/';
		if ( 0 === strpos( $path, $prefix ) ) {
			return substr( $path, strlen( $prefix ) );
		}
		return $path;
	}

	/**
	 * Plain-English "you could free about X" line, including overflow.
	 *
	 * @param array<string,mixed> $summary Summary from from_job().
	 * @return string
	 */
	public static function freeable_message( array $summary ) {
		$dead = isset( $summary['dead_bytes'] ) ? (int) $summary['dead_bytes'] : 0;
		if ( $dead <= 0 ) {
			return '';
		}
		$message = sprintf(
			/* translators: %s: size */
			__( 'You could free about %s by removing these (after a backup and with your developer). This plugin never deletes files.', 'cokama-health-check' ),
			Bytes::format( $dead )
		);
		$overflow = isset( $summary['dead_overflow'] ) ? (int) $summary['dead_overflow'] : 0;
		$obytes   = isset( $summary['dead_overflow_bytes'] ) ? (int) $summary['dead_overflow_bytes'] : 0;
		if ( $overflow > 0 ) {
			$message .= ' ' . sprintf(
				/* translators: 1: file count, 2: size */
				__( 'and %1$s more files, %2$s', 'cokama-health-check' ),
				number_format_i18n( $overflow ),
				Bytes::format( $obytes )
			);
		}
		return $message;
	}

	/**
	 * @param array<string,mixed> $tree        Tree.
	 * @param int                 $total_bytes Scan total.
	 * @return array{0:array<string,int>,1:int}
	 */
	private static function wp_content_breakdown_from_tree( array $tree, $total_bytes = 0 ) {
		$content = defined( 'WP_CONTENT_DIR' ) ? wp_normalize_path( WP_CONTENT_DIR ) : '';
		$uploads = '';
		if ( function_exists( 'wp_upload_dir' ) ) {
			$dir = wp_upload_dir();
			if ( is_array( $dir ) && ! empty( $dir['basedir'] ) ) {
				$uploads = wp_normalize_path( (string) $dir['basedir'] );
			}
		}
		$plugins = defined( 'WP_PLUGIN_DIR' ) ? wp_normalize_path( WP_PLUGIN_DIR ) : '';
		$mu      = defined( 'WPMU_PLUGIN_DIR' ) ? wp_normalize_path( WPMU_PLUGIN_DIR ) : '';
		$themes  = function_exists( 'get_theme_root' ) ? wp_normalize_path( get_theme_root() ) : '';

		$out = array(
			'uploads' => self::tree_bytes( $tree, $uploads ),
			'plugins' => self::tree_bytes( $tree, $plugins ),
			'themes'  => self::tree_bytes( $tree, $themes ),
			'other'   => 0,
			'content' => self::tree_bytes( $tree, $content ),
			'outside' => 0,
		);
		if ( '' !== $mu && ( '' === $plugins || ! self::path_is_under( $mu, $plugins ) ) ) {
			$out['plugins'] += self::tree_bytes( $tree, $mu );
		}

		$added = 0;
		foreach ( array(
			'uploads' => $uploads,
			'plugins' => $plugins,
			'themes'  => $themes,
			'content' => $content,
		) as $key => $path ) {
			$disk = self::measure_dir_bytes( $path );
			if ( $disk > $out[ $key ] ) {
				$added      += $disk - $out[ $key ];
				$out[ $key ] = $disk;
			}
		}
		if ( '' !== $mu && ( '' === $plugins || ! self::path_is_under( $mu, $plugins ) ) ) {
			$mu_disk = self::measure_dir_bytes( $mu );
			$mu_tree = self::tree_bytes( $tree, $mu );
			if ( $mu_disk > $mu_tree ) {
				$out['plugins'] += $mu_disk - $mu_tree;
				$added          += $mu_disk - $mu_tree;
			}
		}
		$total_bytes = (int) $total_bytes + $added;

		$inside_content = 0;
		if ( '' !== $content ) {
			if ( '' !== $uploads && self::path_is_under( $uploads, $content ) ) {
				$inside_content += $out['uploads'];
			}
			if ( '' !== $plugins && self::path_is_under( $plugins, $content ) ) {
				$inside_content += $out['plugins'];
			}
			if ( '' !== $themes && self::path_is_under( $themes, $content ) ) {
				$inside_content += $out['themes'];
			}
		}
		$out['other'] = max( 0, $out['content'] - $inside_content );

		$accounted = $out['content'];
		if ( '' === $content || ! self::path_is_under( $uploads, $content ) ) {
			$accounted += $out['uploads'];
		}
		if ( '' === $content || ! self::path_is_under( $plugins, $content ) ) {
			$accounted += $out['plugins'];
		}
		if ( '' === $content || ! self::path_is_under( $themes, $content ) ) {
			$accounted += $out['themes'];
		}
		$out['outside'] = max( 0, $total_bytes - $accounted );
		return array( $out, $total_bytes );
	}

	/**
	 * Sum file sizes under $path. Skips symlinks. Caps time and file count.
	 *
	 * @param string $path Directory.
	 * @return int
	 */
	private static function measure_dir_bytes( $path ) {
		$path = rtrim( wp_normalize_path( (string) $path ), '/' );
		if ( '' === $path || ! is_dir( $path ) || ! is_readable( $path ) ) {
			return 0;
		}
		$deadline = microtime( true ) + 3.0;
		$max_n    = 20000;
		$bytes    = 0;
		$n        = 0;
		try {
			$iterator = new \RecursiveIteratorIterator(
				new \RecursiveDirectoryIterator(
					$path,
					\FilesystemIterator::SKIP_DOTS | \FilesystemIterator::CURRENT_AS_FILEINFO
				),
				\RecursiveIteratorIterator::SELF_FIRST
			);
			foreach ( $iterator as $info ) {
				if ( microtime( true ) > $deadline || $n >= $max_n ) {
					break;
				}
				++$n;
				if ( $info->isLink() ) {
					continue;
				}
				if ( $info->isFile() ) {
					$bytes += (int) $info->getSize();
				}
			}
		} catch ( \Exception $e ) {
			return $bytes;
		}
		return $bytes;
	}

	/**
	 * Bytes for a tree node at $path, or 0.
	 *
	 * @param array<string,mixed> $tree Tree.
	 * @param string              $path Absolute path.
	 * @return int
	 */
	private static function tree_bytes( array $tree, $path ) {
		if ( '' === (string) $path ) {
			return 0;
		}
		$node = self::find_tree_node( $tree, $path );
		return ( null !== $node && isset( $node['bytes'] ) ) ? (int) $node['bytes'] : 0;
	}

	/**
	 * Whether $path is $root or a descendant of $root.
	 *
	 * @param string $path Path.
	 * @param string $root Root.
	 * @return bool
	 */
	private static function path_is_under( $path, $root ) {
		$path = rtrim( wp_normalize_path( (string) $path ), '/' );
		$root = rtrim( wp_normalize_path( (string) $root ), '/' );
		if ( '' === $path || '' === $root ) {
			return false;
		}
		return $path === $root || 0 === strpos( $path . '/', $root . '/' );
	}

	/**
	 * @param array<string,mixed> $tree  Tree.
	 * @param string              $path  Absolute path.
	 * @return array<string,mixed>|null
	 */
	private static function find_tree_node( array $tree, $path ) {
		$path      = rtrim( wp_normalize_path( $path ), '/' );
		$node_path = isset( $tree['path'] ) ? rtrim( wp_normalize_path( (string) $tree['path'] ), '/' ) : '';
		if ( $node_path === $path ) {
			return $tree;
		}
		if ( empty( $tree['children'] ) || ! is_array( $tree['children'] ) ) {
			return null;
		}
		foreach ( $tree['children'] as $child ) {
			if ( ! is_array( $child ) ) {
				continue;
			}
			$found = self::find_tree_node( $child, $path );
			if ( null !== $found ) {
				return $found;
			}
		}
		return null;
	}

	/**
	 * @param array<string,mixed> $tree  Tree.
	 * @param int                 $limit Limit.
	 * @return array<int,array<string,mixed>>
	 */
	private static function top_folders_from_tree( array $tree, $limit ) {
		$dirs = array();
		self::collect_dirs( $tree, $dirs );
		usort(
			$dirs,
			static function ( $a, $b ) {
				return $b['bytes'] <=> $a['bytes'];
			}
		);
		return array_slice( $dirs, 0, (int) $limit );
	}

	/**
	 * @param array<string,mixed>            $node Node.
	 * @param array<int,array<string,mixed>> $dirs Accumulator.
	 * @return void
	 */
	private static function collect_dirs( array $node, array &$dirs ) {
		if ( ! empty( $node['is_dir'] ) || ( isset( $node['children'] ) && is_array( $node['children'] ) ) ) {
			$dirs[] = array(
				'path'  => isset( $node['path'] ) ? (string) $node['path'] : '',
				'bytes' => isset( $node['bytes'] ) ? (int) $node['bytes'] : 0,
			);
		}
		if ( ! empty( $node['children'] ) && is_array( $node['children'] ) ) {
			foreach ( $node['children'] as $child ) {
				if ( is_array( $child ) ) {
					self::collect_dirs( $child, $dirs );
				}
			}
		}
	}

	/**
	 * @param array<int,array<string,mixed>> $dead Dead weight.
	 * @param array<int,array<string,mixed>> $top  Top files.
	 * @return array<int,array{path:string,bytes:int,is_dir:bool}>
	 */
	private static function web_root_risks_from_lists( array $dead, array $top ) {
		$abs  = defined( 'ABSPATH' ) ? wp_normalize_path( ABSPATH ) : '';
		$out  = array();
		$seen = array();
		$pool = array_merge( $dead, $top );
		foreach ( $pool as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$path = isset( $item['path'] ) ? wp_normalize_path( (string) $item['path'] ) : '';
			if ( '' === $path || '' === $abs || 0 !== strpos( $path, $abs ) ) {
				continue;
			}
			if ( DeadWeightWebRootCheck::is_ignored_path( $path ) ) {
				continue;
			}
			$base    = basename( $path );
			$is_dir  = ! empty( $item['is_dir'] );
			$bytes   = isset( $item['bytes'] ) ? (int) $item['bytes'] : 0;
			$dead_id = '';
			if ( isset( $item['dead']['id'] ) ) {
				$dead_id = (string) $item['dead']['id'];
			} elseif ( isset( $item['id'] ) ) {
				$dead_id = (string) $item['id'];
			}
			$backup_dead = ( 0 === strpos( $dead_id, 'backup' ) );
			$backup_name = false !== stripos( $base, 'backup' );
			$critical    = ! $is_dir && (
				DeadWeightWebRootCheck::is_critical_filename( $base )
				|| in_array( $dead_id, array( 'archive', 'sql_large' ), true )
			);
			$risky       = $backup_dead || $backup_name || $critical;
			if ( ! $risky || isset( $seen[ $path ] ) ) {
				continue;
			}
			if ( $is_dir && $bytes <= 0 ) {
				continue;
			}
			$seen[ $path ] = true;
			$out[]         = array(
				'path'   => $path,
				'bytes'  => $bytes,
				'is_dir' => $is_dir,
			);
		}
		return $out;
	}
}
