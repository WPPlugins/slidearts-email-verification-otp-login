<?php
/**
 * Login validation and OTP.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gates WordPress and WooCommerce login forms.
 */
class Wcve_Integration_Login {

	/**
	 * Gate.
	 *
	 * @var Wcve_Gate
	 */
	private $gate;

	/**
	 * Validators.
	 *
	 * @var Wcve_Validator_Registry
	 */
	private $validators;

	/**
	 * Whether core authenticated the request with an application password.
	 *
	 * @var bool
	 */
	private $app_password_authenticated = false;

	/**
	 * User id that passed the emailed code in OTP-only mode during this request.
	 *
	 * @var int
	 */
	private $otp_user_id = 0;

	/**
	 * Constructor.
	 *
	 * @param Wcve_Gate               $gate       Gate.
	 * @param Wcve_Validator_Registry $validators Validators.
	 */
	public function __construct( Wcve_Gate $gate, Wcve_Validator_Registry $validators ) {
		$this->gate       = $gate;
		$this->validators = $validators;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_filter( 'authenticate', array( $this, 'otp_only' ), 5, 3 );
		add_filter( 'authenticate', array( $this, 'second_factor' ), 30, 3 );
		add_action( 'application_password_did_authenticate', array( $this, 'mark_app_password' ), 10, 2 );
	}

	/**
	 * Remember that core authenticated with an application password.
	 *
	 * App passwords are machine credentials and must keep working for REST and
	 * XML-RPC integrations.
	 *
	 * @param WP_User $user User.
	 * @param array   $item Application password item.
	 * @return void
	 */
	public function mark_app_password( $user, $item ) {
		$this->app_password_authenticated = true;
	}

	/**
	 * OTP-only login returns the user before the password check.
	 *
	 * @param WP_User|WP_Error|null $user     User or error.
	 * @param string                $username Login identifier.
	 * @param string                $password Password.
	 * @return WP_User|WP_Error|null
	 */
	public function otp_only( $user, $username, $password ) {
		if ( ! $this->should_run( $username ) || 'otp' !== Wcve_Settings::login_method() ) {
			return $user;
		}

		// XML-RPC must reach core's application-password filter at priority 20
		// before we can decide whether to block a regular password login.
		if ( $this->is_xmlrpc() ) {
			return $user;
		}

		if ( $user instanceof WP_Error || $user instanceof WP_User ) {
			return $user;
		}

		$account = $this->user_for( $username );
		if ( ! $account ) {
			wcve_log(
				'submit_blocked',
				array(
					'email'   => sanitize_text_field( (string) $username ),
					'context' => 'login',
					'detail'  => 'otp_no_account',
				)
			);
			return new WP_Error( 'wcve_login_otp', $this->verification_message() );
		}

		$email  = wcve_canonical_email( $account->user_email );
		$token  = wcve()->store->request_token( 'login' );
		$result = $this->gate->assert( $email, 'login', $token );
		if ( is_wp_error( $result ) ) {
			return new WP_Error( 'wcve_login_otp', $this->verification_message() );
		}

		$this->gate->consume( $email, 'login', $token, $account->ID );
		$this->otp_user_id = (int) $account->ID;
		return $account;
	}

	/**
	 * Password login validation and password + OTP.
	 *
	 * @param WP_User|WP_Error|null $user     User or error.
	 * @param string                $username Login identifier.
	 * @param string                $password Password.
	 * @return WP_User|WP_Error|null
	 */
	public function second_factor( $user, $username, $password ) {
		if ( ! $this->should_run( $username ) ) {
			return $user;
		}

		if ( $this->app_password_authenticated ) {
			return $user;
		}

		$method = Wcve_Settings::login_method();

		if ( $this->is_xmlrpc() ) {
			if ( ! ( $user instanceof WP_User ) ) {
				return $user;
			}
			if ( Wcve_Settings::login_otp_required() && Wcve_Settings::block_xmlrpc_login() ) {
				wcve_log(
					'submit_blocked',
					array(
						'email'   => wcve_canonical_email( $user->user_email ),
						'user_id' => $user->ID,
						'context' => 'login',
						'detail'  => 'xmlrpc_password_blocked',
					)
				);
				return new WP_Error( 'wcve_xmlrpc_blocked', wcve_login_error() );
			}
			return $user;
		}

		if ( ! ( $user instanceof WP_User ) ) {
			return $user;
		}

		if ( 'otp' === $method && Wcve_Settings::login_otp_required() ) {
			// Core's password check at priority 20 replaces our WP_Error when a
			// correct password is posted, so OTP-only must reject that here.
			if ( (int) $user->ID === $this->otp_user_id ) {
				return $user;
			}
			wcve_log(
				'submit_blocked',
				array(
					'email'   => wcve_canonical_email( $user->user_email ),
					'user_id' => $user->ID,
					'context' => 'login',
					'detail'  => 'otp_only_password_blocked',
				)
			);
			return new WP_Error( 'wcve_login_otp', $this->verification_message() );
		}

		if ( ! Wcve_Settings::form_enabled( 'login' ) ) {
			return $user;
		}

		$email = wcve_canonical_email( $user->user_email );
		if ( '' === $email ) {
			return $user;
		}

		if ( 'password' === $method && Wcve_Settings::login_validation_active() ) {
			$checked = $this->validators->check( $email, 'login' );
			if ( ! $checked->allowed() ) {
				wcve_log(
					'submit_blocked',
					array(
						'email'   => $email,
						'user_id' => $user->ID,
						'context' => 'login',
						'detail'  => 'validation:' . $checked->reason,
					)
				);
				if ( ! Wcve_Settings::login_allows_invalid() ) {
					return new WP_Error( 'wcve_login_validation', __( 'That email address cannot be used to sign in.', 'slidearts-email-verification-otp-login' ) );
				}
			}
		}

		if ( 'password_otp' === $method ) {
			$token  = wcve()->store->request_token( 'login' );
			$result = $this->gate->assert( $email, 'login', $token );
			if ( is_wp_error( $result ) ) {
				return new WP_Error( 'wcve_login_otp', $this->verification_message() );
			}
			$this->gate->consume( $email, 'login', $token, $user->ID );
		}

		return $user;
	}

	/**
	 * Run for every interactive password check, including XML-RPC.
	 *
	 * Application passwords are exempted after core authenticates them. WP-CLI
	 * is exempt because it is an explicit operator path.
	 *
	 * @param string $username Login identifier.
	 * @return bool
	 */
	private function should_run( $username ) {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return false;
		}
		if ( '' === trim( (string) $username ) ) {
			return false;
		}
		return Wcve_Settings::is_enabled();
	}

	/**
	 * Whether this is an XML-RPC authentication request.
	 *
	 * @return bool
	 */
	private function is_xmlrpc() {
		return defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST;
	}

	/**
	 * Find the account for a username or email identifier.
	 *
	 * @param string $login Login.
	 * @return WP_User|null
	 */
	private function user_for( $login ) {
		$login = trim( (string) $login );
		if ( '' === $login ) {
			return null;
		}
		$user = get_user_by( 'login', $login );
		if ( ! $user ) {
			$user = get_user_by( 'email', $login );
		}
		return $user ? $user : null;
	}

	/**
	 * Login verification message.
	 *
	 * @return string
	 */
	private function verification_message() {
		return __( 'Enter the verification code sent to your email.', 'slidearts-email-verification-otp-login' );
	}
}
