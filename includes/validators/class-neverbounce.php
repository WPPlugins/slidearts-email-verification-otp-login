<?php
/**
 * NeverBounce single check.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * NeverBounce adapter.
 */
class Wcve_Validator_Neverbounce implements Wcve_Validator {

	/**
	 * {@inheritdoc}
	 */
	public function check( $email ) {
		$key = Wcve_Settings::validator_key( 'neverbounce' );
		if ( ! $key ) {
			return new Wcve_Result( 'unknown', 'no_key' );
		}

		$response = wp_remote_post(
			'https://api.neverbounce.com/v4/single/check',
			array(
				'timeout' => 8,
				'headers' => array(
					'Content-Type' => 'application/json',
					'Accept'       => 'application/json',
				),
				'body'    => wp_json_encode(
					array(
						'key'   => $key,
						'email' => $email,
					)
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new Wcve_Result( 'unknown', 'timeout' );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return new Wcve_Result( 'unknown', 'http' );
		}

		$result = isset( $body['result'] ) ? strtolower( (string) $body['result'] ) : '';

		if ( 'valid' === $result ) {
			return new Wcve_Result( 'valid', $result );
		}
		if ( in_array( $result, array( 'invalid', 'disposable' ), true ) ) {
			return new Wcve_Result( 'invalid', $result );
		}
		if ( 'catchall' === $result ) {
			return new Wcve_Result( 'risky', $result );
		}

		return new Wcve_Result( 'unknown', $result ? $result : 'unknown' );
	}
}
