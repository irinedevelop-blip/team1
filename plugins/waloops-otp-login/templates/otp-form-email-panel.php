<?php
/**
 * Email-code panel, shared by all three form styles. Included from the style
 * templates; in scope: $context, $fields, $default_method, plus
 * $wa_otp_prefix (the style's BEM block, e.g. "wa-otp-modern") and
 * $wa_otp_labels (whether this style shows field labels).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wa_otp_p = $wa_otp_prefix;
?>
<div class="wa-otp-method" data-method="email" <?php echo 'email' !== $default_method ? 'hidden' : ''; ?>>
	<div class="wa-otp-step" data-step="email">
		<?php if ( $wa_otp_labels ) : ?>
			<label class="<?php echo esc_attr( $wa_otp_p ); ?>__label" for="wa-otp-email-<?php echo esc_attr( $context ); ?>"><?php esc_html_e( 'Email address', 'waloops-otp-login' ); ?></label>
		<?php endif; ?>
		<input type="email" class="<?php echo esc_attr( $wa_otp_p ); ?>__input wa-otp-email" id="wa-otp-email-<?php echo esc_attr( $context ); ?>" placeholder="<?php esc_attr_e( 'you@email.com', 'waloops-otp-login' ); ?>" autocomplete="email" />
		<?php if ( 'register' === $context ) : foreach ( $fields as $field_key => $field ) : if ( 'email' === $field_key ) { continue; } ?>
			<?php if ( $wa_otp_labels ) : ?>
				<label class="<?php echo esc_attr( $wa_otp_p ); ?>__label" for="wa-otp-email-field-<?php echo esc_attr( $field_key ); ?>-<?php echo esc_attr( $context ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
			<?php endif; ?>
			<input
				type="<?php echo esc_attr( $field['input_type'] ); ?>"
				class="<?php echo esc_attr( $wa_otp_p ); ?>__input wa-otp-extra-field"
				id="wa-otp-email-field-<?php echo esc_attr( $field_key ); ?>-<?php echo esc_attr( $context ); ?>"
				data-field-key="<?php echo esc_attr( $field_key ); ?>"
				placeholder="<?php echo esc_attr( $field['label'] ); ?>"
				<?php echo ! empty( $field['required'] ) ? 'required' : ''; ?>
			/>
		<?php endforeach; endif; ?>

		<button type="button" class="<?php echo esc_attr( $wa_otp_p ); ?>__btn button button-primary wa-otp-email-send-btn"><?php esc_html_e( 'Send code', 'waloops-otp-login' ); ?></button>
	</div>

	<div class="wa-otp-step" data-step="email-code" hidden>
		<?php if ( $wa_otp_labels ) : ?>
			<label class="<?php echo esc_attr( $wa_otp_p ); ?>__label"><?php esc_html_e( 'Enter the 6-digit code from your email', 'waloops-otp-login' ); ?></label>
		<?php endif; ?>
		<input type="text" inputmode="numeric" maxlength="6" class="<?php echo esc_attr( $wa_otp_p ); ?>__input wa-otp-email-code" placeholder="<?php esc_attr_e( '6-digit code', 'waloops-otp-login' ); ?>" autocomplete="one-time-code" />
		<button type="button" class="<?php echo esc_attr( $wa_otp_p ); ?>__btn button button-primary wa-otp-email-verify-btn"><?php esc_html_e( 'Verify & Continue', 'waloops-otp-login' ); ?></button>
		<button type="button" class="<?php echo esc_attr( $wa_otp_p ); ?>__resend wa-otp-email-resend-btn"><?php esc_html_e( 'Resend code', 'waloops-otp-login' ); ?></button>
		<button type="button" class="<?php echo esc_attr( $wa_otp_p ); ?>__resend wa-otp-email-change-btn"><?php esc_html_e( 'Use a different email', 'waloops-otp-login' ); ?></button>
	</div>
</div>
