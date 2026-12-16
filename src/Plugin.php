<?php
/**
 * Plugin bootstrap.
 *
 * @package Cokama\SMTP
 */

namespace Cokama\SMTP;

use Cokama\SMTP\Admin\Actions;
use Cokama\SMTP\Admin\Screens;
use Cokama\SMTP\Checks\ConflictsCheck;
use Cokama\SMTP\Checks\ConnectionCheck;
use Cokama\SMTP\Checks\CredentialsCheck;
use Cokama\SMTP\Checks\DkimCheck;
use Cokama\SMTP\Checks\DmarcCheck;
use Cokama\SMTP\Checks\FromAddressCheck;
use Cokama\SMTP\Checks\MailerCheck;
use Cokama\SMTP\Checks\RecentFailuresCheck;
use Cokama\SMTP\Checks\SecretExpiryCheck;
use Cokama\SMTP\Checks\SpfCheck;
use Cokama\SMTP\Cli\Command;
use Cokama\SMTP\Log\Alerts;
use Cokama\SMTP\Log\Logger;
use Cokama\SMTP\Mail\Router;
use Cokama\SMTP\Settings\Settings;
use Cokama\SMTP\Vendor\Cokama\Core\Checks\SiteHealthBridge;
use Cokama\SMTP\Vendor\Cokama\Core\Core;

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
	 * @var bool
	 */
	private $mail_booted = false;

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
	 * Capability for every screen and action.
	 *
	 * @return string
	 */
	public static function capability() {
		return is_multisite() ? 'manage_network_options' : 'manage_options';
	}

	/**
	 * @return Core|null
	 */
	public function core() {
		return $this->core;
	}

	/**
	 * Mail routing, logging and alerts (no admin UI dependency).
	 *
	 * @return void
	 */
	public function boot_mail() {
		if ( $this->mail_booted ) {
			return;
		}
		$this->mail_booted = true;

		( new Router() )->hooks();
		( new Logger() )->hooks();
		( new Alerts() )->hooks();

		if ( ! wp_next_scheduled( Logger::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', Logger::CRON_HOOK );
		}
		Command::register();
	}

	/**
	 * Admin UI: core, checks, menu, Site Health.
	 *
	 * @return void
	 */
	public function boot() {
		if ( null !== $this->core ) {
			return;
		}

		$this->core = Core::boot(
			array(
				'plugin_file'   => COKAMA_SMTP_FILE,
				'slug'          => 'cokama-smtp',
				'prefix'        => 'cokama_smtp',
				'name'          => __( 'SMTP', 'cokama-smtp' ),
				'version'       => COKAMA_SMTP_VERSION,
				'text_domain'   => 'cokama-smtp',
				'capability'    => self::capability(),
				'wporg_url'     => 'https://wordpress.org/plugins/cokama-smtp/',
				'description'   => __( 'Send email through Microsoft 365, Google or any SMTP server, with plain-English errors and deliverability checks.', 'cokama-smtp' ),
				'icon'          => 'dashicons-email-alt',
				'tagline'       => __( 'Reliable email for WordPress. Nothing locked, no upsells, nothing sent through third parties.', 'cokama-smtp' ),
				'site_page_url' => 'https://cokama.com/plugins/smtp/',
				'service_line'  => __( 'Want your email delivery looked after? iWorks Ireland can set it up and keep watch →', 'cokama-smtp' ),
			)
		);

		foreach ( $this->checks() as $check ) {
			$this->core->checks()->add( $check );
		}

		$screens = new Screens( $this->core );
		$this->core->menu()->add_submenu(
			__( 'SMTP', 'cokama-smtp' ),
			__( 'SMTP', 'cokama-smtp' ),
			'cokama-smtp',
			array( $screens, 'render' )
		);

		$bridge = new SiteHealthBridge(
			$this->core->checks(),
			array( 'mailer_configured', 'secret_expiry', 'recent_failures' ),
			'Cokama SMTP'
		);
		$bridge->hooks();

		( new Actions() )->hooks();

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( COKAMA_SMTP_FILE ), array( $this, 'action_links' ) );
	}

	/**
	 * Plugin JS/CSS on our screen.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( null === $this->core || false === strpos( (string) $hook, 'cokama-smtp' ) ) {
			return;
		}
		wp_enqueue_script( 'cokama-smtp-admin', COKAMA_SMTP_URL . 'assets/js/admin.js', array( 'cokama_smtp-iwt-core', 'wp-i18n' ), COKAMA_SMTP_VERSION, true );
		wp_set_script_translations( 'cokama-smtp-admin', 'cokama-smtp', COKAMA_SMTP_PATH . 'languages' );
		wp_enqueue_style( 'cokama-smtp-admin', COKAMA_SMTP_URL . 'assets/css/admin.css', array( 'cokama_smtp-iwt-core' ), COKAMA_SMTP_VERSION );
	}

	/**
	 * "Settings" link on the Plugins screen.
	 *
	 * @param array<int|string,string> $links Links.
	 * @return array<int|string,string>
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=cokama-smtp' ) ) . '">' . esc_html__( 'Settings', 'cokama-smtp' ) . '</a>' );
		return $links;
	}

	/**
	 * @return array<int,object>
	 */
	private function checks() {
		$checks = array(
			new MailerCheck(),
			new ConnectionCheck(),
			new FromAddressCheck(),
			new SpfCheck(),
			new DkimCheck(),
			new DmarcCheck(),
		);
		// Only relevant (and only shown) when Microsoft 365 is the mailer.
		if ( 'microsoft' === Settings::mailer() ) {
			$checks[] = new SecretExpiryCheck();
		}
		$checks[] = new RecentFailuresCheck();
		$checks[] = new ConflictsCheck();
		$checks[] = new CredentialsCheck();
		return $checks;
	}

	/**
	 * Activation: table and cron.
	 *
	 * @param bool $network_wide Network activation.
	 * @return void
	 */
	public static function activate( $network_wide = false ) {
		if ( is_multisite() && $network_wide ) {
			foreach ( get_sites( array( 'fields' => 'ids' ) ) as $site_id ) {
				switch_to_blog( (int) $site_id );
				Logger::install();
				restore_current_blog();
			}
			return;
		}
		Logger::install();
	}

	/**
	 * Deactivation: stop cron (data is kept until uninstall).
	 *
	 * @return void
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( Logger::CRON_HOOK );
	}
}
