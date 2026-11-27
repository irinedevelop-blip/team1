<?php
/**
 * Gravity Forms integration: a "WhatsApp OTP Verify" field type that renders
 * the WA_OTP_Field_Verify widget and blocks submission until the phone is
 * verified. Only loaded when Gravity Forms is active (see
 * waloops-otp-login.php's plugins_loaded check) so this file can safely
 * extend GF_Field.
 *
 * Registered immediately below rather than on the 'gform_loaded' action —
 * Gravity Forms already fired that action during its own priority-10
 * plugins_loaded callback by the time this file is require()'d at priority
 * 20, so hooking it again would never run. GF_Fields::register() itself is
 * safe to call any time before a form is actually rendered, which
 * plugins_loaded always precedes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_GF_Field_Verify extends GF_Field {

	public $type = 'wa_otp_verify';

	const TOKEN_SUFFIX = '_wa_otp_token';

	public function get_form_editor_field_title() {
		return esc_attr__( 'WhatsApp OTP Verify', 'waloops-otp-login' );
	}

	public function get_form_editor_field_description() {
		return esc_attr__( 'Visitor verifies a WhatsApp number via OTP before the form can be submitted.', 'waloops-otp-login' );
	}

	public function get_form_editor_button() {
		return array(
			'group' => 'advanced_fields',
			'text'  => $this->get_form_editor_field_title(),
		);
	}

	public function get_form_editor_field_settings() {
		return array(
			'label_setting',
			'description_setting',
			'admin_label_setting',
			'css_class_setting',
		);
	}

	public function get_field_input( $form, $value = '', $entry = null ) {
		$id                = (int) $this->id;
		$phone_field_name  = "input_{$id}";
		$token_field_name  = "input_{$id}" . self::TOKEN_SUFFIX;
		$placeholder       = __( 'WhatsApp number', 'waloops-otp-login' );

		ob_start();
		include WA_OTP_LOGIN_DIR . 'templates/otp-form-field.php';
		$widget_html = ob_get_clean();

		return "<div class='ginput_container ginput_container_wa_otp_verify'>{$widget_html}</div>"; // phpcs:ignore WordPress.Security.EscapeOutput -- otp-form-field.php escapes every dynamic value itself at output time.
	}

	public function validate( $value, $form ) {
		$id    = (int) $this->id;
		$phone = preg_replace( '/[^0-9]/', '', (string) $value );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Gravity Forms verifies its own submission nonce upstream of this method.
		$token = isset( $_POST[ "input_{$id}" . self::TOKEN_SUFFIX ] ) ? sanitize_text_field( wp_unslash( $_POST[ "input_{$id}" . self::TOKEN_SUFFIX ] ) ) : '';

		if ( ! $phone || ! $token || ! WA_OTP_Field_Verify::check_token( $phone, $token ) ) {
			$this->failed_validation  = true;
			$this->validation_message = __( 'Please verify your WhatsApp number.', 'waloops-otp-login' );
		}
	}
}

if ( class_exists( 'GF_Fields' ) ) {
	GF_Fields::register( new WA_OTP_GF_Field_Verify() );
}
