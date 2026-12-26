<?php
/**
 * Plugin bootstrap.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Wires components.
 */
class Wcve_Plugin {

	/**
	 * Token store.
	 *
	 * @var Wcve_Token_Store
	 */
	public $store;

	/**
	 * Rate limiter.
	 *
	 * @var Wcve_Rate_Limiter
	 */
	public $limiter;

	/**
	 * Validators.
	 *
	 * @var Wcve_Validator_Registry
	 */
	public $validators;

	/**
	 * OTP.
	 *
	 * @var Wcve_Otp_Service
	 */
	public $otp;

	/**
	 * Gate.
	 *
	 * @var Wcve_Gate
	 */
	public $gate;

	/**
	 * Hook everything.
	 *
	 * @return void
	 */
	public function init() {
		if ( false === get_option( Wcve_Settings::OPTION, false ) ) {
			add_option( Wcve_Settings::OPTION, Wcve_Settings::defaults() );
		}

		Wcve_Logger::maybe_install();

		add_action( Wcve_Logger::PURGE_HOOK, array( 'Wcve_Logger', 'purge_expired' ) );
		add_action( 'update_option_' . Wcve_Settings::OPTION, array( 'Wcve_Logger', 'purge_expired' ) );
		// Schedule on init. wp_schedule_event during plugins_loaded loads WooCommerce translations too early.
		add_action( 'init', array( $this, 'schedule_purge' ), 20 );

		$this->store      = new Wcve_Token_Store();
		$this->limiter    = new Wcve_Rate_Limiter();
		$this->validators = new Wcve_Validator_Registry();
		$this->otp        = new Wcve_Otp_Service( $this->store );
		$this->gate       = new Wcve_Gate( $this->store, $this->validators );

		( new Wcve_Ajax( $this ) )->hooks();
		( new Wcve_Assets() )->hooks();
		( new Wcve_Admin() )->hooks();
		( new Wcve_Integration_Wp_Register( $this->gate ) )->hooks();
		if ( Wcve_Settings::woocommerce_active() ) {
			( new Wcve_Integration_Wc_Register( $this->gate ) )->hooks();
			( new Wcve_Integration_Wc_Checkout( $this->gate, $this->store ) )->hooks();
		}
		( new Wcve_Integration_Login( $this->gate, $this->validators ) )->hooks();
		( new Wcve_Integration_Lost_Password( $this->validators, $this->gate ) )->hooks();

		add_action( 'wp_login', array( $this, 'log_login' ), 10, 2 );
	}

	/**
	 * Register the daily log purge. Runs on init so cron setup does not load translations early.
	 *
	 * @return void
	 */
	public function schedule_purge() {
		if ( ! wp_next_scheduled( Wcve_Logger::PURGE_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', Wcve_Logger::PURGE_HOOK );
		}
	}

	/**
	 * Record a successful WordPress login.
	 *
	 * @param string  $login Login name.
	 * @param WP_User $user  User.
	 * @return void
	 */
	public function log_login( $login, $user ) {
		if ( ! $user instanceof WP_User ) {
			return;
		}
		wcve_log(
			'user_login',
			array(
				'email'   => $user->user_email,
				'user_id' => $user->ID,
				'detail'  => $login,
			)
		);
	}
}
