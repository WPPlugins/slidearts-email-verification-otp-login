<?php
/**
 * OTP email. Variables: $wcve_code, $wcve_heading, $wcve_site, $wcve_body, $wcve_expiry_minutes.
 *
 * @package EmailValidationOTP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wcve_safe_body = esc_html( $wcve_body );
$wcve_code_tag  = '<strong style="font-size:28px;letter-spacing:0.18em;font-weight:700;">' . esc_html( $wcve_code ) . '</strong>';
$wcve_safe_body = str_replace( esc_html( $wcve_code ), $wcve_code_tag, $wcve_safe_body );
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="UTF-8" />
	<title><?php echo esc_html( $wcve_heading ); ?></title>
</head>
<body style="font-family: sans-serif; line-height: 1.5; color: #111;">
	<p style="font-weight:600;"><?php echo esc_html( $wcve_heading ); ?></p>
	<p><?php echo nl2br( $wcve_safe_body ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></p>
	<p><?php echo esc_html( sprintf( /* translators: %d minutes */ __( 'This code expires in %d minutes.', 'slidearts-email-verification-otp-login' ), (int) $wcve_expiry_minutes ) ); ?></p>
	<p><?php echo esc_html( $wcve_site ); ?></p>
</body>
</html>
