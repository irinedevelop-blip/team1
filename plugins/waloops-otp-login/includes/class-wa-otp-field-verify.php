<?php
/**
 * Stateless phone verification for third-party form builders (Contact Form 7,
 * WPForms, …). Unlike WA_OTP_Auth::ajax_verify(), this never touches
 * wp_users — it just proves "this phone was OTP-verified in the last 15
 * minutes" via a signed, expiring token the browser carries in a hidden
 * field. Each integration re-derives the token server-side on submit; there
 * is no session/DB state to clean up.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Field_Verify {

	const TOKEN_TTL = 15 * MINUTE_IN_SECONDS;

	public static function init() {
		add_action( 'wp_ajax_nopriv_wa_otp_field_verify', array( __CLASS__, 'ajax_verify' ) );
		add_action( 'wp_ajax_wa_otp_field_verify', array( __CLASS__, 'ajax_verify' ) );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	public static function enqueue_assets() {
		wp_enqueue_style( 'wa-otp-field', WA_OTP_LOGIN_URL . 'assets/css/otp-field.css', array(), WA_OTP_LOGIN_VERSION );
		wp_enqueue_script( 'wa-otp-field-verify', WA_OTP_LOGIN_URL . 'assets/js/otp-field-verify.js', array( 'wa-otp-login-frontend' ), WA_OTP_LOGIN_VERSION, true );
	}

	/**
	 * Signs $phone with an expiry into a token safe to hand to the browser.
	 */
	public static function issue_token( $phone ) {
		$expires = time() + self::TOKEN_TTL;
		$payload = $phone . '|' . $expires;
		$sig     = hash_hmac( 'sha256', $payload, wp_salt( 'auth' ) );
		return base64_encode( $payload . '|' . $sig ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- transport encoding for a URL/form-safe token, not obfuscating anything.
	}

	/**
	 * Verifies $token was issued for exactly $phone and hasn't expired.
	 */
	public static function check_token( $phone, $token ) {
		$decoded = base64_decode( (string) $token, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- matches issue_token()'s encoding, not obfuscation.
		if ( ! $decoded ) {
			return false;
		}
		$parts = explode( '|', $decoded );
		if ( 3 !== count( $parts ) ) {
			return false;
		}
		list( $token_phone, $expires, $sig ) = $parts;

		if ( $token_phone !== $phone ) {
			return false;
		}
		if ( (int) $expires < time() ) {
			return false;
		}

		$expected = hash_hmac( 'sha256', $token_phone . '|' . $expires, wp_salt( 'auth' ) );
		return hash_equals( $expected, $sig );
	}

	public static function ajax_verify() {
		check_ajax_referer( 'wa_otp_nonce', 'nonce' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above via check_ajax_referer(); PHPCS can't trace the indirection.
		$phone = isset( $_POST['phone'] ) ? preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_POST['phone'] ) ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- same as above, still covered by check_ajax_referer().
		$code = isset( $_POST['code'] ) ? sanitize_text_field( wp_unslash( $_POST['code'] ) ) : '';

		if ( ! $phone || ! $code ) {
			wp_send_json_error( array( 'message' => __( 'Missing phone or code.', 'waloops-otp-login' ) ) );
		}

		$result = WA_OTP_Api_Client::verify_otp( $phone, $code );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		if ( empty( $result['verified'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? __( 'Incorrect or expired code.', 'waloops-otp-login' ) ) );
		}

		wp_send_json_success( array(
			'phone' => $phone,
			'token' => self::issue_token( $phone ),
		) );
	}
}

WA_OTP_Field_Verify::init();
