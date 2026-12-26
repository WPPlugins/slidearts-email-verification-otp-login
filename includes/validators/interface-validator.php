<?php
/**
 * Validator contract.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email validator.
 */
interface Wcve_Validator {

	/**
	 * Check an address.
	 *
	 * @param string $email Canonical email.
	 * @return Wcve_Result
	 */
	public function check( $email );
}
