<?php
/**
 * WPBakery Page Builder integration: maps the existing [wa_otp_login]
 * shortcode (already registered by WA_OTP_Auth) as a WPBakery element, so
 * it can be dragged onto a page instead of remembering the shortcode. Only
 * loaded when WPBakery is active (see waloops-otp-login.php's
 * plugins_loaded check).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function wa_otp_login_map_vc_element() {
	vc_map( array(
		'name'        => __( 'WhatsApp OTP Login', 'waloops-otp-login' ),
		'base'        => 'wa_otp_login',
		'description' => __( 'WhatsApp OTP login/registration form.', 'waloops-otp-login' ),
		'category'    => __( 'Content', 'waloops-otp-login' ),
		'params'      => array(
			array(
				'type'        => 'dropdown',
				'heading'     => __( 'Mode', 'waloops-otp-login' ),
				'param_name'  => 'context',
				'value'       => array(
					__( 'Login', 'waloops-otp-login' )    => 'login',
					__( 'Register', 'waloops-otp-login' ) => 'register',
				),
				'std'         => 'login',
			),
		),
	) );
}

if ( did_action( 'vc_after_init' ) ) {
	// WPBakery already finished mapping elements by the time this file
	// loaded (e.g. a very late plugins_loaded priority on this particular
	// install) — map directly rather than hooking an event that has
	// already fired.
	wa_otp_login_map_vc_element();
} else {
	add_action( 'vc_after_init', 'wa_otp_login_map_vc_element' );
}
