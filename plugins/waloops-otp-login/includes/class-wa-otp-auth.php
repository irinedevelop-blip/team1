<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Auth {

	public static function init() {
		add_shortcode( 'wa_otp_login', array( __CLASS__, 'shortcode' ) );

		add_action( 'plugins_loaded', array( __CLASS__, 'register_form_hooks' ), 20 );

		$settings = wa_otp_login_get_settings();

		if ( ! empty( $settings['show_on_checkout'] ) ) {
			add_action( 'woocommerce_before_checkout_form', array( __CLASS__, 'render_on_checkout' ) );
			add_filter( 'render_block_woocommerce/checkout', array( __CLASS__, 'render_on_block_checkout' ), 10, 1 );
		}

		add_action( 'wa_otp_login_verified', array( __CLASS__, 'fill_billing_phone' ) );
		add_filter( 'woocommerce_customer_get_billing_email', array( __CLASS__, 'hide_placeholder_email' ) );
		add_action( 'woocommerce_checkout_order_processed', array( __CLASS__, 'adopt_order_email' ), 10, 3 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'adopt_order_email' ), 10, 1 );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'login_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );

		add_action( 'wp_ajax_nopriv_wa_otp_send', array( __CLASS__, 'ajax_send' ) );
		add_action( 'wp_ajax_wa_otp_send', array( __CLASS__, 'ajax_send' ) );
		add_action( 'wp_ajax_nopriv_wa_otp_verify', array( __CLASS__, 'ajax_verify' ) );
		add_action( 'wp_ajax_wa_otp_verify', array( __CLASS__, 'ajax_verify' ) );
	}

	public static function register_form_hooks() {
		$settings = wa_otp_login_get_settings();
		$has_woocommerce = class_exists( 'WooCommerce' );

		if ( $has_woocommerce ) {
			if ( ! empty( $settings['show_on_wp_login'] ) ) {
				add_action( 'login_form', array( __CLASS__, 'render_on_login_form' ) );
			}

			if ( ! empty( $settings['show_on_login'] ) ) {
				add_action( 'woocommerce_login_form', array( __CLASS__, 'render_on_login_form' ) );
				add_filter( 'login_form_top', array( __CLASS__, 'filter_wp_login_form' ), 10, 2 );
			}

			if ( ! empty( $settings['show_on_wp_register'] ) ) {
				add_action( 'register_form', array( __CLASS__, 'render_on_login_form' ) );
			}

			if ( ! empty( $settings['show_on_register'] ) ) {
				add_action( 'woocommerce_register_form', array( __CLASS__, 'render_on_login_form' ) );
			}
		} else {
			if ( ! empty( $settings['show_on_login'] ) ) {
				add_action( 'login_form', array( __CLASS__, 'render_on_login_form' ) );
				add_filter( 'login_form_top', array( __CLASS__, 'filter_wp_login_form' ), 10, 2 );
			}

			if ( ! empty( $settings['show_on_register'] ) ) {
				add_action( 'register_form', array( __CLASS__, 'render_on_login_form' ) );
			}
		}
	}

	public static function filter_wp_login_form( $content, $args = array() ) {
		return $content . self::render( false, 'login' );
	}

	public static function enqueue_assets() {
		$settings = wa_otp_login_get_settings();
		$style = in_array( $settings['form_style'], array( 'modern', 'minimal', 'card' ), true )
			? $settings['form_style']
			: 'modern';

		wp_enqueue_style(
			'wa-otp-login-' . $style,
			WA_OTP_LOGIN_URL . "assets/css/otp-{$style}.css",
			array(),
			WA_OTP_LOGIN_VERSION
		);

		wp_enqueue_style(
			'wa-otp-login-methods',
			WA_OTP_LOGIN_URL . 'assets/css/otp-methods.css',
			array( 'wa-otp-login-' . $style ),
			WA_OTP_LOGIN_VERSION
		);

		wp_enqueue_script(
			'wa-otp-login-frontend',
			WA_OTP_LOGIN_URL . 'assets/js/otp-frontend.js',
			array( 'jquery' ),
			WA_OTP_LOGIN_VERSION,
			true
		);

		$methods = wa_otp_login_get_methods( $settings );

		if ( isset( $methods['phone'] ) && isset( $methods['email'] ) ) {
			$otp_login_label    = __( 'Войти по одноразовому коду', 'waloops-otp-login' );
			$otp_register_label = __( 'Зарегистрироваться по одноразовому коду', 'waloops-otp-login' );
		} elseif ( isset( $methods['email'] ) ) {
			$otp_login_label    = __( 'Войти по коду из электронной почты', 'waloops-otp-login' );
			$otp_register_label = __( 'Зарегистрироваться по коду из электронной почты', 'waloops-otp-login' );
		} else {
			$otp_login_label    = __( 'Войти по коду из WhatsApp', 'waloops-otp-login' );
			$otp_register_label = __( 'Зарегистрироваться по коду из WhatsApp', 'waloops-otp-login' );
		}

		wp_localize_script(
			'wa-otp-login-frontend',
			'WA_OTP',
			array(
				'ajax_url'                => admin_url( 'admin-ajax.php' ),
				'nonce'                   => wp_create_nonce( 'wa_otp_nonce' ),
				'phone_country_source'    => wa_otp_login_detect_visitor_country_result()['source'],
				'allow_password_fallback' => ! empty( $settings['allow_password_fallback'] ),
				'i18n'                    => array(
					'sending'                => __( 'Отправка кода…', 'waloops-otp-login' ),
					'sent'                   => __( 'Код отправлен! Проверьте WhatsApp.', 'waloops-otp-login' ),
					'verifying'              => __( 'Проверка…', 'waloops-otp-login' ),
					'submitting'             => __( 'Подтверждено — отправляем форму…', 'waloops-otp-login' ),
					'invalid_phone'          => __( 'Введите корректный номер WhatsApp с кодом страны.', 'waloops-otp-login' ),
					'required_field_missing' => __( 'Пожалуйста, заполните все обязательные поля.', 'waloops-otp-login' ),
					'generic_error'          => __( 'Произошла ошибка. Пожалуйста, попробуйте ещё раз.', 'waloops-otp-login' ),
					'resend_wait'            => __( 'Повторная отправка через %d с', 'waloops-otp-login' ),
					'invalid_email'          => __( 'Введите корректный адрес электронной почты.', 'waloops-otp-login' ),
					'sent_email'             => __( 'Код отправлен! Проверьте почту и папку «Спам».', 'waloops-otp-login' ),
					'use_password_login'     => __( 'Войти с помощью логина и пароля', 'waloops-otp-login' ),
					'use_password_register'  => __( 'Зарегистрироваться с помощью логина и электронной почты', 'waloops-otp-login' ),
					'use_otp_login'          => $otp_login_label,
					'use_otp_register'       => $otp_register_label,
					'nf_phone_placeholder'   => __( 'Номер WhatsApp, например +79991234567', 'waloops-otp-login' ),
					'nf_send_code'           => __( 'Получить код', 'waloops-otp-login' ),
					'nf_enter_code'          => __( 'Введите код', 'waloops-otp-login' ),
					'nf_verify'              => __( 'Подтвердить', 'waloops-otp-login' ),
					'nf_resend'              => __( 'Отправить повторно', 'waloops-otp-login' ),
					'nf_change_number'       => __( 'Изменить номер', 'waloops-otp-login' ),
				),
			)
		);
	}

	public static function render_on_login_form() {
		$register_hooks = array( 'register_form', 'woocommerce_register_form' );
		$context = in_array( current_action(), $register_hooks, true ) ? 'register' : 'login';

		echo self::render( false, $context );
	}

	public static function shortcode( $atts = array() ) {
		$atts = shortcode_atts(
			array( 'context' => 'login' ),
			(array) $atts,
			'wa_otp_login'
		);

		$context = 'register' === $atts['context'] ? 'register' : 'login';

		return self::render( false, $context );
	}

	public static function render_on_checkout() {
		if ( is_user_logged_in() ) {
			return;
		}

		$form = self::render( false, 'login' );

		if ( '' !== $form ) {
			echo '<div class="wa-otp-checkout">' . $form . '</div>';
		}
	}

	public static function render_on_block_checkout( $block_content ) {
		if ( is_user_logged_in() || is_admin() || wp_is_json_request() ) {
			return $block_content;
		}

		if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
			return $block_content;
		}

		$form = self::render( false, 'login' );

		if ( '' === $form ) {
			return $block_content;
		}

		return '<div class="wa-otp-checkout wa-otp-checkout--block">' . $form . '</div>' . $block_content;
	}

	public static function fill_billing_phone( $user ) {
		if ( ! class_exists( 'WooCommerce' ) || ! $user instanceof WP_User ) {
			return;
		}

		$phone = (string) get_user_meta( $user->ID, WA_OTP_User::META_KEY, true );

		if ( '' !== $phone && '' === (string) get_user_meta( $user->ID, 'billing_phone', true ) ) {
			update_user_meta(
				$user->ID,
				'billing_phone',
				'+' === $phone[0] ? $phone : '+' . $phone
			);
		}
	}

	public static function hide_placeholder_email( $email ) {
		return self::is_placeholder_email( $email ) ? '' : $email;
	}

	private static function is_placeholder_email( $email ) {
		return is_string( $email ) && '@wa-otp.invalid' === substr( strtolower( $email ), -15 );
	}

	public static function adopt_order_email( $order_or_id, $unused = null, $order = null ) {
		if ( ! $order ) {
			$order = is_object( $order_or_id ) ? $order_or_id : wc_get_order( $order_or_id );
		}

		if ( ! $order || ! method_exists( $order, 'get_customer_id' ) ) {
			return;
		}

		$user  = get_userdata( (int) $order->get_customer_id() );
		$email = sanitize_email( (string) $order->get_billing_email() );

		if (
			! $user
			|| ! self::is_placeholder_email( $user->user_email )
			|| ! is_email( $email )
			|| self::is_placeholder_email( $email )
		) {
			return;
		}

		if ( email_exists( $email ) ) {
			return;
		}

		wp_update_user(
			array(
				'ID'         => $user->ID,
				'user_email' => $email,
			)
		);
	}

	public static function render( $echo = true, $context = 'login' ) {
		$settings = wa_otp_login_get_settings();
		$style = in_array( $settings['form_style'], array( 'modern', 'minimal', 'card' ), true )
			? $settings['form_style']
			: 'modern';

		$template_path = WA_OTP_LOGIN_DIR . "templates/otp-form-{$style}.php";

		$methods = wa_otp_login_get_methods( $settings );

		if ( ! $methods ) {
			return '';
		}

		$default_method = isset( $methods[ $settings['login_method_default'] ] )
			? $settings['login_method_default']
			: key( $methods );

		$fields = WA_OTP_Form_Fields::get_enabled_fields( $context );

		if ( is_user_logged_in() ) {
			if ( ! apply_filters( 'wa_otp_login_show_logged_in_notice', true, $context ) ) {
				return '';
			}

			$html = self::render_logged_in_notice();

			if ( $echo ) {
				echo $html;
				return '';
			}

			return $html;
		}

		do_action( 'wa_otp_login_before_render', $context );

		$is_register = 'register' === $context;

		if ( isset( $methods['phone'] ) && isset( $methods['email'] ) ) {
			$default_title = $is_register
				? __( 'Регистрация', 'waloops-otp-login' )
				: __( 'Вход', 'waloops-otp-login' );

			$default_desc = $is_register
				? __( 'Создайте аккаунт с помощью одноразового кода из WhatsApp или электронной почты — без пароля.', 'waloops-otp-login' )
				: __( 'Получите одноразовый код в WhatsApp или по электронной почте — пароль не нужен.', 'waloops-otp-login' );
		} elseif ( isset( $methods['email'] ) ) {
			$default_title = $is_register
				? __( 'Регистрация по электронной почте', 'waloops-otp-login' )
				: __( 'Вход по электронной почте', 'waloops-otp-login' );

			$default_desc = $is_register
				? __( 'Введите адрес электронной почты, чтобы создать аккаунт — пароль не нужен.', 'waloops-otp-login' )
				: __( 'Введите адрес электронной почты, и мы отправим вам одноразовый код.', 'waloops-otp-login' );
		} else {
			$default_title = $is_register
				? __( 'Регистрация через WhatsApp', 'waloops-otp-login' )
				: __( 'Вход через WhatsApp', 'waloops-otp-login' );

			$default_desc = $is_register
				? __( 'Введите номер WhatsApp, чтобы создать аккаунт — пароль не нужен.', 'waloops-otp-login' )
				: __( 'Введите номер WhatsApp, и мы отправим вам одноразовый код.', 'waloops-otp-login' );
		}

		$title = apply_filters(
			'wa_otp_login_form_title',
			$default_title,
			$context
		);

		$description = apply_filters(
			'wa_otp_login_form_description',
			$default_desc,
			$context
		);

		ob_start();

		if ( file_exists( $template_path ) ) {
			include $template_path;
		}

		$html = ob_get_clean();

		do_action( 'wa_otp_login_after_render', $context, $html );

		if ( $echo ) {
			echo $html;
			return '';
		}

		return $html;
	}

	public static function header_icon( array $methods ) {
		if ( isset( $methods['phone'] ) && isset( $methods['email'] ) ) {
			$path = 'M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zM9 6c0-1.66 1.34-3 3-3s3 1.34 3 3v2H9V6z';
		} elseif ( isset( $methods['email'] ) ) {
			$path = 'M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z';
		} else {
			$path = 'M12 2C6.48 2 2 6.48 2 12c0 1.85.5 3.58 1.38 5.07L2 22l4.93-1.38C8.42 21.5 10.15 22 12 22c5.52 0 10-4.48 10-10S17.52 2 12 2z';
		}

		return '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="' . $path . '"/></svg>';
	}

	private static function render_logged_in_notice() {
		$user = wp_get_current_user();

		$redirect_to = isset( $_SERVER['REQUEST_URI'] )
			? $_SERVER['REQUEST_URI']
			: home_url( '/' );

		$logout_url = wp_logout_url( $redirect_to );

		$message = sprintf(
			__( 'Вы уже вошли как %s.', 'waloops-otp-login' ),
			'<strong>' . esc_html( $user->display_name ) . '</strong>'
		);

		return '<p class="wa-otp-logged-in-notice">'
			. wp_kses( $message, array( 'strong' => array() ) )
			. ' <a href="' . esc_url( $logout_url ) . '">'
			. esc_html__( 'Выйти', 'waloops-otp-login' )
			. '</a></p>';
	}

	private static function check_ajax_nonce() {
		check_ajax_referer( 'wa_otp_nonce', 'nonce' );
	}

	public static function ajax_send() {
		self::check_ajax_nonce();

		$phone = isset( $_POST['phone'] )
			? sanitize_text_field( wp_unslash( $_POST['phone'] ) )
			: '';

		$phone = preg_replace( '/[^0-9]/', '', $phone );

		if ( strlen( $phone ) < 8 ) {
			wp_send_json_error(
				array(
					'message' => __( 'Введите корректный номер WhatsApp с кодом страны.', 'waloops-otp-login' ),
				)
			);
		}

		$result = WA_OTP_Api_Client::send_otp( $phone );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() )
			);
		}

		if ( empty( $result['success'] ) ) {
			wp_send_json_error(
				array(
					'message' => $result['error'] ?? __( 'Не удалось отправить код. Пожалуйста, попробуйте ещё раз.', 'waloops-otp-login' ),
				)
			);
		}

		wp_send_json_success(
			array( 'expires_in' => $result['expires_in'] ?? 300 )
		);
	}

	public static function ajax_verify() {
		self::check_ajax_nonce();

		$phone = isset( $_POST['phone'] )
			? preg_replace( '/[^0-9]/', '', sanitize_text_field( wp_unslash( $_POST['phone'] ) ) )
			: '';

		$code = isset( $_POST['code'] )
			? sanitize_text_field( wp_unslash( $_POST['code'] ) )
			: '';

		if ( ! $phone || ! $code ) {
			wp_send_json_error(
				array(
					'message' => __( 'Укажите номер телефона и код подтверждения.', 'waloops-otp-login' ),
				)
			);
		}

		$context = isset( $_POST['context'] ) && 'register' === $_POST['context']
			? 'register'
			: 'login';

		$submitted_fields = isset( $_POST['fields'] ) && is_array( $_POST['fields'] )
			? wp_unslash( $_POST['fields'] )
			: array();

		$field_values = array();

		foreach ( WA_OTP_Form_Fields::get_enabled_fields( $context ) as $field_key => $field ) {
			$value = isset( $submitted_fields[ $field_key ] )
				? WA_OTP_Form_Fields::sanitize_value( $field_key, $submitted_fields[ $field_key ] )
				: '';

			if ( ! empty( $field['required'] ) && '' === $value ) {
				wp_send_json_error(
					array(
						'message' => sprintf(
							__( 'Поле «%s» обязательно для заполнения.', 'waloops-otp-login' ),
							$field['label']
						),
					)
				);
			}

			if ( '' !== $value ) {
				$field_values[ $field_key ] = $value;
			}
		}

		$result = WA_OTP_Api_Client::verify_otp( $phone, $code );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error(
				array( 'message' => $result->get_error_message() )
			);
		}

		if ( empty( $result['verified'] ) ) {
			wp_send_json_error(
				array(
					'message' => $result['error'] ?? __( 'Неверный код или срок его действия истёк.', 'waloops-otp-login' ),
				)
			);
		}

		$user = WA_OTP_User::find_or_create( $phone, true, $field_values );

		if ( is_wp_error( $user ) ) {
			wp_send_json_error(
				array( 'message' => $user->get_error_message() )
			);
		}

		WA_OTP_User::log_in( $user );

		do_action( 'wa_otp_login_verified', $user );

		wp_send_json_success(
			array(
				'redirect' => apply_filters(
					'wa_otp_login_redirect',
					wa_otp_login_default_redirect(),
					$user
				),
			)
		);
	}
}

WA_OTP_Auth::init();
