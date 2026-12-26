<?php
/**
 * Opaque verification tokens.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Server-side token records. Email is immutable after mint.
 */
class Wcve_Token_Store {

	const TTL         = 1800;
	const VERIFY_TTL  = 600;
	const COOKIE      = 'wcve_bind';
	const COOKIE_TTL  = 1800;

	/**
	 * Mint a token for one email + context.
	 *
	 * @param string $email   Canonical email.
	 * @param string $context register|wc_register|checkout|login|lostpassword.
	 * @return array|WP_Error Record plus plaintext token.
	 */
	public function mint( $email, $context ) {
		$email = wcve_canonical_email( $email );
		if ( '' === $email ) {
			return new WP_Error( 'wcve_email', wcve_generic_error() );
		}

		$binding = $this->binding_id( true );
		$old     = $this->active_token( $binding, $context );
		if ( $old ) {
			$prev = $this->get_by_token( $old );
			if ( is_array( $prev ) ) {
				$prev['state'] = 'stale';
				$this->save( $old, $prev );
			}
		}

		$token = bin2hex( random_bytes( 32 ) );
		$nonce = bin2hex( random_bytes( 16 ) );
		$now   = time();

		$record = array(
			'v'                  => 1,
			'email_canonical'    => $email,
			'email_raw'          => $email,
			'context'            => $context,
			'binding_id'         => $binding,
			'nonce'              => $nonce,
			'state'              => 'issued',
			'validation'         => array(
				'status' => '',
				'reason' => '',
			),
			'otp_hash'           => '',
			'otp_salt'           => '',
			'otp_expires'        => 0,
			'otp_attempts'       => 0,
			'sent_to_email_hash' => '',
			'verified_at'        => 0,
			'consumed_at'        => 0,
			'mint_ip'            => wcve_client_ip(),
			'created'            => $now,
			'expires'            => $now + self::TTL,
			'mac'                => '',
		);
		$record['mac'] = $this->mac( $token, $record );

		$this->save( $token, $record );
		$this->set_active_token( $binding, $context, $token );

		$record['token'] = $token;
		return $record;
	}

	/**
	 * Resolve a token. Returns null if email/context/binding/mac fail.
	 *
	 * @param string $token   Opaque token.
	 * @param string $email   Submitted email.
	 * @param string $context Context.
	 * @return array|null
	 */
	public function resolve( $token, $email, $context ) {
		$record = $this->get_by_token( $token );
		if ( ! $record ) {
			return null;
		}

		$email = wcve_canonical_email( $email );
		if ( '' === $email || $email !== $record['email_canonical'] ) {
			return null;
		}

		if ( $context && $context !== $record['context'] ) {
			return null;
		}

		if ( $this->binding_id( false ) !== $record['binding_id'] ) {
			return null;
		}

		if ( ! hash_equals( $record['mac'], $this->mac( $token, $record ) ) ) {
			return null;
		}

		if ( ! empty( $record['expires'] ) && time() > (int) $record['expires'] ) {
			return null;
		}

		if ( 'stale' === $record['state'] ) {
			return null;
		}

		$record['token'] = $token;
		return $record;
	}

	/**
	 * Load by token only (internal).
	 *
	 * @param string $token Token.
	 * @return array|null
	 */
	public function get_by_token( $token ) {
		if ( ! is_string( $token ) || strlen( $token ) < 32 ) {
			return null;
		}
		$raw = get_transient( $this->key( $token ) );
		return is_array( $raw ) ? $raw : null;
	}

	/**
	 * Persist a record.
	 *
	 * @param string $token  Token.
	 * @param array  $record Record.
	 * @return bool
	 */
	public function save( $token, $record ) {
		unset( $record['token'] );
		$record['mac'] = $this->mac( $token, $record );
		$ttl           = max( 60, (int) $record['expires'] - time() );
		return set_transient( $this->key( $token ), $record, $ttl );
	}

	/**
	 * Mark verified.
	 *
	 * @param string $token Token.
	 * @param array  $record Record.
	 * @return bool
	 */
	public function mark_verified( $token, $record ) {
		$record['state']       = 'verified';
		$record['verified_at'] = time();
		$record['otp_hash']    = '';
		$record['mac']         = $this->mac( $token, $record );
		return $this->save( $token, $record );
	}

	/**
	 * Single-use claim after a successful form.
	 *
	 * @param string $token   Token.
	 * @param string $email   Email.
	 * @param string $context Context.
	 * @return bool
	 */
	public function claim( $token, $email, $context ) {
		$lock = 'claim|' . $token;
		if ( ! wcve_lock_acquire( $lock, 10 ) ) {
			return false;
		}
		$claimed = $this->claim_locked( $token, $email, $context );
		wcve_lock_release( $lock );
		return $claimed;
	}

	/**
	 * Claim while holding the per-token lock.
	 *
	 * @param string $token   Token.
	 * @param string $email   Email.
	 * @param string $context Context.
	 * @return bool
	 */
	private function claim_locked( $token, $email, $context ) {
		$record = $this->resolve( $token, $email, $context );
		if ( ! $record || ! empty( $record['consumed_at'] ) ) {
			return false;
		}

		if ( Wcve_Settings::needs_otp( $context ) ) {
			if ( 'verified' !== $record['state'] ) {
				return false;
			}
			if ( empty( $record['verified_at'] ) || ( time() - (int) $record['verified_at'] ) > self::VERIFY_TTL ) {
				return false;
			}
		} elseif ( 'valid' !== $record['state'] && 'verified' !== $record['state'] ) {
			return false;
		}

		$record['consumed_at'] = time();
		$record['state']       = 'consumed';
		$record['mac']         = $this->mac( $token, $record );
		$this->save( $token, $record );
		return true;
	}

	/**
	 * Delete a token.
	 *
	 * @param string $token Token.
	 * @return void
	 */
	public function delete( $token ) {
		delete_transient( $this->key( $token ) );
	}

	/**
	 * Copy token into Woo session for CartFlows steps.
	 *
	 * @param string $token   Token.
	 * @param string $context Context.
	 * @return void
	 */
	public function persist_wc_session( $token, $context ) {
		if ( ! Wcve_Settings::woocommerce_active() || ! WC()->session ) {
			return;
		}
		if ( method_exists( WC()->session, 'has_session' ) && ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		WC()->session->set( 'wcve_token_' . $context, $token );
	}

	/**
	 * Token from POST or Woo session.
	 *
	 * @param string $context Context.
	 * @return string
	 */
	public function request_token( $context ) {
		$token = isset( $_POST['wcve_token'] ) ? sanitize_text_field( wp_unslash( $_POST['wcve_token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( $token ) {
			return $token;
		}
		if ( Wcve_Settings::woocommerce_active() && WC()->session ) {
			$stored = WC()->session->get( 'wcve_token_' . $context );
			if ( is_string( $stored ) ) {
				return $stored;
			}
		}
		return '';
	}

	/**
	 * Binding cookie.
	 *
	 * @param bool $create Create if missing.
	 * @return string
	 */
	public function binding_id( $create = false ) {
		$current = isset( $_COOKIE[ self::COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::COOKIE ] ) ) : '';
		if ( $current ) {
			return $current;
		}
		if ( ! $create ) {
			return '';
		}
		$id = bin2hex( random_bytes( 16 ) );
		if ( ! headers_sent() ) {
			setcookie(
				self::COOKIE,
				$id,
				array(
					'expires'  => time() + self::COOKIE_TTL,
					'path'     => COOKIEPATH ? COOKIEPATH : '/',
					'domain'   => COOKIE_DOMAIN,
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
		}
		$_COOKIE[ self::COOKIE ] = $id;
		return $id;
	}

	/**
	 * Transient key for a token.
	 *
	 * @param string $token Token.
	 * @return string
	 */
	private function key( $token ) {
		return 'wcve_t_' . hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
	}

	/**
	 * Integrity MAC over immutable identity fields.
	 *
	 * @param string $token  Token.
	 * @param array  $record Record.
	 * @return string
	 */
	private function mac( $token, $record ) {
		$payload = $token . '|' . $record['email_canonical'] . '|' . $record['nonce'] . '|' . $record['context'];
		return hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
	}

	/**
	 * Active token string for the current browser binding + context.
	 *
	 * @param string $context register|wc_register|checkout|login|lostpassword.
	 * @return string
	 */
	public function get_active_token( $context ) {
		$binding = $this->binding_id( false );
		if ( ! $binding ) {
			return '';
		}
		return $this->active_token( $binding, $context );
	}

	/**
	 * Active record for the current binding, if any.
	 *
	 * @param string $context Context.
	 * @return array|null Keys token, record.
	 */
	public function active_record( $context ) {
		$token = $this->get_active_token( $context );
		if ( ! $token ) {
			return null;
		}
		$record = $this->get_by_token( $token );
		if ( ! $record ) {
			return null;
		}
		$record = $this->resolve( $token, $record['email_canonical'], $context );
		if ( ! $record ) {
			return null;
		}
		return array(
			'token'  => $token,
			'record' => $record,
		);
	}

	/**
	 * Transient pointer for binding + context.
	 *
	 * @param string $binding Binding id.
	 * @param string $context Context.
	 * @return string
	 */
	private function active_token( $binding, $context ) {
		$val = get_transient( 'wcve_a_' . md5( $binding . '|' . $context ) );
		return is_string( $val ) ? $val : '';
	}

	/**
	 * Remember active token.
	 *
	 * @param string $binding Binding id.
	 * @param string $context Context.
	 * @param string $token   Token.
	 * @return void
	 */
	private function set_active_token( $binding, $context, $token ) {
		set_transient( 'wcve_a_' . md5( $binding . '|' . $context ), $token, self::TTL );
	}
}
