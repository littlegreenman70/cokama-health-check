<?php
/**
 * Plugin bootstrap.
 *
 * @package Cokama\HealthCheck
 */

namespace Cokama\HealthCheck;

use Cokama\HealthCheck\Admin\Ajax;
use Cokama\HealthCheck\Admin\Screens;
use Cokama\HealthCheck\Checks\Database\AutoloadSizeCheck;
use Cokama\HealthCheck\Checks\Database\DatabaseSizeCheck;
use Cokama\HealthCheck\Checks\Database\LeftoverTablesCheck;
use Cokama\HealthCheck\Checks\Database\RevisionsTransientsCheck;
use Cokama\HealthCheck\Checks\Disk\DeadWeightWebRootCheck;
use Cokama\HealthCheck\Checks\Disk\DiskFreeCheck;
use Cokama\HealthCheck\Checks\Server\HttpsCheck;
use Cokama\HealthCheck\Checks\Server\MemoryLimitCheck;
use Cokama\HealthCheck\Checks\Server\PhpExtensionsCheck;
use Cokama\HealthCheck\Checks\Server\PhpLimitsCheck;
use Cokama\HealthCheck\Checks\Server\PhpVersionCheck;
use Cokama\HealthCheck\Checks\Server\ServerSoftwareCheck;
use Cokama\HealthCheck\Checks\WordPress\CronCheck;
use Cokama\HealthCheck\Checks\WordPress\DebugDisplayCheck;
use Cokama\HealthCheck\Checks\WordPress\FileEditorCheck;
use Cokama\HealthCheck\Checks\WordPress\InactivePluginsThemesCheck;
use Cokama\HealthCheck\Checks\WordPress\ObjectCacheCheck;
use Cokama\HealthCheck\Checks\WordPress\RestApiCheck;
use Cokama\HealthCheck\Checks\WordPress\UpdatesCheck;
use Cokama\HealthCheck\Cli\Command;
use Cokama\HealthCheck\Vendor\Cokama\Core\Checks\SiteHealthBridge;
use Cokama\HealthCheck\Vendor\Cokama\Core\Core;
use Cokama\HealthCheck\Vendor\Cokama\Core\Filesystem\SizeScanner;

/**
 * Singleton plugin entry.
 */
final class Plugin {

	/**
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * @var Core|null
	 */
	private $core = null;

	/**
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * @return Core|null
	 */
	public function core() {
		return $this->core;
	}

	/**
	 * Boot core, checks, jobs, menu, bridges.
	 *
	 * @return void
	 */
	public function boot() {
		if ( null !== $this->core ) {
			return;
		}

		$cap = is_multisite() ? 'manage_network_options' : 'manage_options';

		$this->core = Core::boot(
			array(
				'plugin_file'   => COKAMA_HC_FILE,
				'slug'          => 'cokama-health-check',
				'prefix'        => 'cokama_hc',
				'name'          => __( 'Health Check', 'cokama-health-check' ),
				'version'       => COKAMA_HC_VERSION,
				'text_domain'   => 'cokama-health-check',
				'capability'    => $cap,
				'wporg_url'     => 'https://wordpress.org/plugins/cokama-health-check/',
				'description'   => __( 'Read-only health check: server, WordPress, database, disk space and dead weight, with plain-English fixes.', 'cokama-health-check' ),
				'icon'          => 'dashicons-heart',
				'tagline'       => __( 'Read-only: never changes your site\'s settings, content or files.', 'cokama-health-check' ),
				'site_page_url' => 'https://iworks.ie/wp-tools/health-check/',
				'service_line'  => __( 'Rather someone fixed these for you? iWorks Ireland can look after your site on a yearly plan →', 'cokama-health-check' ),
			)
		);

		foreach ( $this->checks() as $check ) {
			$this->core->checks()->add( $check );
		}

		$this->core->jobs()->add( new SizeScanner() );

		$screens = new Screens( $this->core );
		$this->core->menu()->add_submenu(
			__( 'Health Check', 'cokama-health-check' ),
			__( 'Health Check', 'cokama-health-check' ),
			'cokama-health-check',
			array( $screens, 'render' )
		);

		$bridge = new SiteHealthBridge(
			$this->core->checks(),
			array( 'php_version', 'autoload_size', 'wp_cron', 'dead_weight_web_root' ),
			'Cokama Health Check'
		);
		$bridge->hooks();

		$ajax = new Ajax();
		$ajax->hooks();

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		Command::register();
	}

	/**
	 * Plugin JS for caching results, disk finish, test email.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( null === $this->core || ! $this->core->is_our_screen( $hook ) ) {
			return;
		}
		wp_enqueue_script(
			'cokama-hc-admin',
			COKAMA_HC_URL . 'assets/js/admin.js',
			array( 'cokama_hc-iwt-core' ),
			COKAMA_HC_VERSION,
			true
		);
		wp_localize_script(
			'cokama-hc-admin',
			'cokama_hcAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'strings' => array(
					'emailSending' => __( 'Sending…', 'cokama-health-check' ),
					'diskSaving'   => __( 'Saving disk summary…', 'cokama-health-check' ),
				),
			)
		);
		wp_enqueue_style(
			'cokama-hc-admin',
			COKAMA_HC_URL . 'assets/css/admin.css',
			array( 'cokama_hc-iwt-core' ),
			COKAMA_HC_VERSION
		);
	}

	/**
	 * @return array<int,object>
	 */
	private function checks() {
		return array(
			new PhpVersionCheck(),
			new MemoryLimitCheck(),
			new PhpLimitsCheck(),
			new PhpExtensionsCheck(),
			new HttpsCheck(),
			new ServerSoftwareCheck(),
			new UpdatesCheck(),
			new InactivePluginsThemesCheck(),
			new DebugDisplayCheck(),
			new CronCheck(),
			new RestApiCheck(),
			new ObjectCacheCheck(),
			new FileEditorCheck(),
			new DatabaseSizeCheck(),
			new AutoloadSizeCheck(),
			new LeftoverTablesCheck(),
			new RevisionsTransientsCheck(),
			new DiskFreeCheck(),
			new DeadWeightWebRootCheck(),
		);
	}
}
