<?php
/**
 * Reoon Email Verifier.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reoon adapter.
 */
class Wcve_Validator_Reoon implements Wcve_Validator {

	/**
	 * {@inheritdoc}
	 */
	public function check( $email ) {
		$key = Wcve_Settings::validator_key( 'reoon' );
		if ( ! $key ) {
			return new Wcve_Result( 'unknown', 'no_key' );
		}

		$mode = Wcve_Settings::get_one( 'reoon_mode', 'power' );
		if ( 'quick' !== $mode ) {
			$mode = 'power';
		}

		$url = add_query_arg(
			array(
				'email' => $email,
				'key'   => $key,
				'mode'  => $mode,
			),
			'https://emailverifier.reoon.com/api/v1/verify'
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 'power' === $mode ? 20 : 8,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new Wcve_Result( 'unknown', 'timeout' );
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return new Wcve_Result( 'unknown', 'http' );
		}
		if ( isset( $body['error'] ) ) {
			return new Wcve_Result( 'unknown', sanitize_text_field( (string) $body['error'] ) );
		}
		if ( 200 !== (int) $code ) {
			return new Wcve_Result( 'unknown', 'http_' . (int) $code );
		}

		$status = isset( $body['status'] ) ? strtolower( (string) $body['status'] ) : '';

		if ( ! empty( $body['is_disabled'] ) || ! empty( $body['has_inbox_full'] ) ) {
			return new Wcve_Result( 'invalid', ! empty( $body['has_inbox_full'] ) ? 'inbox_full' : 'disabled' );
		}
		if ( array_key_exists( 'is_deliverable', $body ) && false === $body['is_deliverable'] ) {
			return new Wcve_Result( 'invalid', $status ? $status : 'undeliverable' );
		}
		if ( ! empty( $body['is_catch_all'] ) ) {
			return new Wcve_Result( 'risky', 'catch_all' );
		}

		if ( in_array( $status, array( 'safe', 'valid', 'deliverable' ), true ) ) {
			return new Wcve_Result( 'valid', $status );
		}
		if ( in_array( $status, array( 'invalid', 'disabled', 'spamtrap', 'inbox_full', 'disposable' ), true ) ) {
			return new Wcve_Result( 'invalid', $status );
		}
		if ( in_array( $status, array( 'risky', 'catch_all', 'role_account', 'role' ), true ) ) {
			return new Wcve_Result( 'risky', $status );
		}

		return new Wcve_Result( 'unknown', $status ? $status : 'unknown' );
	}
}
