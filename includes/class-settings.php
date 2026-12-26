<?php
/**
 * Plugin options.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings store.
 */
class Wcve_Settings {

	const OPTION = 'wcve_settings';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'            => '0',
			'mode'               => 'validate_otp',
			'registration_mode'  => '',
			'login_method'       => 'password',
			'login_validate'     => '0',
			'login_allow_invalid' => '1',
			'lostpassword_validate' => '0',
			'lostpassword_mode'     => '',
			'enable_wp_register' => '0',
			'enable_wc_register' => '0',
			'enable_wc_checkout' => '0',
			'store_api_policy'   => 'allow',
			'block_xmlrpc_login' => '1',
			'check_trigger'      => 'auto',
			'logged_in_bypass'   => '1',
			'validator'          => 'builtin',
			'api_key'            => '',
			'reoon_api_key'      => '',
			'neverbounce_api_key' => '',
			'zerobounce_api_key' => '',
			'reoon_mode'         => 'power',
			'risky_policy'       => 'block',
			'unknown_policy'     => 'block',
			'block_undeliverable' => '1',
			'block_disposable'   => '1',
			'block_role'         => '1',
			'block_unknown'      => '1',
			'block_catchall'     => '0',
			'block_risky'        => '1',
			'fail_open'          => '0',
			'cache_days'         => 7,
			'otp_expiry'         => 10,
			'otp_cooldown'       => 30,
			'otp_max_attempts'   => 5,
			'otp_from_name'      => '',
			'otp_from_email'     => '',
			'email_subject'      => __( 'Your verification code for {site_name}', 'slidearts-email-verification-otp-login' ),
			'email_heading'      => __( 'Email verification', 'slidearts-email-verification-otp-login' ),
			'email_body'         => __( "Your verification code is {code}. It expires in {minutes} minutes.\n\nIf you did not request this code, you can ignore this email.", 'slidearts-email-verification-otp-login' ),
			'accent'             => '',
			'radius'             => '5',
			'extra_selectors'    => '',
			'trust_proxy'        => '0',
			'log_otp'              => ( function_exists( 'wp_get_environment_type' ) && 'local' === wp_get_environment_type() ) ? '1' : '0',
			'log_retention'        => '30',
			'log_retention_custom' => 30,
		) + self::copy_defaults();
	}

	/**
	 * Shopper-facing strings (empty admin field falls back to these).
	 *
	 * @return array
	 */
	public static function copy_defaults() {
		return array(
			'msg_checking'    => __( 'Checking email…', 'slidearts-email-verification-otp-login' ),
			'msg_looks_good'  => __( 'Email is valid.', 'slidearts-email-verification-otp-login' ),
			'msg_email_ok'    => __( 'Email is valid.', 'slidearts-email-verification-otp-login' ),
			'msg_invalid'     => __( 'That email address cannot be used.', 'slidearts-email-verification-otp-login' ),
			'msg_sent'        => __( 'A verification code was sent to your email.', 'slidearts-email-verification-otp-login' ),
			'msg_confirmed'   => __( 'Email is valid.', 'slidearts-email-verification-otp-login' ),
			'msg_need_email'  => __( 'Enter a valid email first.', 'slidearts-email-verification-otp-login' ),
			'msg_if_exists'   => __( 'If an account exists, a verification code was sent.', 'slidearts-email-verification-otp-login' ),
			'msg_network'     => __( 'Network error. Please try again.', 'slidearts-email-verification-otp-login' ),
			'msg_cooldown'    => __( 'Please wait before requesting another code.', 'slidearts-email-verification-otp-login' ),
			'msg_confirm_btn' => __( 'Confirm email', 'slidearts-email-verification-otp-login' ),
			'msg_resend_btn'  => __( 'Resend code', 'slidearts-email-verification-otp-login' ),
			'msg_verify_btn'  => __( 'Verify', 'slidearts-email-verification-otp-login' ),
			'msg_change_btn'  => __( 'Change email', 'slidearts-email-verification-otp-login' ),
			'msg_sending'     => __( 'Sending…', 'slidearts-email-verification-otp-login' ),
			'msg_verifying'   => __( 'Verifying…', 'slidearts-email-verification-otp-login' ),
			'msg_code_label'  => __( 'Verification code', 'slidearts-email-verification-otp-login' ),
		);
	}

	/**
	 * Older shopper strings still stored in options.
	 *
	 * @return array
	 */
	public static function copy_legacy() {
		return array(
			'msg_looks_good' => array(
				'Email looks good. Confirm it to continue.',
			),
			'msg_email_ok'   => array(
				'Email verified.',
			),
			'msg_sent'       => array(
				'We sent a code to your email.',
			),
			'msg_confirmed'  => array(
				'Email confirmed.',
			),
		);
	}

	/**
	 * Whether a stored string is a stock default (use the translated default instead).
	 *
	 * @param string $key Copy key.
	 * @param string $val Stored value.
	 * @return bool
	 */
	public static function is_stock_copy( $key, $val ) {
		$val = is_string( $val ) ? trim( $val ) : '';
		if ( '' === $val ) {
			return true;
		}
		$defaults = self::copy_defaults();
		if ( isset( $defaults[ $key ] ) && $val === $defaults[ $key ] ) {
			return true;
		}
		$legacy = self::copy_legacy();
		return isset( $legacy[ $key ] ) && in_array( $val, $legacy[ $key ], true );
	}

	/**
	 * One shopper string.
	 *
	 * @param string $key Copy key.
	 * @return string
	 */
	public static function copy( $key ) {
		$defaults = self::copy_defaults();
		if ( ! isset( $defaults[ $key ] ) ) {
			return '';
		}
		$val = self::get_one( $key, '' );
		$val = is_string( $val ) ? trim( $val ) : '';
		if ( self::is_stock_copy( $key, $val ) ) {
			return $defaults[ $key ];
		}
		return $val;
	}

	/**
	 * Merged settings.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::defaults() );
	}

	/**
	 * Request-only overrides (test connection).
	 *
	 * @var array
	 */
	private static $runtime = array();

	/**
	 * One setting.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public static function get_one( $key, $default = '' ) {
		if ( array_key_exists( $key, self::$runtime ) ) {
			return self::$runtime[ $key ];
		}
		$all = self::get();
		return isset( $all[ $key ] ) ? $all[ $key ] : $default;
	}

	/**
	 * API key for one external validator.
	 *
	 * Falls back to the legacy shared api_key only for the active provider.
	 *
	 * @param string $provider Provider key.
	 * @return string
	 */
	public static function validator_key( $provider ) {
		$provider = sanitize_key( $provider );
		if ( ! in_array( $provider, array( 'reoon', 'neverbounce', 'zerobounce' ), true ) ) {
			return '';
		}

		$key = self::get_one( $provider . '_api_key' );
		if ( $key ) {
			return $key;
		}

		return $provider === self::get_one( 'validator' ) ? self::get_one( 'api_key' ) : '';
	}

	/**
	 * Override a setting for this request only.
	 *
	 * @param string $key   Key.
	 * @param mixed  $value Value.
	 * @return void
	 */
	public static function override( $key, $value ) {
		self::$runtime[ $key ] = $value;
	}

	/**
	 * Persist.
	 *
	 * @param array $settings Values.
	 * @return bool
	 */
	public static function update( $settings ) {
		return update_option( self::OPTION, wp_parse_args( $settings, self::defaults() ) );
	}

	/**
	 * Whether WooCommerce is active.
	 *
	 * @return bool
	 */
	public static function woocommerce_active() {
		return function_exists( 'WC' );
	}

	/**
	 * Whether protection is enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		return '1' === (string) self::get_one( 'enabled', '0' );
	}

	/**
	 * Legacy global mode.
	 *
	 * @return string validate|otp|validate_otp
	 */
	public static function mode() {
		$mode = self::get_one( 'mode', 'validate_otp' );
		return in_array( $mode, array( 'validate', 'otp', 'validate_otp' ), true ) ? $mode : 'validate_otp';
	}

	/**
	 * Registration mode, falling back to the legacy global mode.
	 *
	 * @return string validate|otp|validate_otp
	 */
	public static function registration_mode() {
		$mode = self::get_one( 'registration_mode', '' );
		if ( in_array( $mode, array( 'validate', 'otp', 'validate_otp' ), true ) ) {
			return $mode;
		}
		return self::mode();
	}

	/**
	 * Mode for a form context.
	 *
	 * Registration and classic checkout share the registration mode so existing
	 * settings keep working. Login and password reset use their own switches.
	 *
	 * @param string $context Context.
	 * @return string validate|otp|validate_otp
	 */
	public static function mode_for( $context = '' ) {
		if ( in_array( $context, array( 'register', 'wc_register', 'checkout' ), true ) ) {
			return self::registration_mode();
		}
		return self::mode();
	}

	/**
	 * Login method.
	 *
	 * @return string password|password_otp|otp
	 */
	public static function login_method() {
		$method = self::get_one( 'login_method', 'password' );
		return in_array( $method, array( 'password', 'password_otp', 'otp' ), true ) ? $method : 'password';
	}

	/**
	 * Whether login requires an emailed code.
	 *
	 * @return bool
	 */
	public static function login_otp_required() {
		return self::is_enabled() && in_array( self::login_method(), array( 'password_otp', 'otp' ), true );
	}

	/**
	 * Whether login checks deliverability.
	 *
	 * @return bool
	 */
	public static function login_validation_active() {
		return self::is_enabled()
			&& '1' === (string) self::get_one( 'login_validate', '0' )
			&& self::api_validator_active();
	}

	/**
	 * Whether an invalid address may still use password login.
	 *
	 * @return bool
	 */
	public static function login_allows_invalid() {
		return '1' === (string) self::get_one( 'login_allow_invalid', '1' );
	}

	/**
	 * Store API checkout policy.
	 *
	 * block = reject Store API checkout while classic checkout protection is on.
	 * validate = allow only when an API provider is configured and the email passes.
	 * allow = leave Store API checkout unprotected.
	 *
	 * @return string block|validate|allow
	 */
	public static function store_api_policy() {
		$policy = self::get_one( 'store_api_policy', 'allow' );
		return in_array( $policy, array( 'block', 'validate', 'allow' ), true ) ? $policy : 'allow';
	}

	/**
	 * Whether XML-RPC password logins are blocked when OTP is required.
	 *
	 * @return bool
	 */
	public static function block_xmlrpc_login() {
		return '1' === (string) self::get_one( 'block_xmlrpc_login', '1' );
	}

	/**
	 * Whether a validation provider is active.
	 *
	 * @return bool
	 */
	public static function api_validator_active() {
		$provider = self::get_one( 'validator', 'builtin' );
		if ( ! in_array( $provider, array( 'reoon', 'neverbounce', 'zerobounce' ), true ) ) {
			return false;
		}
		return '' !== trim( (string) self::validator_key( $provider ) );
	}

	/**
	 * Password-reset protection.
	 *
	 * Empty stored value keeps the older checkbox: on meant validation only.
	 *
	 * @return string off|validate|validate_otp
	 */
	public static function lostpassword_mode() {
		$mode = (string) self::get_one( 'lostpassword_mode', '' );
		if ( in_array( $mode, array( 'off', 'validate', 'validate_otp' ), true ) ) {
			return $mode;
		}
		return '1' === (string) self::get_one( 'lostpassword_validate', '0' ) ? 'validate' : 'off';
	}

	/**
	 * Whether password reset requires a one-time code before the reset link.
	 *
	 * @return bool
	 */
	public static function lostpassword_otp_required() {
		return self::is_enabled() && 'validate_otp' === self::lostpassword_mode();
	}

	/**
	 * Whether password reset checks deliverability.
	 *
	 * Only API providers are authoritative enough to block a reset email.
	 *
	 * @return bool
	 */
	public static function lostpassword_validation_active() {
		return self::is_enabled()
			&& in_array( self::lostpassword_mode(), array( 'validate', 'validate_otp' ), true )
			&& self::api_validator_active();
	}

	/**
	 * Whether OTP is part of the mode for a context.
	 *
	 * @param string $context Context.
	 * @return bool
	 */
	public static function needs_otp( $context = '' ) {
		if ( 'login' === $context ) {
			return self::login_otp_required();
		}
		if ( 'lostpassword' === $context ) {
			return self::lostpassword_otp_required();
		}
		$mode = self::mode_for( $context );
		return 'otp' === $mode || 'validate_otp' === $mode;
	}

	/**
	 * Whether deliverability check is part of the mode for a context.
	 *
	 * @param string $context Context.
	 * @return bool
	 */
	public static function needs_validation( $context = '' ) {
		if ( 'login' === $context ) {
			return self::login_validation_active();
		}
		if ( 'lostpassword' === $context ) {
			return self::lostpassword_validation_active();
		}
		$mode = self::mode_for( $context );
		return 'validate' === $mode || 'validate_otp' === $mode;
	}

	/**
	 * Form enabled?
	 *
	 * @param string $context register|wc_register|checkout|login|lostpassword.
	 * @return bool
	 */
	public static function form_enabled( $context ) {
		if ( ! self::is_enabled() ) {
			return false;
		}

		if ( 'login' === $context ) {
			return self::login_otp_required() || self::login_validation_active();
		}

		if ( 'lostpassword' === $context ) {
			return self::lostpassword_validation_active() || self::lostpassword_otp_required();
		}

		$map = array(
			'register'    => 'enable_wp_register',
			'wc_register' => 'enable_wc_register',
			'checkout'    => 'enable_wc_checkout',
		);
		if ( ! isset( $map[ $context ] ) ) {
			return false;
		}
		return '1' === (string) self::get_one( $map[ $context ], '0' );
	}

	/**
	 * OTP From name, falling back to the site title.
	 *
	 * @return string
	 */
	public static function from_name() {
		$name = trim( (string) self::get_one( 'otp_from_name', '' ) );
		return '' !== $name ? $name : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	}

	/**
	 * OTP From email, falling back to the admin email.
	 *
	 * @return string
	 */
	public static function from_email() {
		$email = sanitize_email( (string) self::get_one( 'otp_from_email', '' ) );
		return $email ? $email : get_option( 'admin_email' );
	}
}
