/* global jQuery, WA_OTP_ADMIN */
( function ( $ ) {
	'use strict';

	$( function () {
		$( '#wa-otp-connect-number-btn' ).on( 'click', function () {
			var $btn = $( this );
			var $status = $( '#wa-otp-connect-status' );
			var accessToken = $( '#wa-otp-access-token' ).val();
			var phoneId = $( '#wa-otp-phone-id' ).val();
			var wabaId = $( '#wa-otp-waba-id' ).val();

			if ( ! accessToken || ! phoneId ) {
				$status.text( WA_OTP_ADMIN.i18n.creds_required );
				return;
			}

			$btn.prop( 'disabled', true );
			$status.text( 'Verifying with Meta…' );

			$.post( WA_OTP_ADMIN.ajax_url, {
				action: 'wa_otp_admin_connect_number',
				nonce: WA_OTP_ADMIN.nonce,
				access_token: accessToken,
				whatsapp_number_id: phoneId,
				waba_id: wabaId,
				preferred_sender: 'own',
			} ).done( function ( json ) {
				$btn.prop( 'disabled', false );
				if ( json && json.success ) {
					$status.text( 'Connected: ' + ( json.data.display_phone_number || '' ) );
				} else {
					$status.text( ( json && json.data && json.data.message ) || WA_OTP_ADMIN.i18n.verify_failed );
				}
			} ).fail( function () {
				$btn.prop( 'disabled', false );
				$status.text( WA_OTP_ADMIN.i18n.network_error );
			} );
		} );

		$( '#wa-otp-quick-signup-btn' ).on( 'click', function () {
			var $btn = $( this );
			var $status = $( '#wa-otp-quick-signup-status' );
			var email = $.trim( $( '#wa-otp-quick-email' ).val() );
			var country = $( '#wa-otp-quick-country' ).val() || '';
			var phone = $( '#wa-otp-quick-phone' ).val().replace( /[^0-9]/g, '' );

			if ( ! email ) {
				$status.text( WA_OTP_ADMIN.i18n.email_required );
				return;
			}
			if ( phone.length < 8 ) {
				$status.text( WA_OTP_ADMIN.i18n.invalid_phone );
				return;
			}

			$btn.prop( 'disabled', true );
			$status.text( 'Creating your free account…' );

			$.post( WA_OTP_ADMIN.ajax_url, {
				action: 'wa_otp_admin_quick_signup',
				nonce: WA_OTP_ADMIN.nonce,
				email: email,
				phone: country + phone,
				whatsapp_consent: $( '#wa-otp-quick-consent' ).is( ':checked' ) ? 1 : 0,
			} ).done( function ( json ) {
				if ( json && json.success ) {
					$status.text( 'Your API key is ready — check your email for your account password. Reloading…' );
					window.location.reload();
				} else {
					$btn.prop( 'disabled', false );
					$status.text( ( json && json.data && json.data.message ) || WA_OTP_ADMIN.i18n.signup_failed );
				}
			} ).fail( function () {
				$btn.prop( 'disabled', false );
				$status.text( WA_OTP_ADMIN.i18n.network_error );
			} );
		} );

		$( '#wa-otp-use-platform-btn' ).on( 'click', function () {
			var $btn = $( this );
			var $status = $( '#wa-otp-connect-status' );
			$btn.prop( 'disabled', true );

			$.post( WA_OTP_ADMIN.ajax_url, {
				action: 'wa_otp_admin_connect_number',
				nonce: WA_OTP_ADMIN.nonce,
				preferred_sender: 'platform',
			} ).done( function ( json ) {
				$btn.prop( 'disabled', false );
				$status.text( json && json.success ? WA_OTP_ADMIN.i18n.switched_shared : ( ( json && json.data && json.data.message ) || WA_OTP_ADMIN.i18n.switch_failed ) );
			} ).fail( function () {
				$btn.prop( 'disabled', false );
				$status.text( WA_OTP_ADMIN.i18n.network_error );
			} );
		} );
	} );
} )( jQuery );
