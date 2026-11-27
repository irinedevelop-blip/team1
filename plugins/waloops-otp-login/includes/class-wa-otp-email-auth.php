<?php
/**
 * Email-code login/registration, next to WhatsApp OTP (class-wa-otp-auth.php):
 * a 6-digit code emailed through WA_OTP_Mailer and verified locally — no external
 * service, no API key. A first-time email becomes a real account, an existing
 * one is logged in. Finishes exactly like the WhatsApp flow (auth cookie set,
 * wp_login fired, same wa_otp_login_redirect filter).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Email_Auth {

	const CODE_TTL     = 600; // seconds a code stays valid
	const MAX_TRIES    = 5;   // wrong guesses before the code is burned
	const SENDS_PER_HR = 5;   // codes per email address per hour
	const IP_SENDS_HR  = 20;  // codes per IP per hour

	public static function init() {
		foreach ( array( 'send', 'verify', 'field_verify' ) as $action ) {
			add_action( 'wp_ajax_nopriv_wa_otp_email_' . $action, array( __CLASS__, 'ajax_' . $action ) );
			add_action( 'wp_ajax_wa_otp_email_' . $action, array( __CLASS__, 'ajax_' . $action ) );
		}
	}

	/** Whether "Email code (OTP)" is switched on in Settings. Form integrations use this too. */
	public static function enabled() {
		return ! empty( wa_otp_login_get_settings()['login_method_email_otp_enabled'] );
	}

	private static function check_request() {
		check_ajax_referer( 'wa_otp_nonce', 'nonce' );
		if ( ! self::enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Email login is not enabled.', 'waloops-otp-login' ) ) );
		}
	}

	private static function posted_email() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by self::check_request() before this is called.
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		return is_email( $email ) ? strtolower( $email ) : '';
	}

	private static function client_ip() {
		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
	}

	/** Bumps a rolling counter kept in a transient; returns the new count. */
	private static function bump( $key, $window ) {
		$count = (int) get_transient( $key ) + 1;
		set_transient( $key, $count, $window );
		return $count;
	}

	private static function code_key( $email ) {
		return 'wa_otp_eotp_' . md5( $email );
	}

	public static function ajax_send() {
		self::check_request();

		$email = self::posted_email();
		if ( ! $email ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid email address.', 'waloops-otp-login' ) ) );
		}

		// Throttle: this endpoint sends real email to an address the caller
		// chooses, so it must not be usable to spam someone's inbox.
		if ( self::bump( 'wa_otp_eotp_n_' . md5( $email ), HOUR_IN_SECONDS ) > self::SENDS_PER_HR
			|| self::bump( 'wa_otp_eotp_ip_' . md5( self::client_ip() ), HOUR_IN_SECONDS ) > self::IP_SENDS_HR ) {
			wp_send_json_error( array( 'message' => __( 'Too many codes requested. Please try again in a while.', 'waloops-otp-login' ) ) );
		}

		$code = (string) wp_rand( 100000, 999999 );
		set_transient( self::code_key( $email ), array(
			'hash'  => hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ),
			'tries' => 0,
		), self::CODE_TTL );

		$site    = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$subject = sprintf(
			/* translators: 1: verification code, 2: site name */
			__( '%1$s is your %2$s verification code', 'waloops-otp-login' ),
			$code,
			$site
		);
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by self::check_request() above.
		$for_form = isset( $_POST['purpose'] ) && 'field' === $_POST['purpose'];
		$message  = $for_form
			? sprintf(
				/* translators: 1: verification code, 2: minutes valid, 3: site name */
				__( "Your verification code is %1\$s.\n\nIt is valid for %2\$d minutes. If you didn't fill in a form on %3\$s, you can ignore this email.", 'waloops-otp-login' ),
				$code,
				(int) ( self::CODE_TTL / MINUTE_IN_SECONDS ),
				$site
			)
			: sprintf(
				/* translators: 1: verification code, 2: minutes valid, 3: site name */
				__( "Your verification code is %1\$s.\n\nIt is valid for %2\$d minutes. If you didn't try to log in to %3\$s, you can ignore this email.", 'waloops-otp-login' ),
				$code,
				(int) ( self::CODE_TTL / MINUTE_IN_SECONDS ),
				$site
			);
		if ( is_wp_error( WA_OTP_Mailer::send( WA_OTP_Mailer::config( wa_otp_login_get_settings() ), $email, $subject, $message ) ) ) {
			delete_transient( self::code_key( $email ) );
			wp_send_json_error( array( 'message' => __( 'We could not send the email. Please try again.', 'waloops-otp-login' ) ) );
		}

		wp_send_json_success( array( 'expires_in' => self::CODE_TTL ) );
	}

	/** Checks $code against the one emailed to $email and burns it; sends a JSON error and exits on failure. */
	private static function consume_code( $email, $code ) {
		$key    = self::code_key( $email );
		$stored = get_transient( $key );
		if ( ! is_array( $stored ) ) {
			wp_send_json_error( array( 'message' => __( 'That code has expired. Please request a new one.', 'waloops-otp-login' ) ) );
		}
		if ( (int) $stored['tries'] >= self::MAX_TRIES ) {
			delete_transient( $key );
			wp_send_json_error( array( 'message' => __( 'Too many wrong attempts. Please request a new code.', 'waloops-otp-login' ) ) );
		}
		if ( ! hash_equals( $stored['hash'], hash_hmac( 'sha256', $code, wp_salt( 'auth' ) ) ) ) {
			$stored['tries'] = (int) $stored['tries'] + 1;
			set_transient( $key, $stored, self::CODE_TTL );
			wp_send_json_error( array( 'message' => __( 'Incorrect code. Please try again.', 'waloops-otp-login' ) ) );
		}
		delete_transient( $key ); // single use
	}

	/**
	 * Form-field check (Contact Form 7 [wa_otp_email_verify]): proves the
	 * visitor owns the email without logging anyone in or creating a user.
	 * Returns the same signed, expiring token WA_OTP_Field_Verify issues for
	 * phone numbers, which the integration re-checks on submit.
	 */
	public static function ajax_field_verify() {
		self::check_request();

		$email = self::posted_email();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by self::check_request() above.
		$code = isset( $_POST['code'] ) ? preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_POST['code'] ) ) ) : '';
		if ( ! $email || 6 !== strlen( $code ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter the 6-digit code from your email.', 'waloops-otp-login' ) ) );
		}

		self::consume_code( $email, $code );

		wp_send_json_success( array(
			'email' => $email,
			'token' => WA_OTP_Field_Verify::issue_token( $email ),
		) );
	}

	public static function ajax_verify() {
		self::check_request();

		$email = self::posted_email();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified by self::check_request() above.
		$code = isset( $_POST['code'] ) ? preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_POST['code'] ) ) ) : '';
		if ( ! $email || 6 !== strlen( $code ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter the 6-digit code from your email.', 'waloops-otp-login' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- covered by self::check_request() above.
		$context = isset( $_POST['context'] ) && 'register' === $_POST['context'] ? 'register' : 'login';

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- covered by self::check_request() above; values are sanitized per-field below via WA_OTP_Form_Fields::sanitize_value().
		$submitted_fields = isset( $_POST['fields'] ) && is_array( $_POST['fields'] ) ? wp_unslash( $_POST['fields'] ) : array();

		// The verified email is this flow's identity, so the Register form's
		// own Email field (if enabled) is never asked for or applied here.
		$field_values = array();
		foreach ( WA_OTP_Form_Fields::get_enabled_fields( $context ) as $field_key => $field ) {
			if ( 'email' === $field_key ) {
				continue;
			}
			$value = isset( $submitted_fields[ $field_key ] )
				? WA_OTP_Form_Fields::sanitize_value( $field_key, $submitted_fields[ $field_key ] )
				: '';

			if ( ! empty( $field['required'] ) && '' === $value ) {
				wp_send_json_error( array(
					/* translators: %s: the missing field's label, e.g. "Full Name". */
					'message' => sprintf( __( '%s is required.', 'waloops-otp-login' ), $field['label'] ),
				) );
			}
			if ( '' !== $value ) {
				$field_values[ $field_key ] = $value;
			}
		}

		self::consume_code( $email, $code );

		$user = WA_OTP_User::find_or_create_by_email( $email, $field_values );
		if ( is_wp_error( $user ) ) {
			wp_send_json_error( array( 'message' => $user->get_error_message() ) );
		}

		/**
		 * Whether a verified emailed code may log in as $user. Return false to
		 * keep passwordless email login away from sensitive accounts, e.g.
		 * `return ! user_can( $user, 'manage_options' );`.
		 *
		 * @param bool    $allowed Default true.
		 * @param WP_User $user    The account the verified email belongs to.
		 */
		if ( ! apply_filters( 'wa_otp_login_email_login_allowed', true, $user ) ) {
			wp_send_json_error( array( 'message' => __( 'This account can\'t log in with an email code. Please use your password.', 'waloops-otp-login' ) ) );
		}

		WA_OTP_User::log_in( $user );

		wp_send_json_success( array(
			'redirect' => apply_filters( 'wa_otp_login_redirect', wa_otp_login_default_redirect(), $user ),
		) );
	}
}

WA_OTP_Email_Auth::init();
