<?php
/**
 * WPForms integration: a "WhatsApp OTP Verify" field type that renders the
 * WA_OTP_Field_Verify widget and blocks submission until the phone is
 * verified. Only loaded when WPForms is active (see waloops-otp-login.php's
 * plugins_loaded check) so this file can safely extend WPForms_Field.
 *
 * Registered immediately below rather than on the 'wpforms_loaded' action —
 * WPForms already fired that action during its own priority-10
 * plugins_loaded callback by the time this file is require()'d at priority
 * 20, so hooking it again would never run. WPForms_Field's constructor wires
 * itself into WPForms' builder/display/validation hooks, all of which fire
 * well after plugins_loaded, so instantiating it directly here is safe.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wa_otp_register_wpforms_field() {
	if ( ! class_exists( 'WPForms_Field' ) ) {
		return;
	}

	class WA_OTP_WPForms_Field extends WPForms_Field {

		const TOKEN_KEY_PREFIX = 'wa_otp_token_';

		public function init() {
			$this->name  = __( 'WhatsApp OTP Verify', 'waloops-otp-login' );
			$this->type  = 'wa-otp-verify';
			$this->icon  = 'fa-mobile';
			$this->order = 145;
			$this->group = 'fancy';

			add_action( "wpforms_process_validate_{$this->type}", array( $this, 'validate' ), 10, 3 );
		}

		public function field_options( $field ) {
			$this->field_option( 'basic-options', $field, array( 'markup' => 'open' ) );
			$this->field_option( 'label', $field );
			$this->field_option( 'description', $field );
			$this->field_option( 'required', $field );
			$this->field_option( 'basic-options', $field, array( 'markup' => 'close' ) );

			$this->field_option( 'advanced-options', $field, array( 'markup' => 'open' ) );
			$this->field_option( 'advanced-options', $field, array( 'markup' => 'close' ) );
		}

		public function field_preview( $field ) {
			$this->field_preview_option( 'label', $field );
			echo '<p class="description">' . esc_html__( 'Visitors verify their WhatsApp number here via OTP before they can submit the form.', 'waloops-otp-login' ) . '</p>';
			$this->field_preview_option( 'description', $field );
		}

		public function field_display( $field, $field_atts, $form_data ) {
			$field_id          = $field['id'];
			$phone_field_name  = "wpforms[fields][{$field_id}]";
			$token_field_name  = self::TOKEN_KEY_PREFIX . $field_id;
			$placeholder       = ! empty( $field['placeholder'] ) ? $field['placeholder'] : __( 'WhatsApp number', 'waloops-otp-login' );

			include WA_OTP_LOGIN_DIR . 'templates/otp-form-field.php';
		}

		public function validate( $field_id, $field_submit, $form_data ) {
			$token_key = self::TOKEN_KEY_PREFIX . $field_id;

			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WPForms verifies its own submission nonce upstream of this action.
			$phone = isset( $_POST['wpforms']['fields'][ $field_id ] ) ? preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_POST['wpforms']['fields'][ $field_id ] ) ) ) : '';
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- same as above.
			$token = isset( $_POST[ $token_key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $token_key ] ) ) : '';

			if ( ! $phone || ! $token || ! WA_OTP_Field_Verify::check_token( $phone, $token ) ) {
				wpforms()->process->errors[ $form_data['id'] ][ $field_id ] = __( 'Please verify your WhatsApp number.', 'waloops-otp-login' );
			}
		}
	}

	new WA_OTP_WPForms_Field();
}
wa_otp_register_wpforms_field();
