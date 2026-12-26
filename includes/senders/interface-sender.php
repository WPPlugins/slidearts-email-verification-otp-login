<?php
/**
 * Mail sender contract.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * OTP mailer.
 */
interface Wcve_Sender {

	/**
	 * Send a message.
	 *
	 * @param string $to      Recipient.
	 * @param string $subject Subject.
	 * @param string $html    HTML body.
	 * @param string $text    Text body.
	 * @return bool
	 */
	public function send( $to, $subject, $html, $text );
}
