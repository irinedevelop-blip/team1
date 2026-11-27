/* global WA_OTP_ADMIN */
/**
 * Email delivery picker: presets fill the SMTP server, relabel the login
 * fields, and the "Send test" button tries the settings in the form.
 */
( function () {
	'use strict';

	document.querySelectorAll( '.wa-otp-mailer' ).forEach( function ( box ) {
		var methods = JSON.parse( box.getAttribute( 'data-methods' ) || '{}' );
		var part = function ( name ) { return box.querySelector( '[data-mailer="' + name + '"]' ); };
		var field = function ( name ) { return box.querySelector( '[name="email_delivery_' + name + '"]' ); };
		var select = part( 'method' );
		var secureNames = { tls: 'STARTTLS', ssl: 'SSL/TLS', '': 'no encryption' };

		function paintSummary() {
			var host = field( 'host' ).value.trim();
			var summary = part( 'summary' );
			summary.textContent = summary.getAttribute( 'data-base' ) + ( host ? ': ' + host + ' · ' + field( 'port' ).value + ' · ' + secureNames[ field( 'secure' ).value ] : '' );
		}

		function apply( key, fillServer ) {
			var m = methods[ key ] || methods.wp_mail;
			part( 'hint' ).innerHTML = m.hint;
			part( 'smtp' ).hidden = ! m.smtp;
			part( 'from' ).hidden = 'wp_mail' === key;
			if ( m.smtp ) {
				if ( fillServer && m.host ) {
					field( 'host' ).value = m.host;
					field( 'port' ).value = m.port;
					field( 'secure' ).value = m.secure;
				}
				var user = field( 'username' );
				if ( m.user ) {
					user.value = m.user;
					user.readOnly = true;
				} else if ( user.readOnly ) {
					user.value = '';
					user.readOnly = false;
				}
				user.placeholder = m.user_ph || '';
				part( 'user-label' ).textContent = m.user_label || '';
				part( 'pass-label' ).textContent = m.pass_label || '';
				var pass = field( 'password' );
				if ( ! pass.getAttribute( 'data-saved' ) ) {
					pass.placeholder = m.pass_ph || '';
				}
				if ( 'smtp' === key ) {
					part( 'server' ).open = true;
				}
				paintSummary();
			}
			var fromLabel = part( 'from-label' );
			fromLabel.textContent = fromLabel.getAttribute( 'data-base' ) + ( m.from ? ' *' : '' );
		}

		part( 'summary' ).setAttribute( 'data-base', part( 'summary' ).textContent );
		part( 'from-label' ).setAttribute( 'data-base', part( 'from-label' ).textContent );
		apply( select.value, '' === field( 'host' ).value.trim() );
		select.addEventListener( 'change', function () { apply( select.value, true ); } );
		[ 'host', 'port', 'secure' ].forEach( function ( name ) {
			field( name ).addEventListener( 'input', paintSummary );
			field( name ).addEventListener( 'change', paintSummary );
		} );

		part( 'test' ).addEventListener( 'click', function () {
			var btn = this;
			var status = part( 'status' );
			var body = new URLSearchParams();
			body.append( 'action', box.getAttribute( 'data-action' ) );
			body.append( 'nonce', box.getAttribute( 'data-nonce' ) );
			body.append( 'to', part( 'test-to' ).value.trim() );
			box.querySelectorAll( '[name^="email_delivery_"]' ).forEach( function ( input ) {
				body.append( input.name, input.value );
			} );
			btn.disabled = true;
			status.className = 'wa-otp-mailer-status';
			status.textContent = '…';
			fetch( box.getAttribute( 'data-ajax' ), { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( res ) { return res.json(); } )
				.then( function ( json ) {
					status.className = 'wa-otp-mailer-status ' + ( json && json.success ? 'is-ok' : 'is-error' );
					status.textContent = ( json && json.data && json.data.message ) || ( json && json.success ? WA_OTP_ADMIN.i18n.test_sent : WA_OTP_ADMIN.i18n.test_failed );
				} )
				.catch( function () {
					status.className = 'wa-otp-mailer-status is-error';
					status.textContent = WA_OTP_ADMIN.i18n.network_error;
				} )
				.then( function () { btn.disabled = false; } );
		} );
	} );
}() );
