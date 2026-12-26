<?php
/**
 * Validation panel.
 *
 * @package EmailValidationOTP
 *
 * @var array  $s       Settings.
 * @var string $opt     Option name.
 * @var bool   $is_api  External validator selected.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="wcve-panel<?php echo 'email-check' === $tab ? ' is-active' : ''; ?>" data-panel="email-check" role="tabpanel">
	<div class="panel-head">
		<h2><?php echo esc_html__( 'Email check', 'slidearts-email-verification-otp-login' ); ?></h2>
		<p><?php echo esc_html__( 'Pick the deliverability checker and decide which results are allowed through.', 'slidearts-email-verification-otp-login' ); ?></p>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Checker', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'The built-in checker is free. API providers need credentials below.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="choice-grid cols-4">
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[validator]" value="builtin" <?php checked( $s['validator'], 'builtin' ); ?>>
				<strong><?php echo esc_html__( 'Built-in', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Syntax, MX, disposable, and role checks.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[validator]" value="reoon" <?php checked( $s['validator'], 'reoon' ); ?>>
				<strong><?php echo esc_html__( 'Reoon', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Fast API checks, catch-all detection, and 600 free credits/month.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[validator]" value="neverbounce" <?php checked( $s['validator'], 'neverbounce' ); ?>>
				<strong><?php echo esc_html__( 'NeverBounce', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Deliverability and risky-address scoring.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[validator]" value="zerobounce" <?php checked( $s['validator'], 'zerobounce' ); ?>>
				<strong><?php echo esc_html__( 'ZeroBounce', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Detailed status codes and sub-statuses.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
		</div>
		<?php
		$wcve_reoon_key           = Wcve_Settings::validator_key( 'reoon' );
		$wcve_neverbounce_key     = Wcve_Settings::validator_key( 'neverbounce' );
		$wcve_zerobounce_key      = Wcve_Settings::validator_key( 'zerobounce' );
		$wcve_reoon_signup        = wcve_provider_signup_link( 'reoon' );
		$wcve_neverbounce_signup  = wcve_provider_signup_link( 'neverbounce' );
		$wcve_zerobounce_signup   = wcve_provider_signup_link( 'zerobounce' );
		?>
		<div class="provider-panel" data-provider-panel="builtin"<?php echo $is_api ? ' hidden' : ''; ?>>
			<div class="note">
				<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.8"/><path d="M8 7.2v3.4M8 5.2v.2"/></svg>
				<span><?php echo esc_html__( 'No external calls. DNS failures are treated as unknown, which blocks under the policy below.', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
		</div>
		<div class="provider-panel" data-provider-panel="reoon"<?php echo 'reoon' === $s['validator'] ? '' : ' hidden'; ?>>
			<div class="wcve-field">
				<div class="field-label-col">
					<label for="wcve-reoon-api-key"><?php echo esc_html__( 'Reoon API key', 'slidearts-email-verification-otp-login' ); ?></label>
					<span class="optional"><?php echo esc_html__( 'Required', 'slidearts-email-verification-otp-login' ); ?></span>
				</div>
				<div class="field-control">
					<div class="input-row">
						<input id="wcve-reoon-api-key" class="input-text" type="password" name="<?php echo esc_attr( $opt ); ?>[reoon_api_key]" value="<?php echo $wcve_reoon_key ? '********' : ''; ?>" autocomplete="off">
						<button type="button" class="wp-btn" data-reveal="wcve-reoon-api-key"><?php echo esc_html__( 'Reveal', 'slidearts-email-verification-otp-login' ); ?></button>
					</div>
					<p class="help"><?php echo esc_html__( 'Used only for Reoon checks. Stored as an option; provider calls are made server-side only.', 'slidearts-email-verification-otp-login' ); ?></p>
				</div>
			</div>
			<div class="wcve-field">
				<div class="field-label-col">
					<label for="wcve-reoon-mode"><?php echo esc_html__( 'Reoon depth', 'slidearts-email-verification-otp-login' ); ?></label>
					<span class="optional"><?php echo esc_html__( 'Reoon only', 'slidearts-email-verification-otp-login' ); ?></span>
				</div>
				<div class="field-control">
					<select id="wcve-reoon-mode" class="select" name="<?php echo esc_attr( $opt ); ?>[reoon_mode]">
						<option value="power" <?php selected( $s['reoon_mode'], 'power' ); ?>><?php echo esc_html__( 'Power — mailbox exists (same as Reoon’s website)', 'slidearts-email-verification-otp-login' ); ?></option>
						<option value="quick" <?php selected( $s['reoon_mode'], 'quick' ); ?>><?php echo esc_html__( 'Quick — syntax and MX only', 'slidearts-email-verification-otp-login' ); ?></option>
					</select>
					<p class="help"><?php echo esc_html__( 'Quick does not check whether the inbox exists. Yahoo/Gmail addresses will look valid if the domain accepts mail.', 'slidearts-email-verification-otp-login' ); ?></p>
					<?php if ( $wcve_reoon_signup ) : ?>
						<div class="note">
							<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.8"/><path d="M8 7.2v3.4M8 5.2v.2"/></svg>
							<span>
								<a href="<?php echo esc_url( $wcve_reoon_signup['url'] ); ?>" target="_blank" rel="sponsored nofollow noopener noreferrer"><?php echo esc_html( $wcve_reoon_signup['label'] ); ?></a>
								<?php echo esc_html( '— ' . $wcve_reoon_signup['note'] ); ?>
							</span>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
		<div class="provider-panel" data-provider-panel="neverbounce"<?php echo 'neverbounce' === $s['validator'] ? '' : ' hidden'; ?>>
			<div class="wcve-field">
				<div class="field-label-col">
					<label for="wcve-neverbounce-api-key"><?php echo esc_html__( 'NeverBounce API key', 'slidearts-email-verification-otp-login' ); ?></label>
					<span class="optional"><?php echo esc_html__( 'Required', 'slidearts-email-verification-otp-login' ); ?></span>
				</div>
				<div class="field-control">
					<div class="input-row">
						<input id="wcve-neverbounce-api-key" class="input-text" type="password" name="<?php echo esc_attr( $opt ); ?>[neverbounce_api_key]" value="<?php echo $wcve_neverbounce_key ? '********' : ''; ?>" autocomplete="off">
						<button type="button" class="wp-btn" data-reveal="wcve-neverbounce-api-key"><?php echo esc_html__( 'Reveal', 'slidearts-email-verification-otp-login' ); ?></button>
					</div>
					<p class="help"><?php echo esc_html__( 'Used only for NeverBounce checks. NeverBounce scores deliverability and flags risky addresses; results map to valid, invalid, risky, or unknown.', 'slidearts-email-verification-otp-login' ); ?></p>
				</div>
			</div>
			<?php if ( $wcve_neverbounce_signup ) : ?>
				<div class="note">
					<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.8"/><path d="M8 7.2v3.4M8 5.2v.2"/></svg>
					<span>
						<a href="<?php echo esc_url( $wcve_neverbounce_signup['url'] ); ?>" target="_blank" rel="sponsored nofollow noopener noreferrer"><?php echo esc_html( $wcve_neverbounce_signup['label'] ); ?></a>
						<?php echo esc_html( '— ' . $wcve_neverbounce_signup['note'] ); ?>
					</span>
				</div>
			<?php endif; ?>
		</div>
		<div class="provider-panel" data-provider-panel="zerobounce"<?php echo 'zerobounce' === $s['validator'] ? '' : ' hidden'; ?>>
			<div class="wcve-field">
				<div class="field-label-col">
					<label for="wcve-zerobounce-api-key"><?php echo esc_html__( 'ZeroBounce API key', 'slidearts-email-verification-otp-login' ); ?></label>
					<span class="optional"><?php echo esc_html__( 'Required', 'slidearts-email-verification-otp-login' ); ?></span>
				</div>
				<div class="field-control">
					<div class="input-row">
						<input id="wcve-zerobounce-api-key" class="input-text" type="password" name="<?php echo esc_attr( $opt ); ?>[zerobounce_api_key]" value="<?php echo $wcve_zerobounce_key ? '********' : ''; ?>" autocomplete="off">
						<button type="button" class="wp-btn" data-reveal="wcve-zerobounce-api-key"><?php echo esc_html__( 'Reveal', 'slidearts-email-verification-otp-login' ); ?></button>
					</div>
					<p class="help"><?php echo esc_html__( 'Used only for ZeroBounce checks. ZeroBounce returns detailed status and sub-status codes; results map to valid, invalid, risky, or unknown.', 'slidearts-email-verification-otp-login' ); ?></p>
				</div>
			</div>
			<?php if ( $wcve_zerobounce_signup ) : ?>
				<div class="note">
					<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.8"/><path d="M8 7.2v3.4M8 5.2v.2"/></svg>
					<span>
						<a href="<?php echo esc_url( $wcve_zerobounce_signup['url'] ); ?>" target="_blank" rel="sponsored nofollow noopener noreferrer"><?php echo esc_html( $wcve_zerobounce_signup['label'] ); ?></a>
						<?php echo esc_html( '— ' . $wcve_zerobounce_signup['note'] ); ?>
					</span>
				</div>
			<?php endif; ?>
		</div>
		<div class="test-strip">
			<input class="input-text" type="email" id="wcve-test-connection-email" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" aria-label="<?php echo esc_attr__( 'Test email address', 'slidearts-email-verification-otp-login' ); ?>">
			<button type="button" class="wp-btn" id="wcve-test-connection" data-test-connection><?php echo esc_html__( 'Test connection', 'slidearts-email-verification-otp-login' ); ?></button>
			<span class="test-status" id="wcve-test-connection-status" data-test-connection-status><?php echo esc_html__( 'Not tested yet.', 'slidearts-email-verification-otp-login' ); ?></span>
		</div>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Policy', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Choose what happens to each result class. Anything blocked shows a single inline error and stops the form.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Block these results', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'Policy', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<?php
				$wcve_policies = array(
					'block_undeliverable' => array( __( 'Undeliverable.', 'slidearts-email-verification-otp-login' ), __( 'The mailbox does not exist or the domain rejects mail.', 'slidearts-email-verification-otp-login' ) ),
					'block_disposable'    => array( __( 'Disposable.', 'slidearts-email-verification-otp-login' ), __( 'Known temporary-mail domains.', 'slidearts-email-verification-otp-login' ) ),
					'block_role'          => array( __( 'Role accounts.', 'slidearts-email-verification-otp-login' ), __( 'Addresses such as admin@ or sales@.', 'slidearts-email-verification-otp-login' ) ),
					'block_unknown'       => array( __( 'Unknown.', 'slidearts-email-verification-otp-login' ), __( 'The provider could not decide, or the network failed.', 'slidearts-email-verification-otp-login' ) ),
					'block_catchall'      => array( __( 'Catch-all.', 'slidearts-email-verification-otp-login' ), __( 'Domains that accept every address. Allow by default to reduce false blocks.', 'slidearts-email-verification-otp-login' ) ),
				);
				foreach ( $wcve_policies as $wcve_key => $wcve_copy ) :
					?>
					<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[<?php echo esc_attr( $wcve_key ); ?>]" value="0">
					<label class="check">
						<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[<?php echo esc_attr( $wcve_key ); ?>]" value="1" <?php checked( $s[ $wcve_key ], '1' ); ?>>
						<span><strong><?php echo esc_html( $wcve_copy[0] ); ?></strong> <?php echo esc_html( $wcve_copy[1] ); ?></span>
					</label>
				<?php endforeach; ?>
				<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[block_risky]" value="<?php echo esc_attr( $s['block_risky'] ); ?>">
				<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[risky_policy]" value="<?php echo esc_attr( $s['risky_policy'] ); ?>">
				<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[cache_days]" value="<?php echo esc_attr( $s['cache_days'] ); ?>">
			</div>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Service unavailable', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'Outage', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[fail_open]" value="0">
				<label class="check">
					<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[fail_open]" value="1" <?php checked( $s['fail_open'], '1' ); ?>>
					<span><?php echo esc_html__( "If the email checking service is down or can't decide, let the email through.", 'slidearts-email-verification-otp-login' ); ?></span>
				</label>
				<p class="help"><?php echo esc_html__( 'Off by default. When enabled, timeouts, provider errors, missing API keys, and unknown results are allowed instead of blocked.', 'slidearts-email-verification-otp-login' ); ?></p>
				<?php if ( '1' === $s['fail_open'] ) : ?>
					<div class="note">
						<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.8"/><path d="M8 5.2v3.6M8 10.8v.2"/></svg>
						<span><strong><?php echo esc_html__( 'Emails are allowed during an outage.', 'slidearts-email-verification-otp-login' ); ?></strong> <?php echo esc_html__( 'Timeouts, 5xx responses, missing API keys, and unknown results are allowed through. Use this only when false blocks cost more than bad addresses.', 'slidearts-email-verification-otp-login' ); ?></span>
					</div>
				<?php else : ?>
					<div class="note is-lock">
						<svg viewBox="0 0 16 16" aria-hidden="true"><rect x="4" y="7" width="8" height="6" rx="1.2"/><path d="M5.8 7V5.2a2.2 2.2 0 0 1 4.4 0V7"/></svg>
						<span><strong><?php echo esc_html__( 'Emails are blocked during an outage.', 'slidearts-email-verification-otp-login' ); ?></strong> <?php echo esc_html__( 'A timeout, 5xx, or missing API key never falls through to “allow”. The customer sees a retryable error instead.', 'slidearts-email-verification-otp-login' ); ?></span>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Client IP source', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'Proxy', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[trust_proxy]" value="0">
				<label class="check">
					<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[trust_proxy]" value="1" <?php checked( $s['trust_proxy'], '1' ); ?>>
					<span><?php echo esc_html__( 'Trust proxy headers for rate limiting.', 'slidearts-email-verification-otp-login' ); ?></span>
				</label>
				<p class="help"><?php echo esc_html__( 'Enable only behind Cloudflare or a single known proxy. Uses CF-Connecting-IP when present, otherwise the rightmost valid X-Forwarded-For address. Rate limits are best-effort; hard rate limiting is the host or WAF’s job.', 'slidearts-email-verification-otp-login' ); ?></p>
			</div>
		</div>
	</div>
</section>
