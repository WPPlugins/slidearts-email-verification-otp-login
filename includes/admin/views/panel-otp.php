<?php
/**
 * OTP panel.
 *
 * @package EmailValidationOTP
 *
 * @var array  $s   Settings.
 * @var string $opt Option name.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="wcve-panel<?php echo 'otp-code' === $tab ? ' is-active' : ''; ?>" data-panel="otp-code" role="tabpanel">
	<div class="panel-head">
		<h2><?php echo esc_html__( 'OTP code', 'slidearts-email-verification-otp-login' ); ?></h2>
		<p><?php echo esc_html__( 'Code delivery, expiry, and the limits that keep resend from becoming a spam button.', 'slidearts-email-verification-otp-login' ); ?></p>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Email delivery', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Uses the default WordPress mailer. If the store already sends transactional mail through an SMTP plugin, this uses that setup.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'From', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'Sender', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<div class="field-row-duo">
					<div class="mini-field">
						<label for="wcve-otp-from-name"><?php echo esc_html__( 'Name', 'slidearts-email-verification-otp-login' ); ?></label>
						<input id="wcve-otp-from-name" class="input-text" type="text" name="<?php echo esc_attr( $opt ); ?>[otp_from_name]" value="<?php echo esc_attr( $s['otp_from_name'] ); ?>">
						<p class="help"><?php echo wp_kses_post( sprintf( /* translators: %s: site name */ __( 'Leave empty to use the site name: <strong>%s</strong>.', 'slidearts-email-verification-otp-login' ), esc_html( get_bloginfo( 'name' ) ) ) ); ?></p>
					</div>
					<div class="mini-field">
						<label for="wcve-otp-from-email"><?php echo esc_html__( 'Email', 'slidearts-email-verification-otp-login' ); ?></label>
						<input id="wcve-otp-from-email" class="input-text" type="email" name="<?php echo esc_attr( $opt ); ?>[otp_from_email]" value="<?php echo esc_attr( $s['otp_from_email'] ); ?>">
						<p class="help"><?php echo wp_kses_post( sprintf( /* translators: %s: admin email */ __( 'Leave empty to use the admin email: <strong>%s</strong>.', 'slidearts-email-verification-otp-login' ), esc_html( get_option( 'admin_email' ) ) ) ); ?></p>
					</div>
				</div>
			</div>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label for="wcve-otp-subject"><?php echo esc_html__( 'Subject', 'slidearts-email-verification-otp-login' ); ?></label>
			</div>
			<div class="field-control">
				<input id="wcve-otp-subject" class="input-text" type="text" name="<?php echo esc_attr( $opt ); ?>[email_subject]" value="<?php echo esc_attr( $s['email_subject'] ); ?>">
			</div>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label for="wcve-otp-body"><?php echo esc_html__( 'Message', 'slidearts-email-verification-otp-login' ); ?></label>
			</div>
			<div class="field-control">
				<textarea id="wcve-otp-body" class="textarea" rows="4" name="<?php echo esc_attr( $opt ); ?>[email_body]"><?php echo esc_textarea( $s['email_body'] ); ?></textarea>
				<p class="help"><?php echo esc_html__( 'Placeholders: {code}, {minutes}, {site_name}.', 'slidearts-email-verification-otp-login' ); ?></p>
			</div>
		</div>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Limits', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Expiry is per challenge. Cooldown is per email address.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Challenge rules', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'Numbers', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<div class="field-row-trio">
					<div class="mini-field">
						<label for="wcve-otp-expiry"><?php echo esc_html__( 'Expiry', 'slidearts-email-verification-otp-login' ); ?></label>
						<div class="input-row"><input id="wcve-otp-expiry" class="number-input" type="number" min="1" max="60" name="<?php echo esc_attr( $opt ); ?>[otp_expiry]" value="<?php echo esc_attr( $s['otp_expiry'] ); ?>"><span class="input-suffix"><?php echo esc_html__( 'minutes', 'slidearts-email-verification-otp-login' ); ?></span></div>
					</div>
					<div class="mini-field">
						<label for="wcve-otp-cooldown"><?php echo esc_html__( 'Resend cooldown', 'slidearts-email-verification-otp-login' ); ?></label>
						<div class="input-row"><input id="wcve-otp-cooldown" class="number-input" type="number" min="0" max="600" name="<?php echo esc_attr( $opt ); ?>[otp_cooldown]" value="<?php echo esc_attr( $s['otp_cooldown'] ); ?>"><span class="input-suffix"><?php echo esc_html__( 'seconds', 'slidearts-email-verification-otp-login' ); ?></span></div>
					</div>
					<div class="mini-field">
						<label for="wcve-otp-attempts"><?php echo esc_html__( 'Max attempts', 'slidearts-email-verification-otp-login' ); ?></label>
						<div class="input-row"><input id="wcve-otp-attempts" class="number-input" type="number" min="1" max="20" name="<?php echo esc_attr( $opt ); ?>[otp_max_attempts]" value="<?php echo esc_attr( $s['otp_max_attempts'] ); ?>"><span class="input-suffix"><?php echo esc_html__( 'tries', 'slidearts-email-verification-otp-login' ); ?></span></div>
					</div>
				</div>
			</div>
		</div>
		<div class="test-strip">
			<input class="input-text" type="email" id="wcve-test-email-address" value="<?php echo esc_attr( $s['otp_from_email'] ? $s['otp_from_email'] : get_option( 'admin_email' ) ); ?>" aria-label="<?php echo esc_attr__( 'Test email address', 'slidearts-email-verification-otp-login' ); ?>">
			<button type="button" class="wp-btn" id="wcve-test-email" data-test-email><?php echo esc_html__( 'Send test email', 'slidearts-email-verification-otp-login' ); ?></button>
			<span class="test-status" id="wcve-test-email-status" data-test-email-status><?php echo esc_html__( 'Not sent yet.', 'slidearts-email-verification-otp-login' ); ?></span>
		</div>
		<div class="note">
			<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.8"/><path d="M8 7.2v3.4M8 5.2v.2"/></svg>
			<span><strong><?php echo esc_html__( 'Resend waits for the cooldown.', 'slidearts-email-verification-otp-login' ); ?></strong> <?php echo esc_html__( 'The button is disabled during cooldown and shows the remaining seconds. Verify is never disabled by cooldown.', 'slidearts-email-verification-otp-login' ); ?></span>
		</div>
	</div>
</section>
