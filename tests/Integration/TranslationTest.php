<?php
/**
 * Main admin screen translates under de_DE.
 *
 * @package Cokama\SMTP
 */

namespace Cokama\SMTP\Tests\Integration;

use Cokama\SMTP\Admin\Screens;
use Cokama\SMTP\Plugin;
use WP_UnitTestCase;

/**
 * Proof test for the bundled German translation catalog.
 */
final class TranslationTest extends WP_UnitTestCase {

	/**
	 * Render the main screen and assert a known German string appears while the English does not.
	 *
	 * @return void
	 */
	public function test_main_screen_is_translated_in_german() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$switched = switch_to_locale( 'de_DE' );
		$loaded   = load_textdomain( 'cokama-smtp', COKAMA_SMTP_PATH . 'languages/cokama-smtp-de_DE.mo' );
		try {
			$this->assertTrue( $switched );
			$this->assertTrue( $loaded );
			$plugin = Plugin::instance();
			$core   = $plugin->core();
			if ( null === $core ) {
				$plugin->boot();
				$core = $plugin->core();
			}
			$this->assertNotNull( $core );
		$screens = new Screens( $core );
			ob_start();
			$screens->render();
			$html = (string) ob_get_clean();
			$this->assertStringContainsString( 'Test senden', $html );
			$this->assertStringNotContainsString( 'Send a test', $html );
		} finally {
			restore_previous_locale();
		}
	}
}
