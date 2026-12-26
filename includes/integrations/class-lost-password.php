<?php
/**
 * Password reset validation and optional OTP.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocks reset emails until the account address passes the chosen checks.
 */
class Wcve_Integration_Lost_Password {

	/**
	 * Validators.
	 *
	 * @var Wcve_Validator_Registry
	 */
	private $validators;

	/**
	 * Gate.
	 *
	 * @var Wcve_Gate
	 */
	private $gate;

	/**
	 * Constructor.
	 *
	 * @param Wcve_Validator_Registry $validators Validators.
	 * @param Wcve_Gate               $gate       Gate.
	 */
	public function __construct( Wcve_Validator_Registry $validators, Wcve_Gate $gate ) {
		$this->validators = $validators;
		$this->gate       = $gate;
	}

	/**
	 * Hooks.
	 *
	 * Both WordPress and WooCommerce call lostpassword_post.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'lostpassword_post', array( $this, 'validate' ), 20, 2 );
	}

	/**
	 * Validate the account email, and require a code when that option is on.
	 *
	 * @param WP_Error      $errors    Errors.
	 * @param WP_User|false $user_data User data.
	 * @return void
	 */
	public function validate( $errors, $user_data ) {
		if ( ! ( $errors instanceof WP_Error ) || ! ( $user_data instanceof WP_User ) ) {
			return;
		}
		if ( ! Wcve_Settings::form_enabled( 'lostpassword' ) ) {
			return;
		}

		$email = wcve_canonical_email( $user_data->user_email );
		if ( '' === $email ) {
			return;
		}

		if ( Wcve_Settings::lostpassword_validation_active() ) {
			$checked = $this->validators->check( $email, 'lostpassword' );
			if ( ! $checked->allowed() ) {
				wcve_log(
					'submit_blocked',
					array(
						'email'   => $email,
						'user_id' => $user_data->ID,
						'context' => 'lostpassword',
						'detail'  => 'validation:' . $checked->reason,
					)
				);
				$errors->add(
					'wcve_lostpassword',
					__( 'We cannot send a password reset link to that email address.', 'slidearts-email-verification-otp-login' )
				);
				return;
			}
		}

		if ( ! Wcve_Settings::lostpassword_otp_required() ) {
			return;
		}

		$token  = wcve()->store->request_token( 'lostpassword' );
		$result = $this->gate->assert( $email, 'lostpassword', $token );
		if ( is_wp_error( $result ) ) {
			$errors->add(
				'wcve_lostpassword_otp',
				__( 'Enter the code sent to that email before requesting a reset link.', 'slidearts-email-verification-otp-login' )
			);
			return;
		}

		$this->gate->consume( $email, 'lostpassword', $token, $user_data->ID );
	}
}
