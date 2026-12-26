<?php
/**
 * wp_mail sender.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Default mailer.
 */
class Wcve_Sender_Wp_Mail implements Wcve_Sender {

	/**
	 * {@inheritdoc}
	 */
	public function send( $to, $subject, $html, $text ) {
		$from_email = Wcve_Settings::from_email();
		$from_name  = str_replace( array( "\r", "\n", '<', '>' ), '', sanitize_text_field( Wcve_Settings::from_name() ) );
		$headers    = array(
			'Content-Type: text/html; charset=UTF-8',
		);
		if ( $from_email && is_email( $from_email ) ) {
			$headers[] = 'From: ' . $from_name . ' <' . $from_email . '>';
		}
		return wp_mail( $to, $subject, $html, $headers );
	}
}
