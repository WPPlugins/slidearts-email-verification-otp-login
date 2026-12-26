<?php
/**
 * Server-side submit gate.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Asserts the submitted email matches a verified token.
 */
class Wcve_Gate {

	/**
	 * Store.
	 *
	 * @var Wcve_Token_Store
	 */
	private $store;

	/**
	 * Validators.
	 *
	 * @var Wcve_Validator_Registry
	 */
	private $validators;

	/**
	 * Constructor.
	 *
	 * @param Wcve_Token_Store        $store      Store.
	 * @param Wcve_Validator_Registry $validators Validators.
	 */
	public function __construct( Wcve_Token_Store $store, Wcve_Validator_Registry $validators ) {
		$this->store      = $store;
		$this->validators = $validators;
	}

	/**
	 * Block unless the submitted email is verified.
	 *
	 * @param string $email   Submitted email.
	 * @param string $context Context.
	 * @param string $token   Token from POST or session.
	 * @return true|WP_Error
	 */
	public function assert( $email, $context, $token ) {
		$email  = wcve_canonical_email( $email );
		$result = $this->evaluate( $email, $context, $token );
		if ( is_wp_error( $result ) ) {
			wcve_log(
				'submit_blocked',
				array(
					'email'   => $email,
					'context' => $context,
					'detail'  => $result->get_error_message(),
				)
			);
		}
		return $result;
	}

	/**
	 * Evaluate without logging.
	 *
	 * @param string $email   Canonical email.
	 * @param string $context Context.
	 * @param string $token   Token.
	 * @return true|WP_Error
	 */
	private function evaluate( $email, $context, $token ) {
		if ( '' === $email ) {
			return new WP_Error( 'wcve_gate', __( 'Please enter a valid email address.', 'slidearts-email-verification-otp-login' ) );
		}

		if ( ! Wcve_Settings::form_enabled( $context ) ) {
			return true;
		}

		if ( in_array( $context, array( 'register', 'wc_register', 'checkout' ), true )
			&& '1' === (string) Wcve_Settings::get_one( 'logged_in_bypass', '1' )
			&& is_user_logged_in()
		) {
			$user = wp_get_current_user();
			$meta = (array) get_user_meta( $user->ID, 'wcve_verified_emails', true );
			if ( strtolower( $user->user_email ) === $email || in_array( $email, $meta, true ) ) {
				return true;
			}
		}

		if ( ! $token ) {
			if ( Wcve_Settings::needs_otp( $context ) ) {
				return new WP_Error( 'wcve_gate', __( 'Please confirm your email address before continuing.', 'slidearts-email-verification-otp-login' ) );
			}
			$result = $this->validators->check( $email, $context );
			if ( $result->allowed() || ( 'login' === $context && Wcve_Settings::login_allows_invalid() ) ) {
				return true;
			}
			return new WP_Error( 'wcve_gate', __( 'That email address cannot be used.', 'slidearts-email-verification-otp-login' ) );
		}

		$record = $this->store->resolve( $token, $email, $context );
		if ( ! $record ) {
			return new WP_Error( 'wcve_gate', __( 'Please confirm your email address before continuing.', 'slidearts-email-verification-otp-login' ) );
		}

		if ( Wcve_Settings::needs_otp( $context ) ) {
			if ( 'verified' !== $record['state'] ) {
				return new WP_Error( 'wcve_gate', __( 'Please confirm your email address before continuing.', 'slidearts-email-verification-otp-login' ) );
			}
			if ( empty( $record['verified_at'] ) || ( time() - (int) $record['verified_at'] ) > Wcve_Token_Store::VERIFY_TTL ) {
				return new WP_Error( 'wcve_gate', __( 'Please confirm your email address before continuing.', 'slidearts-email-verification-otp-login' ) );
			}
			return true;
		}

		if ( 'valid' !== $record['state'] && 'verified' !== $record['state'] ) {
			return new WP_Error( 'wcve_gate', __( 'That email address cannot be used.', 'slidearts-email-verification-otp-login' ) );
		}

		return true;
	}

	/**
	 * Consume after success and remember the email on the user.
	 *
	 * @param string $email   Email.
	 * @param string $context Context.
	 * @param string $token   Token.
	 * @param int    $user_id User id if known.
	 * @return void
	 */
	public function consume( $email, $context, $token, $user_id = 0 ) {
		$email = wcve_canonical_email( $email );
		if ( $token && $email ) {
			$this->store->claim( $token, $email, $context );
			wcve_log(
				'submit_ok',
				array(
					'email'   => $email,
					'context' => $context,
					'user_id' => $user_id,
					'detail'  => 'verified',
				)
			);
		}
		if ( $user_id && $email ) {
			$meta = (array) get_user_meta( $user_id, 'wcve_verified_emails', true );
			if ( ! in_array( $email, $meta, true ) ) {
				$meta[] = $email;
				update_user_meta( $user_id, 'wcve_verified_emails', array_values( array_filter( $meta ) ) );
			}
		}
	}
}
