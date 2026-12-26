<?php
/**
 * General panel.
 *
 * @package EmailValidationOTP
 *
 * @var array  $s               Settings.
 * @var string $opt             Option name.
 * @var string $tab             Active tab.
 * @var bool   $wcve_woo_active WooCommerce active.
 * @var bool   $block_checkout  Checkout uses blocks.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wcve_registration_mode = ! empty( $s['registration_mode'] ) ? $s['registration_mode'] : Wcve_Settings::mode();
?>
<section class="wcve-panel<?php echo 'setup' === $tab ? ' is-active' : ''; ?>" data-panel="setup" role="tabpanel">
	<div class="panel-head">
		<h2><?php echo esc_html__( 'Setup', 'slidearts-email-verification-otp-login' ); ?></h2>
		<p><?php echo esc_html__( 'The essentials: how far the check goes, where it runs, and how it behaves for signed-in customers.', 'slidearts-email-verification-otp-login' ); ?></p>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Protection', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Turn the check on or off for the surfaces you choose below.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="wcve-enable-row">
			<label class="check">
				<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[enabled]" value="1" data-master-enable <?php checked( $s['enabled'], '1' ); ?>>
				<span><strong><?php echo esc_html__( 'Enable', 'slidearts-email-verification-otp-login' ); ?>.</strong> <?php echo esc_html__( 'Show the email verification widget on the storefront.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
			<p class="help"><?php echo esc_html__( 'When unchecked, nothing is added to the front end. Choose one of the three modes below; the selected mode applies only while this is enabled.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Registration mode', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Applies to the registration surfaces that are switched on below. Every mode fails closed if the provider cannot be reached.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="choice-grid cols-3">
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[registration_mode]" value="validate_otp" <?php checked( $wcve_registration_mode, 'validate_otp' ); ?>>
				<strong><?php echo esc_html__( 'Validate + OTP', 'slidearts-email-verification-otp-login' ); ?> <span class="choice-badge"><?php echo esc_html__( 'Recommended', 'slidearts-email-verification-otp-login' ); ?></span></strong>
				<span><?php echo esc_html__( 'Check deliverability, then email a one-time code for ownership.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[registration_mode]" value="validate" <?php checked( $wcve_registration_mode, 'validate' ); ?>>
				<strong><?php echo esc_html__( 'Validate only', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Reject bad or risky addresses without a second step.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[registration_mode]" value="otp" <?php checked( $wcve_registration_mode, 'otp' ); ?>>
				<strong><?php echo esc_html__( 'OTP only', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Skip the provider check and verify ownership by code.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
		</div>
		<div class="note">
			<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.8"/><path d="M8 7.2v3.4M8 5.2v.2"/></svg>
			<span><strong><?php echo esc_html__( 'Binding invariant.', 'slidearts-email-verification-otp-login' ); ?></strong> <?php echo esc_html__( 'The code is always sent to the canonical email frozen at send time. Changing the field never rebinds an existing challenge.', 'slidearts-email-verification-otp-login' ); ?></span>
		</div>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'WordPress registration', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Check the email field on wp-login.php?action=register before the account is created.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="form-toggle-row">
			<span class="form-toggle-icon"><svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.8"/><path d="M2.5 8h11M8 2.2c1.7 1.5 2.6 3.5 2.6 5.8S9.7 12.3 8 13.8C6.3 12.3 5.4 10.3 5.4 8S6.3 3.7 8 2.2Z"/></svg></span>
			<div class="form-toggle-main">
				<p class="form-toggle-title"><?php echo esc_html__( 'WordPress registration', 'slidearts-email-verification-otp-login' ); ?></p>
				<p class="form-toggle-desc"><?php echo esc_html__( 'wp-login.php?action=register — check the email field before the account is created.', 'slidearts-email-verification-otp-login' ); ?></p>
			</div>
			<label class="switch" aria-label="<?php echo esc_attr__( 'Protect WordPress registration', 'slidearts-email-verification-otp-login' ); ?>">
				<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[enable_wp_register]" value="1" data-form-toggle <?php checked( $s['enable_wp_register'], '1' ); ?>>
				<span class="track"></span>
			</label>
		</div>
		<?php if ( ! empty( $wcve_woo_active ) ) : ?>
			<div class="note">
				<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.8"/><path d="M8 7.2v3.4M8 5.2v.2"/></svg>
				<span><?php echo esc_html__( 'WooCommerce surfaces are on the WooCommerce tab.', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
		<?php endif; ?>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Login', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Choose how customers sign in. Password only leaves login untouched unless validation is switched on.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="choice-grid cols-3">
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[login_method]" value="password" <?php checked( $s['login_method'], 'password' ); ?>>
				<strong><?php echo esc_html__( 'Password only', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Default. Sign in with the existing password; add validation below if needed.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[login_method]" value="password_otp" <?php checked( $s['login_method'], 'password_otp' ); ?>>
				<strong><?php echo esc_html__( 'Password + OTP', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Require the password, then a one-time code from the account email.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
			<label class="choice">
				<input type="radio" name="<?php echo esc_attr( $opt ); ?>[login_method]" value="otp" <?php checked( $s['login_method'], 'otp' ); ?>>
				<strong><?php echo esc_html__( 'OTP only', 'slidearts-email-verification-otp-login' ); ?></strong>
				<span><?php echo esc_html__( 'Hide the password field and sign in with a code sent to the account email.', 'slidearts-email-verification-otp-login' ); ?></span>
			</label>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Login validation', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'API check', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<label class="check">
					<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[login_validate]" value="1" <?php checked( $s['login_validate'], '1' ); ?>>
					<span><?php echo esc_html__( 'Check the login email with the API provider before allowing sign-in.', 'slidearts-email-verification-otp-login' ); ?></span>
				</label>
				<p class="help"><?php echo esc_html__( 'Requires Reoon, NeverBounce, or ZeroBounce. With OTP modes the address is checked before the code is sent.', 'slidearts-email-verification-otp-login' ); ?></p>
			</div>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Invalid login email', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'Fallback', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<label class="check">
					<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[login_allow_invalid]" value="1" <?php checked( $s['login_allow_invalid'], '1' ); ?>>
					<span><?php echo esc_html__( 'Still allow password sign-in when the check fails.', 'slidearts-email-verification-otp-login' ); ?></span>
				</label>
				<p class="help"><?php echo esc_html__( 'Only applies to password sign-in. OTP modes always need a deliverable address so the code can arrive.', 'slidearts-email-verification-otp-login' ); ?></p>
			</div>
		</div>
		<?php $wcve_lost_mode = Wcve_Settings::lostpassword_mode(); ?>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Password reset', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'Lost password', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<div class="choice-grid cols-3">
					<label class="choice">
						<input type="radio" name="<?php echo esc_attr( $opt ); ?>[lostpassword_mode]" value="off" <?php checked( $wcve_lost_mode, 'off' ); ?>>
						<strong><?php echo esc_html__( 'Off', 'slidearts-email-verification-otp-login' ); ?></strong>
						<span><?php echo esc_html__( 'Send the reset link the usual way.', 'slidearts-email-verification-otp-login' ); ?></span>
					</label>
					<label class="choice">
						<input type="radio" name="<?php echo esc_attr( $opt ); ?>[lostpassword_mode]" value="validate" <?php checked( $wcve_lost_mode, 'validate' ); ?>>
						<strong><?php echo esc_html__( 'Validation only', 'slidearts-email-verification-otp-login' ); ?></strong>
						<span><?php echo esc_html__( 'Check the account email before sending the reset link.', 'slidearts-email-verification-otp-login' ); ?></span>
					</label>
					<label class="choice">
						<input type="radio" name="<?php echo esc_attr( $opt ); ?>[lostpassword_mode]" value="validate_otp" <?php checked( $wcve_lost_mode, 'validate_otp' ); ?>>
						<strong><?php echo esc_html__( 'Validation and OTP', 'slidearts-email-verification-otp-login' ); ?></strong>
						<span><?php echo esc_html__( 'Check the account email, then require a one-time code from that inbox before the reset link is sent.', 'slidearts-email-verification-otp-login' ); ?></span>
					</label>
				</div>
				<p class="help">
					<?php if ( ! empty( $wcve_woo_active ) ) : ?>
						<?php echo esc_html__( 'Validation uses the API provider only; built-in checks never block a reset. Works with WordPress and WooCommerce reset forms.', 'slidearts-email-verification-otp-login' ); ?>
					<?php else : ?>
						<?php echo esc_html__( 'Validation uses the API provider only; built-in checks never block a reset. Works with the WordPress reset form.', 'slidearts-email-verification-otp-login' ); ?>
					<?php endif; ?>
				</p>
			</div>
		</div>
		<div class="note is-warn">
			<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2.5 14 13H2z"/><path d="M8 6.4v2.8M8 11v.2"/></svg>
			<span><strong><?php echo esc_html__( 'OTP login.', 'slidearts-email-verification-otp-login' ); ?></strong> <?php echo esc_html__( 'Customers must be able to read the account email. Unknown identifiers get the same if-exists message instead of a “no such user” error.', 'slidearts-email-verification-otp-login' ); ?></span>
		</div>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Behaviour', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Small decisions that change how much friction the customer sees.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'When to check', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'Trigger', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<div class="segmented">
					<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[check_trigger]" value="auto" <?php checked( $s['check_trigger'], 'auto' ); ?>><span><?php echo esc_html__( 'When the email field loses focus', 'slidearts-email-verification-otp-login' ); ?></span></label>
					<label><input type="radio" name="<?php echo esc_attr( $opt ); ?>[check_trigger]" value="button" <?php checked( $s['check_trigger'], 'button' ); ?>><span><?php echo esc_html__( 'When Confirm email is clicked', 'slidearts-email-verification-otp-login' ); ?></span></label>
				</div>
				<p class="help"><?php echo esc_html__( 'Auto is quiet: the widget only appears after the customer leaves the field. Button mode keeps everything behind one explicit action.', 'slidearts-email-verification-otp-login' ); ?></p>
			</div>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Signed-in customers', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'Bypass', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<label class="check">
					<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[logged_in_bypass]" value="1" <?php checked( $s['logged_in_bypass'], '1' ); ?>>
					<span><?php echo esc_html__( 'Skip verification when a signed-in customer uses the email already on their account.', 'slidearts-email-verification-otp-login' ); ?></span>
				</label>
				<p class="help"><?php echo esc_html__( 'Bypass is checked against the account email, never against a Woo session flag.', 'slidearts-email-verification-otp-login' ); ?></p>
			</div>
		</div>
	</div>
</section>
