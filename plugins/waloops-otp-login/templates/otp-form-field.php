<?php
/**
 * Compact "verify this WhatsApp number" widget embedded inside a third-party
 * form (Contact Form 7, WPForms, …) — not a full login/registration form.
 * The including integration sets the `name` attribute of each hidden input
 * itself (CF7 and WPForms each have their own posted-data naming scheme), so
 * $phone_field_name, $token_field_name and $placeholder must be in scope.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Optional behaviour set by the including integration (e.g. Contact Form 7's
// [wa_otp_verify country:SG autosubmit]): a default country for the dial-code
// select, and whether verifying should submit the host form automatically.
// $field_mode 'email' (CF7 [wa_otp_email_verify]) swaps the number row for
// an email input and sends the code by email instead of WhatsApp.
$default_country = isset( $default_country ) ? $default_country : '';
$auto_submit     = ! empty( $auto_submit );
$at_submit       = ! empty( $at_submit );
// Custom button labels (CF7 quoted values); empty means the default text.
$send_label      = isset( $send_label ) ? (string) $send_label : '';
$verify_label    = isset( $verify_label ) ? (string) $verify_label : '';
$is_email        = isset( $field_mode ) && 'email' === $field_mode;
?>
<div class="wa-otp-field"<?php echo $is_email ? ' data-mode="email"' : ''; ?><?php echo $auto_submit ? ' data-autosubmit="1"' : ''; ?><?php echo $at_submit ? ' data-atsubmit="1"' : ''; ?><?php echo $default_country ? ' data-country-locked="1"' : ''; ?>>
	<div class="wa-otp-step" data-step="phone">
		<?php if ( $is_email ) : ?>
			<input type="email" class="wa-otp-phone wa-otp-email" autocomplete="email" placeholder="<?php echo esc_attr( $placeholder ); ?>" />
			<button type="button" class="wa-otp-send-btn"><?php echo '' !== $send_label ? esc_html( $send_label ) : esc_html__( 'Send code by email', 'waloops-otp-login' ); ?></button>
		<?php else : ?>
			<div class="wa-otp-phone-row">
				<?php wa_otp_login_render_country_select( '', '', $default_country ); ?>
				<input type="tel" class="wa-otp-phone" placeholder="<?php echo esc_attr( $placeholder ); ?>" />
			</div>
			<button type="button" class="wa-otp-send-btn"><?php echo '' !== $send_label ? esc_html( $send_label ) : esc_html__( 'Send OTP via WhatsApp', 'waloops-otp-login' ); ?></button>
		<?php endif; ?>
	</div>

	<div class="wa-otp-step" data-step="code" hidden>
		<input type="text" inputmode="numeric" maxlength="6" class="wa-otp-code" placeholder="<?php esc_attr_e( 'Enter code', 'waloops-otp-login' ); ?>" />
		<button type="button" class="wa-otp-verify-btn"><?php echo '' !== $verify_label ? esc_html( $verify_label ) : esc_html__( 'Verify', 'waloops-otp-login' ); ?></button>
		<button type="button" class="wa-otp-resend-btn"><?php esc_html_e( 'Resend', 'waloops-otp-login' ); ?></button>
	</div>

	<div class="wa-otp-step wa-otp-field__verified" data-step="verified" hidden>
		<span class="wa-otp-field__check" aria-hidden="true">✓</span>
		<span class="wa-otp-field__verified-number"></span>
		<button type="button" class="wa-otp-field__change-btn"><?php $is_email ? esc_html_e( 'Change email', 'waloops-otp-login' ) : esc_html_e( 'Change number', 'waloops-otp-login' ); ?></button>
	</div>

	<p class="wa-otp-status" role="status" aria-live="polite"></p>

	<input type="hidden" class="wa-otp-field__phone-input" name="<?php echo esc_attr( $phone_field_name ); ?>" value="" />
	<input type="hidden" class="wa-otp-field__token-input" name="<?php echo esc_attr( $token_field_name ); ?>" value="" />
</div>
