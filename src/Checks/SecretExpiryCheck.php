<?php
/**
 * Microsoft client secret expiry countdown.
 *
 * @package Cokama\SMTP
 */

namespace Cokama\SMTP\Checks;

use Cokama\SMTP\Log\Alerts;
use Cokama\SMTP\Settings\Settings;
use Cokama\SMTP\Vendor\Cokama\Core\Checks\Check;
use Cokama\SMTP\Vendor\Cokama\Core\Checks\Result;

/**
 * Warns 30 days before the client secret stops working.
 */
final class SecretExpiryCheck implements Check {

	/**
	 * {@inheritDoc}
	 */
	public function id() {
		return 'secret_expiry';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label() {
		return __( 'Microsoft client secret expiry', 'cokama-smtp' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function group() {
		return 'setup';
	}

	/**
	 * {@inheritDoc}
	 */
	public function run() {
		if ( 'microsoft' !== Settings::mailer() ) {
			return Result::info(
				$this->label(),
				__( 'Only used with the Microsoft 365 mailer.', 'cokama-smtp' )
			);
		}
		$fix     = __( 'In the Entra admin centre open the app registration → Certificates & secrets → New client secret. Paste the new Value and its expiry date on the Setup tab, then delete the old secret.', 'cokama-smtp' );
		$actions = array(
			array(
				'label' => __( 'Open Setup', 'cokama-smtp' ),
				'url'   => admin_url( 'admin.php?page=cokama-smtp&tab=setup' ),
			),
		);
		$days    = Alerts::days_until_secret_expiry();
		$expiry  = (string) Settings::get( 'ms_secret_expiry' );

		if ( null === $days ) {
			return Result::recommended(
				__( 'Secret expiry date not entered', 'cokama-smtp' ),
				__( 'Microsoft client secrets stop working on a fixed date, and email silently stops when they do. Enter the date shown in the "Expires" column under Certificates & secrets so we can warn you two weeks before.', 'cokama-smtp' ),
				array( 'actions' => $actions )
			);
		}
		if ( $days < 0 ) {
			return Result::critical(
				/* translators: %s: date */
				sprintf( __( 'The client secret expired on %s', 'cokama-smtp' ), $expiry ),
				__( 'Microsoft no longer accepts it, so the site cannot send email.', 'cokama-smtp' ),
				array(
					'fix'     => $fix,
					'actions' => $actions,
				)
			);
		}
		if ( $days <= 30 ) {
			return Result::recommended(
				/* translators: %d: days */
				sprintf( _n( 'The client secret expires in %d day', 'The client secret expires in %d days', $days, 'cokama-smtp' ), $days ),
				/* translators: %s: date */
				sprintf( __( 'It expires on %s. Replace it before then to avoid an outage.', 'cokama-smtp' ), $expiry ),
				array(
					'fix'     => $fix,
					'actions' => $actions,
				)
			);
		}
		return Result::good(
			/* translators: %d: days */
			sprintf( _n( 'Client secret valid for %d more day', 'Client secret valid for %d more days', $days, 'cokama-smtp' ), $days ),
			/* translators: %s: date */
			sprintf( __( 'Expires on %s. We will email you two weeks before.', 'cokama-smtp' ), $expiry )
		);
	}
}
