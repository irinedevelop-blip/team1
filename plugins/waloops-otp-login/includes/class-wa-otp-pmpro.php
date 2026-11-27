<?php
/**
 * Paid Memberships Pro integration: adds a WhatsApp number verification
 * step to the PMPro membership checkout. When enabled in Settings, new
 * members must verify their WhatsApp number with a one-time code before
 * the checkout can complete. The verified number is then saved to user meta
 * so the member can later log in with WhatsApp OTP.
 *
 * Only activated when PMPRO_VERSION is defined (i.e. PMPro is active) and
 * the "pmpro_checkout_verify" setting is turned on in Settings. The class
 * is always required at file load (see waloops-otp-login.php); the guard
 * is inside init() so the file is safe to load without PMPro present.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_PMPro {

	/**
	 * Name of the hidden phone field submitted with the PMPro checkout form.
	 */
	const PHONE_FIELD = 'wa_otp_pmpro_phone';

	/**
	 * Name of the hidden token field submitted with the PMPro checkout form.
	 */
	const TOKEN_FIELD = 'wa_otp_pmpro_phone_wa_otp_token';

	/**
	 * Registers hooks when PMPro is active and the setting is enabled.
	 * Called on the 'init' action so all plugins are loaded and settings
	 * are readable.
	 */
	public static function init() {
		if ( ! defined( 'PMPRO_VERSION' ) ) {
			return;
		}
		if ( empty( wa_otp_login_get_settings()['pmpro_checkout_verify'] ) ) {
			return;
		}

		add_action( 'pmpro_checkout_after_user_fields', array( __CLASS__, 'render' ) );
		add_filter( 'pmpro_registration_checks',        array( __CLASS__, 'validate' ) );
		add_action( 'pmpro_after_checkout',             array( __CLASS__, 'save_phone' ), 10, 1 );
	}

	/**
	 * Outputs the WhatsApp number verification widget inside the PMPro
	 * checkout form, after the standard user fields. Skipped entirely when
	 * the visitor is already logged in — existing members are not asked to
	 * verify again.
	 */
	public static function render() {
		if ( is_user_logged_in() ) {
			return;
		}

		// Set up variables exactly as class-wa-otp-cf7.php does so the shared
		// template (otp-form-field.php) receives the right names and options.
		$phone_field_name = self::PHONE_FIELD;
		$token_field_name = self::TOKEN_FIELD;
		$placeholder      = __( 'WhatsApp number', 'waloops-otp-login' );
		$default_country  = '';
		$auto_submit      = false;
		$at_submit        = false;
		$send_label       = '';
		$verify_label     = '';
		$field_mode       = 'phone';
		$is_email         = false;

		echo '<div id="wa_otp_pmpro_fields" class="pmpro_checkout">';
		echo '<h2><span class="pmpro_checkout-h2-name">' . esc_html__( 'Verify your WhatsApp number', 'waloops-otp-login' ) . '</span></h2>';
		echo '<div class="pmpro_checkout-fields">';

		// The template escapes every dynamic value at output time.
		include WA_OTP_LOGIN_DIR . 'templates/otp-form-field.php'; // phpcs:ignore WordPress.Security.EscapeOutput -- otp-form-field.php escapes every dynamic value itself at output time.

		echo '</div>';
		echo '</div>';
	}

	/**
	 * Validates the WhatsApp number and OTP token on checkout submission.
	 * PMPro verifies its own checkout nonce before this filter runs, so we
	 * intentionally skip a redundant nonce check here.
	 *
	 * @param bool $okay Whether the registration checks have passed so far.
	 * @return bool False (with a PMPro error message set) on failure; $okay on success.
	 */
	public static function validate( $okay ) {
		if ( ! $okay || is_user_logged_in() ) {
			return $okay;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- PMPro verifies its own checkout nonce before this filter runs.
		$phone = isset( $_POST[ self::PHONE_FIELD ] ) ? preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_POST[ self::PHONE_FIELD ] ) ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- same as above.
		$token = isset( $_POST[ self::TOKEN_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::TOKEN_FIELD ] ) ) : '';

		if ( ! $phone || ! $token || ! WA_OTP_Field_Verify::check_token( $phone, $token ) ) {
			if ( function_exists( 'pmpro_setMessage' ) ) {
				pmpro_setMessage( __( 'Please verify your WhatsApp number.', 'waloops-otp-login' ), 'pmpro_error' );
			}
			return false;
		}

		$existing = WA_OTP_User::find_by_phone( $phone );
		if ( $existing ) {
			if ( function_exists( 'pmpro_setMessage' ) ) {
				pmpro_setMessage( __( 'This WhatsApp number is already linked to an account. Please log in instead.', 'waloops-otp-login' ), 'pmpro_error' );
			}
			return false;
		}

		return true;
	}

	/**
	 * Saves the verified WhatsApp number to user meta after a successful
	 * checkout so the new member can later log in with WhatsApp OTP.
	 * Re-checks the token to confirm the number hasn't changed since
	 * validate() ran, and skips saving if another user has already claimed
	 * the number in the meantime.
	 *
	 * @param int $user_id The ID of the newly checked-out user.
	 */
	public static function save_phone( $user_id ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- PMPro verifies its own checkout nonce before this action fires.
		$phone = isset( $_POST[ self::PHONE_FIELD ] ) ? preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_POST[ self::PHONE_FIELD ] ) ) ) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- same as above.
		$token = isset( $_POST[ self::TOKEN_FIELD ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::TOKEN_FIELD ] ) ) : '';

		if ( ! $phone || ! $token || ! WA_OTP_Field_Verify::check_token( $phone, $token ) ) {
			return;
		}

		$existing = WA_OTP_User::find_by_phone( $phone );
		if ( $existing && (int) $existing->ID !== (int) $user_id ) {
			// Another account claimed this number between validate() and now.
			return;
		}

		update_user_meta( $user_id, WA_OTP_User::META_KEY, $phone );
	}
}

add_action( 'init', array( 'WA_OTP_PMPro', 'init' ) );
