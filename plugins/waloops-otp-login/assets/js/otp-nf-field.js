/* global WA_OTP, nfRadio, jQuery */
/**
 * Ninja Forms integration glue. Unlike CF7/WPForms/Gravity Forms/Formidable
 * (plain server-rendered HTML forms), Ninja Forms renders every field
 * client-side via a Backbone/Underscore template and submits an AJAX
 * payload built purely from its own field models — a plain extra <input>
 * elsewhere in the DOM would never reach the server. So this field's
 * template (templates/ninja-forms/wa_otp_verify.html) has exactly one
 * NF-tracked input (#nf-field-<id>), and once verified we pack
 * "phone|token" into that single input and fire a jQuery change event,
 * which is Ninja Forms' own documented way of pushing a programmatic value
 * into its Backbone model. class-wa-otp-ninja-forms.php's
 * ninja_forms_submit_data handler splits that string back apart server-side.
 *
 * This integration is best-effort: Ninja Forms' own developer docs are
 * thin/self-admittedly outdated on some of these internals, unlike the
 * other four builders' well-documented APIs.
 */
( function ( $ ) {
	'use strict';

	if ( typeof jQuery === 'undefined' ) {
		return;
	}

	function setStatus( widget, message, isError ) {
		var status = widget.querySelector( '.wa-otp-status' );
		if ( ! status ) {
			return;
		}
		status.textContent = message || '';
		status.classList.toggle( 'wa-otp-status--error', !! isError );
	}

	function showStep( widget, stepName ) {
		var steps = widget.querySelectorAll( '[data-step]' );
		for ( var i = 0; i < steps.length; i++ ) {
			steps[ i ].hidden = steps[ i ].getAttribute( 'data-step' ) !== stepName;
		}
	}

	function postAjax( action, data, callback ) {
		var body = new URLSearchParams( Object.assign( { action: action, nonce: WA_OTP.nonce }, data ) );
		fetch( WA_OTP.ajax_url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString(),
		} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( json ) { callback( null, json ); } )
			.catch( function ( err ) { callback( err, null ); } );
	}

	function startResendCooldown( widget, seconds ) {
		var resendBtn = widget.querySelector( '.wa-otp-resend-btn' );
		if ( ! resendBtn ) {
			return;
		}
		var remaining = seconds;
		resendBtn.disabled = true;
		var original = resendBtn.textContent;
		var tick = function () {
			if ( remaining <= 0 ) {
				resendBtn.disabled = false;
				resendBtn.textContent = original;
				return;
			}
			resendBtn.textContent = WA_OTP.i18n.resend_wait.replace( '%d', remaining );
			remaining--;
			setTimeout( tick, 1000 );
		};
		tick();
	}

	// The .html template ships English defaults; swap in the translated
	// strings from WA_OTP.i18n (see class-wa-otp-auth.php).
	function applyLabels( widget ) {
		var i18n = ( window.WA_OTP && WA_OTP.i18n ) || {};
		var map = [
			[ '.wa-otp-phone', 'placeholder', 'nf_phone_placeholder' ],
			[ '.wa-otp-send-btn', 'textContent', 'nf_send_code' ],
			[ '.wa-otp-code', 'placeholder', 'nf_enter_code' ],
			[ '.wa-otp-verify-btn', 'textContent', 'nf_verify' ],
			[ '.wa-otp-resend-btn', 'textContent', 'nf_resend' ],
			[ '.wa-otp-field__change-btn', 'textContent', 'nf_change_number' ],
		];
		for ( var i = 0; i < map.length; i++ ) {
			var el = widget.querySelector( map[ i ][ 0 ] );
			if ( el && i18n[ map[ i ][ 2 ] ] ) {
				el[ map[ i ][ 1 ] ] = i18n[ map[ i ][ 2 ] ];
			}
		}
	}

	function initWidget( widgetEl ) {
		if ( ! widgetEl || widgetEl.getAttribute( 'data-wa-otp-nf-bound' ) ) {
			return; // Guards against double-binding if render:view fires more than once for the same field.
		}
		widgetEl.setAttribute( 'data-wa-otp-nf-bound', '1' );
		applyLabels( widgetEl );

		var phoneInput = widgetEl.querySelector( '.wa-otp-phone' );
		var codeInput = widgetEl.querySelector( '.wa-otp-code' );
		var sendBtn = widgetEl.querySelector( '.wa-otp-send-btn' );
		var verifyBtn = widgetEl.querySelector( '.wa-otp-verify-btn' );
		var resendBtn = widgetEl.querySelector( '.wa-otp-resend-btn' );
		var changeBtn = widgetEl.querySelector( '.wa-otp-field__change-btn' );
		var verifiedNumberEl = widgetEl.querySelector( '.wa-otp-field__verified-number' );
		var combinedInput = widgetEl.querySelector( '.wa-otp-field-nf__combined-input' );

		function doSend() {
			var phone = ( phoneInput.value || '' ).replace( /[^0-9+]/g, '' ).replace( '+', '' );
			if ( phone.length < 8 ) {
				setStatus( widgetEl, WA_OTP.i18n.invalid_phone, true );
				return;
			}
			setStatus( widgetEl, WA_OTP.i18n.sending, false );
			sendBtn.disabled = true;

			postAjax( 'wa_otp_send', { phone: phone }, function ( err, json ) {
				sendBtn.disabled = false;
				if ( err || ! json || ! json.success ) {
					setStatus( widgetEl, ( json && json.data && json.data.message ) || WA_OTP.i18n.generic_error, true );
					return;
				}
				setStatus( widgetEl, WA_OTP.i18n.sent, false );
				showStep( widgetEl, 'code' );
				startResendCooldown( widgetEl, 30 );
				if ( codeInput ) {
					codeInput.focus();
				}
			} );
		}

		function doVerify() {
			var phone = ( phoneInput.value || '' ).replace( /[^0-9+]/g, '' ).replace( '+', '' );
			var code = ( codeInput.value || '' ).trim();
			if ( ! code ) {
				return;
			}
			setStatus( widgetEl, WA_OTP.i18n.verifying, false );
			verifyBtn.disabled = true;

			postAjax( 'wa_otp_field_verify', { phone: phone, code: code }, function ( err, json ) {
				verifyBtn.disabled = false;
				if ( err || ! json || ! json.success ) {
					setStatus( widgetEl, ( json && json.data && json.data.message ) || WA_OTP.i18n.generic_error, true );
					return;
				}
				setStatus( widgetEl, '', false );
				if ( verifiedNumberEl ) {
					verifiedNumberEl.textContent = json.data.phone;
				}
				showStep( widgetEl, 'verified' );

				// The one part of this field Ninja Forms actually tracks —
				// .val() + a jQuery change event is NF's own documented way
				// to push a programmatic value into a field's Backbone model.
				if ( combinedInput ) {
					$( combinedInput ).val( json.data.phone + '|' + json.data.token ).trigger( 'change' );
				}
			} );
		}

		function doChange() {
			if ( combinedInput ) {
				$( combinedInput ).val( '' ).trigger( 'change' );
			}
			if ( codeInput ) {
				codeInput.value = '';
			}
			setStatus( widgetEl, '', false );
			showStep( widgetEl, 'phone' );
		}

		if ( sendBtn ) {
			sendBtn.addEventListener( 'click', doSend );
		}
		if ( verifyBtn ) {
			verifyBtn.addEventListener( 'click', doVerify );
		}
		if ( resendBtn ) {
			resendBtn.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				if ( ! resendBtn.disabled ) {
					doSend();
				}
			} );
		}
		if ( changeBtn ) {
			changeBtn.addEventListener( 'click', doChange );
		}
		if ( codeInput ) {
			codeInput.addEventListener( 'keydown', function ( e ) {
				if ( 'Enter' === e.key ) {
					e.preventDefault();
					doVerify();
				}
			} );
		}
	}

	if ( typeof nfRadio !== 'undefined' ) {
		nfRadio.channel( 'fields' ).on( 'render:view', function ( view ) {
			try {
				if ( ! view || ! view.model || 'wa_otp_verify' !== view.model.get( 'type' ) ) {
					return;
				}
				initWidget( view.el.querySelector( '.wa-otp-field-nf' ) || view.el );
			} catch ( e ) {
				// Best-effort integration — a Radio/API shape change in a future
				// Ninja Forms version shouldn't break the rest of the page.
			}
		} );
	}
} )( typeof jQuery !== 'undefined' ? jQuery : undefined );
