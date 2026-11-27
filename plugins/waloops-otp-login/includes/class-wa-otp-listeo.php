<?php
/**
 * Listeo theme / Listeo Core plugin integration: injects the WA OTP login
 * and register widgets into Listeo's own login and register forms (both
 * the my-profile page forms and the sign-in popup present on every page).
 * Listeo's forms never fire `login_form` / `register_form`, so the normal
 * WA_OTP_Auth hooks don't reach them — this class instead outputs
 * <template> elements in wp_footer and lets otp-frontend.js clone and mount
 * them into every matching Listeo form on the page.
 *
 * Also provides the `wa_otp_login_new_user_role` filter callback that maps
 * the account-type radio from the register form (guest/owner/seller) to a
 * WordPress user role, allowing a freshly created account to land in the
 * right role without granting any privileged capabilities.
 *
 * Always required (not conditional on Listeo being active) so that
 * get_template() — which is a runtime call, not a plugin-load-time call —
 * is evaluated at the correct moment on every page load.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Listeo {

	/**
	 * Returns true when the Listeo theme or Listeo Core plugin is active.
	 * Checked at hook time rather than file-load time so get_template() has
	 * the correct value (it requires the theme to have been set up already).
	 */
	public static function is_active() {
		return class_exists( 'Listeo_Core' ) || 'listeo' === get_template();
	}

	/**
	 * Registers hooks when Listeo is active.
	 * Called unconditionally at file load; the is_active() guard is inside.
	 */
	public static function init() {
		if ( ! self::is_active() ) {
			return;
		}
		add_action( 'wp_footer', array( __CLASS__, 'render_templates' ) );
		add_filter( 'wa_otp_login_new_user_role', array( __CLASS__, 'filter_role' ), 10, 2 );
	}

	/**
	 * Outputs hidden <template> elements in wp_footer that otp-frontend.js
	 * clones into Listeo's login and register forms. Skipped when the user
	 * is already logged in — there is nothing to inject then.
	 */
	public static function render_templates() {
		if ( is_user_logged_in() ) {
			return;
		}

		$settings = wa_otp_login_get_settings();
		$show_login    = ! empty( $settings['show_on_login'] )    || ! empty( $settings['show_on_wp_login'] );
		$show_register = ! empty( $settings['show_on_register'] ) || ! empty( $settings['show_on_wp_register'] );

		if ( ! $show_login && ! $show_register ) {
			return;
		}

		if ( $show_login ) {
			echo '<template id="wa-otp-listeo-login">';
			echo WA_OTP_Auth::render( false, 'login' ); // phpcs:ignore WordPress.Security.EscapeOutput -- render() output is already escaped at the point of interpolation.
			echo '</template>';
		}

		if ( $show_register ) {
			echo '<template id="wa-otp-listeo-register">';
			echo WA_OTP_Auth::render( false, 'register' ); // phpcs:ignore WordPress.Security.EscapeOutput -- render() output is already escaped at the point of interpolation.
			echo '</template>';
		}
	}

	/**
	 * Filters the role assigned to a brand-new account created through the
	 * OTP login flow. When the Listeo register form includes a checked
	 * `input[name=user_role]` (e.g. "guest", "owner", "seller"), the JS
	 * forwards it as `wa_otp_role` in the AJAX payload; this callback maps
	 * that value to a WordPress role — but only when the role actually
	 * exists and carries no privileged capabilities, so a crafted request
	 * can never grant admin access.
	 *
	 * The nonce protecting the calling AJAX handler (wa_otp_verify /
	 * wa_otp_email_verify) is already verified before this filter runs.
	 *
	 * @param string $role    The current role (e.g. 'subscriber').
	 * @param string $context 'phone' or 'email' — which OTP method was used.
	 * @return string         Filtered role slug.
	 */
	public static function filter_role( $role, $context ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter -- $context intentionally unused; kept for the filter's documented signature.
		if ( ! wp_doing_ajax() ) {
			return $role;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce is already verified by the calling AJAX handler (wa_otp_verify / wa_otp_email_verify) before this filter fires.
		if ( ! isset( $_POST['wa_otp_role'] ) ) {
			return $role;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- same as above.
		$requested = sanitize_key( wp_unslash( $_POST['wa_otp_role'] ) );

		/**
		 * Filters the list of Listeo account-type slugs that the plugin
		 * will accept as a user role. Only slugs in this list, that exist
		 * as a WordPress role, and that carry no privileged capabilities
		 * are ever applied.
		 *
		 * @param array $roles Allowed role slugs. Default: ['guest','owner','seller'].
		 */
		$allowed_slugs = apply_filters(
			'wa_otp_login_listeo_roles',
			array( 'guest', 'owner', 'seller' )
		);

		if ( ! in_array( $requested, $allowed_slugs, true ) ) {
			return $role;
		}

		$wp_role = get_role( $requested );
		if ( ! $wp_role ) {
			return $role;
		}

		// Never let the Listeo form silently grant any privileged capability.
		$privileged = array( 'manage_options', 'edit_others_posts', 'edit_users', 'promote_users', 'delete_users' );
		foreach ( $privileged as $cap ) {
			if ( ! empty( $wp_role->capabilities[ $cap ] ) ) {
				return $role;
			}
		}

		return $requested;
	}
}

add_action( 'after_setup_theme', array( 'WA_OTP_Listeo', 'init' ) );
