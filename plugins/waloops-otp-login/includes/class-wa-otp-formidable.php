<?php
/**
 * Formidable Forms integration: a "WhatsApp OTP Verify" field type that
 * renders the WA_OTP_Field_Verify widget and blocks submission until the
 * phone is verified. Only loaded when Formidable Forms is active (see
 * waloops-otp-login.php's plugins_loaded check).
 *
 * Formidable's custom-field extension points are plain filters/actions
 * (frm_available_fields / frm_form_fields / frm_validate_field_entry)
 * rather than a class to extend, so — unlike the CF7/Gravity Forms/WPForms
 * integrations — there's no base-class instantiation timing to worry about;
 * these hooks are simply registered directly.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Formidable {

	const FIELD_TYPE     = 'wa_otp_verify';
	const TOKEN_KEY_PREFIX = 'wa_otp_token_';

	public static function init() {
		add_filter( 'frm_available_fields', array( __CLASS__, 'register_field_type' ) );
		add_action( 'frm_form_fields', array( __CLASS__, 'render' ), 10, 3 );
		add_filter( 'frm_validate_field_entry', array( __CLASS__, 'validate' ), 10, 3 );
	}

	public static function register_field_type( $fields ) {
		$fields[ self::FIELD_TYPE ] = array(
			'name' => __( 'WhatsApp OTP Verify', 'waloops-otp-login' ),
			'icon' => 'frm_icon_font frm_phone_icon',
		);
		return $fields;
	}

	/**
	 * @param array  $field
	 * @param string $field_name Unused — Formidable's own item_meta naming
	 *                            isn't what we need here (see below).
	 * @param array  $atts
	 */
	public static function render( $field, $field_name, $atts ) {
		if ( self::FIELD_TYPE !== $field['type'] ) {
			return;
		}

		$field_id         = $field['id'];
		$phone_field_name = "item_meta[{$field_id}]";
		$token_field_name = self::TOKEN_KEY_PREFIX . $field_id;
		$placeholder      = ! empty( $field['placeholder'] ) ? $field['placeholder'] : __( 'WhatsApp number', 'waloops-otp-login' );

		include WA_OTP_LOGIN_DIR . 'templates/otp-form-field.php';
	}

	/**
	 * @param array  $errors
	 * @param object $posted_field
	 * @param mixed  $posted_value
	 */
	public static function validate( $errors, $posted_field, $posted_value ) {
		if ( self::FIELD_TYPE !== $posted_field->type ) {
			return $errors;
		}

		$token_key = self::TOKEN_KEY_PREFIX . $posted_field->id;
		$phone     = preg_replace( '/[^0-9]/', '', (string) $posted_value );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Formidable verifies its own submission nonce upstream of this filter.
		$token = isset( $_POST[ $token_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $token_key ] ) ) : '';

		if ( ! $phone || ! $token || ! WA_OTP_Field_Verify::check_token( $phone, $token ) ) {
			$errors[ 'field' . $posted_field->id ] = __( 'Please verify your WhatsApp number.', 'waloops-otp-login' );
		}

		return $errors;
	}
}

WA_OTP_Formidable::init();
