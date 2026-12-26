<?php
/**
 * Classic WooCommerce checkout.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checkout gate.
 */
class Wcve_Integration_Wc_Checkout {

	/**
	 * Gate.
	 *
	 * @var Wcve_Gate
	 */
	private $gate;

	/**
	 * Store.
	 *
	 * @var Wcve_Token_Store
	 */
	private $store;

	/**
	 * Constructor.
	 *
	 * @param Wcve_Gate        $gate  Gate.
	 * @param Wcve_Token_Store $store Store.
	 */
	public function __construct( Wcve_Gate $gate, Wcve_Token_Store $store ) {
		$this->gate  = $gate;
		$this->store = $store;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_process', array( $this, 'process' ) );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'consume' ), 20, 3 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'store_api_validate' ), 10, 2 );
		add_action( 'admin_notices', array( $this, 'block_checkout_notice' ) );
	}

	/**
	 * Gate Store API checkout before WooCommerce creates the order/customer.
	 *
	 * Store API cannot display or verify an emailed code. The only supported
	 * protections are blocking the route or requiring an API deliverability check.
	 *
	 * @param WC_Order        $order   Order.
	 * @param WP_REST_Request $request Request.
	 * @return void
	 *
	 * @throws \Automattic\WooCommerce\StoreApi\Exceptions\RouteException When blocked.
	 */
	public function store_api_validate( $order, $request ) {
		if ( ! $this->store_api_should_run() ) {
			return;
		}

		// PUT/PATCH also fires this action while the shopper edits the form; only placing the order is gated.
		if ( $request instanceof WP_REST_Request && 'POST' !== $request->get_method() ) {
			return;
		}

		$policy = Wcve_Settings::store_api_policy();
		if ( 'allow' === $policy ) {
			return;
		}

		$email = $order instanceof WC_Order ? (string) $order->get_billing_email() : '';
		if ( '' === $email && $request instanceof WP_REST_Request ) {
			$billing = $request->get_param( 'billing_address' );
			$email   = is_array( $billing ) && isset( $billing['email'] ) ? (string) $billing['email'] : '';
		}
		$email = wcve_canonical_email( $email );

		if ( 'block' === $policy ) {
			$this->throw_store_api_error(
				'wcve_store_api_blocked',
				__( 'Store API checkout is unavailable while email verification is required. Please use the classic checkout.', 'slidearts-email-verification-otp-login' )
			);
		}

		if ( ! Wcve_Settings::api_validator_active() ) {
			$this->throw_store_api_error(
				'wcve_store_api_unavailable',
				__( 'Email validation is not configured, so Store API checkout cannot be completed.', 'slidearts-email-verification-otp-login' )
			);
		}

		$checked = wcve()->validators->check_required( $email, 'checkout' );
		if ( ! $checked->allowed() ) {
			wcve_log(
				'submit_blocked',
				array(
					'email'   => $email,
					'context' => 'checkout',
					'detail'  => 'store_api:' . $checked->reason,
				)
			);
			$this->throw_store_api_error(
				'wcve_store_api_invalid',
				__( 'That email address cannot be used for this order.', 'slidearts-email-verification-otp-login' )
			);
		}
	}

	/**
	 * Throw a Store API error, or a generic exception if the class is unavailable.
	 *
	 * @param string $code    Error code.
	 * @param string $message Message.
	 * @return void
	 *
	 * @throws \Exception Always.
	 */
	private function throw_store_api_error( $code, $message ) {
		$class = 'Automattic\WooCommerce\StoreApi\Exceptions\RouteException';
		if ( class_exists( $class ) ) {
			throw new $class( sanitize_key( $code ), esc_html( $message ) );
		}
		throw new \Exception( esc_html( $message ) );
	}

	/**
	 * Whether the Store API policy should run for this checkout.
	 *
	 * @return bool
	 */
	private function store_api_should_run() {
		if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return false;
		}
		if ( ! Wcve_Settings::woocommerce_active() || ! Wcve_Settings::form_enabled( 'checkout' ) ) {
			return false;
		}
		return 'allow' !== Wcve_Settings::store_api_policy();
	}

	/**
	 * After checkout validation.
	 *
	 * @param array    $data   Posted data.
	 * @param WP_Error $errors Errors.
	 * @return void
	 */
	public function validate( $data, $errors ) {
		if ( ! $this->should_run() ) {
			return;
		}
		$email  = isset( $data['billing_email'] ) ? $data['billing_email'] : '';
		$token  = $this->store->request_token( 'checkout' );
		$result = $this->gate->assert( $email, 'checkout', $token );
		if ( is_wp_error( $result ) ) {
			$errors->add( $result->get_error_code(), $result->get_error_message() );
		}
	}

	/**
	 * Kept for hook coverage. Classic checkout always runs after_checkout_validation
	 * after this action, so the real block lives in validate() to avoid duplicate notices.
	 *
	 * @return void
	 */
	public function process() {}

	/**
	 * Claim after order exists.
	 *
	 * @param int      $order_id Order id.
	 * @param array    $posted   Posted.
	 * @param WC_Order $order    Order.
	 * @return void
	 */
	public function consume( $order_id, $posted, $order ) {
		if ( ! $this->should_run() ) {
			return;
		}
		$email = $order ? $order->get_billing_email() : '';
		$token = $this->store->request_token( 'checkout' );
		$user  = $order ? (int) $order->get_customer_id() : 0;
		$this->gate->consume( $email, 'checkout', $token, $user );
	}

	/**
	 * Admin notice for Block checkout.
	 *
	 * @return void
	 */
	public function block_checkout_notice() {
		if ( ! Wcve_Settings::woocommerce_active() || ! current_user_can( 'manage_options' ) || ! Wcve_Settings::form_enabled( 'checkout' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'woocommerce_page_wc-settings', 'settings_page_email-validation-otp-login' ), true ) ) {
			return;
		}
		if ( ! function_exists( 'wc_get_page_id' ) ) {
			return;
		}
		$page_id = wc_get_page_id( 'checkout' );
		if ( ! $page_id || ! function_exists( 'has_block' ) || ! has_block( 'woocommerce/checkout', $page_id ) ) {
			return;
		}

		$policy = Wcve_Settings::store_api_policy();
		if ( 'allow' === $policy ) {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'The Checkout block uses Store API and is currently allowed without email verification. Change the Store API policy on the WooCommerce tab or replace it with the classic checkout shortcode.', 'slidearts-email-verification-otp-login' );
			echo '</p></div>';
			return;
		}

		echo '<div class="notice notice-warning"><p>';
		if ( 'validate' === $policy && Wcve_Settings::api_validator_active() ) {
			echo esc_html__( 'The Checkout block uses Store API. Orders are allowed only when the billing email passes the active API provider; no OTP is sent.', 'slidearts-email-verification-otp-login' );
		} elseif ( 'validate' === $policy ) {
			echo esc_html__( 'The Checkout block uses Store API. No API provider is configured, so Store API checkout will be rejected.', 'slidearts-email-verification-otp-login' );
		} else {
			echo esc_html__( 'The Checkout block uses Store API. Store API checkout will be rejected while email verification is required.', 'slidearts-email-verification-otp-login' );
		}
		echo '</p></div>';
	}

	/**
	 * Should this integration run.
	 *
	 * @return bool
	 */
	private function should_run() {
		if ( is_admin() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return false;
		}
		if ( ! Wcve_Settings::woocommerce_active() ) {
			return false;
		}
		return Wcve_Settings::form_enabled( 'checkout' );
	}
}
