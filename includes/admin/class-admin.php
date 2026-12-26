<?php
/**
 * Settings > Email Validation & OTP Login.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI.
 */
class Wcve_Admin {

	const DEFAULT_TAB = 'setup';

	const TAB_ALIASES = array(
		'general'    => 'setup',
		'validation' => 'email-check',
		'otp'        => 'otp-code',
		'messages'   => 'messages-look',
		'appearance' => 'messages-look',
	);

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_ajax_wcve_test_connection', array( $this, 'test_connection' ) );
		add_action( 'wp_ajax_wcve_test_email', array( $this, 'test_email' ) );
		add_action( 'wp_ajax_wcve_log_query', array( $this, 'log_query' ) );
		add_action( 'wp_ajax_wcve_clear_logs_ajax', array( $this, 'ajax_clear_logs' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WCVE_PLUGIN_FILE ), array( $this, 'links' ) );
		add_action( 'admin_post_wcve_clear_logs', array( $this, 'clear_logs' ) );
		add_action( 'admin_post_wcve_reset_settings', array( $this, 'reset_settings' ) );
	}

	/**
	 * Menu.
	 *
	 * @return void
	 */
	public function menu() {
		add_submenu_page(
			'options-general.php',
			wcve_plugin_name(),
			__( 'Email Verification', 'slidearts-email-verification-otp-login' ),
			'manage_options',
			'email-validation-otp-login',
			array( $this, 'render' ),
			1
		);
	}

	/**
	 * Settings.
	 *
	 * @return void
	 */
	public function register() {
		register_setting(
			'wcve_settings_group',
			Wcve_Settings::OPTION,
			array(
				'sanitize_callback' => array( $this, 'sanitize' ),
			)
		);
	}

	/**
	 * Sanitize.
	 *
	 * @param array $input Raw.
	 * @return array
	 */
	public function sanitize( $input ) {
		$old = Wcve_Settings::get();
		if ( ! is_array( $input ) ) {
			$input = array();
		}
		$out = wp_parse_args( $old, Wcve_Settings::defaults() );

		$out['enabled']            = empty( $input['enabled'] ) ? '0' : '1';
		$out['mode']               = in_array( $input['mode'] ?? '', array( 'validate', 'otp', 'validate_otp' ), true ) ? $input['mode'] : $out['mode'];
		$registration_mode         = $input['registration_mode'] ?? '';
		$registration_modes        = array( 'validate', 'otp', 'validate_otp' );
		$legacy_mode               = in_array( $old['mode'], $registration_modes, true ) ? $old['mode'] : 'validate_otp';
		$out['registration_mode']  = in_array( $registration_mode, $registration_modes, true ) ? $registration_mode : '';
		if ( '' === (string) $old['registration_mode'] && $legacy_mode === $out['registration_mode'] ) {
			$out['registration_mode'] = '';
		}
		$out['login_method']       = in_array( $input['login_method'] ?? '', array( 'password', 'password_otp', 'otp' ), true ) ? $input['login_method'] : $old['login_method'];
		$out['login_validate']     = empty( $input['login_validate'] ) ? '0' : '1';
		$out['login_allow_invalid'] = empty( $input['login_allow_invalid'] ) ? '0' : '1';
		$lost_mode = isset( $input['lostpassword_mode'] ) ? sanitize_key( (string) $input['lostpassword_mode'] ) : '';
		if ( ! in_array( $lost_mode, array( 'off', 'validate', 'validate_otp' ), true ) ) {
			$lost_mode = '1' === (string) ( $old['lostpassword_validate'] ?? '0' ) ? 'validate' : 'off';
		}
		$out['lostpassword_mode']     = $lost_mode;
		$out['lostpassword_validate'] = 'off' === $lost_mode ? '0' : '1';
		$out['enable_wp_register'] = empty( $input['enable_wp_register'] ) ? '0' : '1';
		if ( Wcve_Settings::woocommerce_active() ) {
			$out['enable_wc_register'] = empty( $input['enable_wc_register'] ) ? '0' : '1';
			$out['enable_wc_checkout'] = empty( $input['enable_wc_checkout'] ) ? '0' : '1';
			$store_api_policy          = $input['store_api_policy'] ?? '';
			$out['store_api_policy']   = in_array( $store_api_policy, array( 'block', 'validate', 'allow' ), true ) ? $store_api_policy : $old['store_api_policy'];
		}
		$out['block_xmlrpc_login'] = empty( $input['block_xmlrpc_login'] ) ? '0' : '1';
		$out['check_trigger']      = ( isset( $input['check_trigger'] ) && 'button' === $input['check_trigger'] ) ? 'button' : 'auto';
		$out['logged_in_bypass']   = empty( $input['logged_in_bypass'] ) ? '0' : '1';
		$out['validator']          = in_array( $input['validator'] ?? '', array( 'builtin', 'reoon', 'neverbounce', 'zerobounce' ), true ) ? $input['validator'] : 'builtin';

		$providers = array( 'reoon', 'neverbounce', 'zerobounce' );
		foreach ( $providers as $provider ) {
			$field = $provider . '_api_key';
			$value = isset( $input[ $field ] ) ? sanitize_text_field( (string) $input[ $field ] ) : '';
			if ( '' !== $value && '********' !== $value ) {
				$out[ $field ] = $value;
			} elseif ( empty( $out[ $field ] ) && ! empty( $old['api_key'] ) && $provider === $old['validator'] ) {
				$out[ $field ] = $old['api_key'];
			}
		}

		if ( in_array( $out['validator'], $providers, true ) ) {
			$out['api_key'] = $out[ $out['validator'] . '_api_key' ];
		}

		$out['reoon_mode']         = ( isset( $input['reoon_mode'] ) && 'quick' === $input['reoon_mode'] ) ? 'quick' : 'power';
		foreach ( array( 'block_undeliverable', 'block_disposable', 'block_role', 'block_catchall', 'block_unknown' ) as $block_key ) {
			if ( array_key_exists( $block_key, $input ) ) {
				$out[ $block_key ] = empty( $input[ $block_key ] ) ? '0' : '1';
			}
		}
		if ( array_key_exists( 'block_unknown', $input ) ) {
			$out['unknown_policy'] = empty( $input['block_unknown'] ) ? 'allow' : 'block';
		}
		if ( array_key_exists( 'risky_policy', $input ) ) {
			$out['risky_policy'] = 'allow' === $input['risky_policy'] ? 'allow' : 'block';
			$out['block_risky']  = 'block' === $out['risky_policy'] ? '1' : '0';
		}
		$out['fail_open']          = empty( $input['fail_open'] ) ? '0' : '1';
		$out['cache_days']         = max( 1, min( 30, absint( $input['cache_days'] ?? 7 ) ) );
		$out['otp_expiry']         = max( 1, min( 60, absint( $input['otp_expiry'] ?? 10 ) ) );
		$out['otp_cooldown']       = max( 0, min( 600, absint( $input['otp_cooldown'] ?? 30 ) ) );
		$out['otp_max_attempts']   = max( 1, min( 20, absint( $input['otp_max_attempts'] ?? 5 ) ) );
		unset( $out['sender'], $out['sender_api_key'], $out['sender_domain'] );
		$out['otp_from_name']      = sanitize_text_field( $input['otp_from_name'] ?? '' );
		$out['otp_from_email']     = sanitize_email( $input['otp_from_email'] ?? '' );
		$out['email_subject']      = sanitize_text_field( $input['email_subject'] ?? $out['email_subject'] );
		$out['email_heading']      = sanitize_text_field( $input['email_heading'] ?? $out['email_heading'] );
		$out['email_body']         = sanitize_textarea_field( $input['email_body'] ?? $out['email_body'] );
		$out['accent']             = sanitize_hex_color( $input['accent'] ?? '' ) ? sanitize_hex_color( $input['accent'] ) : '';
		$out['radius']             = (string) max( 0, min( 14, absint( $input['radius'] ?? 5 ) ) );
		$extra                     = sanitize_text_field( (string) ( $input['extra_selectors'] ?? '' ) );
		$out['extra_selectors']    = preg_replace( '/[^a-zA-Z0-9_\-#.\s,\[\]="\':>~+*()]/', '', $extra );
		$out['trust_proxy']        = empty( $input['trust_proxy'] ) ? '0' : '1';
		$out['log_otp']            = empty( $input['log_otp'] ) ? '0' : '1';
		$retention                   = isset( $input['log_retention'] ) ? (string) $input['log_retention'] : (string) $out['log_retention'];
		$out['log_retention']        = in_array( $retention, array( '7', '15', '30', 'custom' ), true ) ? $retention : '30';
		$custom_retention            = isset( $input['log_retention_custom'] ) ? absint( $input['log_retention_custom'] ) : absint( $out['log_retention_custom'] );
		$out['log_retention_custom'] = max( 1, min( 3650, $custom_retention ? $custom_retention : 30 ) );

		foreach ( array_keys( Wcve_Settings::copy_defaults() ) as $copy_key ) {
			if ( ! array_key_exists( $copy_key, $input ) ) {
				continue;
			}
			$raw = sanitize_text_field( $input[ $copy_key ] );
			$out[ $copy_key ] = Wcve_Settings::is_stock_copy( $copy_key, $raw ) ? '' : $raw;
		}
		if ( array_key_exists( 'msg_looks_good', $input ) ) {
			$out['msg_email_ok'] = $out['msg_looks_good'];
		}
		return $out;
	}

	/**
	 * Admin JS.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function assets( $hook ) {
		if ( 'settings_page_email-validation-otp-login' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'email-validation-otp-frontend',
			WCVE_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			WCVE_VERSION
		);
		wp_enqueue_style(
			'email-validation-otp-admin',
			WCVE_PLUGIN_URL . 'assets/css/admin.css',
			array( 'email-validation-otp-frontend' ),
			WCVE_VERSION
		);
		wp_enqueue_style(
			'email-validation-otp-admin-overrides',
			WCVE_PLUGIN_URL . 'assets/css/admin-overrides.css',
			array( 'email-validation-otp-admin' ),
			WCVE_VERSION
		);
		wp_enqueue_script(
			'email-validation-otp-admin',
			WCVE_PLUGIN_URL . 'assets/js/admin.js',
			array(),
			WCVE_VERSION,
			true
		);
		wp_localize_script(
			'email-validation-otp-admin',
			'wcveAdmin',
			array(
				'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
				'nonce'          => wp_create_nonce( 'wcve_admin' ),
				'pageUrl'        => admin_url( 'options-general.php?page=email-validation-otp-login' ),
				'defaultTab'     => self::DEFAULT_TAB,
				'tabAliases'     => self::TAB_ALIASES,
				'clearConfirm'   => __( 'Clear the entire activity log?', 'slidearts-email-verification-otp-login' ),
				'clearText'      => __( 'Clear log', 'slidearts-email-verification-otp-login' ),
				'clearingText'   => __( 'Clearing…', 'slidearts-email-verification-otp-login' ),
				'testWorking'    => __( 'Testing connection…', 'slidearts-email-verification-otp-login' ),
				'emailWorking'   => __( 'Sending test message…', 'slidearts-email-verification-otp-login' ),
				'errorText'      => __( 'Something went wrong. Please try again.', 'slidearts-email-verification-otp-login' ),
				'savedText'      => __( 'Settings saved.', 'slidearts-email-verification-otp-login' ),
				'saveText'       => __( 'Save settings', 'slidearts-email-verification-otp-login' ),
				'unsavedText'    => __( 'Unsaved changes', 'slidearts-email-verification-otp-login' ),
				'revealText'     => __( 'Reveal', 'slidearts-email-verification-otp-login' ),
				'hideText'       => __( 'Hide', 'slidearts-email-verification-otp-login' ),
				'savedKeyText'   => __( 'Saved key — type to replace', 'slidearts-email-verification-otp-login' ),
				'testOkText'     => __( 'Connection OK.', 'slidearts-email-verification-otp-login' ),
				'testFailText'   => __( 'Connection failed.', 'slidearts-email-verification-otp-login' ),
				'emailOkText'    => __( 'Test email sent.', 'slidearts-email-verification-otp-login' ),
				'emailFailText'  => __( 'Test email failed.', 'slidearts-email-verification-otp-login' ),
				'resetConfirm'   => __( 'Reset all settings to the plugin defaults? Protection and every surface will be turned off. The activity log is not deleted.', 'slidearts-email-verification-otp-login' ),
				'resetText'      => __( 'Settings restored to defaults.', 'slidearts-email-verification-otp-login' ),
				'allFormsText'   => __( 'All forms protected', 'slidearts-email-verification-otp-login' ),
				'formsProtectedText' => __( 'forms protected', 'slidearts-email-verification-otp-login' ),
				'protectionOnText' => __( 'Protection on', 'slidearts-email-verification-otp-login' ),
				'protectionOffText' => __( 'Protection off', 'slidearts-email-verification-otp-login' ),
				'protectionDisabledText' => __( 'Protection disabled', 'slidearts-email-verification-otp-login' ),
				'minutesText'    => __( 'minutes', 'slidearts-email-verification-otp-login' ),
				'secondsText'    => __( 'seconds', 'slidearts-email-verification-otp-login' ),
				'modeLabels'     => array(
					'validate_otp' => __( 'Validate + OTP', 'slidearts-email-verification-otp-login' ),
					'validate'     => __( 'Validate only', 'slidearts-email-verification-otp-login' ),
					'otp'          => __( 'OTP only', 'slidearts-email-verification-otp-login' ),
				),
				'providerLabels' => array(
					'builtin'     => __( 'Built-in', 'slidearts-email-verification-otp-login' ),
					'reoon'       => __( 'Reoon', 'slidearts-email-verification-otp-login' ),
					'neverbounce' => __( 'NeverBounce', 'slidearts-email-verification-otp-login' ),
					'zerobounce'  => __( 'ZeroBounce', 'slidearts-email-verification-otp-login' ),
				),
			)
		);
	}

	/**
	 * Settings page.
	 *
	 * @return void
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! empty( $_GET['reset'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only notice after admin-post redirect.
			add_settings_error( 'wcve_settings', 'wcve_reset', __( 'Settings restored to defaults.', 'slidearts-email-verification-otp-login' ), 'updated' );
		}
		$s              = Wcve_Settings::get();
		$is_api         = in_array( $s['validator'], array( 'reoon', 'neverbounce', 'zerobounce' ), true );
		$wcve_woo_active = Wcve_Settings::woocommerce_active();
		$tab            = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : self::DEFAULT_TAB; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab            = isset( self::TAB_ALIASES[ $tab ] ) ? self::TAB_ALIASES[ $tab ] : $tab;
		$opt            = Wcve_Settings::OPTION;
		$base           = admin_url( 'options-general.php?page=email-validation-otp-login' );
		$nav            = array(
			'setup'          => __( 'Setup', 'slidearts-email-verification-otp-login' ),
			'woocommerce'    => __( 'WooCommerce', 'slidearts-email-verification-otp-login' ),
			'email-check'    => __( 'Email check', 'slidearts-email-verification-otp-login' ),
			'otp-code'       => __( 'OTP code', 'slidearts-email-verification-otp-login' ),
			'messages-look'  => __( 'Messages & look', 'slidearts-email-verification-otp-login' ),
			'advanced'       => __( 'Advanced', 'slidearts-email-verification-otp-login' ),
			'log'            => __( 'Activity log', 'slidearts-email-verification-otp-login' ),
		);
		if ( ! $wcve_woo_active ) {
			unset( $nav['woocommerce'] );
		}
		$tab         = isset( $nav[ $tab ] ) ? $tab : self::DEFAULT_TAB;
		$modes       = array(
			'validate_otp' => __( 'Validate + OTP', 'slidearts-email-verification-otp-login' ),
			'validate'     => __( 'Validate only', 'slidearts-email-verification-otp-login' ),
			'otp'          => __( 'OTP only', 'slidearts-email-verification-otp-login' ),
		);
		$providers   = array(
			'builtin'     => __( 'Built-in', 'slidearts-email-verification-otp-login' ),
			'reoon'       => __( 'Reoon', 'slidearts-email-verification-otp-login' ),
			'neverbounce' => __( 'NeverBounce', 'slidearts-email-verification-otp-login' ),
			'zerobounce'  => __( 'ZeroBounce', 'slidearts-email-verification-otp-login' ),
		);
		$mode_key       = Wcve_Settings::registration_mode();
		$mode_label     = isset( $modes[ $mode_key ] ) ? $modes[ $mode_key ] : $modes['validate_otp'];
		$provider_label = isset( $providers[ $s['validator'] ] ) ? $providers[ $s['validator'] ] : $providers['builtin'];
		$forms_count    = (int) ( '1' === $s['enable_wp_register'] );
		$forms_total    = 1;
		if ( $wcve_woo_active ) {
			$forms_count += (int) ( '1' === $s['enable_wc_register'] ) + (int) ( '1' === $s['enable_wc_checkout'] );
			$forms_total += 2;
		}
		$any_form       = '1' === $s['enabled'] && $forms_count > 0;
		$checkout_id    = $wcve_woo_active && function_exists( 'wc_get_page_id' ) ? wc_get_page_id( 'checkout' ) : 0;
		$block_checkout = $checkout_id > 0 && function_exists( 'has_block' ) && has_block( 'woocommerce/checkout', $checkout_id );
		$preview_url    = $wcve_woo_active && function_exists( 'wc_get_checkout_url' ) ? wc_get_checkout_url() : home_url( '/' );
		include __DIR__ . '/views/settings.php';
	}

	/**
	 * Plugin row link.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function links( $links ) {
		$url     = admin_url( 'options-general.php?page=email-validation-otp-login' );
		$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'slidearts-email-verification-otp-login' ) . '</a>';
		return $links;
	}

	/**
	 * Test validator.
	 *
	 * @return void
	 */
	public function test_connection() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'wcve_admin', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => wcve_generic_error() ) );
		}

		$posted_provider = isset( $_POST['validator'] ) ? sanitize_key( wp_unslash( $_POST['validator'] ) ) : '';
		if ( in_array( $posted_provider, array( 'builtin', 'reoon', 'neverbounce', 'zerobounce' ), true ) ) {
			Wcve_Settings::override( 'validator', $posted_provider );
		}

		$provider = Wcve_Settings::get_one( 'validator', 'builtin' );

		$posted_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
		if ( $posted_key && '********' !== $posted_key && 'builtin' !== $provider ) {
			Wcve_Settings::override( $provider . '_api_key', $posted_key );
		}

		$posted_reoon = isset( $_POST['reoon_mode'] ) ? sanitize_key( wp_unslash( $_POST['reoon_mode'] ) ) : '';
		if ( in_array( $posted_reoon, array( 'quick', 'power' ), true ) ) {
			Wcve_Settings::override( 'reoon_mode', $posted_reoon );
		}

		$saved = 'builtin' === $provider ? '' : Wcve_Settings::validator_key( $provider );
		if ( 'builtin' !== $provider && ! $saved ) {
			wp_send_json_error( array( 'message' => __( 'No API key is saved. Paste a key and try again.', 'slidearts-email-verification-otp-login' ) ) );
		}

		$email = isset( $_POST['email'] ) && is_string( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$email = wcve_canonical_email( $email );
		if ( '' === $email ) {
			$email = wcve_canonical_email( get_option( 'admin_email' ) );
		}
		if ( '' === $email ) {
			wp_send_json_error( array( 'message' => __( 'Enter a real test email. Dummy addresses like test@gmail.com are often marked invalid.', 'slidearts-email-verification-otp-login' ) ) );
		}

		$adapters = wcve()->validators->adapters();
		$adapter  = isset( $adapters[ $provider ] ) ? $adapters[ $provider ] : $adapters['builtin'];
		$result   = $adapter->check( $email );

		wcve_log(
			$result->allowed() ? 'check_ok' : 'check_blocked',
			array(
				'email'   => $email,
				'context' => 'admin_test',
				'detail'  => $provider . ':' . $result->status . ':' . $result->reason,
			)
		);

		if ( 'builtin' === $provider ) {
			$message = sprintf(
				/* translators: 1: email, 2: status, 3: reason */
				__( 'Built-in checker. %1$s → %2$s (%3$s)', 'slidearts-email-verification-otp-login' ),
				$email,
				$result->status,
				$result->reason
			);
		} else {
			$reoon_mode = Wcve_Settings::get_one( 'reoon_mode', 'power' );
			$message    = sprintf(
				/* translators: 1: last 4 of key, 2: Reoon mode, 3: email, 4: status, 5: reason */
				__( 'Key saved (…%1$s). %2$s check. %3$s → %4$s (%5$s)', 'slidearts-email-verification-otp-login' ),
				substr( $saved, -4 ),
				'reoon' === $provider ? $reoon_mode : $provider,
				$email,
				$result->status,
				$result->reason
			);
		}

		wp_send_json_success( array( 'message' => $message ) );
	}

	/**
	 * Activity log table.
	 *
	 * @return void
	 */
	private function render_log() {
		$event   = isset( $_REQUEST['event'] ) ? sanitize_key( wp_unslash( $_REQUEST['event'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$context = isset( $_REQUEST['context'] ) ? sanitize_key( wp_unslash( $_REQUEST['context'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$email   = isset( $_REQUEST['email'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page    = isset( $_REQUEST['paged'] ) ? max( 1, absint( $_REQUEST['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$per     = 50;
		$data    = Wcve_Logger::query(
			array(
				'event'    => $event,
				'context'  => $context,
				'email'    => $email,
				'page'     => $page,
				'per_page' => $per,
			)
		);
		$stats    = Wcve_Logger::stats_today();
		$labels   = Wcve_Logger::event_labels();
		$contexts = Wcve_Logger::context_labels();
		$show_otp = '1' === (string) Wcve_Settings::get_one( 'log_otp', '0' );
		$base     = admin_url( 'options-general.php?page=email-validation-otp-login&tab=log' );
		$pages    = max( 1, (int) ceil( $data['total'] / $per ) );
		$first    = $data['total'] ? ( ( $page - 1 ) * $per ) + 1 : 0;
		$last     = min( $page * $per, (int) $data['total'] );
		?>
		<?php if ( ! empty( $_GET['cleared'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success is-dismissible"><p><?php echo esc_html__( 'Activity log cleared.', 'slidearts-email-verification-otp-login' ); ?></p></div>
		<?php endif; ?>
		<div class="stat-grid">
			<div class="stat"><span><?php echo esc_html__( 'Checks today', 'slidearts-email-verification-otp-login' ); ?></span><strong><?php echo esc_html( (string) $stats['checks'] ); ?></strong></div>
			<div class="stat"><span><?php echo esc_html__( 'Codes sent', 'slidearts-email-verification-otp-login' ); ?></span><strong><?php echo esc_html( (string) $stats['codes'] ); ?></strong></div>
			<div class="stat"><span><?php echo esc_html__( 'Verified', 'slidearts-email-verification-otp-login' ); ?></span><strong><?php echo esc_html( (string) $stats['verified'] ); ?></strong></div>
			<div class="stat"><span><?php echo esc_html__( 'Blocked', 'slidearts-email-verification-otp-login' ); ?></span><strong><?php echo esc_html( (string) $stats['blocked'] ); ?></strong></div>
		</div>

		<div class="wcve-card log-card">
			<form method="get" id="wcve-log-filter" class="log-toolbar">
				<input type="hidden" name="page" value="email-validation-otp-login" />
				<input type="hidden" name="tab" value="log" />
				<select class="select" name="event" aria-label="<?php echo esc_attr__( 'Filter by event', 'slidearts-email-verification-otp-login' ); ?>">
					<option value=""><?php echo esc_html__( 'All events', 'slidearts-email-verification-otp-login' ); ?></option>
					<?php foreach ( $labels as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $event, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<select class="select" name="context" aria-label="<?php echo esc_attr__( 'Filter by context', 'slidearts-email-verification-otp-login' ); ?>">
					<option value=""><?php echo esc_html__( 'All contexts', 'slidearts-email-verification-otp-login' ); ?></option>
					<?php foreach ( $contexts as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $context, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<input class="input-text" type="search" name="email" value="<?php echo esc_attr( $email ); ?>" placeholder="<?php echo esc_attr__( 'Search email…', 'slidearts-email-verification-otp-login' ); ?>" aria-label="<?php echo esc_attr__( 'Search email', 'slidearts-email-verification-otp-login' ); ?>" />
				<button type="submit" class="wp-btn"><?php echo esc_html__( 'Filter', 'slidearts-email-verification-otp-login' ); ?></button>
				<span class="spacer"></span>
				<a class="wp-btn wp-btn-link" data-clear-log href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=wcve_clear_logs' ), 'wcve_clear_logs' ) ); ?>"><?php echo esc_html__( 'Clear log', 'slidearts-email-verification-otp-login' ); ?></a>
			</form>
			<div class="log-table-wrap">
				<table class="log-table">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'Time', 'slidearts-email-verification-otp-login' ); ?></th>
							<th><?php echo esc_html__( 'Email', 'slidearts-email-verification-otp-login' ); ?></th>
							<th><?php echo esc_html__( 'Context', 'slidearts-email-verification-otp-login' ); ?></th>
							<th><?php echo esc_html__( 'Result', 'slidearts-email-verification-otp-login' ); ?></th>
							<?php if ( $show_otp ) : ?>
								<th><?php echo esc_html__( 'OTP', 'slidearts-email-verification-otp-login' ); ?></th>
							<?php endif; ?>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $data['rows'] ) ) : ?>
							<tr><td colspan="<?php echo $show_otp ? 5 : 4; ?>" class="muted"><?php echo esc_html__( 'No activity yet.', 'slidearts-email-verification-otp-login' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $data['rows'] as $row ) : ?>
								<?php $result = $this->log_result( $row ); ?>
								<tr>
									<td class="muted" title="<?php echo esc_attr( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row->created_at ) ); ?>"><?php echo esc_html( mysql2date( get_option( 'time_format' ), $row->created_at ) ); ?></td>
									<td class="email-cell"><?php echo esc_html( $row->email ? $row->email : '—' ); ?></td>
									<td><?php echo esc_html( isset( $contexts[ $row->context ] ) ? $contexts[ $row->context ] : ( $row->context ? $row->context : '—' ) ); ?></td>
									<td><span class="status-badge <?php echo esc_attr( $result['class'] ); ?>" title="<?php echo esc_attr( $row->detail ? $row->detail : '' ); ?>"><?php echo esc_html( $result['label'] ); ?></span></td>
									<?php if ( $show_otp ) : ?>
										<td><?php echo $row->otp_code ? '<code>' . esc_html( $row->otp_code ) . '</code>' : '<span class="muted">—</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
									<?php endif; ?>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
			<div class="log-foot">
				<span><?php echo esc_html( sprintf( /* translators: 1: first, 2: last, 3: total */ __( 'Showing %1$d–%2$d of %3$d', 'slidearts-email-verification-otp-login' ), $first, $last, (int) $data['total'] ) ); ?></span>
				<?php if ( $pages > 1 ) : ?>
					<div class="pagination">
						<?php if ( $page > 1 ) : ?>
							<a class="wcve-log-page" href="<?php echo esc_url( add_query_arg( array( 'paged' => $page - 1, 'event' => $event, 'context' => $context, 'email' => $email ), $base ) ); ?>" data-paged="<?php echo esc_attr( (string) ( $page - 1 ) ); ?>" aria-label="<?php echo esc_attr__( 'Previous page', 'slidearts-email-verification-otp-login' ); ?>">‹</a>
						<?php endif; ?>
						<?php for ( $i = 1; $i <= $pages; $i++ ) : ?>
							<?php if ( $i === $page ) : ?>
								<span aria-current="page"><?php echo esc_html( (string) $i ); ?></span>
							<?php else : ?>
								<a class="wcve-log-page" href="<?php echo esc_url( add_query_arg( array( 'paged' => $i, 'event' => $event, 'context' => $context, 'email' => $email ), $base ) ); ?>" data-paged="<?php echo esc_attr( (string) $i ); ?>"><?php echo esc_html( (string) $i ); ?></a>
							<?php endif; ?>
						<?php endfor; ?>
						<?php if ( $page < $pages ) : ?>
							<a class="wcve-log-page" href="<?php echo esc_url( add_query_arg( array( 'paged' => $page + 1, 'event' => $event, 'context' => $context, 'email' => $email ), $base ) ); ?>" data-paged="<?php echo esc_attr( (string) ( $page + 1 ) ); ?>" aria-label="<?php echo esc_attr__( 'Next page', 'slidearts-email-verification-otp-login' ); ?>">›</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Human result label and badge class for a log row.
	 *
	 * @param object $row Log row.
	 * @return array { label, class }
	 */
	private function log_result( $row ) {
		$event  = isset( $row->event ) ? (string) $row->event : '';
		$detail = isset( $row->detail ) ? (string) $row->detail : '';
		$reason = '';
		if ( preg_match( '/(?:^|:)([a-z_]+)$/', $detail, $matches ) ) {
			$reason = $matches[1];
		}
		$map = array(
			'check_ok'       => array( __( 'Valid', 'slidearts-email-verification-otp-login' ), 'status-ok' ),
			'check_blocked'  => array( __( 'Blocked', 'slidearts-email-verification-otp-login' ), 'status-error' ),
			'otp_sent'       => array( __( 'Code sent', 'slidearts-email-verification-otp-login' ), 'status-info' ),
			'otp_verified'   => array( __( 'Verified', 'slidearts-email-verification-otp-login' ), 'status-ok' ),
			'otp_failed'     => array( __( 'Verify failed', 'slidearts-email-verification-otp-login' ), 'status-error' ),
			'submit_ok'      => array( __( 'Accepted', 'slidearts-email-verification-otp-login' ), 'status-ok' ),
			'submit_blocked' => array( __( 'Blocked', 'slidearts-email-verification-otp-login' ), 'status-warn' ),
			'user_login'     => array( __( 'Logged in', 'slidearts-email-verification-otp-login' ), 'status-info' ),
			'mail_failed'    => array( __( 'Mail failed', 'slidearts-email-verification-otp-login' ), 'status-error' ),
		);
		$result = isset( $map[ $event ] ) ? $map[ $event ] : array( $event ? $event : '—', 'status-info' );
		if ( 'check_blocked' === $event && '' !== $reason ) {
			$result[0] .= ' · ' . str_replace( array( '_', '-' ), ' ', $reason );
		}
		return array(
			'label' => $result[0],
			'class' => $result[1],
		);
	}

	/**
	 * Restore plugin options to install defaults. Does not delete the activity log.
	 *
	 * @return void
	 */
	public function reset_settings() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wcve_reset_settings' ) ) {
			wp_die( esc_html__( 'You cannot do this.', 'slidearts-email-verification-otp-login' ) );
		}
		update_option( Wcve_Settings::OPTION, Wcve_Settings::defaults() );
		wp_safe_redirect( admin_url( 'options-general.php?page=email-validation-otp-login&reset=1' ) );
		exit;
	}

	/**
	 * Clear activity log.
	 *
	 * @return void
	 */
	public function clear_logs() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'wcve_clear_logs' ) ) {
			wp_die( esc_html__( 'You cannot do this.', 'slidearts-email-verification-otp-login' ) );
		}
		Wcve_Logger::clear();
		wp_safe_redirect( admin_url( 'options-general.php?page=email-validation-otp-login&tab=log&cleared=1' ) );
		exit;
	}

	/**
	 * AJAX activity log HTML.
	 *
	 * @return void
	 */
	public function log_query() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'wcve_admin', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => wcve_generic_error() ) );
		}
		ob_start();
		$this->render_log();
		wp_send_json_success( array( 'html' => ob_get_clean() ) );
	}

	/**
	 * AJAX clear activity log.
	 *
	 * @return void
	 */
	public function ajax_clear_logs() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'wcve_admin', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => wcve_generic_error() ) );
		}
		Wcve_Logger::clear();
		$_REQUEST['event']   = '';
		$_REQUEST['context'] = '';
		$_REQUEST['email']   = '';
		$_REQUEST['paged']   = 1;
		ob_start();
		$this->render_log();
		wp_send_json_success(
			array(
				'html'    => ob_get_clean(),
				'message' => __( 'Activity log cleared.', 'slidearts-email-verification-otp-login' ),
			)
		);
	}

	/**
	 * Test OTP mail.
	 *
	 * @return void
	 */
	public function test_email() {
		if ( ! current_user_can( 'manage_options' ) || ! check_ajax_referer( 'wcve_admin', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => wcve_generic_error() ) );
		}
		$to = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! $to ) {
			$to = get_option( 'admin_email' );
		}
		$sender = new Wcve_Sender_Wp_Mail();
		$ok     = $sender->send(
			$to,
			sprintf( /* translators: %s: plugin name */ __( '%s test', 'slidearts-email-verification-otp-login' ), wcve_plugin_name() ),
			'<p>' . esc_html( sprintf( /* translators: %s: plugin name */ __( 'Test message from %s.', 'slidearts-email-verification-otp-login' ), wcve_plugin_name() ) ) . '</p>',
			sprintf( /* translators: %s: plugin name */ __( 'Test message from %s.', 'slidearts-email-verification-otp-login' ), wcve_plugin_name() )
		);
		if ( $ok ) {
			wp_send_json_success( array( 'message' => sprintf( /* translators: %s email */ __( 'Sent to %s', 'slidearts-email-verification-otp-login' ), $to ) ) );
		}
		wp_send_json_error( array( 'message' => __( 'Send failed. Check your mailer.', 'slidearts-email-verification-otp-login' ) ) );
	}
}
