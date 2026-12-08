<?php
/**
 * PHPStan bootstrap stubs.
 *
 * @package Cokama\SMTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', '/tmp/wordpress/' );
}
if ( ! defined( 'WPINC' ) ) {
	define( 'WPINC', 'wp-includes' );
}
if ( ! defined( 'COKAMA_SMTP_VERSION' ) ) {
	define( 'COKAMA_SMTP_VERSION', '1.2.21' );
}
if ( ! defined( 'COKAMA_SMTP_FILE' ) ) {
	define( 'COKAMA_SMTP_FILE', '/tmp/cokama-smtp/cokama-smtp.php' );
}
if ( ! defined( 'COKAMA_SMTP_PATH' ) ) {
	define( 'COKAMA_SMTP_PATH', '/tmp/cokama-smtp/' );
}
if ( ! defined( 'COKAMA_SMTP_URL' ) ) {
	define( 'COKAMA_SMTP_URL', 'https://example.com/wp-content/plugins/cokama-smtp/' );
}
if ( ! defined( 'COKAMA_SMTP_MIN_PHP' ) ) {
	define( 'COKAMA_SMTP_MIN_PHP', '7.4' );
}
if ( ! defined( 'COKAMA_SMTP_MIN_WP' ) ) {
	define( 'COKAMA_SMTP_MIN_WP', '6.5' );
}

if ( ! class_exists( '\Cokama\SMTP\Vendor\Cokama\Core\Core' ) && is_readable( dirname( __DIR__ ) . '/vendor-prefixed/autoload.php' ) ) {
	require_once dirname( __DIR__ ) . '/vendor-prefixed/autoload.php';
}
