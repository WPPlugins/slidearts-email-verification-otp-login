<?php
/**
 * Syntax, MX, disposable list.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Free built-in checks.
 */
class Wcve_Validator_Builtin implements Wcve_Validator {

	/**
	 * {@inheritdoc}
	 */
	public function check( $email ) {
		if ( ! wcve_canonical_email( $email ) ) {
			return new Wcve_Result( 'invalid', 'format' );
		}

		$domain = substr( strrchr( $email, '@' ), 1 );
		$list   = $this->disposable_domains();
		if ( in_array( $domain, $list, true ) ) {
			return new Wcve_Result( 'invalid', 'disposable' );
		}

		if ( function_exists( 'checkdnsrr' ) && ! checkdnsrr( $domain, 'MX' ) && ! checkdnsrr( $domain, 'A' ) ) {
			return new Wcve_Result( 'invalid', 'mx' );
		}

		return new Wcve_Result( 'valid', 'builtin' );
	}

	/**
	 * Disposable domains.
	 *
	 * @return array
	 */
	private function disposable_domains() {
		static $cached = null;
		if ( null !== $cached ) {
			return $cached;
		}
		$file = WCVE_PLUGIN_DIR . 'data/disposable-domains.txt';
		$raw  = is_readable( $file ) ? file( $file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) : array();
		$raw  = array_map( 'strtolower', array_map( 'trim', $raw ) );
		$cached = apply_filters( 'wcve_disposable_domains', $raw );
		return $cached;
	}
}
