<?php
/**
 * WooCommerce panel.
 *
 * @package EmailValidationOTP
 *
 * @var array  $s   Settings.
 * @var string $opt Option name.
 * @var string $tab Active tab.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wcve_store_policy     = Wcve_Settings::store_api_policy();
$wcve_store_api_ready  = Wcve_Settings::api_validator_active();
$wcve_checkout_on      = '1' === (string) $s['enable_wc_checkout'];
$wcve_provider_labels  = array(
	'builtin'     => __( 'Built-in', 'slidearts-email-verification-otp-login' ),
	'reoon'       => __( 'Reoon', 'slidearts-email-verification-otp-login' ),
	'neverbounce' => __( 'NeverBounce', 'slidearts-email-verification-otp-login' ),
	'zerobounce'  => __( 'ZeroBounce', 'slidearts-email-verification-otp-login' ),
);
$wcve_provider_label   = isset( $wcve_provider_labels[ $s['validator'] ] ) ? $wcve_provider_labels[ $s['validator'] ] : $wcve_provider_labels['builtin'];
?>
<section class="wcve-panel<?php echo 'woocommerce' === $tab ? ' is-active' : ''; ?>" data-panel="woocommerce" role="tabpanel">
	<div class="panel-head">
		<h2><?php echo esc_html__( 'WooCommerce', 'slidearts-email-verification-otp-login' ); ?></h2>
		<p><?php echo esc_html__( 'WooCommerce checkout, Store API, and machine logins need separate choices because they do not all support an emailed code.', 'slidearts-email-verification-otp-login' ); ?></p>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'WooCommerce surfaces', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Turn the account and classic checkout checks on or off. Store API policy is below.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="form-toggle-row">
			<span class="form-toggle-icon"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2.5 3.5h11v9h-11z"/><path d="M2.5 6.2h11M5.2 9h3"/></svg></span>
			<div class="form-toggle-main">
				<p class="form-toggle-title"><?php echo esc_html__( 'WooCommerce registration', 'slidearts-email-verification-otp-login' ); ?></p>
				<p class="form-toggle-desc"><?php echo esc_html__( 'My Account → Register. Same check, presented inside the account card.', 'slidearts-email-verification-otp-login' ); ?></p>
			</div>
			<label class="switch" aria-label="<?php echo esc_attr__( 'Protect WooCommerce registration', 'slidearts-email-verification-otp-login' ); ?>">
				<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[enable_wc_register]" value="1" data-form-toggle <?php checked( $s['enable_wc_register'], '1' ); ?>>
				<span class="track"></span>
			</label>
		</div>
		<div class="form-toggle-row">
			<span class="form-toggle-icon"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2.5 4.2h11v7h-11z"/><path d="M2.5 8h11"/></svg></span>
			<div class="form-toggle-main">
				<p class="form-toggle-title"><?php echo esc_html__( 'Classic checkout', 'slidearts-email-verification-otp-login' ); ?> <span class="badge-soft badge-blue"><?php echo esc_html__( 'CartFlows', 'slidearts-email-verification-otp-login' ); ?></span></p>
				<p class="form-toggle-desc"><?php echo esc_html__( 'Shortcode checkout, including CartFlows regular checkout.', 'slidearts-email-verification-otp-login' ); ?></p>
			</div>
			<label class="switch" aria-label="<?php echo esc_attr__( 'Protect classic checkout', 'slidearts-email-verification-otp-login' ); ?>">
				<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[enable_wc_checkout]" value="1" data-form-toggle <?php checked( $s['enable_wc_checkout'], '1' ); ?>>
				<span class="track"></span>
			</label>
		</div>
		<div class="note is-warn">
			<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2.5 14 13H2z"/><path d="M8 6.4v2.8M8 11v.2"/></svg>
			<span><strong><?php echo esc_html__( 'Store API is a separate checkout path.', 'slidearts-email-verification-otp-login' ); ?></strong> <?php echo esc_html__( 'The classic checkout toggle does not cover WooCommerce Blocks or headless clients by itself; use the Store API policy below.', 'slidearts-email-verification-otp-login' ); ?></span>
		</div>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Store API checkout', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Store API is used by WooCommerce Blocks and headless checkout. It cannot complete an emailed OTP, so the only supported protection is an API deliverability check.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="choice-grid cols-3">
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[store_api_policy]" value="block" <?php checked( $wcve_store_policy, 'block' ); ?>>
				<strong><?php echo esc_html__( 'Block Store API checkout', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Reject Store API orders while classic checkout protection is on. No unverified bypass.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[store_api_policy]" value="validate" <?php checked( $wcve_store_policy, 'validate' ); ?>>
				<strong><?php echo esc_html__( 'Validate with API provider', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Allow only when the billing email passes the active API provider. No OTP is sent.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[store_api_policy]" value="allow" <?php checked( $wcve_store_policy, 'allow' ); ?>>
				<strong><?php echo esc_html__( 'Allow without verification', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Default. Store API checkout works as WooCommerce ships it. Choose Block or Validate if you need to protect that path.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Current provider', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'API only', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<p class="help">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: validator provider label */
							__( 'Active validator: %s.', 'slidearts-email-verification-otp-login' ),
							$wcve_provider_label
						)
					);
					?>
					<?php if ( ! $wcve_store_api_ready ) : ?>
						<br><?php echo esc_html__( 'No external API key is configured. Validate mode will block Store API checkout until Reoon, NeverBounce, or ZeroBounce is active.', 'slidearts-email-verification-otp-login' ); ?>
					<?php endif; ?>
				</p>
			</div>
		</div>
		<?php if ( ! $wcve_checkout_on ) : ?>
			<div class="note">
				<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.8"/><path d="M8 7.2v3.4M8 5.2v.2"/></svg>
				<span><?php echo esc_html__( 'Classic checkout protection is off. The Store API policy takes effect when classic checkout is turned on above.', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
		<?php elseif ( 'block' === $wcve_store_policy ) : ?>
			<div class="note is-lock">
				<svg viewBox="0 0 16 16" aria-hidden="true"><rect x="4" y="7" width="8" height="6" rx="1.2"/><path d="M5.8 7V5.2a2.2 2.2 0 0 1 4.4 0V7"/></svg>
				<span><?php echo esc_html__( 'Store API checkout will be rejected while classic checkout protection is on.', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
		<?php elseif ( 'allow' === $wcve_store_policy ) : ?>
			<div class="note is-warn">
				<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2.5 14 13H2z"/><path d="M8 6.4v2.8M8 11v.2"/></svg>
				<span><?php echo esc_html__( 'Store API checkout can create orders and accounts without email verification.', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
		<?php endif; ?>
	</div>

</section>
