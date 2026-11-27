/* global WA_OTP */
/**
 * Behavior for the compact ".wa-otp-field" widget embedded inside a
 * third-party form (Contact Form 7, WPForms, …). Mirrors otp-frontend.js's
 * send/verify round trip, but on success it never redirects — it fills the
 * widget's own hidden phone/token inputs and dispatches a "wa-otp:verified"
 * CustomEvent so the hosting integration can sync its own visible field.
 * Kept as a separate script (rather than extending otp-frontend.js) because
 * the two have different post-verify outcomes and target different
 * container classes, so there's no risk of the two init loops colliding.
 */
( function () {
	'use strict';

	function onReady( fn ) {
		if ( document.readyState !== 'loading' ) {
			fn();
		} else {
			document.addEventListener( 'DOMContentLoaded', fn );
		}
	}

	// With atsubmit, part of the widget lives in a second box by the submit
	// button (widget._waOtpEnd); look in both.
	function widgetParts( widget ) {
		return widget._waOtpEnd ? [ widget, widget._waOtpEnd ] : [ widget ];
	}

	function setStatus( widget, message, isError ) {
		var parts = widgetParts( widget );
		var status = null;
		for ( var p = 0; p < parts.length && ! status; p++ ) {
			status = parts[ p ].querySelector( '.wa-otp-status' );
		}
		if ( ! status ) {
			return;
		}
		status.textContent = message || '';
		status.classList.toggle( 'wa-otp-status--error', !! isError );
	}

	function showStep( widget, stepName ) {
		var parts = widgetParts( widget );
		for ( var p = 0; p < parts.length; p++ ) {
			var steps = parts[ p ].querySelectorAll( '[data-step]' );
			for ( var i = 0; i < steps.length; i++ ) {
				steps[ i ].hidden = steps[ i ].getAttribute( 'data-step' ) !== stepName;
			}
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

	// Same map and rationale as applyTimezoneCountryGuess() in
	// otp-frontend.js (kept as a separate copy since this file loads and
	// runs standalone in some form builders) — see that file for the full
	// comment on why timezone beats a browser-locale guess.
	var TIMEZONE_COUNTRY_MAP = {
		'Asia/Kolkata': 'IN', 'Asia/Calcutta': 'IN',
		'Asia/Karachi': 'PK', 'Asia/Dhaka': 'BD', 'Asia/Colombo': 'LK', 'Asia/Kathmandu': 'NP',
		'Asia/Dubai': 'AE', 'Asia/Riyadh': 'SA', 'Asia/Qatar': 'QA', 'Asia/Kuwait': 'KW', 'Asia/Bahrain': 'BH',
		'Asia/Amman': 'JO', 'Asia/Beirut': 'LB', 'Asia/Baghdad': 'IQ', 'Asia/Tehran': 'IR', 'Asia/Jerusalem': 'IL',
		'Asia/Singapore': 'SG', 'Asia/Kuala_Lumpur': 'MY', 'Asia/Jakarta': 'ID', 'Asia/Bangkok': 'TH',
		'Asia/Ho_Chi_Minh': 'VN', 'Asia/Manila': 'PH', 'Asia/Hong_Kong': 'HK', 'Asia/Taipei': 'TW',
		'Asia/Shanghai': 'CN', 'Asia/Tokyo': 'JP', 'Asia/Seoul': 'KR', 'Asia/Istanbul': 'TR',
		'Europe/London': 'GB', 'Europe/Dublin': 'IE', 'Europe/Paris': 'FR', 'Europe/Berlin': 'DE',
		'Europe/Madrid': 'ES', 'Europe/Rome': 'IT', 'Europe/Amsterdam': 'NL', 'Europe/Brussels': 'BE',
		'Europe/Lisbon': 'PT', 'Europe/Zurich': 'CH', 'Europe/Vienna': 'AT', 'Europe/Warsaw': 'PL',
		'Europe/Athens': 'GR', 'Europe/Bucharest': 'RO', 'Europe/Moscow': 'RU', 'Europe/Stockholm': 'SE',
		'Europe/Oslo': 'NO', 'Europe/Copenhagen': 'DK', 'Europe/Helsinki': 'FI', 'Europe/Kiev': 'UA', 'Europe/Kyiv': 'UA',
		'Africa/Johannesburg': 'ZA', 'Africa/Lagos': 'NG', 'Africa/Nairobi': 'KE', 'Africa/Cairo': 'EG',
		'Africa/Casablanca': 'MA', 'Africa/Accra': 'GH', 'Africa/Algiers': 'DZ', 'Africa/Tunis': 'TN',
		'America/New_York': 'US', 'America/Chicago': 'US', 'America/Denver': 'US', 'America/Los_Angeles': 'US',
		'America/Anchorage': 'US', 'America/Phoenix': 'US', 'Pacific/Honolulu': 'US',
		'America/Toronto': 'CA', 'America/Vancouver': 'CA', 'America/Edmonton': 'CA', 'America/Winnipeg': 'CA',
		'America/Mexico_City': 'MX', 'America/Sao_Paulo': 'BR', 'America/Bogota': 'CO', 'America/Argentina/Buenos_Aires': 'AR',
		'America/Santiago': 'CL', 'America/Lima': 'PE',
		'Australia/Sydney': 'AU', 'Australia/Melbourne': 'AU', 'Australia/Brisbane': 'AU', 'Australia/Perth': 'AU',
		'Pacific/Auckland': 'NZ'
	};

	/**
	 * Best-effort default dial code from the visitor's own browser timezone
	 * — no permission prompt, no external service. Only runs when
	 * WA_OTP.phone_country_source isn't 'header' (the server already had a
	 * real per-visitor geo signal in that case). See
	 * wa_otp_login_detect_visitor_country_result() in
	 * class-wa-otp-country-codes.php.
	 */
	function applyTimezoneCountryGuess( select ) {
		if ( ! select || ( window.WA_OTP && 'header' === WA_OTP.phone_country_source ) ) {
			return;
		}
		try {
			var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
			var iso = tz && TIMEZONE_COUNTRY_MAP[ tz ];
			if ( ! iso ) {
				return;
			}
			var option = select.querySelector( 'option[data-iso="' + iso + '"]' );
			if ( option && select.value !== option.value ) {
				select.value = option.value;
			}
		} catch ( e ) {
			// Timezone detection is a convenience only — leave the server-resolved default on failure.
		}
	}

	function fullPhone( countrySelect, phoneInput ) {
		var national = ( phoneInput.value || '' ).replace( /[^0-9]/g, '' );
		var dialCode = countrySelect ? countrySelect.value : '';
		return dialCode + national;
	}

	function startResendCooldown( widget, seconds ) {
		var parts = widgetParts( widget );
		var resendBtn = null;
		for ( var p = 0; p < parts.length && ! resendBtn; p++ ) {
			resendBtn = parts[ p ].querySelector( '.wa-otp-resend-btn' );
		}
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

	function initWidget( widget ) {
		var phoneInput = widget.querySelector( '.wa-otp-phone' );
		var codeInput = widget.querySelector( '.wa-otp-code' );
		var countrySelect = widget.querySelector( '.wa-otp-country-code' );
		var sendBtn = widget.querySelector( '.wa-otp-send-btn' );
		var verifyBtn = widget.querySelector( '.wa-otp-verify-btn' );
		var resendBtn = widget.querySelector( '.wa-otp-resend-btn' );
		var changeBtn = widget.querySelector( '.wa-otp-field__change-btn' );
		var verifiedNumberEl = widget.querySelector( '.wa-otp-field__verified-number' );
		var phoneHidden = widget.querySelector( '.wa-otp-field__phone-input' );
		var tokenHidden = widget.querySelector( '.wa-otp-field__token-input' );
		// data-mode="email" (CF7 [wa_otp_email_verify]): the code goes out by
		// email and the "phone" input holds an email address instead.
		var isEmail = 'email' === widget.getAttribute( 'data-mode' );
		function identity() {
			return isEmail ? ( phoneInput.value || '' ).trim().toLowerCase() : fullPhone( countrySelect, phoneInput );
		}

		// When the integration set an explicit country (e.g. CF7
		// [wa_otp_verify country:SG]), don't second-guess it from the timezone.
		if ( ! widget.getAttribute( 'data-country-locked' ) ) {
			applyTimezoneCountryGuess( countrySelect );
		}

		// Auto-submit: with [wa_otp_verify ... autosubmit] the whole host form
		// submits itself the moment the number is verified, so there is a
		// single flow (number → Send Code → code → Verify → it sends) and no
		// separate submit button to click.
		// At-submit: with [wa_otp_verify ... atsubmit] the number field stays
		// where the tag sits, but the Send / code / Verify part moves down to
		// the form's submit button and replaces it; verifying sends the form.
		var atSubmit = '1' === widget.getAttribute( 'data-atsubmit' );
		var autoSubmit = atSubmit || '1' === widget.getAttribute( 'data-autosubmit' );
		var hostForm = autoSubmit ? widget.closest( 'form' ) : null;

		function hostSubmitButtons() {
			var out = [];
			if ( ! hostForm ) {
				return out;
			}
			var els = hostForm.querySelectorAll( '.wpcf7-submit, button[type="submit"], input[type="submit"]' );
			for ( var i = 0; i < els.length; i++ ) {
				if ( ! widget.contains( els[ i ] ) ) {
					out.push( els[ i ] );
				}
			}
			return out;
		}

		function setHostSubmitHidden( hidden ) {
			var btns = hostSubmitButtons();
			for ( var i = 0; i < btns.length; i++ ) {
				btns[ i ].style.display = hidden ? 'none' : '';
			}
		}

		if ( autoSubmit && hostForm ) {
			setHostSubmitHidden( true );
			// If the form can't actually send (other required fields empty,
			// spam check, mail failure), bring the button back so the visitor
			// can fix things and submit by hand.
			var reshowSubmit = function () {
				setHostSubmitHidden( false );
				setStatus( widget, '', false );
			};
			hostForm.addEventListener( 'wpcf7invalid', reshowSubmit );
			hostForm.addEventListener( 'wpcf7spam', reshowSubmit );
			hostForm.addEventListener( 'wpcf7mailfailed', reshowSubmit );
			// The mail went out — CF7 shows its own "thank you" line, so drop
			// our "submitting…" status instead of leaving it on screen.
			hostForm.addEventListener( 'wpcf7mailsent', function () {
				setStatus( widget, '', false );
			} );
		}

		if ( atSubmit && hostForm ) {
			// Move Send, the code step, the verified line and the status into
			// a box where the submit button is; the number row stays put and
			// stays visible throughout.
			var endWrap = document.createElement( 'div' );
			endWrap.className = 'wa-otp-field wa-otp-field--end';
			var sendStep = document.createElement( 'div' );
			sendStep.className = 'wa-otp-step';
			sendStep.setAttribute( 'data-step', 'phone' );
			sendStep.appendChild( sendBtn );
			endWrap.appendChild( sendStep );
			var phoneStep = widget.querySelector( '[data-step="phone"]' );
			if ( phoneStep ) {
				phoneStep.removeAttribute( 'data-step' );
			}
			var moved = [ '[data-step="code"]', '[data-step="verified"]', '.wa-otp-status' ];
			for ( var m = 0; m < moved.length; m++ ) {
				var el = widget.querySelector( moved[ m ] );
				if ( el ) {
					endWrap.appendChild( el );
				}
			}
			var submitBtn = hostSubmitButtons()[ 0 ];
			if ( submitBtn ) {
				submitBtn.parentNode.insertBefore( endWrap, submitBtn );
			} else {
				hostForm.appendChild( endWrap );
			}
			widget._waOtpEnd = endWrap;
		}

		function doSend() {
			var phone = identity();
			if ( isEmail ? ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( phone ) : phone.length < 8 ) {
				setStatus( widget, isEmail ? WA_OTP.i18n.invalid_email : WA_OTP.i18n.invalid_phone, true );
				if ( phoneInput ) {
					phoneInput.focus();
				}
				return;
			}
			setStatus( widget, WA_OTP.i18n.sending, false );
			sendBtn.disabled = true;

			var sendAction = isEmail ? 'wa_otp_email_send' : 'wa_otp_send';
			var sendData = isEmail ? { email: phone, purpose: 'field' } : { phone: phone };
			postAjax( sendAction, sendData, function ( err, json ) {
				sendBtn.disabled = false;
				if ( err || ! json || ! json.success ) {
					setStatus( widget, ( json && json.data && json.data.message ) || WA_OTP.i18n.generic_error, true );
					return;
				}
				setStatus( widget, isEmail ? WA_OTP.i18n.sent_email : WA_OTP.i18n.sent, false );
				showStep( widget, 'code' );
				startResendCooldown( widget, 30 );
				if ( codeInput ) {
					codeInput.focus();
				}
			} );
		}

		function doVerify() {
			var phone = identity();
			var code = ( codeInput.value || '' ).trim();
			if ( ! code ) {
				return;
			}
			setStatus( widget, WA_OTP.i18n.verifying, false );
			verifyBtn.disabled = true;

			var verifyAction = isEmail ? 'wa_otp_email_field_verify' : 'wa_otp_field_verify';
			var verifyData = isEmail ? { email: phone, code: code } : { phone: phone, code: code };
			postAjax( verifyAction, verifyData, function ( err, json ) {
				verifyBtn.disabled = false;
				if ( err || ! json || ! json.success ) {
					setStatus( widget, ( json && json.data && json.data.message ) || WA_OTP.i18n.generic_error, true );
					return;
				}
				setStatus( widget, '', false );
				var verified = isEmail ? json.data.email : json.data.phone;
				phoneHidden.value = verified;
				tokenHidden.value = json.data.token;
				if ( verifiedNumberEl ) {
					verifiedNumberEl.textContent = verified;
				}
				showStep( widget, 'verified' );
				widget.dispatchEvent( new CustomEvent( 'wa-otp:verified', {
					bubbles: true,
					detail: isEmail ? { email: verified, token: json.data.token } : { phone: verified, token: json.data.token },
				} ) );

				if ( autoSubmit && hostForm ) {
					setStatus( widget, ( WA_OTP.i18n && WA_OTP.i18n.submitting ) || '', false );
					setTimeout( function () {
						if ( 'function' === typeof hostForm.requestSubmit ) {
							hostForm.requestSubmit();
						} else {
							var btns = hostSubmitButtons();
							if ( btns[ 0 ] ) {
								btns[ 0 ].style.display = '';
								btns[ 0 ].click();
							}
						}
					}, 500 );
				}
			} );
		}

		function doChange() {
			phoneHidden.value = '';
			tokenHidden.value = '';
			if ( codeInput ) {
				codeInput.value = '';
			}
			setStatus( widget, '', false );
			showStep( widget, 'phone' );
			if ( atSubmit ) {
				setHostSubmitHidden( true );
			}
			widget.dispatchEvent( new CustomEvent( 'wa-otp:unverified', { bubbles: true } ) );
		}

		// At-submit: the number input stays visible, so editing it after a
		// code went out (or after verifying) starts over — the token must
		// always match the number that is submitted.
		if ( atSubmit && phoneInput ) {
			var restartOnEdit = function () {
				var codeStep = codeInput ? codeInput.closest( '[data-step]' ) : null;
				if ( tokenHidden.value || ( codeStep && ! codeStep.hidden ) ) {
					doChange();
				}
			};
			phoneInput.addEventListener( 'input', restartOnEdit );
			if ( countrySelect ) {
				countrySelect.addEventListener( 'change', restartOnEdit );
			}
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
			changeBtn.addEventListener( 'click', function () {
				doChange();
				if ( atSubmit && phoneInput ) {
					phoneInput.focus();
				}
			} );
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

	onReady( function () {
		var widgets = document.querySelectorAll( '.wa-otp-field' );
		for ( var i = 0; i < widgets.length; i++ ) {
			initWidget( widgets[ i ] );
		}
	} );
} )();
