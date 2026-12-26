<?php
/**
 * ZeroBounce validate.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ZeroBounce adapter.
 */
class Wcve_Validator_Zerobounce implements Wcve_Validator {

	/**
	 * {@inheritdoc}
	 */
	public function check( $email ) {
		$key = Wcve_Settings::validator_key( 'zerobounce' );
		if ( ! $key ) {
			return new Wcve_Result( 'unknown', 'no_key' );
		}

		$url = add_query_arg(
			array(
				'api_key'    => $key,
				'email'      => $email,
				'ip_address' => '',
			),
			'https://api.zerobounce.net/v2/validate'
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 8,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new Wcve_Result( 'unknown', 'timeout' );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return new Wcve_Result( 'unknown', 'http' );
		}

		$status = isset( $body['status'] ) ? strtolower( (string) $body['status'] ) : '';

		if ( 'valid' === $status ) {
			return new Wcve_Result( 'valid', $status );
		}
		if ( in_array( $status, array( 'invalid', 'spamtrap', 'abuse', 'do_not_mail' ), true ) ) {
			return new Wcve_Result( 'invalid', $status );
		}
		if ( 'catch-all' === $status || 'catch_all' === $status ) {
			return new Wcve_Result( 'risky', $status );
		}

		return new Wcve_Result( 'unknown', $status ? $status : 'unknown' );
	}
}
