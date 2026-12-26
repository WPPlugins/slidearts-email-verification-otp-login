<?php
/**
 * WooCommerce My Account registration.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WC register gate.
 */
class Wcve_Integration_Wc_Register {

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
		add_filter( 'woocommerce_process_registration_errors', array( $this, 'errors' ), 20, 4 );
		add_filter( 'woocommerce_registration_errors', array( $this, 'store_api_errors' ), 20, 3 );
		add_action( 'woocommerce_created_customer', array( $this, 'consume' ), 20, 1 );
	}

	/**
	 * Defense in depth for account creation through the Store API.
	 *
	 * The checkout hook rejects the order first. This filter covers any other
	 * Store API path that calls wc_create_new_customer().
	 *
	 * @param WP_Error $errors   Errors.
	 * @param string   $username Username.
	 * @param string   $email    Email.
	 * @return WP_Error
	 */
	public function store_api_errors( $errors, $username, $email ) {
		if ( ! Wcve_Settings::woocommerce_active() || ! method_exists( WC(), 'is_store_api_request' ) || ! WC()->is_store_api_request() ) {
			return $errors;
		}
		if ( ! Wcve_Settings::form_enabled( 'checkout' ) ) {
			return $errors;
		}

		$policy = Wcve_Settings::store_api_policy();
		if ( 'allow' === $policy ) {
			return $errors;
		}

		if ( ! is_wp_error( $errors ) ) {
			$errors = new WP_Error();
		}

		if ( 'block' === $policy ) {
			$errors->add(
				'wcve_store_api_blocked',
				__( 'Account creation through Store API is unavailable while email verification is required.', 'slidearts-email-verification-otp-login' )
			);
			return $errors;
		}

		if ( ! Wcve_Settings::api_validator_active() ) {
			$errors->add(
				'wcve_store_api_unavailable',
				__( 'Email validation is not configured, so this account cannot be created.', 'slidearts-email-verification-otp-login' )
			);
			return $errors;
		}

		$checked = wcve()->validators->check_required( wcve_canonical_email( $email ), 'checkout' );
		if ( ! $checked->allowed() ) {
			$errors->add(
				'wcve_store_api_invalid',
				__( 'That email address cannot be used.', 'slidearts-email-verification-otp-login' )
			);
		}

		return $errors;
	}

	/**
	 * Block WC registration.
	 *
	 * @param WP_Error $errors   Errors.
	 * @param string   $username Username.
	 * @param string   $password Password.
	 * @param string   $email    Email.
	 * @return WP_Error
	 */
	public function errors( $errors, $username, $password, $email ) {
		if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return $errors;
		}
		if ( ! Wcve_Settings::woocommerce_active() || ! Wcve_Settings::form_enabled( 'wc_register' ) ) {
			return $errors;
		}
		if ( ! is_wp_error( $errors ) ) {
			$errors = new WP_Error();
		}

		$token  = wcve()->store->request_token( 'wc_register' );
		$result = $this->gate->assert( $email, 'wc_register', $token );
		if ( is_wp_error( $result ) ) {
			$errors->add( $result->get_error_code(), $result->get_error_message() );
		}
		return $errors;
	}

	/**
	 * Claim after customer create.
	 *
	 * @param int $customer_id User id.
	 * @return void
	 */
	public function consume( $customer_id ) {
		if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		if ( ! Wcve_Settings::form_enabled( 'wc_register' ) && ! Wcve_Settings::form_enabled( 'checkout' ) ) {
			return;
		}
		$user  = get_userdata( $customer_id );
		$email = $user ? $user->user_email : '';
		$token = wcve()->store->request_token( 'wc_register' );
		if ( ! $token ) {
			$token = wcve()->store->request_token( 'checkout' );
			$this->gate->consume( $email, 'checkout', $token, $customer_id );
			return;
		}
		$this->gate->consume( $email, 'wc_register', $token, $customer_id );
	}
}
