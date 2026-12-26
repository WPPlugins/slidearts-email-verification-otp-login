<?php
/**
 * Normalized validation result.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Result value.
 */
class Wcve_Result {

	/**
	 * valid|invalid|risky|unknown
	 *
	 * @var string
	 */
	public $status;

	/**
	 * Machine reason.
	 *
	 * @var string
	 */
	public $reason;

	/**
	 * Constructor.
	 *
	 * @param string $status Status.
	 * @param string $reason Reason.
	 */
	public function __construct( $status, $reason = '' ) {
		$this->status = $status;
		$this->reason = $reason;
	}

	/**
	 * Allowed for OTP send / validate-only pass, applying admin policy.
	 *
	 * @return bool
	 */
	public function allowed() {
		if ( 'valid' === $this->status ) {
			return true;
		}

		$settings = Wcve_Settings::get();
		$reason   = strtolower( (string) $this->reason );

		if ( 'invalid' === $this->status ) {
			if ( 'disposable' === $reason ) {
				return '1' !== (string) $settings['block_disposable'];
			}
			if ( in_array( $reason, array( 'role', 'role_account' ), true ) ) {
				return '1' !== (string) $settings['block_role'];
			}
			return '1' !== (string) $settings['block_undeliverable'];
		}

		if ( 'risky' === $this->status ) {
			if ( in_array( $reason, array( 'catch_all', 'catchall', 'catch-all' ), true ) ) {
				return '1' !== (string) $settings['block_catchall'];
			}
			if ( in_array( $reason, array( 'role', 'role_account' ), true ) ) {
				return '1' !== (string) $settings['block_role'];
			}
			return '1' !== (string) $settings['block_risky'];
		}

		if ( 'unknown' === $this->status ) {
			return '1' !== (string) $settings['block_unknown'];
		}

		return false;
	}
}
