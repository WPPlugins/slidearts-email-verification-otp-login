<?php
/**
 * Settings screen.
 *
 * @package EmailValidationOTP
 *
 * @var array  $s               Settings.
 * @var array  $nav             Tab labels.
 * @var string $tab             Active tab.
 * @var string $opt             Option name.
 * @var string $base            Admin page base URL.
 * @var string $mode_label      Current mode label.
 * @var string $provider_label  Current provider label.
 * @var int    $forms_count     Enabled form count.
 * @var int    $forms_total     Total form count.
 * @var bool   $any_form        Any form enabled.
 * @var bool   $wcve_woo_active WooCommerce active.
 * @var string $preview_url     Storefront preview URL.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wcve_tab_icons = array(
	'setup'         => '<path d="M2.5 5h11M2.5 11h11"/><circle cx="5.5" cy="5" r="1.4"/><circle cx="10.5" cy="11" r="1.4"/>',
	'woocommerce'   => '<path d="M2.5 4.2h11v7.3h-11z"/><path d="M2.5 6.4h11M5.4 8.6h2.2M5.4 10h4.2"/>',
	'email-check'   => '<path d="M8 2.2 13 4v4.2c0 2.7-2 4.7-5 5.6-3-.9-5-2.9-5-5.6V4z"/><path d="m5.8 8 1.5 1.5 3-3.2"/>',
	'otp-code'      => '<circle cx="5.6" cy="8" r="2.8"/><path d="M8.4 8h5M11 8v2M13 8v1.6"/>',
	'messages-look' => '<path d="M2.5 3.5h11v7.2H8l-3 2.4v-2.4H2.5z"/><path d="M5.2 6.4h5.6M5.2 8.4h3.4"/>',
	'advanced'      => '<path d="M8 2.2a5.8 5.8 0 1 0 0 11.6c1.2 0 1.6-.8 1.2-1.7-.5-1.1.3-2.1 1.5-2.1h1.1c1 0 1.6-.7 1.4-1.7A5.8 5.8 0 0 0 8 2.2Z"/><circle cx="5.6" cy="6" r=".9"/><circle cx="8" cy="4.8" r=".9"/><circle cx="10.4" cy="6" r=".9"/>',
	'log'           => '<path d="M3 3.5h10M3 8h10M3 12.5h10"/><circle cx="2" cy="3.5" r=".6"/><circle cx="2" cy="8" r=".6"/><circle cx="2" cy="12.5" r=".6"/>',
);
?>
<div class="wrap wcve-admin">
	<header class="wcve-page-head">
		<h1>
			<?php echo esc_html( wcve_plugin_name() ); ?>
			<span class="version">v<?php echo esc_html( WCVE_VERSION ); ?></span>
		</h1>
		<div class="wcve-head-actions">
			<span class="status-pill" data-protection-status><?php echo $any_form ? esc_html__( 'Protection on', 'slidearts-email-verification-otp-login' ) : esc_html__( 'Protection off', 'slidearts-email-verification-otp-login' ); ?></span>
		</div>
	</header>

	<div class="wcve-layout">
		<nav class="wcve-tabs" aria-label="<?php echo esc_attr__( 'Settings sections', 'slidearts-email-verification-otp-login' ); ?>" data-default-tab="<?php echo esc_attr( Wcve_Admin::DEFAULT_TAB ); ?>">
			<?php foreach ( $nav as $wcve_slug => $wcve_label ) : ?>
				<?php if ( 'log' === $wcve_slug ) : ?>
					<div class="tab-divider"></div>
				<?php endif; ?>
				<button type="button" class="wcve-tab<?php echo $wcve_slug === $tab ? ' is-active' : ''; ?>" data-tab="<?php echo esc_attr( $wcve_slug ); ?>" role="tab" aria-selected="<?php echo $wcve_slug === $tab ? 'true' : 'false'; ?>" tabindex="<?php echo $wcve_slug === $tab ? '0' : '-1'; ?>">
					<span class="tab-icon"><svg viewBox="0 0 16 16" aria-hidden="true"><?php echo isset( $wcve_tab_icons[ $wcve_slug ] ) ? $wcve_tab_icons[ $wcve_slug ] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static markup. ?></svg></span>
					<?php echo esc_html( $wcve_label ); ?>
				</button>
			<?php endforeach; ?>
		</nav>

		<div class="wcve-panels">
			<form id="wcve-settings-form" class="wcve-settings-form" method="post" action="options.php">
				<?php settings_fields( 'wcve_settings_group' ); ?>
				<?php include __DIR__ . '/panel-general.php'; ?>
				<?php if ( $wcve_woo_active ) : ?>
					<?php include __DIR__ . '/panel-woocommerce.php'; ?>
				<?php endif; ?>
				<?php include __DIR__ . '/panel-validation.php'; ?>
				<?php include __DIR__ . '/panel-otp.php'; ?>
				<?php include __DIR__ . '/panel-messages.php'; ?>
				<?php include __DIR__ . '/panel-advanced.php'; ?>
			</form>

			<?php include __DIR__ . '/panel-log.php'; ?>

			<div class="wcve-savebar" data-savebar>
				<div class="savebar-text">
					<span class="savebar-dot" data-savebar-dot></span>
					<span data-savebar-label><?php echo esc_html__( 'Save settings', 'slidearts-email-verification-otp-login' ); ?></span>
				</div>
				<div class="savebar-actions">
					<button type="submit" form="wcve-settings-form" class="button button-primary"><?php echo esc_html__( 'Save changes', 'slidearts-email-verification-otp-login' ); ?></button>
				</div>
			</div>
		</div>

		<?php include __DIR__ . '/aside.php'; ?>
	</div>
</div>

<div class="toast" data-toast role="status" aria-live="polite">
	<svg viewBox="0 0 16 16" aria-hidden="true"><path d="m3.5 8.5 3 3 6-7"/></svg>
	<span data-toast-text></span>
</div>
