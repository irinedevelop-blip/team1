<?php
/**
 * Maps a verified phone number to a WordPress user account and completes
 * the login — this is the only place the plugin touches wp_users/wp_usermeta.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_User {

	const META_KEY = 'wa_otp_phone';

	/**
	 * Finds the WP_User already linked to $phone, or null.
	 */
	public static function find_by_phone( $phone ) {
		// get_users() by a single-value meta lookup is the documented WP API
		// for this; no indexed alternative exists without introducing a
		// custom table for what's normally a small user set (OTP-plugin
		// subscribers, not the whole site).
		$users = get_users( array(
			'meta_key'   => self::META_KEY, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'meta_value' => $phone, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			'number'     => 1,
		) );
		return $users ? $users[0] : null;
	}

	/**
	 * Finds the user for $phone, creating one on first-ever OTP login
	 * (registration path) if $create_if_missing is true. Returns WP_User or
	 * WP_Error.
	 *
	 * @param array $fields Sanitized Register-form field values (from
	 *                       WA_OTP_Form_Fields), keyed by catalog key — only
	 *                       applied on the create path; an existing account's
	 *                       profile is never overwritten by a later login.
	 */
	public static function find_or_create( $phone, $create_if_missing = true, array $fields = array() ) {
		$user = self::find_by_phone( $phone );
		if ( $user ) {
			return $user;
		}
		if ( ! $create_if_missing ) {
			return new WP_Error( 'wa_otp_no_account', __( 'No account is linked to this WhatsApp number yet. Please register first.', 'waloops-otp-login' ) );
		}

		$username = 'wa_' . preg_replace( '/[^0-9]/', '', $phone );
		// Extremely unlikely collision (two different phones normalizing to
		// the same digits never happens, but a stray manual account with the
		// same login name could) — fall back to a suffix rather than fail.
		$base = $username;
		$i = 1;
		while ( username_exists( $username ) ) {
			$username = $base . '_' . ( ++$i );
		}

		$user_id = wp_insert_user( array(
			'user_login' => $username,
			// WordPress requires *some* password; the account is only ever
			// accessed via OTP, so this is intentionally unusable directly.
			'user_pass'  => wp_generate_password( 32, true, true ),
			'user_email' => $username . '@wa-otp.invalid',
			'role'       => apply_filters( 'wa_otp_login_new_user_role', wa_otp_login_default_role( 'subscriber' ), 'phone' ),
		) );

		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		update_user_meta( $user_id, self::META_KEY, $phone );

		if ( ! empty( $fields ) ) {
			self::apply_register_fields( $user_id, $fields );
		}

		return get_user_by( 'id', $user_id );
	}

	/**
	 * The account for a verified $email, or a new one on first-ever email
	 * login. Same contract as find_or_create() but keyed on the email address
	 * — the emailed-code flow's identity — instead of a phone number. On a
	 * WooCommerce site the new account is a real WooCommerce customer
	 * (wc_create_new_customer(), so WooCommerce's own new-account hooks and
	 * email fire as for a normal registration); otherwise a plain WordPress
	 * user with the site's default role. The random password is never shown —
	 * the visitor can always use "Lost your password?" later.
	 *
	 * @param array $fields Sanitized Register-form values, applied only on the create path.
	 */
	public static function find_or_create_by_email( $email, array $fields = array() ) {
		$existing = get_user_by( 'email', $email );
		if ( $existing ) {
			return $existing;
		}

		// Username from the address's local part; a suffix on collision.
		$base     = sanitize_user( strstr( $email, '@', true ), true );
		$base     = '' !== $base ? $base : 'user';
		$username = $base;
		$i        = 1;
		while ( username_exists( $username ) ) {
			$username = $base . '_' . ( ++$i );
		}
		$password = wp_generate_password( 32, true, true );

		if ( function_exists( 'wc_create_new_customer' ) ) {
			$user_id = wc_create_new_customer( $email, $username, $password );
		} else {
			$user_id = wp_insert_user( array(
				'user_login' => $username,
				'user_pass'  => $password,
				'user_email' => $email,
				'role'       => apply_filters( 'wa_otp_login_new_user_role', wa_otp_login_default_role( get_option( 'default_role', 'subscriber' ) ), 'email' ),
			) );
		}
		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		if ( ! empty( $fields ) ) {
			self::apply_register_fields( $user_id, $fields );
		}

		return get_user_by( 'id', $user_id );
	}

	/**
	 * Stores whatever optional Register-form fields were collected against
	 * the freshly-created $user_id — full_name maps onto WordPress's own
	 * name fields, email replaces the generated @wa-otp.invalid placeholder,
	 * everything else lands in usermeta under a wa_otp_field_ prefix.
	 */
	private static function apply_register_fields( $user_id, array $fields ) {
		if ( ! empty( $fields['full_name'] ) ) {
			$full_name = $fields['full_name'];
			$parts     = explode( ' ', $full_name, 2 );

			wp_update_user( array(
				'ID'           => $user_id,
				'display_name' => $full_name,
				'first_name'   => $parts[0],
				'last_name'    => isset( $parts[1] ) ? $parts[1] : '',
			) );
			update_user_meta( $user_id, 'wa_otp_full_name', $full_name );
		}

		// Only takes over the real address when it's free to use — a
		// collision with an existing account just keeps the generated
		// placeholder rather than failing registration over it; the phone
		// number, not the email, is this plugin's actual identity key.
		if ( ! empty( $fields['email'] ) && is_email( $fields['email'] ) && ! email_exists( $fields['email'] ) ) {
			wp_update_user( array(
				'ID'         => $user_id,
				'user_email' => $fields['email'],
			) );
		}

		foreach ( $fields as $key => $value ) {
			if ( in_array( $key, array( 'full_name', 'email' ), true ) || '' === $value ) {
				continue;
			}
			update_user_meta( $user_id, 'wa_otp_field_' . $key, $value );
		}
	}

	/**
	 * Logs $user in exactly like wp_signon() would — sets the auth cookie
	 * and fires wp_login, so anything else hooked into normal login still
	 * runs (e.g. WooCommerce's post-login redirect).
	 */
	public static function log_in( WP_User $user ) {
		wp_set_current_user( $user->ID );
		wp_set_auth_cookie( $user->ID, true );
		/** This action is documented in wp-includes/user.php */
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- 'wp_login' is WordPress core's own hook, fired deliberately here (not one this plugin defines) so anything else hooked into a normal login still runs.
		do_action( 'wp_login', $user->user_login, $user );
	}
}
