<?php
/**
 * Shared helpers.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin display name (WordPress.org Plugin Name).
 *
 * @return string
 */
function wcve_plugin_name() {
	return __( 'Slidearts - Email Verification and OTP Login', 'slidearts-email-verification-otp-login' );
}

/**
 * Canonical email used for all binding compares.
 *
 * @param string $email Raw address.
 * @return string Empty string if unusable.
 */
function wcve_canonical_email( $email ) {
	$email = is_string( $email ) ? sanitize_email( $email ) : '';

	if ( '' === $email ) {
		return '';
	}

	if ( false !== strpos( $email, '<' ) || false !== strpos( $email, '>' ) ) {
		return '';
	}

	$email = strtolower( $email );

	if ( ! is_email( $email ) ) {
		return '';
	}

	return $email;
}

/**
 * Client IP. Proxy headers are ignored unless the admin opts in.
 *
 * @return string
 */
function wcve_client_ip() {
	$settings = Wcve_Settings::get();
	$ip       = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
	if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
		$ip = '0.0.0.0';
	}

	if ( ! empty( $settings['trust_proxy'] ) ) {
		// Cloudflare's header is authoritative when the site is behind Cloudflare.
		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$candidate = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
			if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
				return $candidate;
			}
		}

		// Trust the nearest proxy only. This assumes a single trusted proxy in
		// front of WordPress; do not enable trust_proxy for multi-hop chains.
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$parts = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
			for ( $i = count( $parts ) - 1; $i >= 0; $i-- ) {
				$candidate = trim( $parts[ $i ] );
				if ( filter_var( $candidate, FILTER_VALIDATE_IP ) ) {
					$ip = $candidate;
					break;
				}
			}
		}
	}

	return $ip ? $ip : '0.0.0.0';
}

/**
 * Uniform public error.
 *
 * @return string
 */
function wcve_generic_error() {
	return __( 'We could not verify that email. Please try again.', 'slidearts-email-verification-otp-login' );
}

/**
 * Sanitize a login identifier before it is used.
 *
 * The value may be a username or an email, so sanitize_email() is the wrong
 * function. sanitize_text_field() strips tags and control characters and keeps
 * both forms.
 *
 * @param mixed $login Posted identifier.
 * @return string
 */
function wcve_sanitize_login_identifier( $login ) {
	if ( ! is_string( $login ) ) {
		return '';
	}

	return sanitize_text_field( $login );
}

/**
 * Resolve a login identifier (username or email) to the account email.
 *
 * @param string $login Login or email.
 * @return string Canonical email or empty string.
 */
function wcve_resolve_login_email( $login ) {
	$login = wcve_sanitize_login_identifier( $login );
	if ( '' === $login ) {
		return '';
	}

	$user = get_user_by( 'login', $login );
	if ( ! $user ) {
		$email = wcve_canonical_email( $login );
		if ( '' === $email ) {
			return '';
		}
		$user = get_user_by( 'email', $email );
	}

	return $user ? wcve_canonical_email( $user->user_email ) : '';
}

/**
 * Placeholder address for a login identifier that has no account.
 *
 * Unknown identifiers get a decoy challenge so login responses cannot be used
 * to enumerate accounts. The .invalid TLD can never receive mail.
 *
 * @param string $login Login or email as posted.
 * @return string
 */
function wcve_login_decoy_email( $login ) {
	$login = strtolower( wcve_sanitize_login_identifier( $login ) );
	return 'decoy+' . substr( hash_hmac( 'sha256', $login, wp_salt( 'auth' ) ), 0, 32 ) . '@wcve.invalid';
}

/**
 * Acquire a short mutex that is atomic across PHP workers.
 *
 * Transients cannot be used here: get_transient() then set_transient() lets two
 * requests both see the lock as free.
 *
 * @param string $name Lock name.
 * @param int    $ttl  Seconds before a stale lock may be taken over.
 * @return bool
 */
function wcve_lock_acquire( $name, $ttl = 10 ) {
	$key = 'wcve_lock_' . md5( $name );

	if ( wp_using_ext_object_cache() ) {
		return wp_cache_add( $key, 1, 'wcve_locks', $ttl );
	}

	global $wpdb;
	$expires = (string) ( time() + $ttl );
	$insert  = "INSERT IGNORE INTO %i (option_name, option_value, autoload) VALUES (%s, %s, 'off')";

	if ( 1 === (int) $wpdb->query( $wpdb->prepare( $insert, $wpdb->options, $key, $expires ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		return true;
	}

	$stale = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name = %s AND CAST(option_value AS UNSIGNED) < %d', $wpdb->options, $key, time() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	if ( $stale ) {
		return 1 === (int) $wpdb->query( $wpdb->prepare( $insert, $wpdb->options, $key, $expires ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
	}

	return false;
}

/**
 * Release a mutex taken with wcve_lock_acquire().
 *
 * @param string $name Lock name.
 * @return void
 */
function wcve_lock_release( $name ) {
	$key = 'wcve_lock_' . md5( $name );

	if ( wp_using_ext_object_cache() ) {
		wp_cache_delete( $key, 'wcve_locks' );
		return;
	}

	global $wpdb;
	$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE option_name = %s', $wpdb->options, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}

/**
 * Uniform login failure.
 *
 * @return string
 */
function wcve_login_error() {
	return __( 'Invalid username or password.', 'slidearts-email-verification-otp-login' );
}

/**
 * Default provider signup links and free-plan copy.
 *
 * Filter `wcve_provider_signup_links` to replace affiliate URLs without editing views.
 *
 * @return array
 */
function wcve_provider_signup_links() {
	$links = array(
		'reoon' => array(
			'label' => __( 'Create a free Reoon account', 'slidearts-email-verification-otp-login' ),
			'url'   => 'https://emailverifier.reoon.com/register/?inv=s2dnr2cm',
			'note'  => __( 'Up to 600 free verification credits every month. No credit card required.', 'slidearts-email-verification-otp-login' ),
		),
		'neverbounce' => array(
			'label' => __( 'Create a free NeverBounce account', 'slidearts-email-verification-otp-login' ),
			'url'   => 'https://app.neverbounce.com/register',
			'note'  => __( 'Sign up to get an API key and current free-trial credits.', 'slidearts-email-verification-otp-login' ),
		),
		'zerobounce' => array(
			'label' => __( 'Create a free ZeroBounce account', 'slidearts-email-verification-otp-login' ),
			'url'   => 'https://www.zerobounce.net/members/signin/register',
			'note'  => __( '100 free monthly validations with a business or premium domain.', 'slidearts-email-verification-otp-login' ),
		),
	);

	return apply_filters( 'wcve_provider_signup_links', $links );
}

/**
 * One provider signup link.
 *
 * @param string $provider Provider key.
 * @return array|null
 */
function wcve_provider_signup_link( $provider ) {
	$links = wcve_provider_signup_links();

	return isset( $links[ $provider ] ) ? $links[ $provider ] : null;
}

/**
 * Log helper. Always available (logger class autoloads on first call).
 *
 * @param string $event Event.
 * @param array  $args  Args.
 * @return void
 */
function wcve_log( $event, $args = array() ) {
	Wcve_Logger::add( $event, $args );
}
