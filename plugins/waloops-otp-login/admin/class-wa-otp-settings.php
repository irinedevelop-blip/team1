<?php
/**
 * Settings > WhatsApp OTP Login admin page: API key (paste it in after
 * getting one from your WALoops account — see the "Get your free API key"
 * link on this page), message template picker, front-end form style picker
 * with live preview, where the form appears, own-number connection (locked
 * on Free, optional on Introduction, required on Starter Ecommerce), and a
 * usage widget.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Settings {

	const OPTION_KEY = 'wa_otp_login_settings';
	const PAGE_SLUG  = 'wa-otp-login';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_wa_otp_save_settings', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_post_wa_otp_open_dashboard', array( __CLASS__, 'handle_open_dashboard' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WA_OTP_LOGIN_FILE ), array( __CLASS__, 'add_settings_link' ) );

		add_action( 'wp_ajax_wa_otp_admin_connect_number', array( __CLASS__, 'ajax_connect_number' ) );
		add_action( 'wp_ajax_wa_otp_admin_quick_signup', array( __CLASS__, 'ajax_quick_signup' ) );
	}

	/**
	 * Its own top-level admin menu item (with the WhatsApp bubble as the
	 * menu icon) rather than being tucked under Settings — the plugin has
	 * grown past a single options page's worth of configuration.
	 */
	public static function add_menu() {
		$icon_svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="black" d="M12 2C6.48 2 2 6.48 2 12c0 1.85.5 3.58 1.38 5.07L2 22l4.93-1.38C8.42 21.5 10.15 22 12 22c5.52 0 10-4.48 10-10S17.52 2 12 2z"/></svg>';
		add_menu_page(
			__( 'WhatsApp OTP Login', 'waloops-otp-login' ),
			__( 'WhatsApp OTP', 'waloops-otp-login' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' ),
			'data:image/svg+xml;base64,' . base64_encode( $icon_svg ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- standard WP admin-menu SVG-icon technique (see add_menu_page() docs), not obfuscation.
			80
		);
	}

	/**
	 * Adds a "Settings" link on the Plugins list screen, next to
	 * Activate/Deactivate — same convenience most plugins offer.
	 */
	public static function add_settings_link( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::PAGE_SLUG ) ) . '">' . esc_html__( 'Settings', 'waloops-otp-login' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	public static function enqueue_admin_assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wa-otp-admin', WA_OTP_LOGIN_URL . 'assets/css/admin.css', array(), WA_OTP_LOGIN_VERSION );
		wp_enqueue_script( 'wa-otp-admin', WA_OTP_LOGIN_URL . 'assets/js/admin.js', array( 'jquery' ), WA_OTP_LOGIN_VERSION, true );
		wp_enqueue_style( 'wa-otp-mailer-admin', WA_OTP_LOGIN_URL . 'assets/css/mailer-admin.css', array(), WA_OTP_LOGIN_VERSION );
		wp_enqueue_script( 'wa-otp-mailer-admin', WA_OTP_LOGIN_URL . 'assets/js/mailer-admin.js', array( 'wa-otp-admin' ), WA_OTP_LOGIN_VERSION, true );
		wp_localize_script( 'wa-otp-admin', 'WA_OTP_ADMIN', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'wa_otp_admin_nonce' ),
			'site_url' => home_url(),
			'i18n'     => array(
				'creds_required'   => __( 'Access Token and Phone Number ID are both required.', 'waloops-otp-login' ),
				'verify_failed'    => __( 'Could not verify this number.', 'waloops-otp-login' ),
				'network_error'    => __( 'Could not reach the server. Try again.', 'waloops-otp-login' ),
				'email_required'   => __( 'Enter your email address.', 'waloops-otp-login' ),
				'invalid_phone'    => __( 'Enter a valid WhatsApp number with country code.', 'waloops-otp-login' ),
				'signup_failed'    => __( 'Could not create your account.', 'waloops-otp-login' ),
				'switched_shared'  => __( 'Switched to shared number.', 'waloops-otp-login' ),
				'switch_failed'    => __( 'Could not switch.', 'waloops-otp-login' ),
				'test_sent'        => __( 'Sent.', 'waloops-otp-login' ),
				'test_failed'      => __( 'The test failed.', 'waloops-otp-login' ),
			),
		) );
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'waloops-otp-login' ) );
		}
		check_admin_referer( 'wa_otp_save_settings' );

		$settings = wa_otp_login_get_settings();

		$settings['api_key']          = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
		$settings['template_variant'] = isset( $_POST['template_variant'] ) && in_array( $_POST['template_variant'], array( 'plain', 'expiry', 'expiry_security' ), true )
			? sanitize_text_field( wp_unslash( $_POST['template_variant'] ) ) : 'expiry_security';
		// At least one method must stay on — with both unticked the form would
		// render nothing at all, so fall back to WhatsApp (the original behavior).
		$settings['login_method_phone_enabled']     = isset( $_POST['login_method_phone_enabled'] ) ? 1 : 0;
		$settings['login_method_email_otp_enabled'] = isset( $_POST['login_method_email_otp_enabled'] ) ? 1 : 0;
		if ( ! $settings['login_method_phone_enabled'] && ! $settings['login_method_email_otp_enabled'] ) {
			$settings['login_method_phone_enabled'] = 1;
		}
		$settings['email_delivery'] = WA_OTP_Mailer::from_post( WA_OTP_Mailer::config( $settings ) );
		$settings['login_method_default'] = isset( $_POST['login_method_default'] ) && 'email' === $_POST['login_method_default'] ? 'email' : 'phone';
		$settings['form_style']       = isset( $_POST['form_style'] ) && in_array( $_POST['form_style'], array( 'modern', 'minimal', 'card' ), true )
			? sanitize_text_field( wp_unslash( $_POST['form_style'] ) ) : 'modern';
		$settings['show_on_login']    = isset( $_POST['show_on_login'] ) ? 1 : 0;
		$settings['show_on_register'] = isset( $_POST['show_on_register'] ) ? 1 : 0;
		$settings['show_on_wp_login']    = isset( $_POST['show_on_wp_login'] ) ? 1 : 0;
		$settings['show_on_wp_register'] = isset( $_POST['show_on_wp_register'] ) ? 1 : 0;
		$settings['show_on_checkout'] = isset( $_POST['show_on_checkout'] ) ? 1 : 0;
		$settings['pmpro_checkout_verify'] = isset( $_POST['pmpro_checkout_verify'] ) ? 1 : 0;
		$settings['allow_password_fallback'] = isset( $_POST['allow_password_fallback'] ) ? 1 : 0;
		$settings['abandoned_cart_tracking'] = isset( $_POST['abandoned_cart_tracking'] ) ? 1 : 0;
		$settings['abandoned_cart_delay_minutes'] = isset( $_POST['abandoned_cart_delay_minutes'] )
			? max( 1, (int) $_POST['abandoned_cart_delay_minutes'] ) : 30;

		update_option( self::OPTION_KEY, $settings );

		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SLUG, 'updated' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function ajax_connect_number() {
		check_ajax_referer( 'wa_otp_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'waloops-otp-login' ) ) );
		}

		$args = array(
			'access_token'       => isset( $_POST['access_token'] ) ? sanitize_text_field( wp_unslash( $_POST['access_token'] ) ) : '',
			'whatsapp_number_id' => isset( $_POST['whatsapp_number_id'] ) ? sanitize_text_field( wp_unslash( $_POST['whatsapp_number_id'] ) ) : '',
			'waba_id'            => isset( $_POST['waba_id'] ) ? sanitize_text_field( wp_unslash( $_POST['waba_id'] ) ) : '',
			'preferred_sender'   => isset( $_POST['preferred_sender'] ) ? sanitize_text_field( wp_unslash( $_POST['preferred_sender'] ) ) : '',
		);

		$result = WA_OTP_Api_Client::connect_number( $args );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? __( 'Could not save this number.', 'waloops-otp-login' ) ) );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Powers the "Get Free API Key" quick-start button — the site owner never
	 * leaves wp-admin: this creates their WALoops account (email + generated
	 * password, emailed to them) and saves the returned API key straight into
	 * settings, same as pasting one in by hand.
	 */
	public static function ajax_quick_signup() {
		check_ajax_referer( 'wa_otp_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'waloops-otp-login' ) ) );
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$phone = isset( $_POST['phone'] ) ? preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_POST['phone'] ) ) ) : '';

		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid email address.', 'waloops-otp-login' ) ) );
		}
		if ( strlen( $phone ) < 8 ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid WhatsApp number with country code.', 'waloops-otp-login' ) ) );
		}

		// Optional and unchecked by default: only true when the site owner ticked the box.
		$whatsapp_consent = ! empty( $_POST['whatsapp_consent'] );

		$result = WA_OTP_Api_Client::quick_signup( $email, $phone, home_url(), $whatsapp_consent );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		if ( empty( $result['success'] ) ) {
			wp_send_json_error( array( 'message' => $result['error'] ?? __( 'Could not create your account. Please try again.', 'waloops-otp-login' ) ) );
		}

		$settings = wa_otp_login_get_settings();
		$settings['api_key'] = $result['api_key'];
		update_option( self::OPTION_KEY, $settings );

		wp_send_json_success( array(
			'api_key'          => $result['api_key'],
			'existing_account' => ! empty( $result['existing_account'] ),
		) );
	}

	/** URL of the button that opens the WALoops dashboard already logged in. */
	public static function dashboard_link_url( $to = 'membership' ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=wa_otp_open_dashboard&to=' . rawurlencode( $to ) ), 'wa_otp_open_dashboard' );
	}

	/**
	 * Fetches a fresh one-click login link at click time (so it never goes
	 * stale on a page left open) and sends the browser there. Falls back to
	 * the plain dashboard page if the API can't be reached.
	 */
	public static function handle_open_dashboard() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'waloops-otp-login' ) );
		}
		check_admin_referer( 'wa_otp_open_dashboard' );

		$to       = isset( $_GET['to'] ) ? sanitize_key( wp_unslash( $_GET['to'] ) ) : 'membership';
		$fallback = 'https://app.waloops.com/#/' . ( 'dashboard' === $to ? '' : $to );
		$url      = $fallback;

		$result = WA_OTP_Api_Client::login_link( $to );
		if ( is_array( $result ) && ! empty( $result['url'] ) && 'app.waloops.com' === wp_parse_url( $result['url'], PHP_URL_HOST ) ) {
			$url = $result['url'];
		}

		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_app_host' ) );
		wp_safe_redirect( WALoops_Telemetry_1_0::utm( $url, 'waloops-otp-login' ) );
		exit;
	}

	public static function allow_app_host( $hosts ) {
		$hosts[] = 'app.waloops.com';
		return $hosts;
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = wa_otp_login_get_settings();
		$usage    = $settings['api_key'] ? WA_OTP_Api_Client::usage() : null;
		$plan_key = ( is_array( $usage ) && ! empty( $usage['plan']['key'] ) ) ? $usage['plan']['key'] : null;
		$is_member = is_array( $usage ) && ! empty( $usage['account']['is_member'] );
		$sender_mode = ( is_array( $usage ) && ! empty( $usage['plan']['sender_mode'] ) ) ? $usage['plan']['sender_mode'] : 'platform_default';
		$can_edit_number = 'platform_default' !== $sender_mode;

		// Cache plan_key/is_member for WA_OTP_Cart_Tracker::register_hooks() —
		// see its use of '_cached_plan_key'/'_cached_is_member' for why this
		// isn't just read live from usage() on every storefront page load.
		// Only written when usage() actually succeeded, so a transient API
		// failure here never wipes out the last-known-good value.
		if ( is_array( $usage ) && empty( $usage['error'] ) ) {
			$cached_key    = (string) $plan_key;
			$cached_member = $is_member ? 1 : 0;
			if ( $settings['_cached_plan_key'] !== $cached_key || (int) $settings['_cached_is_member'] !== $cached_member ) {
				$settings['_cached_plan_key']  = $cached_key;
				$settings['_cached_is_member'] = $cached_member;
				update_option( self::OPTION_KEY, $settings );
			}
		}

		include WA_OTP_LOGIN_DIR . 'admin/views/settings-page.php';
	}
}

WA_OTP_Settings::init();
