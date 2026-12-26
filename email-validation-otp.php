<?php
/**
 * Plugin Name:       Slidearts - Email Verification and OTP Login
 * Plugin URI:        https://wordpress.org/plugins/slidearts-email-verification-otp-login/
 * Description:       Check email deliverability and verify ownership with a one-time code. Optional OTP login. WooCommerce is optional.
 * Version:           0.1.2
 * Requires at least: 6.2
 * Requires PHP:      8.2
 * Author:            GM
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       slidearts-email-verification-otp-login
 * WC requires at least: 8.0
 * WC tested up to:   10.0
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WCVE_VERSION', '0.1.2' );
define( 'WCVE_PLUGIN_FILE', __FILE__ );
define( 'WCVE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WCVE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once WCVE_PLUGIN_DIR . 'includes/functions.php';

spl_autoload_register(
	static function ( $class ) {
		if ( 0 !== strpos( $class, 'Wcve_' ) ) {
			return;
		}

		$map = array(
			'Wcve_Plugin'                  => 'includes/class-plugin.php',
			'Wcve_Settings'                => 'includes/class-settings.php',
			'Wcve_Token_Store'             => 'includes/class-token-store.php',
			'Wcve_Rate_Limiter'            => 'includes/class-rate-limiter.php',
			'Wcve_Ajax'                    => 'includes/class-ajax-controller.php',
			'Wcve_Otp_Service'             => 'includes/class-otp-service.php',
			'Wcve_Gate'                    => 'includes/class-gate.php',
			'Wcve_Assets'                  => 'includes/class-assets.php',
			'Wcve_Logger'                  => 'includes/class-logger.php',
			'Wcve_Admin'                   => 'includes/admin/class-admin.php',
			'Wcve_Result'                  => 'includes/validators/class-result.php',
			'Wcve_Validator'               => 'includes/validators/interface-validator.php',
			'Wcve_Validator_Registry'      => 'includes/validators/class-registry.php',
			'Wcve_Validator_Builtin'       => 'includes/validators/class-builtin.php',
			'Wcve_Validator_Reoon'         => 'includes/validators/class-reoon.php',
			'Wcve_Validator_Neverbounce'   => 'includes/validators/class-neverbounce.php',
			'Wcve_Validator_Zerobounce'    => 'includes/validators/class-zerobounce.php',
			'Wcve_Sender'                  => 'includes/senders/interface-sender.php',
			'Wcve_Sender_Wp_Mail'          => 'includes/senders/class-wp-mail.php',
			'Wcve_Integration_Wp_Register' => 'includes/integrations/class-wp-register.php',
			'Wcve_Integration_Wc_Register' => 'includes/integrations/class-wc-register.php',
			'Wcve_Integration_Wc_Checkout' => 'includes/integrations/class-wc-checkout.php',
			'Wcve_Integration_Login'       => 'includes/integrations/class-login.php',
			'Wcve_Integration_Lost_Password' => 'includes/integrations/class-lost-password.php',
		);

		if ( isset( $map[ $class ] ) ) {
			require_once WCVE_PLUGIN_DIR . $map[ $class ];
		}
	}
);

/**
 * Boot the plugin.
 *
 * @return Wcve_Plugin
 */
function wcve() {
	static $plugin = null;

	if ( null === $plugin ) {
		$plugin = new Wcve_Plugin();
		$plugin->init();
	}

	return $plugin;
}

add_action( 'plugins_loaded', 'wcve', 5 );

register_activation_hook(
	__FILE__,
	static function () {
		if ( false === get_option( Wcve_Settings::OPTION, false ) ) {
			add_option( Wcve_Settings::OPTION, Wcve_Settings::defaults() );
		}
		Wcve_Logger::install();
	}
);

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WCVE_PLUGIN_FILE, true );
		}
	}
);
