/* global WA_OTP */
/**
 * Shared front-end behavior for all three form styles (modern/minimal/card)
 * — they all use the same class names (wa-otp-phone, wa-otp-code,
 * wa-otp-send-btn, wa-otp-verify-btn, wa-otp-resend-btn, wa-otp-status,
 * [data-step]) plus optional [data-role="toggle"]/[data-role="body"] for
 * styles that start collapsed. Each login method (WhatsApp / email code) is
 * its own [data-method] panel holding its own [data-step]s; the wa-otp-email-*
 * classes belong to the email panel. Vanilla JS — no framework dependency needed
 * for this small amount of interaction, kept dependency-free on purpose.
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

	function setStatus( form, message, isError ) {
		var status = form.querySelector( '.wa-otp-status' );
		if ( ! status ) {
			return;
		}
		status.textContent = message || '';
		status.classList.toggle( 'wa-otp-status--error', !! isError );
	}

	// $scope is a [data-method] panel, so one method's steps never hide another's.
	function showStep( scope, stepName ) {
		var steps = scope.querySelectorAll( '[data-step]' );
		for ( var i = 0; i < steps.length; i++ ) {
			steps[ i ].hidden = steps[ i ].getAttribute( 'data-step' ) !== stepName;
		}
	}

	// A form shown on the WooCommerce checkout (classic or block) brings the
	// shopper back to the checkout after login instead of the default
	// redirect; the server only accepts a same-site URL (wp_validate_redirect).
	function addReturnUrl( form, payload ) {
		if ( form && form.closest( '.wa-otp-checkout' ) ) {
			payload.redirect_to = window.location.href;
		}
		return payload;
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

	// Representative IANA timezone -> ISO country for the major markets —
	// mirrors TIMEZONE_COUNTRY_MAP in WALoops Quick Checkout's
	// checkout-flow.js so both plugins guess the same way. Not exhaustive;
	// a timezone that isn't listed here simply leaves the server's own
	// default (see wa_otp_login_detect_visitor_country_result()) in place.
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
	 * (e.g. "Africa/Johannesburg" -> "ZA") — no permission prompt, no
	 * external service. Only runs when WA_OTP.phone_country_source isn't
	 * 'header': a real per-visitor geo header the server already resolved
	 * beats this heuristic, so it's left alone. The weak cases this exists
	 * to fix are 'base_country'/'site_locale' (no real per-visitor signal,
	 * server fell back to a site-wide guess) and 'default'. Mirrors
	 * applyTimezoneCountryGuess() in WALoops Quick Checkout's
	 * checkout-flow.js.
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

	/**
	 * WhatsApp OTP is the primary login/register option once this plugin is
	 * active, so the site's own username/password fields (rendered by
	 * WordPress core or WooCommerce, not by this plugin) are tucked behind a
	 * small "log in with username & password instead" link rather than
	 * shown side by side. Only runs when recognizable native field IDs are
	 * actually found in the same <form> — a bare shortcode on a page with no
	 * such form (or a login form some other plugin has fully replaced) just
	 * leaves the page alone. Skipped entirely when the "Username & password
	 * login" setting is off — then WhatsApp OTP is the only way in and the
	 * native fields stay hidden with no way back.
	 */
	function collapseNativeFields( otpForm, context ) {
		var nativeForm = otpForm.closest( 'form' );
		if ( ! nativeForm ) {
			return;
		}

		var isListeoRegister = nativeForm.classList.contains( 'listeo-registration-form' );
		var isListeoLogin    = nativeForm.id === 'login' && nativeForm.classList.contains( 'login' );

		// wp-login.php uses user_login/user_pass (login) and user_login/user_email
		// (register); WooCommerce's My Account forms use username/password
		// (login) and reg_email/reg_password (register) — both are checked
		// since either markup can be what's actually on the page.
		// Listeo's register form uses its own field ids (no #user_login, etc.).
		var idsByContext = {
			login: [ 'user_login', 'user_pass', 'username', 'password' ],
			register: [ 'user_login', 'user_email', 'reg_email', 'reg_password' ]
		};

		if ( isListeoRegister ) {
			idsByContext.register = [ 'username2', 'email', 'password1', 'first-name', 'last-name' ];
		}

		var wraps = [];
		( idsByContext[ context ] || [] ).forEach( function ( id ) {
			var field = nativeForm.querySelector( '#' + id );
			// .user-pass-wrap is checked first: WP 5.7+ wraps the password
			// field's <label> and its <input>+show/hide-button in separate
			// nested divs (<div class="user-pass-wrap"><label>…</label>
			// <div class="wp-pwd"><input>…</div></div>) — closest('p') finds
			// nothing there and closest('.form-row') doesn't apply either, so
			// without this the old fallback (field.parentElement) hid only
			// the inner wp-pwd div, leaving the "Password" label orphaned
			// above empty space and looking like a disabled/broken field.
			var wrap = field && ( field.closest( '.user-pass-wrap' ) || field.closest( 'p' ) || field.closest( '.form-row' ) || field.parentElement );
			if ( wrap && wraps.indexOf( wrap ) === -1 ) {
				wraps.push( wrap );
			}
		} );
		if ( ! wraps.length && ! isListeoLogin ) {
			return; // No recognizable native fields on this page — nothing to collapse.
		}

		var forgetMeNot = nativeForm.querySelectorAll( '.forgetmenot' );
		for ( var i = 0; i < forgetMeNot.length; i++ ) {
			wraps.push( forgetMeNot[ i ] );
		}

		var submitBtn = nativeForm.querySelector( '#wp-submit, button[name="login"], input[name="login"], button[name="register"]' );
		var submitWrap = submitBtn && ( submitBtn.closest( 'p' ) || submitBtn.closest( 'div' ) );
		if ( submitWrap && wraps.indexOf( submitWrap ) === -1 ) {
			wraps.push( submitWrap );
		}

		// Listeo forms: also hide the submit input directly (it is not
		// wrapped in a <p> or identifiable <div> that can be used as the
		// wrap target without hiding unrelated siblings).
		if ( isListeoRegister ) {
			var listeoSubmit = nativeForm.querySelector( 'input[type="submit"][name="register"]' );
			if ( listeoSubmit && wraps.indexOf( listeoSubmit ) === -1 ) {
				wraps.push( listeoSubmit );
			}
		}
		if ( isListeoLogin ) {
			var listeoLoginSubmit = nativeForm.querySelector( 'input[type="submit"][name="login"]' );
			if ( listeoLoginSubmit && wraps.indexOf( listeoLoginSubmit ) === -1 ) {
				wraps.push( listeoLoginSubmit );
			}
		}

		wraps.forEach( function ( el ) { el.hidden = true; } );

		if ( ! WA_OTP.allow_password_fallback ) {
			return; // WhatsApp OTP only — no link back to the native fields.
		}

		var labels = 'register' === context
			? { toNative: WA_OTP.i18n.use_password_register, toOtp: WA_OTP.i18n.use_otp_register }
			: { toNative: WA_OTP.i18n.use_password_login, toOtp: WA_OTP.i18n.use_otp_login };

		var toggle = document.createElement( 'button' );
		toggle.type = 'button';
		toggle.className = 'wa-otp-native-toggle-btn';
		toggle.textContent = labels.toNative;

		var showingNative = false;
		toggle.addEventListener( 'click', function () {
			showingNative = ! showingNative;
			wraps.forEach( function ( el ) { el.hidden = ! showingNative; } );
			otpForm.hidden = showingNative;
			toggle.textContent = showingNative ? labels.toOtp : labels.toNative;
		} );

		otpForm.insertAdjacentElement( 'afterend', toggle );
	}

	function fullPhone( countrySelect, phoneInput ) {
		var national = ( phoneInput.value || '' ).replace( /[^0-9]/g, '' );
		var dialCode = countrySelect ? countrySelect.value : '';
		return dialCode + national;
	}

	function startResendCooldown( resendBtn, seconds ) {
		if ( ! resendBtn ) {
			return;
		}
		// The button's own label is remembered once and any earlier countdown
		// is cancelled, so starting a new cooldown while one is still running
		// (e.g. "Use a different email" then Send again) can't stack timers or
		// capture a "You can resend in N s" label as the original text.
		if ( undefined === resendBtn.waOtpLabel ) {
			resendBtn.waOtpLabel = resendBtn.textContent;
		}
		clearTimeout( resendBtn.waOtpTimer );
		var remaining = seconds;
		resendBtn.disabled = true;
		var tick = function () {
			if ( remaining <= 0 ) {
				resendBtn.disabled = false;
				resendBtn.textContent = resendBtn.waOtpLabel;
				return;
			}
			resendBtn.textContent = WA_OTP.i18n.resend_wait.replace( '%d', remaining );
			remaining--;
			resendBtn.waOtpTimer = setTimeout( tick, 1000 );
		};
		tick();
	}

	function initForm( form ) {
		var toggle = form.querySelector( '[data-role="toggle"]' );
		var body = form.querySelector( '[data-role="body"]' );
		if ( toggle && body ) {
			toggle.addEventListener( 'click', function ( e ) {
				e.preventDefault();
				body.hidden = ! body.hidden;
			} );
		}

		var phonePanel = form.querySelector( '[data-method="phone"]' );
		var emailPanel = form.querySelector( '[data-method="email"]' );
		var context = form.getAttribute( 'data-context' ) || 'login';

		collapseNativeFields( form, context );

		// Method tabs — only present when both methods are on.
		var tabs = form.querySelectorAll( '.wa-otp-tab' );
		for ( var t = 0; t < tabs.length; t++ ) {
			tabs[ t ].addEventListener( 'click', function () {
				var target = this.getAttribute( 'data-target' );
				var panels = form.querySelectorAll( '[data-method]' );
				for ( var p = 0; p < panels.length; p++ ) {
					panels[ p ].hidden = panels[ p ].getAttribute( 'data-method' ) !== target;
				}
				for ( var k = 0; k < tabs.length; k++ ) {
					var active = tabs[ k ] === this;
					tabs[ k ].classList.toggle( 'is-active', active );
					tabs[ k ].setAttribute( 'aria-selected', active ? 'true' : 'false' );
				}
				setStatus( form, '', false );
			} );
		}

		function requiredFieldsMissing( scope ) {
			var required = scope.querySelectorAll( '.wa-otp-extra-field[required]' );
			for ( var i = 0; i < required.length; i++ ) {
				if ( ! ( required[ i ].value || '' ).trim() ) {
					return true;
				}
			}
			return false;
		}

		function collectExtraFields( scope ) {
			var extraFields = scope.querySelectorAll( '.wa-otp-extra-field' );
			var values = {};
			for ( var i = 0; i < extraFields.length; i++ ) {
				var key = extraFields[ i ].getAttribute( 'data-field-key' );
				if ( key ) {
					values[ key ] = extraFields[ i ].value || '';
				}
			}
			return values;
		}

		function addExtraFields( scope, payload ) {
			var extraFields = collectExtraFields( scope );
			for ( var fieldKey in extraFields ) {
				if ( Object.prototype.hasOwnProperty.call( extraFields, fieldKey ) ) {
					payload[ 'fields[' + fieldKey + ']' ] = extraFields[ fieldKey ];
				}
			}
			return payload;
		}

		function onEnter( input, fn ) {
			if ( input ) {
				input.addEventListener( 'keydown', function ( e ) {
					if ( 'Enter' === e.key ) {
						e.preventDefault();
						fn();
					}
				} );
			}
		}

		/* ---- WhatsApp OTP ---- */
		if ( phonePanel ) {
			var phoneInput = phonePanel.querySelector( '.wa-otp-phone' );
			var codeInput = phonePanel.querySelector( '.wa-otp-code' );
			var countrySelect = phonePanel.querySelector( '.wa-otp-country-code' );
			var sendBtn = phonePanel.querySelector( '.wa-otp-send-btn' );
			var verifyBtn = phonePanel.querySelector( '.wa-otp-verify-btn' );
			var resendBtn = phonePanel.querySelector( '.wa-otp-resend-btn' );

			applyTimezoneCountryGuess( countrySelect );

			var doSend = function () {
				var phone = fullPhone( countrySelect, phoneInput );
				if ( phone.length < 8 ) {
					setStatus( form, WA_OTP.i18n.invalid_phone, true );
					return;
				}
				if ( requiredFieldsMissing( phonePanel ) ) {
					setStatus( form, WA_OTP.i18n.required_field_missing, true );
					return;
				}
				setStatus( form, WA_OTP.i18n.sending, false );
				sendBtn.disabled = true;

				postAjax( 'wa_otp_send', { phone: phone }, function ( err, json ) {
					sendBtn.disabled = false;
					if ( err || ! json || ! json.success ) {
						setStatus( form, ( json && json.data && json.data.message ) || WA_OTP.i18n.generic_error, true );
						return;
					}
					setStatus( form, WA_OTP.i18n.sent, false );
					showStep( phonePanel, 'code' );
					startResendCooldown( resendBtn, 30 );
					if ( codeInput ) {
						codeInput.focus();
					}
				} );
			};

			var doVerify = function () {
				var phone = fullPhone( countrySelect, phoneInput );
				var code = ( codeInput.value || '' ).trim();
				if ( ! code ) {
					return;
				}
				setStatus( form, WA_OTP.i18n.verifying, false );
				verifyBtn.disabled = true;

				var payload = addExtraFields( phonePanel, { phone: phone, code: code, context: context } );
				addReturnUrl( form, payload );

				// Listeo account-type: forward the checked user_role radio so
				// WA_OTP_Listeo::filter_role() can assign the right WP role.
				var listeoForm = form.closest( 'form.listeo-registration-form' );
				if ( listeoForm ) {
					var listeoRole = listeoForm.querySelector( 'input[name="user_role"]:checked' );
					if ( listeoRole ) {
						payload.wa_otp_role = listeoRole.value;
					}
				}

				postAjax( 'wa_otp_verify', payload, function ( err, json ) {
					verifyBtn.disabled = false;
					if ( err || ! json || ! json.success ) {
						setStatus( form, ( json && json.data && json.data.message ) || WA_OTP.i18n.generic_error, true );
						return;
					}
					setStatus( form, '', false );
					window.location.href = json.data.redirect || window.location.href;
				} );
			};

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
			onEnter( codeInput, doVerify );
		}

		/* ---- Email code ---- */
		if ( emailPanel ) {
			var emailInput = emailPanel.querySelector( '.wa-otp-email' );
			var emailCode = emailPanel.querySelector( '.wa-otp-email-code' );
			var emailSendBtn = emailPanel.querySelector( '.wa-otp-email-send-btn' );
			var emailVerifyBtn = emailPanel.querySelector( '.wa-otp-email-verify-btn' );
			var emailResendBtn = emailPanel.querySelector( '.wa-otp-email-resend-btn' );
			var emailChangeBtn = emailPanel.querySelector( '.wa-otp-email-change-btn' );

			var doEmailSend = function () {
				var email = ( emailInput.value || '' ).trim();
				if ( ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( email ) ) {
					setStatus( form, WA_OTP.i18n.invalid_email, true );
					return;
				}
				if ( requiredFieldsMissing( emailPanel ) ) {
					setStatus( form, WA_OTP.i18n.required_field_missing, true );
					return;
				}
				setStatus( form, WA_OTP.i18n.sending, false );
				emailSendBtn.disabled = true;

				postAjax( 'wa_otp_email_send', { email: email }, function ( err, json ) {
					emailSendBtn.disabled = false;
					if ( err || ! json || ! json.success ) {
						setStatus( form, ( json && json.data && json.data.message ) || WA_OTP.i18n.generic_error, true );
						return;
					}
					setStatus( form, WA_OTP.i18n.sent_email, false );
					showStep( emailPanel, 'email-code' );
					startResendCooldown( emailResendBtn, 30 );
					if ( emailCode ) {
						emailCode.value = '';
						emailCode.focus();
					}
				} );
			};

			var doEmailVerify = function () {
				var email = ( emailInput.value || '' ).trim();
				var code = ( emailCode.value || '' ).replace( /[^0-9]/g, '' );
				if ( 6 !== code.length ) {
					return;
				}
				setStatus( form, WA_OTP.i18n.verifying, false );
				emailVerifyBtn.disabled = true;

				var payload = addExtraFields( emailPanel, { email: email, code: code, context: context } );
				addReturnUrl( form, payload );

				// Listeo account-type: forward the checked user_role radio so
				// WA_OTP_Listeo::filter_role() can assign the right WP role.
				var listeoEmailForm = form.closest( 'form.listeo-registration-form' );
				if ( listeoEmailForm ) {
					var listeoEmailRole = listeoEmailForm.querySelector( 'input[name="user_role"]:checked' );
					if ( listeoEmailRole ) {
						payload.wa_otp_role = listeoEmailRole.value;
					}
				}

				postAjax( 'wa_otp_email_verify', payload, function ( err, json ) {
					emailVerifyBtn.disabled = false;
					if ( err || ! json || ! json.success ) {
						setStatus( form, ( json && json.data && json.data.message ) || WA_OTP.i18n.generic_error, true );
						return;
					}
					setStatus( form, '', false );
					window.location.href = json.data.redirect || window.location.href;
				} );
			};

			if ( emailSendBtn ) {
				emailSendBtn.addEventListener( 'click', doEmailSend );
			}
			if ( emailVerifyBtn ) {
				emailVerifyBtn.addEventListener( 'click', doEmailVerify );
			}
			if ( emailResendBtn ) {
				emailResendBtn.addEventListener( 'click', function ( e ) {
					e.preventDefault();
					if ( ! emailResendBtn.disabled ) {
						doEmailSend();
					}
				} );
			}
			if ( emailChangeBtn ) {
				emailChangeBtn.addEventListener( 'click', function () {
					showStep( emailPanel, 'email' );
					setStatus( form, '', false );
					emailInput.focus();
				} );
			}
			onEnter( emailInput, doEmailSend );
			onEnter( emailCode, doEmailVerify );
		}
	}

	/**
	 * Clones <template id="wa-otp-listeo-*"> elements (output by
	 * WA_OTP_Listeo::render_templates() in wp_footer) into every matching
	 * Listeo login/register form on the page — both the page-embedded form
	 * and the sign-in popup (which can make the same form appear twice).
	 *
	 * Each clone gets unique `id` and `for` attributes to stay valid HTML
	 * when two copies of the same form exist simultaneously.
	 *
	 * Called before the main initForm loop so the clones are already in the
	 * DOM when we iterate over .wa-otp-form elements.
	 */
	function mountListeoForms() {
		var pairs = [
			{ templateId: 'wa-otp-listeo-register', formSelector: 'form.listeo-registration-form' },
			{ templateId: 'wa-otp-listeo-login',    formSelector: 'form#login.login' }
		];

		pairs.forEach( function ( pair ) {
			var tpl = document.getElementById( pair.templateId );
			if ( ! tpl ) {
				return;
			}

			var forms = document.querySelectorAll( pair.formSelector );
			// Track how many clones we have placed so we can suffix ids.
			var mountCount = 0;

			for ( var f = 0; f < forms.length; f++ ) {
				var nativeForm = forms[ f ];

				// Skip if already mounted (idempotent).
				if ( nativeForm.querySelector( '.wa-otp-form' ) ) {
					continue;
				}

				// Clone into a wrapper div first so we can query and rewrite
				// ids/fors before inserting into the live document.
				var wrapper = document.createElement( 'div' );
				wrapper.appendChild( document.importNode( tpl.content, true ) );

				// Make every id and its matching for= unique so duplicate
				// forms (popup + page) don't produce duplicate ids in the DOM.
				if ( mountCount > 0 ) {
					var suffix = '-' + ( mountCount + 1 );
					var withId = wrapper.querySelectorAll( '[id]' );
					for ( var i = 0; i < withId.length; i++ ) {
						withId[ i ].id = withId[ i ].id + suffix;
					}
					var withFor = wrapper.querySelectorAll( '[for]' );
					for ( var j = 0; j < withFor.length; j++ ) {
						withFor[ j ].setAttribute( 'for', withFor[ j ].getAttribute( 'for' ) + suffix );
					}
				}

				// Move nodes from wrapper into a DocumentFragment for insertion.
				var frag = document.createDocumentFragment();
				while ( wrapper.firstChild ) {
					frag.appendChild( wrapper.firstChild );
				}

				// For the register form: insert after .account-type inside
				// .listeo-register-form-fields-container when those exist,
				// so the account-type radio stays above the OTP widget.
				var inserted = false;
				if ( pair.formSelector.indexOf( 'listeo-registration-form' ) !== -1 ) {
					var container = nativeForm.querySelector( '.listeo-register-form-fields-container' );
					var accountType = container && container.querySelector( '.account-type' );
					if ( accountType && accountType.nextSibling ) {
						container.insertBefore( frag, accountType.nextSibling );
						inserted = true;
					} else if ( accountType ) {
						container.appendChild( frag );
						inserted = true;
					}
				}

				if ( ! inserted ) {
					nativeForm.insertBefore( frag, nativeForm.firstChild );
				}

				mountCount++;
			}
		} );
	}

	onReady( function () {
		mountListeoForms();
		var forms = document.querySelectorAll( '.wa-otp-form' );
		for ( var i = 0; i < forms.length; i++ ) {
			initForm( forms[ i ] );
		}
	} );
} )();
