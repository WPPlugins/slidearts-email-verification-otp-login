=== Slidearts - Email Verification and OTP Login ===
Contributors: gangesh, slidearts
Tags: otp, email validation, login, registration, checkout
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.1.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Validate emails and confirm ownership with one-time codes on registration, checkout, login, and password reset.

== Description ==

Slidearts - Email Verification and OTP Login sits under the email field. It uses the theme’s buttons. Store owners can require:

* a deliverability check (built-in MX / disposable list, or Reoon, NeverBounce, ZeroBounce)
* an emailed one-time code
* both (the code is only sent after the address passes)

Forms: WordPress registration, WooCommerce My Account registration, the classic WooCommerce checkout shortcode, WordPress and WooCommerce login, and the WordPress and WooCommerce lost-password forms.

Login can use password only, password plus OTP, or OTP only. Login validation is a separate opt-in. Password reset is off, validation only, or validation plus a one-time code. OTP-only login hides the password field and returns the same if-exists message for unknown identifiers instead of a “no such user” error.

The WooCommerce tab controls two paths that do not support an emailed code. Store API checkout can be blocked, API-validated, or explicitly allowed; OTP cannot be completed through Store API. XML-RPC password login can be blocked when login OTP is required, while application passwords remain available for integrations.

The submitted email must match the address that was checked and that received the code. That check is enforced on the server.

Settings → Email Verification → Activity log records checks, blocks, OTP sends, verifications, form submits, and logins. On a local site, turn on Advanced → Record OTP codes so you can confirm codes without waiting for mail.

= External services =

When a provider is selected, the email address is sent when a customer leaves a protected email field, clicks Verify email, submits a gated login, or requests a password reset:

* Reoon Email Verifier — https://www.reoon.com/ — [Terms](https://www.reoon.com/terms-and-conditions/) — [Privacy](https://www.reoon.com/privacy-policy/)
* NeverBounce — https://www.neverbounce.com/ — [Terms](https://www.neverbounce.com/legal/terms-of-service) — [Privacy](https://www.neverbounce.com/legal/privacy-policy)
* ZeroBounce — https://www.zerobounce.net/ — [Terms](https://www.zerobounce.net/terms/) — [Privacy](https://www.zerobounce.net/privacy/)

OTP is sent with the WordPress default mailer, using the site’s own setup, including an existing SMTP plugin. No remote call is made on page load.

Rate limits are best-effort. Enable “Trust proxy” only behind Cloudflare or a single known proxy. Hard rate limiting belongs at the host, reverse proxy, or WAF.

= Not supported in this version =

* Emailed OTP through Store API / the WooCommerce Checkout block
* Apple Pay, Google Pay, and PayPal Express when they skip classic checkout validation

== Installation ==

1. Upload the plugin to `/wp-content/plugins/slidearts-email-verification-otp-login`
2. Activate it
3. Go to Settings → Email Verification. Protection is off until you enable it.

== Screenshots ==

1. Settings screen (Setup). Choose registration mode, login, and password-reset protection.
2. WooCommerce settings. Classic checkout and account registration can be switched on separately. Store API checkout cannot complete an emailed code.
3. WordPress registration with the verification code field under the email field.
4. WooCommerce My Account registration with the same widget.
5. WordPress login with password plus a one-time code.
6. Password reset with validation and a one-time code before the reset link is sent.

== Changelog ==

= 0.1.2 =
* Login and password-reset identifiers are sanitized before the account lookup.

= 0.1.1 =
* Display name is Slidearts - Email Verification and OTP Login.
* Password reset: choose off, validation only, or validation plus a one-time code.
* Activity-log cleanup is scheduled on init so activation does not load WooCommerce translations early.

= 0.1 =
* Initial WordPress.org release.

= 0.3.3 =
* Admin: settings columns grow from 1140px to 1440px, with the extra width in the middle panel.

= 0.3.2 =
* Admin: full-width title bar flush to the admin chrome; settings columns max 1140px and left-aligned; Save bar sits in the middle column.

= 0.3.1 =
* Admin: compact title bar, plugin description moved to the sidebar, and each settings tab is one continuous panel instead of stacked cards.

= 0.3.0 =
* Install defaults: protection off, WordPress registration off, WooCommerce registration and checkout off, Store API checkout allowed without verification. Activating the plugin does not change the storefront until those settings are turned on.
* Admin: WordPress-style settings layout, sticky name strip, always-visible Save bar, WooCommerce tab only when WooCommerce is active, and a Reset to defaults control in the sidebar.

= 0.2.1 =
* Login OTP: known accounts skip the deliverability check because delivering the code proves the mailbox; unknown identifiers still get a decoy challenge.
* Activity log: table creation runs on activation and schema-version change; inserts retry installation once instead of checking table existence on every event.
* Compatibility: Requires PHP is now 8.2, the oldest tested version.
* Admin copy: clearer fail-open wording and guidance that Trust proxy is only for Cloudflare or a single known proxy; rate limits are best-effort.
* Admin menu: the settings page is under Settings, directly after General Settings.
* Includes the 0.2.0 security fixes for Store API, XML-RPC, login enumeration, OTP verify locking, proxy IP handling, provider errors, and uninstall cleanup.

= 0.2.0 =
* WooCommerce: new tab with Store API policy (block, API validate, or allow) and XML-RPC password-login blocking. OTP cannot run through Store API.
* Security: login now fails closed for XML-RPC and non-standard password checks while exempting application passwords; unknown login identifiers get a uniform decoy challenge.
* Security: per-IP verify limit, per-token OTP lock, provider errors are no longer cached, and proxy IP detection prefers Cloudflare CF-Connecting-IP.
* Cleanup: uninstall removes stored user verification meta; the activity log no longer runs SHOW TABLES on every event; OTP-code logging shows a production warning.

= 0.1.9 =
* Login: opt-in password + OTP, OTP-only, and API validation for WordPress and WooCommerce login; OTP-only hides the password field.
* Password reset: optional API validation before WordPress and WooCommerce send a reset link.
* Settings: registration mode moved to its own control; login method, login validation, invalid-email fallback, and reset validation are independent.
* Naming: display name is now Email Validation & OTP.

= 0.1.8 =
* General: protection is now opt-in with a master Enable checkbox; when off, no frontend widget, assets, or gate runs.
* Frontend: the logged-in bypass note now shows a generic “Email valid.” message in the success style.
* Plugin Check: cleared nonce, database, text-domain, and slug warnings; renamed to Email Validation & OTP.

= 0.1.7 =
* OTP delivery: removed the sender service and advanced delivery settings; OTP always uses the WordPress default mailer, with From-name/email defaults shown inline.

= 0.1.6 =
* Validation: separate API keys and signup links for Reoon, NeverBounce, and ZeroBounce; Reoon depth stays Reoon-only.

= 1.0.13 =
* Shopper notices match the UI preview: rounded status, circular icons, cooldown beside Resend. Theme buttons unchanged.

= 1.0.12 =
* Shopper UI uses WordPress / WooCommerce notice colors, typography (13px / 1.54), focus rings, and link styling—still no card, theme buttons unchanged.

= 1.0.11 =
* “Email is valid” and checkout notices sit under the email field; WP register may still show sent/error banners at the top. Resend shows a countdown beside the link.

= 1.0.10 =
* Shopper notice moves to the top of the form; reload restores an in-progress OTP (code field + message) instead of resetting.

= 1.0.9 =
* Shopper widget: Change email sits under the email field; Resend sits under the code; Verify stays on the same row as the code.

= 1.0.8 =
* Risky, unknown, provider-error, cache, API key, and Reoon depth hide unless the selected provider uses them. Built-in never returns risky/unknown.

= 1.0.7 =
* Settings tabs switch without a page reload. Activity log filters over AJAX. Left nav fills the full height. Shopper strings live under Customized.

= 1.0.6 =
* Valid email shows a checkmark and “Email is valid.” Errors show a red mark. Admin settings use a left-hand tab for each section.

= 1.0.5 =
* Resend and Change email beat theme button styles (plain underlined text). Admin descriptions sit in a clear instruction panel.

= 1.0.4 =
* Widget has no card. Resend and Change email are text links. Every admin field has a description.

= 1.0.3 =
* Admin descriptions for risky/unknown/cache. Editable shopper strings. Hide Resend after the code is confirmed.

= 1.0.2 =
* Reoon defaults to Power mode (mailbox exists), matching Reoon’s website. Quick mode is optional.

= 1.0.1 =
* WooCommerce → Email Verification → Activity log (login, verify, block, OTP). Test Connection uses the selected provider and a test email, not the site admin address.

= 1.0.0 =
* Initial release
