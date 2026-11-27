<?php
/**
 * Ninja Forms integration: a "WhatsApp OTP Verify" field type. Only loaded
 * when Ninja Forms is active (see waloops-otp-login.php's plugins_loaded
 * check) so this file can safely extend NF_Abstracts_Input.
 *
 * BEST EFFORT: unlike the CF7/WPForms/Gravity Forms/Formidable integrations
 * (all well-documented, plain server-rendered HTML forms), Ninja Forms
 * renders fields client-side via Backbone/Underscore templates and submits
 * an AJAX payload built from its own field models — not a plain $_POST of
 * named inputs. Ninja Forms' own developer docs are thin/self-admittedly
 * outdated on some of these internals, so this implementation follows the
 * most consistent conventions found across NF's docs, real third-party NF
 * add-ons, and WordPress.org support threads, but hasn't been verified
 * against NF's actual current core source. Test carefully before relying on
 * it — see assets/js/otp-nf-field.js for how the single tracked field value
 * ("phone|token") reaches the server.
 *
 * Registered immediately below rather than deferring to a Ninja-Forms-
 * specific bootstrap action — ninja_forms_register_fields and
 * ninja_forms_field_template_file_paths are plain filters (not a one-time
 * bootstrap signal), safe to attach any time before a form renders, which
 * plugins_loaded always precedes.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_NF_Field extends NF_Abstracts_Input {

	protected $_name      = 'wa_otp_verify';
	protected $_type      = 'wa_otp_verify';
	protected $_section   = 'misc';
	protected $_templates = 'wa_otp_verify';
	protected $_settings_only = array( 'label', 'key', 'required' );

	public function __construct() {
		parent::__construct();
		$this->_nicename = __( 'WhatsApp OTP Verify', 'waloops-otp-login' );
	}
}

class WA_OTP_Ninja_Forms {

	public static function init() {
		add_filter( 'ninja_forms_register_fields', array( __CLASS__, 'register_field' ) );
		add_filter( 'ninja_forms_field_template_file_paths', array( __CLASS__, 'register_template_path' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_filter( 'ninja_forms_submit_data', array( __CLASS__, 'validate' ) );
	}

	public static function register_field( $fields ) {
		$fields['wa_otp_verify'] = new WA_OTP_NF_Field();
		return $fields;
	}

	public static function register_template_path( $paths ) {
		$paths[] = WA_OTP_LOGIN_DIR . 'templates/ninja-forms/';
		return $paths;
	}

	public static function enqueue_assets() {
		wp_enqueue_script( 'wa-otp-nf-field', WA_OTP_LOGIN_URL . 'assets/js/otp-nf-field.js', array( 'wa-otp-login-frontend', 'jquery' ), WA_OTP_LOGIN_VERSION, true );
	}

	/**
	 * Our field's single NF-tracked value arrives as "phone|token" (see
	 * assets/js/otp-nf-field.js) — split it, verify it, and reject the
	 * submission if it doesn't check out.
	 */
	public static function validate( $form_data ) {
		if ( empty( $form_data['fields'] ) || ! is_array( $form_data['fields'] ) ) {
			return $form_data;
		}

		foreach ( $form_data['fields'] as $key => $field ) {
			if ( empty( $field['type'] ) || 'wa_otp_verify' !== $field['type'] ) {
				continue;
			}

			$raw   = (string) ( $field['value'] ?? '' );
			$parts = explode( '|', $raw, 2 );
			$phone = isset( $parts[0] ) ? preg_replace( '/[^0-9]/', '', $parts[0] ) : '';
			$token = isset( $parts[1] ) ? $parts[1] : '';

			if ( ! $phone || ! $token || ! WA_OTP_Field_Verify::check_token( $phone, $token ) ) {
				$form_data['errors']['fields'][ $field['id'] ] = __( 'Please verify your WhatsApp number.', 'waloops-otp-login' );
			} else {
				// Store/email the clean phone number rather than the internal "phone|token" pair.
				$form_data['fields'][ $key ]['value'] = $phone;
			}
		}

		return $form_data;
	}
}

WA_OTP_Ninja_Forms::init();
