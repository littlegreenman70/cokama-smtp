<?php
/**
 * WP-CLI commands.
 *
 * @package Cokama\SMTP
 */

namespace Cokama\SMTP\Cli;

use Cokama\SMTP\Mail\Router;
use Cokama\SMTP\Settings\Settings;
use Cokama\SMTP\Support\ErrorTranslator;

/**
 * Send a test email and show the current configuration from the command line.
 */
final class Command {

	/**
	 * Register with WP-CLI when available.
	 *
	 * @return void
	 */
	public static function register() {
		if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( '\WP_CLI' ) ) {
			\WP_CLI::add_command( 'cokama-smtp', __CLASS__ );
		}
	}

	/**
	 * Send a test email.
	 *
	 * ## OPTIONS
	 *
	 * <to>
	 * : Recipient address.
	 *
	 * ## EXAMPLES
	 *
	 *     wp cokama-smtp test you@example.com
	 *
	 * @param array<int,string>    $args       Positional.
	 * @param array<string,string> $assoc_args Named.
	 * @return void
	 */
	public function test( $args, $assoc_args ) {
		unset( $assoc_args );
		$to = isset( $args[0] ) ? sanitize_email( $args[0] ) : '';
		if ( '' === $to ) {
			\WP_CLI::error( __( 'Give a valid email address.', 'cokama-smtp' ) );
		}
		$error   = '';
		$capture = static function ( $wp_error ) use ( &$error ) {
			if ( $wp_error instanceof \WP_Error ) {
				$error = $wp_error->get_error_message();
			}
		};
		add_action( 'wp_mail_failed', $capture );
		$sent = wp_mail( $to, 'Test email from ' . wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES ), 'This test email was sent by Cokama SMTP from WP-CLI.' );
		remove_action( 'wp_mail_failed', $capture );

		if ( $sent ) {
			\WP_CLI::success(
				sprintf(
				/* translators: 1: recipient email address, 2: mailer name */
					__( 'Sent to %1$s through %2$s.', 'cokama-smtp' ),
					$to,
					Router::last_mailer()
				)
			);
			return;
		}
		$explained = ErrorTranslator::explain( $error, Router::last_mailer() );
		\WP_CLI::line( $explained['title'] );
		\WP_CLI::line( $explained['explain'] );
		\WP_CLI::line(
			sprintf(
			/* translators: %s: suggested fix */
				__( 'Fix: %s', 'cokama-smtp' ),
				$explained['fix']
			)
		);
		\WP_CLI::error(
			sprintf(
			/* translators: %s: raw error */
				__( 'Technical message: %s', 'cokama-smtp' ),
				$error
			)
		);
	}

	/**
	 * Show the active mailer and From address (never secrets).
	 *
	 * @param array<int,string>    $args       Positional.
	 * @param array<string,string> $assoc_args Named.
	 * @return void
	 */
	public function status( $args, $assoc_args ) {
		unset( $args, $assoc_args );
		\WP_CLI::line(
			sprintf(
			/* translators: %s: active mailer name */
				__( 'Mailer:       %s', 'cokama-smtp' ),
				Settings::mailer()
			)
		);
		\WP_CLI::line(
			sprintf(
			/* translators: %s: sender email address */
				__( 'From address: %s', 'cokama-smtp' ),
				Settings::from_email()
			)
		);
		\WP_CLI::line(
			sprintf(
			/* translators: %s: whether logging is on or off */
				__( 'Logging:      %s', 'cokama-smtp' ),
				Settings::get( 'log_enabled' ) ? __( 'on', 'cokama-smtp' ) : __( 'off', 'cokama-smtp' )
			)
		);
	}
}
