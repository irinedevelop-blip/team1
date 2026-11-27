<?php
/**
 * Поля формы регистрации и обработка их значений.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Form_Fields {

	public static function get_catalog() {
		return array(
			'full_name' => array(
				'label'      => __( 'Имя и фамилия', 'waloops-otp-login' ),
				'input_type' => 'text',
				'locked'     => true,
				'required'   => true,
			),
			'email'     => array(
				'label'      => __( 'Электронная почта', 'waloops-otp-login' ),
				'input_type' => 'email',
				'locked'     => false,
				'required'   => false,
			),
			'company'   => array(
				'label'      => __( 'Название компании', 'waloops-otp-login' ),
				'input_type' => 'text',
				'locked'     => false,
				'required'   => false,
			),
			'address'   => array(
				'label'      => __( 'Адрес', 'waloops-otp-login' ),
				'input_type' => 'text',
				'locked'     => false,
				'required'   => false,
			),
			'city'      => array(
				'label'      => __( 'Город', 'waloops-otp-login' ),
				'input_type' => 'text',
				'locked'     => false,
				'required'   => false,
			),
			'dob'       => array(
				'label'      => __( 'Дата рождения', 'waloops-otp-login' ),
				'input_type' => 'date',
				'locked'     => false,
				'required'   => false,
			),
		);
	}

	public static function get_enabled_fields( $context ) {
		if ( 'register' !== $context ) {
			return array();
		}

		$settings = wa_otp_login_get_settings();
		$enabled_keys = is_array( $settings['register_fields'] )
			? $settings['register_fields']
			: array();

		$fields = array();

		foreach ( self::get_catalog() as $key => $field ) {
			if ( ! empty( $field['locked'] ) || in_array( $key, $enabled_keys, true ) ) {
				$fields[ $key ] = $field;
			}
		}

		return $fields;
	}

	public static function sanitize_value( $key, $raw ) {
		$catalog = self::get_catalog();

		if ( ! isset( $catalog[ $key ] ) ) {
			return '';
		}

		$raw = wp_unslash( $raw );

		switch ( $catalog[ $key ]['input_type'] ) {
			case 'email':
				return sanitize_email( $raw );

			case 'date':
				// Формат даты: YYYY-MM-DD.
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : '';

			default:
				return sanitize_text_field( $raw );
		}
	}
}
