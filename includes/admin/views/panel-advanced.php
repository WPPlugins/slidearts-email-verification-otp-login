<?php
/**
 * Advanced panel.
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

$wcve_xmlrpc_enabled = (bool) apply_filters( 'xmlrpc_enabled', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core filter.
?>
<section class="wcve-panel<?php echo 'advanced' === $tab ? ' is-active' : ''; ?>" data-panel="advanced" role="tabpanel">
	<div class="panel-head">
		<h2><?php echo esc_html__( 'Advanced', 'slidearts-email-verification-otp-login' ); ?></h2>
		<p><?php echo esc_html__( 'Machine login paths and activity-log privacy.', 'slidearts-email-verification-otp-login' ); ?></p>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'XML-RPC login', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'XML-RPC is a separate password-login path. When login uses Password + OTP or OTP only, it can skip the code unless it is blocked.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Password logins', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'XML-RPC', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<label class="check">
					<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[block_xmlrpc_login]" value="1" <?php checked( $s['block_xmlrpc_login'], '1' ); ?>>
					<span><?php echo esc_html__( 'Block XML-RPC password logins when login OTP is required.', 'slidearts-email-verification-otp-login' ); ?></span>
				</label>
				<p class="help"><?php echo esc_html__( 'Application passwords are exempt and continue to work for REST API and XML-RPC integrations.', 'slidearts-email-verification-otp-login' ); ?></p>
				<p class="help">
					<?php if ( $wcve_xmlrpc_enabled ) : ?>
						<?php echo esc_html__( 'XML-RPC is enabled on this site.', 'slidearts-email-verification-otp-login' ); ?>
					<?php else : ?>
						<?php echo esc_html__( 'XML-RPC is disabled on this site.', 'slidearts-email-verification-otp-login' ); ?>
					<?php endif; ?>
				</p>
			</div>
		</div>
		<?php if ( '1' !== (string) $s['block_xmlrpc_login'] ) : ?>
			<div class="note is-warn">
				<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2.5 14 13H2z"/><path d="M8 6.4v2.8M8 11v.2"/></svg>
				<span><?php echo esc_html__( 'XML-RPC password logins can bypass Password + OTP and OTP only modes.', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
		<?php endif; ?>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Activity log privacy', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Keep verification codes out of the log unless you are actively testing.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Record OTP codes', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'Privacy', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<label class="check">
					<input type="checkbox" name="<?php echo esc_attr( $opt ); ?>[log_otp]" value="1" <?php checked( $s['log_otp'], '1' ); ?>>
					<span><?php echo esc_html__( 'Record the six-digit code in the activity log. Useful while testing; leave off in production.', 'slidearts-email-verification-otp-login' ); ?></span>
				</label>
				<?php if ( '1' === (string) $s['log_otp'] ) : ?>
					<div class="note is-warn">
						<svg viewBox="0 0 16 16" aria-hidden="true"><path d="M8 2.5 14 13H2z"/><path d="M8 6.4v2.8M8 11v.2"/></svg>
						<span><strong><?php echo esc_html__( 'Codes are stored in plain text.', 'slidearts-email-verification-otp-login' ); ?></strong> <?php echo esc_html__( 'Anyone with database or activity-log access can use a live code. Turn this off in production.', 'slidearts-email-verification-otp-login' ); ?></span>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
</section>
