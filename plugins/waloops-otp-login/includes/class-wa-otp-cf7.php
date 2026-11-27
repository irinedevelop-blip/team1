<?php
/**
 * Contact Form 7 integration: adds a [wa_otp_verify your-phone] form-tag
 * that renders the WA_OTP_Field_Verify widget and blocks submission until
 * the phone is verified, and [wa_otp_email_verify your-email], the same
 * widget sending an emailed code instead (needs Settings → "Email code (OTP)"
 * on; with it off the tag is a plain email field). Only loaded when CF7 is active (see
 * waloops-otp-login.php's plugins_loaded check) so this file can safely
 * reference WPCF7_FormTag.
 *
 * Registration happens immediately below rather than on the 'wpcf7_init'
 * action — CF7 already fired that action during its own priority-10
 * plugins_loaded callback by the time this file is require()'d at priority
 * 20, so hooking it again would never run. wpcf7_add_form_tag() itself is
 * safe to call any time before a form is actually rendered, which plugins_loaded
 * always precedes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_CF7 {

	const TOKEN_SUFFIX = '_wa_otp_token';

	public static function init() {
		self::add_form_tag();
		add_filter( 'wpcf7_validate_wa_otp_verify', array( __CLASS__, 'validate' ), 10, 2 );
		add_filter( 'wpcf7_validate_wa_otp_verify*', array( __CLASS__, 'validate' ), 10, 2 );
		add_filter( 'wpcf7_validate_wa_otp_email_verify', array( __CLASS__, 'validate_email' ), 10, 2 );
		add_filter( 'wpcf7_validate_wa_otp_email_verify*', array( __CLASS__, 'validate_email' ), 10, 2 );
	}

	/** Quoted values on the tag, e.g. [wa_otp_verify your-phone "Get code" "Confirm"], as button labels ('' = default). */
	private static function button_labels( $tag ) {
		$values = array_map( 'sanitize_text_field', array_map( 'strval', (array) $tag->values ) );
		return array( isset( $values[0] ) ? $values[0] : '', isset( $values[1] ) ? $values[1] : '' );
	}

	public static function add_form_tag() {
		wpcf7_add_form_tag(
			array( 'wa_otp_verify', 'wa_otp_verify*' ),
			array( __CLASS__, 'render' ),
			array( 'name-attr' => true )
		);
		wpcf7_add_form_tag(
			array( 'wa_otp_email_verify', 'wa_otp_email_verify*' ),
			array( __CLASS__, 'render_email' ),
			array( 'name-attr' => true )
		);
	}

	public static function render( $tag ) {
		if ( ! ( $tag instanceof WPCF7_FormTag ) ) {
			$tag = new WPCF7_FormTag( $tag );
		}

		if ( '' === $tag->name ) {
			return '';
		}

		$validation_error = wpcf7_get_validation_error( $tag->name );

		// Form-tag options:
		//   country:SG   default the dial-code select to that ISO country.
		//   autosubmit   submit the whole CF7 form automatically once the
		//                number is verified (one-step flow, no separate submit
		//                click). See otp-field-verify.js.
		$default_country = (string) $tag->get_option( 'country', '[A-Za-z]{2}', true );
		//   atsubmit     keep the number field where the tag is, but move the
		//                Send / code / Verify part down to replace the submit
		//                button; verifying sends the form.
		$auto_submit     = $tag->has_option( 'autosubmit' );
		$at_submit       = $tag->has_option( 'atsubmit' );
		//   "Text" "Text" optional quoted button labels: the first replaces
		//                "Send OTP via WhatsApp", the second "Verify".
		list( $send_label, $verify_label ) = self::button_labels( $tag );

		ob_start();
		$phone_field_name = $tag->name;
		$token_field_name = $tag->name . self::TOKEN_SUFFIX;
		$placeholder       = __( 'WhatsApp number', 'waloops-otp-login' );
		include WA_OTP_LOGIN_DIR . 'templates/otp-form-field.php';
		$widget_html = ob_get_clean();

		return sprintf(
			'<span class="wpcf7-form-control-wrap" data-name="%1$s">%2$s%3$s</span>',
			esc_attr( $tag->name ),
			$widget_html, // phpcs:ignore WordPress.Security.EscapeOutput -- otp-form-field.php escapes every dynamic value itself at output time.
			$validation_error // phpcs:ignore WordPress.Security.EscapeOutput -- wpcf7_get_validation_error() returns already-escaped markup, per CF7 core's own field renderers.
		);
	}

	/**
	 * @param WPCF7_Validation $result
	 * @param WPCF7_FormTag    $tag
	 */
	public static function validate( $result, $tag ) {
		$name = $tag->name;

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- CF7 handles its own submission nonce/verification upstream of this filter.
		$phone = isset( $_POST[ $name ] ) ? preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_POST[ $name ] ) ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- same as above.
		$token = isset( $_POST[ $name . self::TOKEN_SUFFIX ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name . self::TOKEN_SUFFIX ] ) ) : '';

		if ( ! $phone || ! $token || ! WA_OTP_Field_Verify::check_token( $phone, $token ) ) {
			$result->invalidate( $tag, __( 'Please verify your WhatsApp number.', 'waloops-otp-login' ) );
		}

		return $result;
	}

	public static function render_email( $tag ) {
		if ( ! ( $tag instanceof WPCF7_FormTag ) ) {
			$tag = new WPCF7_FormTag( $tag );
		}

		if ( '' === $tag->name ) {
			return '';
		}

		$validation_error = wpcf7_get_validation_error( $tag->name );

		if ( ! WA_OTP_Email_Auth::enabled() ) {
			// Email codes are off in Settings: behave as a normal email field
			// so the form keeps working instead of showing a dead widget.
			$widget_html = sprintf(
				'<input type="email" name="%1$s" class="wpcf7-form-control wpcf7-email%2$s" autocomplete="email" placeholder="%3$s"%4$s />',
				esc_attr( $tag->name ),
				$tag->is_required() ? ' wpcf7-validates-as-required' : '',
				esc_attr__( 'Email address', 'waloops-otp-login' ),
				$tag->is_required() ? ' aria-required="true"' : ''
			);
		} else {
			// Same options as [wa_otp_verify]: autosubmit sends the form once
			// the email is verified, atsubmit moves Send / code / Verify down
			// to replace the submit button.
			$auto_submit = $tag->has_option( 'autosubmit' );
			$at_submit   = $tag->has_option( 'atsubmit' );
			list( $send_label, $verify_label ) = self::button_labels( $tag );
			$field_mode  = 'email';

			ob_start();
			$phone_field_name = $tag->name;
			$token_field_name = $tag->name . self::TOKEN_SUFFIX;
			$placeholder      = __( 'Email address', 'waloops-otp-login' );
			include WA_OTP_LOGIN_DIR . 'templates/otp-form-field.php';
			$widget_html = ob_get_clean();
		}

		return sprintf(
			'<span class="wpcf7-form-control-wrap" data-name="%1$s">%2$s%3$s</span>',
			esc_attr( $tag->name ),
			$widget_html, // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts above / otp-form-field.php escapes every dynamic value itself.
			$validation_error // phpcs:ignore WordPress.Security.EscapeOutput -- wpcf7_get_validation_error() returns already-escaped markup.
		);
	}

	/**
	 * @param WPCF7_Validation $result
	 * @param WPCF7_FormTag    $tag
	 */
	public static function validate_email( $result, $tag ) {
		$name = $tag->name;

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- CF7 handles its own submission nonce/verification upstream of this filter.
		$email = isset( $_POST[ $name ] ) ? strtolower( sanitize_email( wp_unslash( $_POST[ $name ] ) ) ) : '';

		if ( ! WA_OTP_Email_Auth::enabled() ) {
			if ( '' === $email && $tag->is_required() ) {
				$result->invalidate( $tag, wpcf7_get_message( 'invalid_required' ) );
			} elseif ( '' !== $email && ! is_email( $email ) ) {
				$result->invalidate( $tag, wpcf7_get_message( 'invalid_email' ) );
			}
			return $result;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- same as above.
		$token = isset( $_POST[ $name . self::TOKEN_SUFFIX ] ) ? sanitize_text_field( wp_unslash( $_POST[ $name . self::TOKEN_SUFFIX ] ) ) : '';

		if ( ! $email && ! $tag->is_required() ) {
			return $result;
		}
		if ( ! $email || ! $token || ! WA_OTP_Field_Verify::check_token( $email, $token ) ) {
			$result->invalidate( $tag, __( 'Please verify your email address.', 'waloops-otp-login' ) );
		}

		return $result;
	}
}

WA_OTP_CF7::init();
