<?php
/**
 * Settings sidebar.
 *
 * @package EmailValidationOTP
 *
 * @var array  $s               Settings.
 * @var string $mode_label      Current mode label.
 * @var string $provider_label  Current provider label.
 * @var int    $forms_count     Enabled form count.
 * @var int    $forms_total     Total form count.
 * @var bool   $any_form        Any form enabled.
 * @var bool   $wcve_woo_active WooCommerce active.
 * @var bool   $block_checkout  Checkout uses blocks.
 * @var string $preview_url     Storefront preview URL.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<aside class="wcve-aside">
	<div class="side-card side-card-about">
		<p class="side-about"><?php echo esc_html__( 'Check email deliverability and verify ownership with a one-time code. Optional OTP login.', 'slidearts-email-verification-otp-login' ); ?></p>
	</div>

	<div class="side-card">
		<h3><?php echo esc_html__( 'Current setup', 'slidearts-email-verification-otp-login' ); ?></h3>
		<ul class="summary-list">
			<li><?php echo esc_html__( 'Registration mode', 'slidearts-email-verification-otp-login' ); ?> <strong data-summary-mode><?php echo esc_html( $mode_label ); ?></strong></li>
			<li><?php echo esc_html__( 'Forms', 'slidearts-email-verification-otp-login' ); ?> <strong data-summary-forms><?php echo esc_html( sprintf( /* translators: 1: enabled forms, 2: total forms */ __( '%1$d of %2$d', 'slidearts-email-verification-otp-login' ), $forms_count, $forms_total ) ); ?></strong></li>
			<li><?php echo esc_html__( 'Provider', 'slidearts-email-verification-otp-login' ); ?> <strong data-summary-provider><?php echo esc_html( $provider_label ); ?></strong></li>
			<li><?php echo esc_html__( 'Code expiry', 'slidearts-email-verification-otp-login' ); ?> <strong data-summary-expiry><?php echo esc_html( sprintf( /* translators: %d: minutes */ __( '%d minutes', 'slidearts-email-verification-otp-login' ), (int) $s['otp_expiry'] ) ); ?></strong></li>
			<li><?php echo esc_html__( 'Resend wait', 'slidearts-email-verification-otp-login' ); ?> <strong data-summary-cooldown><?php echo esc_html( sprintf( /* translators: %d: seconds */ __( '%d seconds', 'slidearts-email-verification-otp-login' ), (int) $s['otp_cooldown'] ) ); ?></strong></li>
		</ul>
	</div>

	<div class="side-card">
		<h3><?php echo esc_html__( 'Store health', 'slidearts-email-verification-otp-login' ); ?></h3>
		<ul class="health-list">
			<?php $wcve_enabled = '1' === (string) $s['enabled']; ?>
			<li><span class="health-dot<?php echo $any_form ? '' : ' is-warn'; ?>"></span><span data-health-status><?php echo $wcve_enabled ? ( $any_form ? esc_html__( 'All forms protected', 'slidearts-email-verification-otp-login' ) : esc_html__( 'No forms enabled', 'slidearts-email-verification-otp-login' ) ) : esc_html__( 'Protection disabled', 'slidearts-email-verification-otp-login' ); ?></span></li>
			<?php if ( ! empty( $wcve_woo_active ) ) : ?>
				<li><span class="health-dot<?php echo $block_checkout ? ' is-warn' : ''; ?>"></span><span><?php echo $block_checkout ? esc_html__( 'Block checkout detected — not intercepted', 'slidearts-email-verification-otp-login' ) : esc_html__( 'Classic checkout detected', 'slidearts-email-verification-otp-login' ); ?></span></li>
			<?php endif; ?>
			<li><span class="health-dot"></span><span><?php echo esc_html__( 'Uses the WordPress default mailer', 'slidearts-email-verification-otp-login' ); ?></span></li>
		</ul>
	</div>

	<div class="side-card">
		<h3><?php echo esc_html__( 'Quick actions', 'slidearts-email-verification-otp-login' ); ?></h3>
		<div class="side-actions">
			<a class="button" href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener"><?php echo esc_html__( 'Preview the widget', 'slidearts-email-verification-otp-login' ); ?></a>
			<button type="button" class="button" data-goto-tab="otp-code"><?php echo esc_html__( 'Send a test email', 'slidearts-email-verification-otp-login' ); ?></button>
			<button type="button" class="button" data-goto-tab="log"><?php echo esc_html__( 'Open activity log', 'slidearts-email-verification-otp-login' ); ?></button>
		</div>
	</div>

	<div class="side-card">
		<h3><?php echo esc_html__( 'Before you go live', 'slidearts-email-verification-otp-login' ); ?></h3>
		<p class="side-note">
			<?php if ( ! empty( $wcve_woo_active ) ) : ?>
				<?php echo esc_html__( 'Test one registration, one classic checkout, and one invalid address. Keep OTP codes out of the production log.', 'slidearts-email-verification-otp-login' ); ?>
			<?php else : ?>
				<?php echo esc_html__( 'Test one registration and one invalid address. Keep OTP codes out of the production log.', 'slidearts-email-verification-otp-login' ); ?>
			<?php endif; ?>
		</p>
	</div>

	<div class="side-card side-card-reset">
		<h3><?php echo esc_html__( 'Reset', 'slidearts-email-verification-otp-login' ); ?></h3>
		<p class="side-note"><?php echo esc_html__( 'Restore every setting to the install state: protection off, and no registration or checkout checks. The activity log is not deleted.', 'slidearts-email-verification-otp-login' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wcve-reset-form">
			<?php wp_nonce_field( 'wcve_reset_settings' ); ?>
			<input type="hidden" name="action" value="wcve_reset_settings" />
			<button type="submit" class="button"><?php echo esc_html__( 'Reset to defaults', 'slidearts-email-verification-otp-login' ); ?></button>
		</form>
	</div>
</aside>
