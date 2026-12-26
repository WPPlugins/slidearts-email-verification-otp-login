<?php
/**
 * Front-end assets and widget template.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Enqueue and print the widget template.
 */
class Wcve_Assets {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'login_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_footer', array( $this, 'template' ), 5 );
		add_action( 'login_footer', array( $this, 'template' ), 5 );
	}

	/**
	 * Current page contexts.
	 *
	 * A WooCommerce My Account page can show both login and register forms, so
	 * this returns every context that needs a widget on the page.
	 *
	 * @return array
	 */
	public function current_contexts() {
		$contexts = array();
		$action   = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$pagenow  = isset( $GLOBALS['pagenow'] ) ? (string) $GLOBALS['pagenow'] : '';
		$wp_login = 'wp-login.php' === $pagenow;
		$account  = function_exists( 'is_account_page' ) && is_account_page() && ! is_user_logged_in();
		$lost     = function_exists( 'is_wc_endpoint_url' )
			&& ( is_wc_endpoint_url( 'lost-password' ) || is_wc_endpoint_url( 'lost-password-confirmation' ) );

		if ( function_exists( 'is_checkout' ) && is_checkout() && ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) ) {
			if ( Wcve_Settings::form_enabled( 'checkout' ) ) {
				$contexts[] = 'checkout';
			}
			if ( Wcve_Settings::form_enabled( 'login' ) ) {
				$contexts[] = 'login';
			}
		}
		if ( $wp_login && 'register' === $action && Wcve_Settings::form_enabled( 'register' ) ) {
			$contexts[] = 'register';
		}
		if ( $account && ! $lost && Wcve_Settings::form_enabled( 'wc_register' ) ) {
			$contexts[] = 'wc_register';
		}
		if ( Wcve_Settings::form_enabled( 'login' ) ) {
			if ( $account && ! $lost ) {
				$contexts[] = 'login';
			} elseif ( $wp_login && ! in_array( $action, array( 'register', 'lostpassword', 'resetpass', 'rp', 'logout' ), true ) ) {
				$contexts[] = 'login';
			}
		}
		if ( Wcve_Settings::lostpassword_otp_required() ) {
			$lost_wp = $wp_login && 'lostpassword' === $action;
			if ( $lost_wp || $lost ) {
				$contexts[] = 'lostpassword';
			}
		}

		return array_values( array_unique( $contexts ) );
	}

	/**
	 * First current context, kept for callers that only need one.
	 *
	 * @return string
	 */
	public function current_context() {
		$contexts = $this->current_contexts();
		return $contexts ? $contexts[0] : '';
	}

	/**
	 * Email selectors for a context.
	 *
	 * @param string $context Context.
	 * @return array
	 */
	public static function selectors( $context ) {
		$map = array(
			'register'    => array( '#user_email' ),
			'wc_register' => array( '#reg_email' ),
			'checkout'    => array( '#billing_email' ),
			'login'        => array( '#user_login', '#username' ),
			'lostpassword' => array( '#user_login' ),
		);
		$selectors = isset( $map[ $context ] ) ? $map[ $context ] : array();
		$extra     = Wcve_Settings::get_one( 'extra_selectors', '' );
		if ( $extra ) {
			$selectors = array_merge( $selectors, array_filter( array_map( 'trim', explode( ',', $extra ) ) ) );
		}
		return apply_filters( 'wcve_email_selectors_' . $context, $selectors );
	}

	/**
	 * Enqueue.
	 *
	 * @return void
	 */
	public function enqueue() {
		$contexts = $this->current_contexts();
		if ( empty( $contexts ) ) {
			return;
		}

		wp_enqueue_style(
			'email-validation-otp-login',
			WCVE_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			WCVE_VERSION
		);

		$accent = sanitize_hex_color( Wcve_Settings::get_one( 'accent' ) );
		$radius = Wcve_Settings::get_one( 'radius' );
		$css    = '.wcve,.wcve-notice-top,.wcve-notice-inline,.wcve-change-row,.wcve-bypass-note{';
		$css   .= '--wcve-text:#1d2327;';
		$css   .= '--wcve-muted:#646970;';
		$css   .= '--wcve-link:#2271b1;';
		$css   .= '--wcve-radius:5px;';
		$css   .= '--wcve-gap:8px;';
		if ( $accent ) {
			$css .= '--wcve-link:' . $accent . ';';
		}
		if ( $radius ) {
			$css .= '--wcve-radius:' . preg_replace( '/[^0-9.]+/', '', $radius ) . 'px;';
		}
		$css .= '}';
		wp_add_inline_style( 'email-validation-otp-login', $css );

		wp_enqueue_script(
			'email-validation-otp-login',
			WCVE_PLUGIN_URL . 'assets/js/frontend.js',
			array(),
			WCVE_VERSION,
			true
		);

		$instances = array();
		foreach ( $contexts as $context ) {
			$instances[] = $this->config( $context );
		}

		wp_localize_script( 'email-validation-otp-login', 'wcveSettings', $instances );
	}

	/**
	 * Localized config for one context.
	 *
	 * @param string $context Context.
	 * @return array
	 */
	private function config( $context ) {
		$is_login    = 'login' === $context;
		$is_account  = in_array( $context, array( 'login', 'lostpassword' ), true );

		return array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'nonce'        => wp_create_nonce( 'wcve' ),
			'context'      => $context,
			'selectors'    => self::selectors( $context ),
			'mode'         => Wcve_Settings::mode_for( $context ),
			'trigger'      => Wcve_Settings::get_one( 'check_trigger', 'auto' ),
			'needsOtp'     => Wcve_Settings::needs_otp( $context ),
			'hidePassword' => $is_login && 'otp' === Wcve_Settings::login_method(),
			'loginMethod'  => $is_login ? Wcve_Settings::login_method() : '',
			'accountEmail' => ( ! $is_account && is_user_logged_in() && '1' === (string) Wcve_Settings::get_one( 'logged_in_bypass', '1' ) )
				? strtolower( (string) wp_get_current_user()->user_email )
				: '',
			'messages'     => array(
				'checking'    => Wcve_Settings::copy( 'msg_checking' ),
				'confirm'      => Wcve_Settings::copy( 'msg_confirm_btn' ),
				'loginConfirm' => $is_account ? __( 'Send code', 'slidearts-email-verification-otp-login' ) : '',
				'verify'      => Wcve_Settings::copy( 'msg_verify_btn' ),
				'sending'     => Wcve_Settings::copy( 'msg_sending' ),
				'verifying'   => Wcve_Settings::copy( 'msg_verifying' ),
				'resend'      => Wcve_Settings::copy( 'msg_resend_btn' ),
				'change'      => Wcve_Settings::copy( 'msg_change_btn' ),
				'codeLabel'   => Wcve_Settings::copy( 'msg_code_label' ),
				'network'     => Wcve_Settings::copy( 'msg_network' ),
				'needEmail'   => $is_account ? __( 'Enter your username or email first.', 'slidearts-email-verification-otp-login' ) : Wcve_Settings::copy( 'msg_need_email' ),
				'confirmed'   => Wcve_Settings::copy( 'msg_confirmed' ),
				'sent'        => Wcve_Settings::copy( 'msg_sent' ),
				'cooldown'    => Wcve_Settings::copy( 'msg_cooldown' ),
				/* translators: %d: seconds until another code can be sent. */
				'resendIn'    => __( '(in %ds)', 'slidearts-email-verification-otp-login' ),
			),
		);
	}

	/**
	 * Widget template (no token).
	 *
	 * @return void
	 */
	public function template() {
		if ( empty( $this->current_contexts() ) ) {
			return;
		}
		?>
		<template id="wcve-tpl">
			<div class="wcve-notice wcve-notice-top" hidden role="status" aria-live="polite">
				<span class="wcve-notice-icon" aria-hidden="true" hidden></span>
				<span class="wcve-notice-text"></span>
			</div>
			<div class="wcve wcve-flow" hidden>
				<div class="wcve-notice wcve-notice-inline" hidden role="status" aria-live="polite">
					<span class="wcve-notice-icon" aria-hidden="true" hidden></span>
					<span class="wcve-notice-text"></span>
				</div>
				<p class="wcve-actions">
					<button type="button" class="button wcve-confirm"><?php echo esc_html( Wcve_Settings::copy( 'msg_confirm_btn' ) ); ?></button>
				</p>
				<p class="wcve-code-row" hidden>
					<label class="wcve-code-label">
						<span class="screen-reader-text"><?php echo esc_html( Wcve_Settings::copy( 'msg_code_label' ) ); ?></span>
						<input type="text" class="wcve-code input-text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="<?php echo esc_attr( Wcve_Settings::copy( 'msg_code_label' ) ); ?>" />
					</label>
					<button type="button" class="button wcve-verify"><?php echo esc_html( Wcve_Settings::copy( 'msg_verify_btn' ) ); ?></button>
				</p>
				<p class="wcve-resend-row" hidden>
					<button type="button" class="wcve-link wcve-resend"><?php echo esc_html( Wcve_Settings::copy( 'msg_resend_btn' ) ); ?></button>
					<span class="wcve-resend-wait" hidden aria-hidden="true"></span>
				</p>
				<span class="wcve-change-row" hidden>
					<button type="button" class="wcve-link wcve-change"><?php echo esc_html( Wcve_Settings::copy( 'msg_change_btn' ) ); ?></button>
				</span>
				<input type="hidden" name="wcve_token" class="wcve-token" value="" />
			</div>
			<div class="wcve-bypass-note is-ok" hidden>
				<span aria-hidden="true">●</span>
				<span><strong><?php echo esc_html__( 'Email valid.', 'slidearts-email-verification-otp-login' ); ?></strong></span>
			</div>
		</template>
		<?php
	}
}
