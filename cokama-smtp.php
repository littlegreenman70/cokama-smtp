<?php
/**
 * Plugin Name:       Cokama SMTP
 * Plugin URI:        https://iworks.ie/wp-tools/smtp/
 * Description:       Send WordPress email through Microsoft 365 (Graph API), Google (Gmail API) or any SMTP server. Plain-English errors, deliverability checks and a size-capped email log. Nothing locked.
 * Version:           1.2.20
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Author:            iWorks Ireland
 * Author URI:        https://iworks.ie/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       cokama-smtp
 * Domain Path:       /languages
 *
 * @package Cokama\SMTP
 */

defined( 'ABSPATH' ) || exit;

define( 'COKAMA_SMTP_VERSION', '1.2.20' );
define( 'COKAMA_SMTP_FILE', __FILE__ );
define( 'COKAMA_SMTP_PATH', plugin_dir_path( __FILE__ ) );
define( 'COKAMA_SMTP_URL', plugin_dir_url( __FILE__ ) );
define( 'COKAMA_SMTP_MIN_PHP', '7.4' );
define( 'COKAMA_SMTP_MIN_WP', '6.5' );

/**
 * Admin notice when requirements are not met.
 *
 * @param string $message Notice text.
 * @return void
 */
function cokama_smtp_requirements_notice( $message ) {
	add_action(
		'admin_notices',
		static function () use ( $message ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $message ) . '</p></div>';
		}
	);
}

if ( version_compare( PHP_VERSION, COKAMA_SMTP_MIN_PHP, '<' ) ) {
	cokama_smtp_requirements_notice(
		sprintf(
			/* translators: 1: required PHP version, 2: current PHP version */
			__( 'Cokama SMTP requires PHP %1$s or higher. This site is running PHP %2$s.', 'cokama-smtp' ),
			COKAMA_SMTP_MIN_PHP,
			PHP_VERSION
		)
	);
	return;
}

global $wp_version;
if ( isset( $wp_version ) && version_compare( $wp_version, COKAMA_SMTP_MIN_WP, '<' ) ) {
	cokama_smtp_requirements_notice(
		sprintf(
			/* translators: 1: required WordPress version, 2: current WordPress version */
			__( 'Cokama SMTP requires WordPress %1$s or higher. This site is running WordPress %2$s.', 'cokama-smtp' ),
			COKAMA_SMTP_MIN_WP,
			$wp_version
		)
	);
	return;
}

$cokama_smtp_prefixed = COKAMA_SMTP_PATH . 'vendor-prefixed/autoload.php';
if ( ! is_readable( $cokama_smtp_prefixed ) ) {
	cokama_smtp_requirements_notice(
		__( 'Cokama SMTP is missing its vendor-prefixed library. Run composer install, or install the release zip from wordpress.org.', 'cokama-smtp' )
	);
	return;
}
require_once $cokama_smtp_prefixed;

$cokama_smtp_autoload = COKAMA_SMTP_PATH . 'vendor/autoload.php';
if ( is_readable( $cokama_smtp_autoload ) ) {
	require_once $cokama_smtp_autoload;
} else {
	spl_autoload_register(
		static function ( $class_name ) {
			$class_name = ltrim( $class_name, '\\' );
			$prefix     = 'Cokama\\SMTP\\';
			if ( 0 !== strpos( $class_name, $prefix ) ) {
				return;
			}
			$relative = substr( $class_name, strlen( $prefix ) );
			$file     = COKAMA_SMTP_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

register_activation_hook( __FILE__, array( 'Cokama\\SMTP\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Cokama\\SMTP\\Plugin', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		// Mail routing and logging do not depend on the admin UI library, so they
		// are wired up first: an email sent early in a request is still routed.
		\Cokama\SMTP\Plugin::instance()->boot_mail();

		if ( ! class_exists( '\Cokama\SMTP\Vendor\Cokama\Core\Core' ) ) {
			cokama_smtp_requirements_notice(
				__( 'Cokama SMTP could not load its shared tools library.', 'cokama-smtp' )
			);
			return;
		}
		// Boot after init so __() / translate() are not called too early (WP 6.7+).
		add_action(
			'init',
			static function () {
				\Cokama\SMTP\Plugin::instance()->boot();
			},
			5
		);
	},
	5
);
