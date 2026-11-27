<?php
/**
 * "Form Builder" submenu under WhatsApp OTP: lets the site owner see the
 * fixed Login form (Mobile Number only — never configurable) and tick which
 * optional fields join Full Name on the Register form. A lite catalog picker,
 * not a dynamic drag-and-drop field builder — see WA_OTP_Form_Fields.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Form_Builder {

	const PAGE_SLUG = 'wa-otp-form-builder';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ) );
		add_action( 'admin_post_wa_otp_save_form_fields', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	public static function add_menu() {
		add_submenu_page(
			WA_OTP_Settings::PAGE_SLUG,
			__( 'Form Builder', 'waloops-otp-login' ),
			__( 'Form Builder', 'waloops-otp-login' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function enqueue_admin_assets( $hook ) {
		if ( strpos( (string) $hook, self::PAGE_SLUG ) === false ) {
			return;
		}
		wp_enqueue_style( 'wa-otp-admin', WA_OTP_LOGIN_URL . 'assets/css/admin.css', array(), WA_OTP_LOGIN_VERSION );
	}

	public static function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do this.', 'waloops-otp-login' ) );
		}
		check_admin_referer( 'wa_otp_save_form_fields' );

		$catalog    = WA_OTP_Form_Fields::get_catalog();
		$submitted  = isset( $_POST['register_fields'] ) && is_array( $_POST['register_fields'] )
			? map_deep( wp_unslash( $_POST['register_fields'] ), 'sanitize_text_field' )
			: array();

		// 'full_name' is locked on — its checkbox is disabled in the form (so
		// it never actually submits), but the setting always includes it
		// regardless of what came through in $_POST.
		$enabled = array( 'full_name' );
		foreach ( $submitted as $key ) {
			if ( isset( $catalog[ $key ] ) && empty( $catalog[ $key ]['locked'] ) && ! in_array( $key, $enabled, true ) ) {
				$enabled[] = $key;
			}
		}

		$settings = wa_otp_login_get_settings();
		$settings['register_fields'] = $enabled;
		update_option( WA_OTP_Settings::OPTION_KEY, $settings );

		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SLUG, 'updated' => '1' ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = wa_otp_login_get_settings();
		$catalog  = WA_OTP_Form_Fields::get_catalog();

		include WA_OTP_LOGIN_DIR . 'admin/views/form-builder-page.php';
	}
}

WA_OTP_Form_Builder::init();
