<?php
/**
 * Messages and appearance panel.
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

$wcve_copy_defaults = Wcve_Settings::copy_defaults();
$wcve_accent        = $s['accent'] ? $s['accent'] : '#1f6f5c';
$wcve_radius        = (int) $s['radius'];
$wcve_copy_fields   = array(
	'msg_looks_good'  => array(
		'id'    => 'wcve-msg-valid',
		'label' => __( 'Valid', 'slidearts-email-verification-otp-login' ),
		'help'  => '',
	),
	'msg_sent'        => array(
		'id'    => 'wcve-msg-sent',
		'label' => __( 'Code sent', 'slidearts-email-verification-otp-login' ),
		'help'  => '',
	),
	'msg_if_exists'   => array(
		'id'    => 'wcve-msg-if-exists',
		'label' => __( 'Unknown login', 'slidearts-email-verification-otp-login' ),
		'help'  => __( 'Shown when an OTP login identifier does not match an account. Keep it generic to avoid revealing which accounts exist.', 'slidearts-email-verification-otp-login' ),
	),
	'msg_invalid'     => array(
		'id'    => 'wcve-msg-invalid',
		'label' => __( 'Blocked', 'slidearts-email-verification-otp-login' ),
		'help'  => '',
	),
	'msg_network'     => array(
		'id'    => 'wcve-msg-network',
		'label' => __( 'Network error', 'slidearts-email-verification-otp-login' ),
		'help'  => '',
	),
	'msg_need_email'  => array(
		'id'    => 'wcve-msg-need-email',
		'label' => __( 'Missing email', 'slidearts-email-verification-otp-login' ),
		'help'  => '',
	),
);
$wcve_label_fields  = array(
	'msg_confirm_btn' => array(
		'id'    => 'wcve-label-confirm',
		'label' => __( 'Confirm', 'slidearts-email-verification-otp-login' ),
	),
	'msg_verify_btn'  => array(
		'id'    => 'wcve-label-verify',
		'label' => __( 'Verify', 'slidearts-email-verification-otp-login' ),
	),
	'msg_resend_btn'  => array(
		'id'    => 'wcve-label-resend',
		'label' => __( 'Resend', 'slidearts-email-verification-otp-login' ),
	),
);
?>
<section class="wcve-panel<?php echo 'messages-look' === $tab ? ' is-active' : ''; ?>" data-panel="messages-look" role="tabpanel">
	<div class="panel-head">
		<h2><?php echo esc_html__( 'Messages & look', 'slidearts-email-verification-otp-login' ); ?></h2>
		<p><?php echo esc_html__( 'Short, plain sentences and one accent color. The widget repeats the same voice as the rest of the store.', 'slidearts-email-verification-otp-login' ); ?></p>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Inline messages', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'These stay under the email field. On registration and login forms, error and info notices move to the top of the form.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<?php foreach ( $wcve_copy_fields as $wcve_key => $wcve_field ) : ?>
			<div class="wcve-field">
				<div class="field-label-col">
					<label for="<?php echo esc_attr( $wcve_field['id'] ); ?>"><?php echo esc_html( $wcve_field['label'] ); ?></label>
				</div>
				<div class="field-control">
					<input id="<?php echo esc_attr( $wcve_field['id'] ); ?>" class="input-text" type="text" name="<?php echo esc_attr( $opt ); ?>[<?php echo esc_attr( $wcve_key ); ?>]" value="<?php echo esc_attr( Wcve_Settings::copy( $wcve_key ) ); ?>">
					<?php if ( $wcve_field['help'] ) : ?>
						<p class="help"><?php echo esc_html( $wcve_field['help'] ); ?></p>
					<?php endif; ?>
					<button type="button" class="button-link wcve-copy-reset" data-reset-copy="<?php echo esc_attr( $wcve_field['id'] ); ?>" data-copy-default="<?php echo esc_attr( isset( $wcve_copy_defaults[ $wcve_key ] ) ? $wcve_copy_defaults[ $wcve_key ] : '' ); ?>"><?php echo esc_html__( 'Reset to default', 'slidearts-email-verification-otp-login' ); ?></button>
				</div>
			</div>
		<?php endforeach; ?>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Control labels', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Keep them literal. “Confirm email” reads as a step, not a promise.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label><?php echo esc_html__( 'Widget actions', 'slidearts-email-verification-otp-login' ); ?></label>
			</div>
			<div class="field-control">
				<div class="field-row-trio">
					<?php foreach ( $wcve_label_fields as $wcve_key => $wcve_field ) : ?>
						<div class="mini-field">
							<label for="<?php echo esc_attr( $wcve_field['id'] ); ?>"><?php echo esc_html( $wcve_field['label'] ); ?></label>
							<input id="<?php echo esc_attr( $wcve_field['id'] ); ?>" class="input-text" type="text" name="<?php echo esc_attr( $opt ); ?>[<?php echo esc_attr( $wcve_key ); ?>]" value="<?php echo esc_attr( Wcve_Settings::copy( $wcve_key ) ); ?>">
							<button type="button" class="button-link wcve-copy-reset" data-reset-copy="<?php echo esc_attr( $wcve_field['id'] ); ?>" data-copy-default="<?php echo esc_attr( isset( $wcve_copy_defaults[ $wcve_key ] ) ? $wcve_copy_defaults[ $wcve_key ] : '' ); ?>"><?php echo esc_html__( 'Reset to default', 'slidearts-email-verification-otp-login' ); ?></button>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Accent and shape', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Changes preview instantly below.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label for="wcve-accent-color"><?php echo esc_html__( 'Accent color', 'slidearts-email-verification-otp-login' ); ?></label>
			</div>
			<div class="field-control">
				<div class="input-row">
					<input id="wcve-accent-color" type="color" name="<?php echo esc_attr( $opt ); ?>[accent]" value="<?php echo esc_attr( $wcve_accent ); ?>" data-accent-input aria-label="<?php echo esc_attr__( 'Accent color', 'slidearts-email-verification-otp-login' ); ?>">
					<input class="input-text" type="text" value="<?php echo esc_attr( $wcve_accent ); ?>" data-accent-text aria-label="<?php echo esc_attr__( 'Accent color hex value', 'slidearts-email-verification-otp-login' ); ?>">
				</div>
				<p class="help"><?php echo esc_html__( 'Used for links, focus rings, and the inline notice edge.', 'slidearts-email-verification-otp-login' ); ?></p>
			</div>
		</div>
		<div class="wcve-field">
			<div class="field-label-col">
				<label for="wcve-radius"><?php echo esc_html__( 'Corner radius', 'slidearts-email-verification-otp-login' ); ?></label>
			</div>
			<div class="field-control">
				<div class="input-row">
					<input id="wcve-radius" type="range" min="0" max="14" value="<?php echo esc_attr( $wcve_radius ); ?>" name="<?php echo esc_attr( $opt ); ?>[radius]" data-radius-input aria-label="<?php echo esc_attr__( 'Corner radius', 'slidearts-email-verification-otp-login' ); ?>">
					<span class="input-suffix" data-radius-value><?php echo esc_html( $wcve_radius ); ?> px</span>
				</div>
				<p class="help"><?php echo esc_html__( 'Applies to the code field and the theme button inside the widget.', 'slidearts-email-verification-otp-login' ); ?></p>
			</div>
		</div>
		<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[extra_selectors]" value="<?php echo esc_attr( $s['extra_selectors'] ); ?>">
		<div class="note">
			<svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="8" cy="8" r="5.8"/><path d="M8 7.2v3.4M8 5.2v.2"/></svg>
			<span><strong><?php echo esc_html__( 'Theme first.', 'slidearts-email-verification-otp-login' ); ?></strong> <?php echo esc_html__( 'Buttons use class="button" and no branded card, so the widget inherits the store’s typography and spacing.', 'slidearts-email-verification-otp-login' ); ?></span>
		</div>
	</div>

	<div class="wcve-card">
		<div class="card-head">
			<h3><?php echo esc_html__( 'Live widget', 'slidearts-email-verification-otp-login' ); ?></h3>
			<p><?php echo esc_html__( 'Code-sent state, shown under a locked email field.', 'slidearts-email-verification-otp-login' ); ?></p>
		</div>
		<div class="mini-preview" data-preview-widget data-accent="<?php echo esc_attr( $wcve_accent ); ?>" style="--wcve-accent: <?php echo esc_attr( $wcve_accent ); ?>; --wcve-radius: <?php echo esc_attr( $wcve_radius ); ?>px;">
			<p class="mini-preview-label"><?php echo esc_html__( 'Inline widget preview', 'slidearts-email-verification-otp-login' ); ?></p>
			<label class="mini-field-label" for="wcve-mini-email"><?php echo esc_html__( 'Email', 'slidearts-email-verification-otp-login' ); ?></label>
			<input id="wcve-mini-email" class="mini-input" type="email" value="jamie@northwind.com" readonly>
			<div class="wcve">
				<div class="wcve-notice-inline is-info">
					<span class="wcve-notice-icon" aria-hidden="true">i</span>
					<span class="wcve-notice-text"><?php echo esc_html( Wcve_Settings::copy( 'msg_sent' ) ); ?></span>
				</div>
				<p class="wcve-code-row">
					<label class="wcve-code-label">
						<span class="screen-reader-text"><?php echo esc_html( Wcve_Settings::copy( 'msg_code_label' ) ); ?></span>
						<input class="wcve-code" type="text" value="482913" readonly aria-label="<?php echo esc_attr( Wcve_Settings::copy( 'msg_code_label' ) ); ?>">
					</label>
					<button type="button" class="button"><?php echo esc_html( Wcve_Settings::copy( 'msg_verify_btn' ) ); ?></button>
				</p>
				<p class="wcve-resend-row">
					<button type="button" class="wcve-link"><?php echo esc_html( Wcve_Settings::copy( 'msg_resend_btn' ) ); ?></button>
					<span class="wcve-resend-wait"><?php echo esc_html__( '(in 42s)', 'slidearts-email-verification-otp-login' ); ?></span>
				</p>
				<p class="wcve-change-row"><button type="button" class="wcve-link"><?php echo esc_html( Wcve_Settings::copy( 'msg_change_btn' ) ); ?></button></p>
			</div>
		</div>
	</div>
</section>
