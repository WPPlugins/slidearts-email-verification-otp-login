<?php
/**
 * WordPress registration.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WP register form gate.
 */
class Wcve_Integration_Wp_Register {

	/**
	 * Gate.
	 *
	 * @var Wcve_Gate
	 */
	private $gate;

	/**
	 * Constructor.
	 *
	 * @param Wcve_Gate $gate Gate.
	 */
	public function __construct( Wcve_Gate $gate ) {
		$this->gate = $gate;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'registration_errors', array( $this, 'errors' ), 20, 3 );
		add_action( 'user_register', array( $this, 'consume' ), 20, 1 );
	}

	/**
	 * Block registration unless verified.
	 *
	 * @param WP_Error $errors   Errors.
	 * @param string   $sanitized_user_login Login.
	 * @param string   $user_email Email.
	 * @return WP_Error
	 */
	public function errors( $errors, $sanitized_user_login, $user_email ) {
		if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return $errors;
		}
		if ( ! Wcve_Settings::form_enabled( 'register' ) ) {
			return $errors;
		}

		$token  = isset( $_POST['wcve_token'] ) ? sanitize_text_field( wp_unslash( $_POST['wcve_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$result = $this->gate->assert( $user_email, 'register', $token );
		if ( is_wp_error( $result ) ) {
			$errors->add( $result->get_error_code(), $result->get_error_message() );
		}
		return $errors;
	}

	/**
	 * Claim after the user exists.
	 *
	 * @param int $user_id User id.
	 * @return void
	 */
	public function consume( $user_id ) {
		if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		if ( ! Wcve_Settings::form_enabled( 'register' ) ) {
			return;
		}
		$user  = get_userdata( $user_id );
		$email = $user ? $user->user_email : '';
		$token = isset( $_POST['wcve_token'] ) ? sanitize_text_field( wp_unslash( $_POST['wcve_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$this->gate->consume( $email, 'register', $token, $user_id );
	}
}
