<?php
/**
 * "Card" front-end OTP form — boxed panel with a header and icon, shown open
 * by default (this is now the primary login/register option;
 * otp-frontend.js's collapseNativeFields() hides the surrounding
 * username/password fields and offers them back via a small toggle).
 * Included by WA_OTP_Auth::render(); $context, $title, $description, $methods,
 * $default_method are in scope.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wa-otp-form wa-otp-card-style" data-context="<?php echo esc_attr( $context ); ?>">
	<div class="wa-otp-card-style__header">
		<span class="wa-otp-card-style__icon" aria-hidden="true">
			<?php echo WA_OTP_Auth::header_icon( $methods ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG markup built in header_icon(). ?>
		</span>
		<div>
			<span class="wa-otp-card-style__title"><?php echo esc_html( $title ); ?></span>
			<p class="wa-otp-card-style__desc"><?php echo esc_html( $description ); ?></p>
		</div>
	</div>

	<div class="wa-otp-card-style__body">
		<?php include WA_OTP_LOGIN_DIR . 'templates/otp-form-tabs.php'; ?>

		<?php if ( isset( $methods['phone'] ) ) : ?>
		<div class="wa-otp-method" data-method="phone" <?php echo 'phone' !== $default_method ? 'hidden' : ''; ?>>
		<div class="wa-otp-step" data-step="phone">
			<label class="wa-otp-card-style__label" for="wa-otp-card-phone-<?php echo esc_attr( $context ); ?>"><?php esc_html_e( 'WhatsApp Number', 'waloops-otp-login' ); ?></label>
			<div class="wa-otp-phone-row">
				<?php wa_otp_login_render_country_select( 'wa-otp-card-style__input wa-otp-card-style__country-select' ); ?>
				<input type="tel" class="wa-otp-card-style__input wa-otp-phone" id="wa-otp-card-phone-<?php echo esc_attr( $context ); ?>" placeholder="<?php esc_attr_e( 'Mobile number', 'waloops-otp-login' ); ?>" inputmode="numeric" autocomplete="tel" />
			</div>
			<?php if ( 'register' === $context ) : foreach ( $fields as $field_key => $field ) : ?>
				<label class="wa-otp-card-style__label" for="wa-otp-field-<?php echo esc_attr( $field_key ); ?>-<?php echo esc_attr( $context ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
				<input
					type="<?php echo esc_attr( $field['input_type'] ); ?>"
					class="wa-otp-card-style__input wa-otp-extra-field"
					id="wa-otp-field-<?php echo esc_attr( $field_key ); ?>-<?php echo esc_attr( $context ); ?>"
					data-field-key="<?php echo esc_attr( $field_key ); ?>"
					placeholder="<?php echo esc_attr( $field['label'] ); ?>"
					<?php echo ! empty( $field['required'] ) ? 'required' : ''; ?>
				/>
			<?php endforeach; endif; ?>

			<button type="button" class="wa-otp-card-style__btn button button-primary wa-otp-send-btn"><?php esc_html_e( 'Send OTP', 'waloops-otp-login' ); ?></button>
		</div>
		<div class="wa-otp-step" data-step="code" hidden>
			<label class="wa-otp-card-style__label"><?php esc_html_e( 'Verification Code', 'waloops-otp-login' ); ?></label>
			<input type="text" inputmode="numeric" maxlength="6" class="wa-otp-card-style__input wa-otp-code" placeholder="123456" autocomplete="one-time-code" />
			<button type="button" class="wa-otp-card-style__btn button button-primary wa-otp-verify-btn"><?php esc_html_e( 'Verify OTP', 'waloops-otp-login' ); ?></button>
			<button type="button" class="wa-otp-card-style__resend wa-otp-resend-btn"><?php esc_html_e( 'Didn\'t get it? Resend', 'waloops-otp-login' ); ?></button>
		</div>
		</div>
		<?php endif; ?>

		<?php
		if ( isset( $methods['email'] ) ) {
			$wa_otp_prefix = 'wa-otp-card-style';
			$wa_otp_labels = true;
			include WA_OTP_LOGIN_DIR . 'templates/otp-form-email-panel.php';
		}
		?>

		<p class="wa-otp-status" role="status" aria-live="polite"></p>
	</div>
</div>
