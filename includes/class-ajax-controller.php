<?php
/**
 * AJAX endpoints.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check / send / verify.
 */
class Wcve_Ajax {

	/**
	 * Plugin.
	 *
	 * @var Wcve_Plugin
	 */
	private $plugin;

	/**
	 * Constructor.
	 *
	 * @param Wcve_Plugin $plugin Plugin.
	 */
	public function __construct( Wcve_Plugin $plugin ) {
		$this->plugin = $plugin;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function hooks() {
		foreach ( array( 'wcve_check', 'wcve_send', 'wcve_verify', 'wcve_resume', 'wcve_nonce' ) as $action ) {
			add_action( 'wp_ajax_' . $action, array( $this, $action ) );
			add_action( 'wp_ajax_nopriv_' . $action, array( $this, $action ) );
		}
	}

	/**
	 * Mint + validate.
	 *
	 * @return void
	 */
	public function wcve_check() {
		$this->nocache();
		$this->verify_nonce();

		$context = $this->context_from_request();
		$posted  = $this->posted_identifier( $context );
		$email   = $this->posted_email( $context, $posted );

		if ( ! $context ) {
			$this->fail();
		}

		$decoy = false;
		if ( '' === $email ) {
			if ( ! $this->is_account_context( $context ) ) {
				$this->fail();
			}
			// Unknown login identifiers get a decoy challenge. The response and
			// subsequent send behave like a real account so the form cannot be
			// used to enumerate users.
			$decoy = true;
			$email = wcve_login_decoy_email( $posted );
		}

		$active = $this->plugin->store->active_record( $context );
		if ( $active && $active['record']['email_canonical'] === $email ) {
			$state = $active['record']['state'];
			if ( in_array( $state, array( 'sent', 'verified', 'valid' ), true ) ) {
				wp_send_json_success( $this->resume_payload( $active['token'], $active['record'] ) );
			}
			if ( 'invalid' === $state ) {
				wp_send_json_error(
					array(
						'state'   => 'invalid',
						'message' => Wcve_Settings::copy( 'msg_invalid' ),
					)
				);
			}
		}

		if ( ! $this->plugin->limiter->allow_check( wcve_client_ip() ) ) {
			$this->fail();
		}

		$record = $this->plugin->store->mint( $email, $context );
		if ( is_wp_error( $record ) ) {
			$this->fail();
		}

		$detail = 'decoy';
		if ( $decoy ) {
			$record['decoy']      = true;
			$record['state']      = 'valid';
			$record['validation'] = array(
				'status' => 'valid',
				'reason' => 'decoy',
			);
		} elseif ( 'login' === $context && Wcve_Settings::needs_otp( 'login' ) ) {
			// The account email is the delivery address. Sending a code proves the
			// mailbox, so a deliverability result must not block a known account.
			$detail               = 'login_otp:skipped';
			$record['state']      = 'valid';
			$record['validation'] = array(
				'status' => 'valid',
				'reason' => 'login_otp',
			);
		} else {
			$result = $this->plugin->validators->check( $email, $context );
			$detail = $result->status . ':' . $result->reason;
			if ( $result->allowed() ) {
				$record['state']      = 'valid';
				$record['validation'] = array(
					'status' => $result->status,
					'reason' => $result->reason,
				);
			} else {
				$record['state']      = 'invalid';
				$record['validation'] = array(
					'status' => $result->status,
					'reason' => $result->reason,
				);
			}
		}

		$token = $record['token'];
		unset( $record['token'] );
		$record['mac'] = hash_hmac(
			'sha256',
			$token . '|' . $record['email_canonical'] . '|' . $record['nonce'] . '|' . $record['context'],
			wp_salt( 'auth' )
		);
		$this->plugin->store->save( $token, $record );
		$this->plugin->store->persist_wc_session( $token, $context );

		if ( 'invalid' === $record['state'] ) {
			wcve_log(
				'check_blocked',
				array(
					'email'   => $email,
					'context' => $context,
					'detail'  => $detail,
				)
			);
			wp_send_json_error(
				array(
					'state'   => 'invalid',
					'message' => Wcve_Settings::copy( 'msg_invalid' ),
				)
			);
		}

		if ( ! $decoy ) {
			wcve_log(
				'check_ok',
				array(
					'email'   => $email,
					'context' => $context,
					'detail'  => $detail,
				)
			);
		}

		wp_send_json_success(
			array(
				'state'   => 'valid',
				'token'   => $token,
				'message' => Wcve_Settings::needs_otp( $context )
					? Wcve_Settings::copy( 'msg_looks_good' )
					: Wcve_Settings::copy( 'msg_email_ok' ),
				'kind'    => 'ok',
			)
		);
	}

	/**
	 * Send OTP to frozen email.
	 *
	 * @return void
	 */
	public function wcve_send() {
		$this->nocache();
		$this->verify_nonce();

		$token   = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		$context = $this->context_from_request();
		if ( ! $context ) {
			$this->fail();
		}
		$posted  = $this->posted_email( $context, $this->posted_identifier( $context ) );

		$record = $this->plugin->store->get_by_token( $token );
		if ( ! $record ) {
			$this->fail( 409 );
		}

		$email  = $record['email_canonical'];
		$record = $this->plugin->store->resolve( $token, $email, $context );
		if ( ! $record ) {
			$this->fail( 409 );
		}

		if ( $posted && $posted !== $email ) {
			$this->fail( 409 );
		}

		$left = $this->plugin->limiter->send_cooldown_remaining( $email );
		if ( $left > 0 ) {
			if ( 'sent' === $record['state'] ) {
				wp_send_json_success(
					array(
						'state'       => 'sent',
						'message'     => Wcve_Settings::copy( 'msg_sent' ),
						'retry_after' => $left,
						'cooldown'    => true,
					)
				);
			}
			wp_send_json_error(
				array(
					'state'       => 'cooldown',
					'message'     => Wcve_Settings::copy( 'msg_cooldown' ),
					'retry_after' => $left,
				),
				429
			);
		}

		if ( ! $this->plugin->limiter->allow_send( $email, wcve_client_ip() ) ) {
			$this->fail( 429 );
		}

		if ( ! empty( $record['decoy'] ) ) {
			if ( ! in_array( $record['state'], array( 'issued', 'valid', 'sent' ), true ) ) {
				wp_send_json_error(
					array(
						'state'   => 'error',
						'message' => wcve_generic_error(),
					)
				);
			}
			$record['state']        = 'sent';
			$record['otp_hash']     = '';
			$record['otp_expires']  = time() + ( max( 1, (int) Wcve_Settings::get_one( 'otp_expiry', 10 ) ) * MINUTE_IN_SECONDS );
			$record['otp_attempts'] = 0;
			$this->plugin->store->save( $token, $record );
			$this->plugin->limiter->start_send_cooldown( $email );
			$this->plugin->store->persist_wc_session( $token, $context );
			wp_send_json_success(
				array(
					'state'       => 'sent',
					'message'     => Wcve_Settings::copy( 'msg_sent' ),
					'retry_after' => (int) Wcve_Settings::get_one( 'otp_cooldown', 30 ),
				)
			);
		}

		$sent = $this->plugin->otp->send( $record );
		if ( is_wp_error( $sent ) ) {
			wp_send_json_error(
				array(
					'state'   => 'error',
					'message' => $sent->get_error_message(),
				)
			);
		}

		$this->plugin->limiter->start_send_cooldown( $email );
		$this->plugin->store->persist_wc_session( $token, $context );

		wp_send_json_success(
			array(
				'state'       => 'sent',
				'message'     => Wcve_Settings::copy( 'msg_sent' ),
				'retry_after' => (int) Wcve_Settings::get_one( 'otp_cooldown', 30 ),
			)
		);
	}

	/**
	 * Verify OTP. Token + code only.
	 *
	 * @return void
	 */
	public function wcve_verify() {
		$this->nocache();
		$this->verify_nonce();

		$token   = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		$code    = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified above.
		$context = $this->context_from_request();
		if ( ! $context ) {
			$this->fail();
		}
		$posted     = $this->posted_email( $context, $this->posted_identifier( $context ) );

		if ( ! $this->plugin->limiter->allow_verify( wcve_client_ip() ) ) {
			$this->fail( 429 );
		}

		$raw = $this->plugin->store->get_by_token( $token );
		if ( ! $raw ) {
			$this->fail();
		}

		$record = $this->plugin->store->resolve( $token, $raw['email_canonical'], $context );
		if ( ! $record ) {
			$this->fail();
		}

		if ( $posted && $posted !== $record['email_canonical'] ) {
			$this->fail();
		}

		$result = $this->plugin->otp->verify( $record, $code );
		if ( is_wp_error( $result ) ) {
			wcve_log(
				'otp_failed',
				array(
					'email'   => $record['email_canonical'],
					'context' => $context,
					'detail'  => $result->get_error_code(),
				)
			);
			$this->fail();
		}

		wcve_log(
			'otp_verified',
			array(
				'email'   => $record['email_canonical'],
				'context' => $context,
			)
		);

		$this->plugin->store->persist_wc_session( $token, $context );

		wp_send_json_success(
			array(
				'state'   => 'verified',
				'message' => Wcve_Settings::copy( 'msg_confirmed' ),
			)
		);
	}

	/**
	 * Fresh nonce for cached pages.
	 *
	 * @return void
	 */
	public function wcve_nonce() {
		$this->nocache();
		wp_send_json_success(
			array(
				'nonce' => wp_create_nonce( 'wcve' ),
			)
		);
	}

	/**
	 * Restore UI state after reload (same browser cookie).
	 *
	 * @return void
	 */
	public function wcve_resume() {
		$this->nocache();
		$this->verify_nonce();

		$context = $this->context_from_request();
		if ( ! $context ) {
			wp_send_json_success( array( 'state' => 'idle' ) );
		}

		$posted_raw = $this->posted_identifier( $context );
		$posted     = $this->posted_email( $context, $posted_raw );
		if ( $this->is_account_context( $context ) && '' === $posted ) {
			if ( '' === $posted_raw ) {
				wp_send_json_success( array( 'state' => 'idle' ) );
			}
			// Resume a decoy exactly like a real account so reloads do not reveal it.
			$posted = wcve_login_decoy_email( $posted_raw );
		}
		$active     = $this->plugin->store->active_record( $context );
		if ( ! $active ) {
			wp_send_json_success( array( 'state' => 'idle' ) );
		}

		if ( $posted && $posted !== $active['record']['email_canonical'] ) {
			wp_send_json_success( array( 'state' => 'idle' ) );
		}

		wp_send_json_success( $this->resume_payload( $active['token'], $active['record'] ) );
	}

	/**
	 * JSON fields for resume / short-circuit check.
	 *
	 * @param string $token  Token.
	 * @param array  $record Record.
	 * @return array
	 */
	private function resume_payload( $token, $record ) {
		$state   = $record['state'];
		$context = isset( $record['context'] ) ? (string) $record['context'] : '';
		$message = '';
		$kind    = 'ok';

		switch ( $state ) {
			case 'sent':
				$message = Wcve_Settings::copy( 'msg_sent' );
				$kind    = 'info';
				break;
			case 'verified':
				$message = Wcve_Settings::copy( 'msg_confirmed' );
				break;
			case 'valid':
				$message = Wcve_Settings::needs_otp( $context )
					? Wcve_Settings::copy( 'msg_looks_good' )
					: Wcve_Settings::copy( 'msg_email_ok' );
				break;
			case 'invalid':
				$message = Wcve_Settings::copy( 'msg_invalid' );
				$kind    = 'error';
				break;
			default:
				return array(
					'state' => 'idle',
				);
		}

		$payload = array(
			'state'   => $state,
			'token'   => $token,
			'email'   => $this->is_account_context( $context ) ? '' : $record['email_canonical'],
			'message' => $message,
			'kind'    => $kind,
		);

		if ( 'sent' === $state ) {
			$payload['retry_after'] = $this->plugin->limiter->send_cooldown_remaining( $record['email_canonical'] );
		}

		return $payload;
	}

	/**
	 * Context from POST.
	 *
	 * @return string
	 */
	private function context_from_request() {
		$context = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller.
		if ( ! in_array( $context, array( 'register', 'wc_register', 'checkout', 'login', 'lostpassword' ), true ) ) {
			return '';
		}
		return Wcve_Settings::form_enabled( $context ) ? $context : '';
	}

	/**
	 * Login and password reset accept a username or an email.
	 *
	 * @param string $context Context.
	 * @return bool
	 */
	private function is_account_context( $context ) {
		return in_array( $context, array( 'login', 'lostpassword' ), true );
	}

	/**
	 * Canonical email for a posted identifier.
	 *
	 * @param string $context Context.
	 * @param mixed  $raw     Posted value.
	 * @return string
	 */
	private function posted_email( $context, $raw ) {
		if ( $this->is_account_context( $context ) ) {
			return wcve_resolve_login_email( $raw );
		}
		return wcve_canonical_email( $raw );
	}

	/**
	 * Sanitized identifier from the request.
	 *
	 * Login and password reset accept a username or an email. Other forms
	 * accept an email only.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	private function posted_identifier( $context ) {
		if ( ! isset( $_POST['email'] ) || ! is_string( $_POST['email'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller.
			return '';
		}

		if ( $this->is_account_context( $context ) ) {
			return sanitize_text_field( wp_unslash( $_POST['email'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller.
		}

		return sanitize_email( wp_unslash( $_POST['email'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Nonce verified by caller.
	}

	/**
	 * Nonce check (CSRF only).
	 *
	 * @return void
	 */
	private function verify_nonce() {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wcve' ) ) {
			wp_send_json_error(
				array(
					'state'   => 'nonce',
					'message' => wcve_generic_error(),
				),
				403
			);
		}
	}

	/**
	 * Uniform fail.
	 *
	 * @param int $status HTTP status.
	 * @return void
	 */
	private function fail( $status = 400 ) {
		wp_send_json_error(
			array(
				'state'   => 'error',
				'message' => wcve_generic_error(),
			),
			$status
		);
	}

	/**
	 * Do not cache AJAX.
	 *
	 * @return void
	 */
	private function nocache() {
		nocache_headers();
	}
}
