<?php
/**
 * Abuse limits, independent of token minting.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Transient counters.
 */
class Wcve_Rate_Limiter {

	/**
	 * Allow a check.
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	public function allow_check( $ip ) {
		$limit = (int) apply_filters( 'wcve_limit_checks_per_ip', 20 );
		return $this->hit( 'wcve_rl_check_ip_' . md5( $ip ), $limit, HOUR_IN_SECONDS );
	}

	/**
	 * Allow an OTP send.
	 *
	 * @param string $email Email.
	 * @param string $ip    IP.
	 * @return bool
	 */
	public function allow_send( $email, $ip ) {
		$email_limit = (int) apply_filters( 'wcve_limit_sends_per_email', 5 );
		$ip_limit    = (int) apply_filters( 'wcve_limit_sends_per_ip', 10 );
		if ( ! $this->hit( 'wcve_rl_send_email_' . md5( $email ), $email_limit, HOUR_IN_SECONDS ) ) {
			return false;
		}
		return $this->hit( 'wcve_rl_send_ip_' . md5( $ip ), $ip_limit, HOUR_IN_SECONDS );
	}

	/**
	 * Allow an OTP verify attempt.
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	public function allow_verify( $ip ) {
		$limit = (int) apply_filters( 'wcve_limit_verifies_per_ip', 30 );
		return $this->hit( 'wcve_rl_verify_ip_' . md5( $ip ), $limit, HOUR_IN_SECONDS );
	}

	/**
	 * Cooldown remaining for a send.
	 *
	 * @param string $email Email.
	 * @return int
	 */
	public function send_cooldown_remaining( $email ) {
		$seconds = (int) Wcve_Settings::get_one( 'otp_cooldown', 30 );
		$key     = 'wcve_cd_' . md5( $email );
		$started = get_transient( $key );
		if ( false === $started ) {
			return 0;
		}
		$left = $seconds - ( time() - (int) $started );
		return $left > 0 ? $left : 0;
	}

	/**
	 * Start send cooldown.
	 *
	 * @param string $email Email.
	 * @return void
	 */
	public function start_send_cooldown( $email ) {
		$seconds = (int) Wcve_Settings::get_one( 'otp_cooldown', 30 );
		set_transient( 'wcve_cd_' . md5( $email ), time(), max( 1, $seconds ) );
	}

	/**
	 * Increment and test a counter.
	 *
	 * @param string $key    Transient key.
	 * @param int    $limit  Max.
	 * @param int    $window Seconds.
	 * @return bool
	 */
	private function hit( $key, $limit, $window ) {
		$count = (int) get_transient( $key );
		if ( $count >= $limit ) {
			return false;
		}
		set_transient( $key, $count + 1, $window );
		return true;
	}
}
