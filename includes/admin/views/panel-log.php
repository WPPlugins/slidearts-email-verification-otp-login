<?php
/**
 * Activity log panel.
 *
 * @package EmailValidationOTP
 *
 * @var string $tab Active tab.
 * @var array  $s   Settings.
 * @var string $opt Settings option name.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<section class="wcve-panel<?php echo 'log' === $tab ? ' is-active' : ''; ?>" data-panel="log" role="tabpanel">
	<div class="panel-head">
		<h2><?php echo esc_html__( 'Activity log', 'slidearts-email-verification-otp-login' ); ?></h2>
		<p><?php echo esc_html__( 'Every check, code send, and verification attempt in one place. Keep it small and readable.', 'slidearts-email-verification-otp-login' ); ?></p>
	</div>
	<div class="wcve-card log-retention-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Storage', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Logs older than the selected window are deleted automatically.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Keep logs for', 'slidearts-email-verification-otp-login' ); ?></label>
				<span class="optional"><?php echo esc_html__( 'Retention', 'slidearts-email-verification-otp-login' ); ?></span>
			</div>
			<div class="field-control">
				<div class="segmented">
					<label><input type="radio" form="wcve-settings-form" name="<?php echo esc_attr( $opt ); ?>[log_retention]" value="7" <?php checked( $s['log_retention'], '7' ); ?>> <span><?php echo esc_html__( '7 days', 'slidearts-email-verification-otp-login' ); ?></span></label>
					<label><input type="radio" form="wcve-settings-form" name="<?php echo esc_attr( $opt ); ?>[log_retention]" value="15" <?php checked( $s['log_retention'], '15' ); ?>> <span><?php echo esc_html__( '15 days', 'slidearts-email-verification-otp-login' ); ?></span></label>
					<label><input type="radio" form="wcve-settings-form" name="<?php echo esc_attr( $opt ); ?>[log_retention]" value="30" <?php checked( $s['log_retention'], '30' ); ?>> <span><?php echo esc_html__( '30 days', 'slidearts-email-verification-otp-login' ); ?></span></label>
					<label><input type="radio" form="wcve-settings-form" name="<?php echo esc_attr( $opt ); ?>[log_retention]" value="custom" <?php checked( $s['log_retention'], 'custom' ); ?>> <span><?php echo esc_html__( 'Custom', 'slidearts-email-verification-otp-login' ); ?></span></label>
				</div>
				<div class="input-row log-retention-custom" data-log-retention-custom<?php echo 'custom' === $s['log_retention'] ? '' : ' hidden'; ?>>
					<input id="wcve-log-retention-custom" class="number-input" type="number" form="wcve-settings-form" min="1" max="3650" name="<?php echo esc_attr( $opt ); ?>[log_retention_custom]" value="<?php echo esc_attr( $s['log_retention_custom'] ); ?>" aria-label="<?php echo esc_attr__( 'Custom retention in days', 'slidearts-email-verification-otp-login' ); ?>">
					<span class="input-suffix"><?php echo esc_html__( 'days', 'slidearts-email-verification-otp-login' ); ?></span>
				</div>
				<p class="help"><?php echo esc_html__( 'Cleanup runs hourly and immediately after saving. Older rows are permanently deleted.', 'slidearts-email-verification-otp-login' ); ?></p>
				<button type="submit" form="wcve-settings-form" class="wp-btn wp-btn-primary"><?php echo esc_html__( 'Save retention', 'slidearts-email-verification-otp-login' ); ?></button>
			</div>
		</div>
	</div>
	<div id="wcve-log-results" data-log-results>
		<?php $this->render_log(); ?>
	</div>
</section>
