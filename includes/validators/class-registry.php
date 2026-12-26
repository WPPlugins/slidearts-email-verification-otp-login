<?php
/**
 * Validator registry and cache.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs builtin first, then the selected provider.
 */
class Wcve_Validator_Registry {

	/**
	 * Check an email for the current mode.
	 *
	 * @param string $email   Canonical email.
	 * @param string $context Form context.
	 * @return Wcve_Result
	 */
	public function check( $email, $context = '' ) {
		if ( ! Wcve_Settings::needs_validation( $context ) ) {
			return new Wcve_Result( 'valid', 'otp_only' );
		}

		return $this->check_required( $email, $context );
	}

	/**
	 * Run the built-in and provider checks even when the form mode is OTP only.
	 *
	 * Store API checkout cannot send a code, so it must never inherit the
	 * "otp_only" pass from check().
	 *
	 * @param string $email   Canonical email.
	 * @param string $context Form context.
	 * @return Wcve_Result
	 */
	public function check_required( $email, $context = '' ) {
		if ( '' === wcve_canonical_email( $email ) ) {
			return new Wcve_Result( 'invalid', 'format' );
		}

		$provider     = Wcve_Settings::get_one( 'validator', 'builtin' );
		$api_only     = in_array( $context, array( 'login', 'lostpassword' ), true ) && 'builtin' !== $provider;
		$result       = new Wcve_Result( 'valid', 'builtin' );

		if ( ! $api_only ) {
			$builtin = new Wcve_Validator_Builtin();
			$result  = $builtin->check( $email );
			if ( 'valid' !== $result->status ) {
				return $result;
			}
		}

		if ( 'builtin' === $provider ) {
			return $result;
		}

		$cached = $this->cached( $email, $provider );
		if ( $cached ) {
			return $cached;
		}

		$adapter = $this->adapter( $provider );
		if ( ! $adapter ) {
			return $result;
		}

		$remote = $adapter->check( $email );
		if ( 'unknown' === $remote->status || in_array( $remote->reason, array( 'timeout', 'http', 'no_key' ), true ) ) {
			// Never cache provider failures or inconclusive remote results; a
			// transient outage must not pin an address for the cache window.
			if ( '1' === (string) Wcve_Settings::get_one( 'fail_open', '0' ) ) {
				return $result;
			}
			return $remote;
		}

		$this->store_cache( $email, $provider, $remote );
		return $remote;
	}

	/**
	 * Named adapters.
	 *
	 * @return array
	 */
	public function adapters() {
		$items = array(
			'builtin'     => new Wcve_Validator_Builtin(),
			'reoon'       => new Wcve_Validator_Reoon(),
			'neverbounce' => new Wcve_Validator_Neverbounce(),
			'zerobounce'  => new Wcve_Validator_Zerobounce(),
		);
		return apply_filters( 'wcve_validators', $items );
	}

	/**
	 * One adapter.
	 *
	 * @param string $id Id.
	 * @return Wcve_Validator|null
	 */
	private function adapter( $id ) {
		$all = $this->adapters();
		return isset( $all[ $id ] ) ? $all[ $id ] : null;
	}

	/**
	 * Cached result.
	 *
	 * @param string $email    Email.
	 * @param string $provider Provider.
	 * @return Wcve_Result|null
	 */
	private function cached( $email, $provider ) {
		$raw = get_transient( $this->cache_key( $email, $provider ) );
		if ( ! is_array( $raw ) || empty( $raw['status'] ) ) {
			return null;
		}
		return new Wcve_Result( $raw['status'], isset( $raw['reason'] ) ? $raw['reason'] : '' );
	}

	/**
	 * Store cache.
	 *
	 * @param string       $email    Email.
	 * @param string       $provider Provider.
	 * @param Wcve_Result $result   Result.
	 * @return void
	 */
	private function store_cache( $email, $provider, $result ) {
		$days = max( 1, (int) Wcve_Settings::get_one( 'cache_days', 7 ) );
		set_transient(
			$this->cache_key( $email, $provider ),
			array(
				'status' => $result->status,
				'reason' => $result->reason,
			),
			$days * DAY_IN_SECONDS
		);
	}

	/**
	 * Cache key.
	 *
	 * @param string $email    Email.
	 * @param string $provider Provider.
	 * @return string
	 */
	private function cache_key( $email, $provider ) {
		$policy = implode(
			'|',
			array(
				Wcve_Settings::get_one( 'block_undeliverable' ),
				Wcve_Settings::get_one( 'block_disposable' ),
				Wcve_Settings::get_one( 'block_role' ),
				Wcve_Settings::get_one( 'block_unknown' ),
				Wcve_Settings::get_one( 'block_catchall' ),
				Wcve_Settings::get_one( 'block_risky' ),
			)
		);
		$depth  = ( 'reoon' === $provider ) ? Wcve_Settings::get_one( 'reoon_mode', 'power' ) : '';
		return 'wcve_v_' . md5( $email . '|' . $provider . '|' . $depth . '|' . $policy );
	}
}
