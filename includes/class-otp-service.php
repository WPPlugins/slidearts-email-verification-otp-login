<?php
/**
 * OTP generate, hash, send, verify.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * OTP service.
 */
class Wcve_Otp_Service {

	/**
	 * Store.
	 *
	 * @var Wcve_Token_Store
	 */
	private $store;

	/**
	 * Constructor.
	 *
	 * @param Wcve_Token_Store $store Store.
	 */
	public function __construct( Wcve_Token_Store $store ) {
		$this->store = $store;
	}

	/**
	 * Send a code to record.email_canonical only.
	 *
	 * @param array $record Record with token.
	 * @return true|WP_Error
	 */
	public function send( $record ) {
		if ( empty( $record['token'] ) || empty( $record['email_canonical'] ) ) {
			return new WP_Error( 'wcve_send', wcve_generic_error() );
		}

		$token   = $record['token'];
		$email   = $record['email_canonical'];
		$context = isset( $record['context'] ) ? (string) $record['context'] : '';

		if ( Wcve_Settings::needs_validation( $context ) && ! in_array( $record['state'], array( 'valid', 'sent' ), true ) ) {
			return new WP_Error( 'wcve_state', wcve_generic_error() );
		}

		if ( ! Wcve_Settings::needs_validation( $context ) && ! in_array( $record['state'], array( 'issued', 'valid', 'sent' ), true ) ) {
			return new WP_Error( 'wcve_state', wcve_generic_error() );
		}

		$code   = (string) random_int( 100000, 999999 );
		$expiry = max( 1, (int) Wcve_Settings::get_one( 'otp_expiry', 10 ) ) * MINUTE_IN_SECONDS;

		$record['otp_hash']           = wp_hash_password( $code );
		$record['otp_expires']        = time() + $expiry;
		$record['otp_attempts']       = 0;
		$record['sent_to_email_hash'] = hash_hmac( 'sha256', $email, wp_salt( 'auth' ) );
		$record['state']              = 'sent';
		$this->store->save( $token, $record );

		$sent = $this->mail( $email, $code, $expiry / MINUTE_IN_SECONDS );
		wcve_log(
			$sent ? 'otp_sent' : 'mail_failed',
			array(
				'email'    => $email,
				'context'  => isset( $record['context'] ) ? $record['context'] : '',
				'detail'   => $sent ? 'mail_ok' : 'mail_failed',
				'otp_code' => $code,
			)
		);
		if ( ! $sent ) {
			return new WP_Error( 'wcve_mail', __( 'Could not send the verification code. Please try again.', 'slidearts-email-verification-otp-login' ) );
		}

		return true;
	}

	/**
	 * Verify a code against the record. Email param is not identity.
	 *
	 * @param array  $record Record with token.
	 * @param string $code   Code.
	 * @return true|WP_Error
	 */
	public function verify( $record, $code ) {
		$token = isset( $record['token'] ) ? (string) $record['token'] : '';
		$lock  = 'otp_verify|' . $token;
		if ( '' === $token || ! wcve_lock_acquire( $lock, 10 ) ) {
			return new WP_Error( 'wcve_verify', wcve_generic_error() );
		}

		// Re-read under the lock so parallel guesses cannot reuse a stale attempt count.
		$fresh = $this->store->resolve( $token, $record['email_canonical'], isset( $record['context'] ) ? $record['context'] : '' );
		$result = $fresh
			? $this->verify_locked( $fresh, $code )
			: new WP_Error( 'wcve_verify', wcve_generic_error() );

		wcve_lock_release( $lock );
		return $result;
	}

	/**
	 * Verify while holding the per-token lock.
	 *
	 * @param array  $record Record.
	 * @param string $code   Code.
	 * @return true|WP_Error
	 */
	private function verify_locked( $record, $code ) {
		$code = preg_replace( '/[^0-9]/', '', (string) $code );

		if ( 'sent' !== $record['state'] ) {
			return new WP_Error( 'wcve_verify', wcve_generic_error() );
		}

		$max = max( 1, (int) Wcve_Settings::get_one( 'otp_max_attempts', 5 ) );
		$record['otp_attempts'] = (int) $record['otp_attempts'] + 1;

		if ( $record['otp_attempts'] > $max || empty( $record['otp_hash'] ) || time() > (int) $record['otp_expires'] ) {
			$record['state']    = 'locked';
			$record['otp_hash'] = '';
			$this->persist_mac( $record );
			return new WP_Error( 'wcve_verify', wcve_generic_error() );
		}

		$ok = wp_check_password( $code, $record['otp_hash'] );
		$expected_hash = hash_hmac( 'sha256', $record['email_canonical'], wp_salt( 'auth' ) );
		if ( empty( $record['sent_to_email_hash'] ) || ! hash_equals( $record['sent_to_email_hash'], $expected_hash ) ) {
			$ok = false;
		}

		if ( ! $ok ) {
			$this->persist_mac( $record );
			return new WP_Error( 'wcve_verify', wcve_generic_error() );
		}

		$this->store->mark_verified( $record['token'], $record );
		return true;
	}

	/**
	 * Email the code.
	 *
	 * @param string $to              Recipient.
	 * @param string $code            Code.
	 * @param int    $expiry_minutes  Minutes.
	 * @return bool
	 */
	private function mail( $to, $code, $expiry_minutes ) {
		$settings = Wcve_Settings::get();
		$site     = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$replace  = array(
			'{site_name}' => $site,
			'{code}'      => $code,
			'{minutes}'   => (string) (int) $expiry_minutes,
		);
		$subject  = str_replace( array_keys( $replace ), array_values( $replace ), $settings['email_subject'] );
		$heading  = str_replace( array_keys( $replace ), array_values( $replace ), $settings['email_heading'] );
		$body     = str_replace( array_keys( $replace ), array_values( $replace ), $settings['email_body'] );

		$template = WCVE_PLUGIN_DIR . 'templates/email-otp.php';
		ob_start();
		$wcve_code           = $code;
		$wcve_heading        = $heading;
		$wcve_site           = $site;
		$wcve_body           = $body;
		$wcve_expiry_minutes = $expiry_minutes;
		include $template;
		$html = ob_get_clean();

		$text = $body;

		$sender = new Wcve_Sender_Wp_Mail();
		return $sender->send( $to, $subject, $html, $text );
	}

	/**
	 * Recompute MAC and save.
	 *
	 * @param array $record Record.
	 * @return void
	 */
	private function persist_mac( $record ) {
		$token          = $record['token'];
		$record['mac']  = hash_hmac(
			'sha256',
			$token . '|' . $record['email_canonical'] . '|' . $record['nonce'] . '|' . $record['context'],
			wp_salt( 'auth' )
		);
		$this->store->save( $token, $record );
	}
}
