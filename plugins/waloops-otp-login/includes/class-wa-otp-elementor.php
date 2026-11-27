<?php
/**
 * Elementor integration: a "WhatsApp OTP Login" widget so the login/register
 * form can be dragged onto a page instead of remembering the
 * [wa_otp_login] shortcode. Only loaded when Elementor is active (see
 * waloops-otp-login.php's plugins_loaded check).
 *
 * The widget class is declared inside the 'elementor/widgets/register'
 * callback, not at file load: Elementor 4.x no longer has
 * \Elementor\Widget_Base loaded at plugins_loaded, and extending it there
 * was a fatal error that took the whole site down (1.6.3, fixed in 1.6.4).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wa_otp_login_register_elementor_widget( $widgets_manager ) {
	if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
		return;
	}
	if ( ! class_exists( 'WA_OTP_Elementor_Widget', false ) ) {
		wa_otp_login_define_elementor_widget();
	}
	$widgets_manager->register( new WA_OTP_Elementor_Widget() );
}

function wa_otp_login_define_elementor_widget() {
	class WA_OTP_Elementor_Widget extends \Elementor\Widget_Base {

		public function get_name() {
			return 'wa_otp_login';
		}

		public function get_title() {
			return __( 'WhatsApp OTP Login', 'waloops-otp-login' );
		}

		public function get_icon() {
			return 'eicon-lock-user';
		}

		public function get_categories() {
			return array( 'general' );
		}

		public function get_keywords() {
			return array( 'whatsapp', 'otp', 'login', 'register', 'waloops' );
		}

		protected function register_controls() {
			$this->start_controls_section(
				'wa_otp_section',
				array( 'label' => __( 'WhatsApp OTP Login', 'waloops-otp-login' ) )
			);

			$this->add_control(
				'context',
				array(
					'label'   => __( 'Mode', 'waloops-otp-login' ),
					'type'    => \Elementor\Controls_Manager::SELECT,
					'default' => 'login',
					'options' => array(
						'login'    => __( 'Login', 'waloops-otp-login' ),
						'register' => __( 'Register', 'waloops-otp-login' ),
					),
				)
			);

			$this->end_controls_section();
		}

		protected function render() {
			$settings = $this->get_settings_for_display();
			$context  = ! empty( $settings['context'] ) && 'register' === $settings['context'] ? 'register' : 'login';

			echo WA_OTP_Auth::render( false, $context ); // phpcs:ignore WordPress.Security.EscapeOutput -- render() output is already escaped at the point of interpolation.
		}
	}
}

if ( did_action( 'elementor/widgets/register' ) ) {
	// Elementor's widgets manager already finished registering widgets by
	// the time this file loaded (e.g. a very late plugins_loaded priority
	// on this particular install) — register directly rather than hooking
	// an event that has already fired.
	wa_otp_login_register_elementor_widget( \Elementor\Plugin::instance()->widgets_manager );
} else {
	add_action( 'elementor/widgets/register', 'wa_otp_login_register_elementor_widget' );
}
