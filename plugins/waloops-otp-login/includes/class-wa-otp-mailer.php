<?php
/**
 * How the plugin's own emails (the 6-digit login code) are sent:
 *  - wp_mail:  the site's normal WordPress email, including any SMTP plugin.
 *  - php_mail: PHP's mail() straight from the web server, skipping SMTP plugins.
 *  - a provider preset (Gmail, SendGrid, ...) or "smtp": our own SMTP login,
 *    applied only to our message through a one-off phpmailer_init hook, so the
 *    rest of the site's email is never touched.
 *
 * The config lives in the plugin settings under 'email_delivery'. The SMTP
 * password is stored encrypted with a key derived from the site's auth salt.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Mailer {

	const SETTINGS_KEY = 'email_delivery';

	public static function init() {
		add_action( 'wp_ajax_wa_otp_mailer_test', array( __CLASS__, 'ajax_test' ) );
	}

	public static function defaults() {
		return array(
			'method'     => 'wp_mail',
			'host'       => '',
			'port'       => 587,
			'secure'     => 'tls',
			'username'   => '',
			'password'   => '', // Encrypted.
			'from_email' => '',
			'from_name'  => '',
		);
	}

	/**
	 * @param array $settings The plugin settings.
	 * @return array The email delivery config, with defaults filled in.
	 */
	public static function config( $settings ) {
		$cfg = isset( $settings[ self::SETTINGS_KEY ] ) && is_array( $settings[ self::SETTINGS_KEY ] ) ? $settings[ self::SETTINGS_KEY ] : array();
		$cfg = array_merge( self::defaults(), $cfg );
		if ( ! isset( self::methods()[ $cfg['method'] ] ) ) {
			$cfg['method'] = 'wp_mail';
		}
		return $cfg;
	}

	/**
	 * Delivery methods. SMTP presets fill host/port/security; 'match' finds the
	 * preset for a saved host, 'user' is a fixed username, 'from' means the
	 * provider needs a separate, verified From email.
	 */
	public static function methods() {
		return array(
			'wp_mail'  => array(
				'label' => __( 'WordPress default (wp_mail)', 'waloops-otp-login' ),
				'smtp'  => false,
				'hint'  => __( 'Uses your site\'s normal email, including any SMTP plugin you already run (WP Mail SMTP, FluentSMTP, Post SMTP...). Pick this if your store emails already arrive reliably.', 'waloops-otp-login' ),
			),
			'php_mail' => array(
				'label' => __( 'PHP mail()', 'waloops-otp-login' ),
				'smtp'  => false,
				'hint'  => __( 'Sends straight from your web server with PHP\'s mail() function and skips any SMTP plugin. Nothing to set up, but many hosts\' mail lands in spam. Use a From email on your own domain.', 'waloops-otp-login' ),
			),
			'gmail'    => array(
				'label'      => __( 'Gmail / Google Workspace', 'waloops-otp-login' ),
				'smtp'       => true,
				'host'       => 'smtp.gmail.com',
				'port'       => 587,
				'secure'     => 'tls',
				'match'      => '^smtp\.gmail\.com$',
				'user_label' => __( 'Gmail address', 'waloops-otp-login' ),
				'user_ph'    => 'you@gmail.com',
				'pass_label' => __( 'App password', 'waloops-otp-login' ),
				'pass_ph'    => __( '16-character app password', 'waloops-otp-login' ),
				'hint'       => __( 'Turn on 2-Step Verification, then create an <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">App Password</a> and paste it below. Your normal Gmail password will not work. Gmail allows about 500 emails a day (2,000 on Workspace).', 'waloops-otp-login' ),
			),
			'outlook'  => array(
				'label'      => __( 'Outlook / Microsoft 365', 'waloops-otp-login' ),
				'smtp'       => true,
				'host'       => 'smtp.office365.com',
				'port'       => 587,
				'secure'     => 'tls',
				'match'      => '^(smtp\.office365\.com|smtp-mail\.outlook\.com)$',
				'user_label' => __( 'Microsoft 365 email address', 'waloops-otp-login' ),
				'user_ph'    => 'orders@yourdomain.com',
				'pass_label' => __( 'Password or app password', 'waloops-otp-login' ),
				'pass_ph'    => __( 'Mailbox password', 'waloops-otp-login' ),
				'hint'       => __( 'Authenticated SMTP must be allowed for this mailbox (Microsoft 365 admin center, then Users, Mail, Manage email apps). With multi-factor sign-in, use an app password.', 'waloops-otp-login' ),
			),
			'zoho'     => array(
				'label'      => __( 'Zoho Mail', 'waloops-otp-login' ),
				'smtp'       => true,
				'host'       => 'smtp.zoho.com',
				'port'       => 465,
				'secure'     => 'ssl',
				'match'      => '^smtp(pro)?\.zoho\.',
				'user_label' => __( 'Zoho email address', 'waloops-otp-login' ),
				'user_ph'    => 'orders@yourdomain.com',
				'pass_label' => __( 'App-specific password', 'waloops-otp-login' ),
				'pass_ph'    => __( 'Zoho app password', 'waloops-otp-login' ),
				'hint'       => __( 'Create an app-specific password in Zoho Accounts, then Security. Accounts in India or Europe use <code>smtp.zoho.in</code> or <code>smtp.zoho.eu</code>. Change the host under Server settings.', 'waloops-otp-login' ),
			),
			'yahoo'    => array(
				'label'      => __( 'Yahoo Mail', 'waloops-otp-login' ),
				'smtp'       => true,
				'host'       => 'smtp.mail.yahoo.com',
				'port'       => 465,
				'secure'     => 'ssl',
				'match'      => '^smtp\.mail\.yahoo\.com$',
				'user_label' => __( 'Yahoo email address', 'waloops-otp-login' ),
				'user_ph'    => 'you@yahoo.com',
				'pass_label' => __( 'App password', 'waloops-otp-login' ),
				'pass_ph'    => __( 'Yahoo app password', 'waloops-otp-login' ),
				'hint'       => __( 'Generate an app password in Yahoo Account Security and use it instead of your normal password.', 'waloops-otp-login' ),
			),
			'sendgrid' => array(
				'label'      => 'SendGrid',
				'smtp'       => true,
				'host'       => 'smtp.sendgrid.net',
				'port'       => 587,
				'secure'     => 'tls',
				'match'      => '^smtp\.sendgrid\.net$',
				'user'       => 'apikey',
				'from'       => true,
				'user_label' => __( 'Username', 'waloops-otp-login' ),
				'user_ph'    => 'apikey',
				'pass_label' => __( 'API key', 'waloops-otp-login' ),
				'pass_ph'    => 'SG.xxxxxxxx',
				'hint'       => __( 'Create an API key with <em>Mail Send</em> access in SendGrid, then Settings, API Keys. The From email must be a verified sender or on an authenticated domain.', 'waloops-otp-login' ),
			),
			'brevo'    => array(
				'label'      => __( 'Brevo (Sendinblue)', 'waloops-otp-login' ),
				'smtp'       => true,
				'host'       => 'smtp-relay.brevo.com',
				'port'       => 587,
				'secure'     => 'tls',
				'match'      => '^smtp-relay\.(brevo|sendinblue)\.com$',
				'from'       => true,
				'user_label' => __( 'SMTP login', 'waloops-otp-login' ),
				'user_ph'    => 'xxxxxx@smtp-brevo.com',
				'pass_label' => __( 'SMTP key', 'waloops-otp-login' ),
				'pass_ph'    => __( 'Brevo SMTP key', 'waloops-otp-login' ),
				'hint'       => __( 'Find the SMTP login and generate an SMTP key in Brevo, then SMTP &amp; API. The From email must be a verified sender in Brevo.', 'waloops-otp-login' ),
			),
			'mailgun'  => array(
				'label'      => 'Mailgun',
				'smtp'       => true,
				'host'       => 'smtp.mailgun.org',
				'port'       => 587,
				'secure'     => 'tls',
				'match'      => '^smtp(\.eu)?\.mailgun\.org$',
				'user_label' => __( 'SMTP username', 'waloops-otp-login' ),
				'user_ph'    => 'postmaster@mg.yourdomain.com',
				'pass_label' => __( 'SMTP password', 'waloops-otp-login' ),
				'pass_ph'    => __( 'Mailgun SMTP password', 'waloops-otp-login' ),
				'hint'       => __( 'Use the SMTP credentials from Mailgun, then Sending, Domain settings. For an EU domain, change the host to <code>smtp.eu.mailgun.org</code> under Server settings.', 'waloops-otp-login' ),
			),
			'ses'      => array(
				'label'      => 'Amazon SES',
				'smtp'       => true,
				'host'       => 'email-smtp.us-east-1.amazonaws.com',
				'port'       => 587,
				'secure'     => 'tls',
				'match'      => '^email-smtp\.[a-z0-9-]+\.amazonaws\.com$',
				'from'       => true,
				'user_label' => __( 'SMTP username', 'waloops-otp-login' ),
				'user_ph'    => 'AKIA...',
				'pass_label' => __( 'SMTP password', 'waloops-otp-login' ),
				'pass_ph'    => __( 'SES SMTP password', 'waloops-otp-login' ),
				'hint'       => __( 'Create SMTP credentials in the SES console under SMTP settings. These are not your IAM access keys. Change the host to your SES region under Server settings. The From email must be a verified identity.', 'waloops-otp-login' ),
			),
			'postmark' => array(
				'label'      => 'Postmark',
				'smtp'       => true,
				'host'       => 'smtp.postmarkapp.com',
				'port'       => 587,
				'secure'     => 'tls',
				'match'      => '^smtp\.postmarkapp\.com$',
				'from'       => true,
				'user_label' => __( 'Server API token', 'waloops-otp-login' ),
				'user_ph'    => __( 'Server API token', 'waloops-otp-login' ),
				'pass_label' => __( 'Server API token (again)', 'waloops-otp-login' ),
				'pass_ph'    => __( 'Same token as the username', 'waloops-otp-login' ),
				'hint'       => __( 'Use your Postmark Server API token as both the username and the password. The From email must be a confirmed Sender Signature.', 'waloops-otp-login' ),
			),
			'smtp'     => array(
				'label'      => __( 'Other SMTP server', 'waloops-otp-login' ),
				'smtp'       => true,
				'host'       => '',
				'port'       => 587,
				'secure'     => 'tls',
				'match'      => '',
				'user_label' => __( 'Username / email address', 'waloops-otp-login' ),
				'user_ph'    => 'orders@yourdomain.com',
				'pass_label' => __( 'Password', 'waloops-otp-login' ),
				'pass_ph'    => __( 'SMTP password', 'waloops-otp-login' ),
				'hint'       => __( 'Enter the outgoing mail (SMTP) settings from your email host. Look for "SMTP" or "Outgoing mail" in their help pages.', 'waloops-otp-login' ),
			),
		);
	}

	/**
	 * Sends a plain-text email with the configured method.
	 *
	 * @return true|WP_Error
	 */
	public static function send( array $cfg, $to, $subject, $message ) {
		$cfg     = array_merge( self::defaults(), $cfg );
		$methods = self::methods();
		$method  = isset( $methods[ $cfg['method'] ] ) ? $cfg['method'] : 'wp_mail';

		if ( 'php_mail' === $method ) {
			return self::send_php_mail( $cfg, $to, $subject, $message );
		}

		$error    = null;
		$on_fail  = function ( $wp_error ) use ( &$error ) {
			$error = $wp_error;
		};
		$on_init  = null;
		if ( ! empty( $methods[ $method ]['smtp'] ) ) {
			$password = self::decrypt( (string) $cfg['password'] );
			if ( '' === (string) $cfg['host'] || '' === (string) $cfg['username'] || '' === $password ) {
				return new WP_Error( 'wa_otp_mailer_config', __( 'Email delivery is not set up: fill in the SMTP login and password, or re-enter the password.', 'waloops-otp-login' ) );
			}
			$on_init = function ( $phpmailer ) use ( $cfg, $password ) {
				// phpcs:disable WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- PHPMailer's own property names.
				$phpmailer->isSMTP();
				$phpmailer->Host        = $cfg['host'];
				$phpmailer->Port        = (int) $cfg['port'];
				$phpmailer->SMTPAuth    = true;
				$phpmailer->Username    = $cfg['username'];
				$phpmailer->Password    = $password;
				$phpmailer->SMTPSecure  = $cfg['secure'];
				$phpmailer->SMTPAutoTLS = 'tls' === $cfg['secure'];
				$phpmailer->Timeout     = 15;
				$from = $cfg['from_email'] ? $cfg['from_email'] : ( is_email( $cfg['username'] ) ? $cfg['username'] : '' );
				if ( $from ) {
					$phpmailer->setFrom( $from, $cfg['from_name'] ? $cfg['from_name'] : $phpmailer->FromName, false );
				} elseif ( $cfg['from_name'] ) {
					$phpmailer->FromName = $cfg['from_name'];
				}
				// phpcs:enable
			};
			// Last in line, so an SMTP plugin's own settings don't replace ours for this one message.
			add_action( 'phpmailer_init', $on_init, PHP_INT_MAX );
		}

		add_action( 'wp_mail_failed', $on_fail );
		$sent = wp_mail( $to, $subject, $message );
		remove_action( 'wp_mail_failed', $on_fail );
		if ( $on_init ) {
			remove_action( 'phpmailer_init', $on_init, PHP_INT_MAX );
		}

		if ( $sent ) {
			return true;
		}
		return $error instanceof WP_Error ? $error : new WP_Error( 'wa_otp_mailer_failed', __( 'The email could not be sent.', 'waloops-otp-login' ) );
	}

	private static function send_php_mail( array $cfg, $to, $subject, $message ) {
		$domain = strtolower( (string) wp_parse_url( network_home_url(), PHP_URL_HOST ) );
		if ( 0 === strpos( $domain, 'www.' ) ) {
			$domain = substr( $domain, 4 );
		}
		$from = is_email( $cfg['from_email'] ) ? $cfg['from_email'] : 'wordpress@' . $domain;
		$name = preg_replace( '/[\r\n"]+/', '', $cfg['from_name'] ? $cfg['from_name'] : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );

		$headers = array(
			'From: =?UTF-8?B?' . base64_encode( $name ) . '?= <' . $from . '>', // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- RFC 2047 encoded-word for a non-ASCII sender name, not obfuscation.
			'MIME-Version: 1.0',
			'Content-Type: text/plain; charset=UTF-8',
			'Content-Transfer-Encoding: 8bit',
		);
		$subject = '=?UTF-8?B?' . base64_encode( $subject ) . '?='; // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- RFC 2047 encoded subject.

		// phpcs:ignore WordPress.WP.AlternativeFunctions -- the merchant picked "PHP mail()" to bypass wp_mail() and SMTP plugins on purpose.
		$sent = function_exists( 'mail' ) && mail( $to, $subject, str_replace( "\n", "\r\n", str_replace( "\r\n", "\n", $message ) ), implode( "\r\n", $headers ), '-f' . $from );
		return $sent ? true : new WP_Error( 'wa_otp_mailer_php_mail', __( 'PHP mail() refused the message. Your host may have it turned off; pick an SMTP provider instead.', 'waloops-otp-login' ) );
	}

	private static function key() {
		return hash( 'sha256', wp_salt( 'auth' ) . '|wa-otp-mailer', true );
	}

	public static function encrypt( $plain ) {
		if ( '' === $plain ) {
			return '';
		}
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return 'raw:' . bin2hex( $plain );
		}
		$iv = random_bytes( 16 );
		return 'v1:' . bin2hex( $iv . openssl_encrypt( $plain, 'aes-256-cbc', self::key(), OPENSSL_RAW_DATA, $iv ) );
	}

	/** Empty string when the value can't be read (for example after the site's salts changed). */
	public static function decrypt( $stored ) {
		if ( 0 === strpos( $stored, 'raw:' ) ) {
			return (string) hex2bin( substr( $stored, 4 ) );
		}
		if ( 0 !== strpos( $stored, 'v1:' ) || ! function_exists( 'openssl_decrypt' ) ) {
			return '';
		}
		$bin = hex2bin( substr( $stored, 3 ) );
		if ( false === $bin || strlen( $bin ) < 17 ) {
			return '';
		}
		$plain = openssl_decrypt( substr( $bin, 16 ), 'aes-256-cbc', self::key(), OPENSSL_RAW_DATA, substr( $bin, 0, 16 ) );
		return false === $plain ? '' : $plain;
	}

	/**
	 * Builds the config from the posted form. The caller has already checked
	 * the nonce and capability. A blank password keeps the saved one.
	 *
	 * @param array $old The saved config.
	 * @return array Config with the password encrypted.
	 */
	public static function from_post( array $old ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- callers check the nonce first.
		$get = function ( $key ) {
			return isset( $_POST[ 'email_delivery_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ 'email_delivery_' . $key ] ) ) : '';
		};
		// Passwords and API keys can hold any character, so they are only unslashed and trimmed.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- secret, stored encrypted and never printed.
		$password = isset( $_POST['email_delivery_password'] ) ? trim( (string) wp_unslash( $_POST['email_delivery_password'] ) ) : '';
		// phpcs:enable

		$old = array_merge( self::defaults(), $old );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- callers check the nonce first.
		if ( ! isset( $_POST['email_delivery_method'] ) ) {
			return $old; // A save that didn't include these fields keeps what's saved.
		}
		$methods = self::methods();
		$method  = $get( 'method' );
		if ( ! isset( $methods[ $method ] ) ) {
			$method = 'wp_mail';
		}
		$port   = absint( $get( 'port' ) );
		$secure = $get( 'secure' );

		$cfg = array(
			'method'     => $method,
			'host'       => $get( 'host' ),
			'port'       => $port > 0 && $port < 65536 ? $port : 587,
			'secure'     => in_array( $secure, array( 'tls', 'ssl', '' ), true ) ? $secure : 'tls',
			'username'   => $get( 'username' ),
			'password'   => '' !== $password ? self::encrypt( $password ) : $old['password'],
			'from_email' => sanitize_email( $get( 'from_email' ) ),
			'from_name'  => $get( 'from_name' ),
		);
		if ( ! empty( $methods[ $method ]['user'] ) ) {
			$cfg['username'] = $methods[ $method ]['user'];
		}
		return $cfg;
	}

	/**
	 * Why the config can't send yet, or '' when it looks complete.
	 */
	public static function config_error( array $cfg ) {
		$methods = self::methods();
		$method  = isset( $methods[ $cfg['method'] ] ) ? $methods[ $cfg['method'] ] : $methods['wp_mail'];
		if ( empty( $method['smtp'] ) ) {
			return '';
		}
		if ( '' === $cfg['host'] || '' === $cfg['username'] || '' === self::decrypt( (string) $cfg['password'] ) ) {
			return __( 'Fill in the SMTP login and password.', 'waloops-otp-login' );
		}
		if ( '' === $cfg['from_email'] && ( ! empty( $method['from'] ) || ! is_email( $cfg['username'] ) ) ) {
			return __( 'Fill in the From email address.', 'waloops-otp-login' );
		}
		return '';
	}

	public static function ajax_test() {
		check_ajax_referer( 'wa_otp_mailer_test', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'waloops-otp-login' ) ) );
		}
		$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
		if ( ! is_email( $to ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid email address to send the test to.', 'waloops-otp-login' ) ) );
		}

		$cfg   = self::from_post( self::config( wa_otp_login_get_settings() ) );
		$error = self::config_error( $cfg );
		if ( $error ) {
			wp_send_json_error( array( 'message' => $error ) );
		}

		$site   = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		$result = self::send(
			$cfg,
			$to,
			/* translators: %s: site name */
			sprintf( __( 'Test email from %s', 'waloops-otp-login' ), $site ),
			__( "This is a test from WALoops OTP Login.\n\nYour email settings work. Visitors will get their 6-digit login codes the same way.", 'waloops-otp-login' )
		);
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( array(
			/* translators: %s: email address */
			'message' => sprintf( __( 'Sent to %s. Check the inbox and the spam folder.', 'waloops-otp-login' ), $to ),
		) );
	}

	/** The saved preset, or the one whose host matches (for configs saved as plain "smtp"). */
	private static function current_method( array $cfg ) {
		if ( 'smtp' !== $cfg['method'] || '' === $cfg['host'] ) {
			return $cfg['method'];
		}
		foreach ( self::methods() as $key => $method ) {
			if ( ! empty( $method['match'] ) && preg_match( '/' . $method['match'] . '/i', $cfg['host'] ) ) {
				return $key;
			}
		}
		return 'smtp';
	}

	/**
	 * Prints the delivery fields. Field names are prefixed "email_delivery_".
	 */
	public static function render_fields( array $cfg ) {
		$cfg     = array_merge( self::defaults(), $cfg );
		$methods = self::methods();
		$current = self::current_method( $cfg );
		$has_pwd = '' !== (string) $cfg['password'];
		$js      = array();
		foreach ( $methods as $key => $method ) {
			$js[ $key ] = $method;
			$js[ $key ]['hint'] = wp_kses_post( $method['hint'] );
		}
		$kses = array(
			'a'    => array( 'href' => array(), 'target' => array(), 'rel' => array() ),
			'code' => array(),
			'em'   => array(),
		);
		?>
		<div class="wa-otp-mailer" data-methods="<?php echo esc_attr( wp_json_encode( $js ) ); ?>" data-ajax="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'wa_otp_mailer_test' ) ); ?>" data-action="wa_otp_mailer_test">
			<p>
				<label for="email_delivery_method"><strong><?php esc_html_e( 'Send emails through', 'waloops-otp-login' ); ?></strong></label><br />
				<select id="email_delivery_method" name="email_delivery_method" data-mailer="method">
					<?php foreach ( $methods as $key => $method ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $method['label'] ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p class="description" data-mailer="hint"><?php echo wp_kses( $methods[ $current ]['hint'], $kses ); ?></p>

			<div data-mailer="smtp" <?php echo empty( $methods[ $current ]['smtp'] ) ? 'hidden' : ''; ?>>
				<details class="wa-otp-mailer-server" data-mailer="server" <?php echo 'smtp' === $current ? 'open' : ''; ?>>
					<summary data-mailer="summary"><?php esc_html_e( 'Server settings', 'waloops-otp-login' ); ?></summary>
					<div class="wa-otp-mailer-grid wa-otp-mailer-grid-3">
						<p>
							<label for="email_delivery_host"><?php esc_html_e( 'SMTP host', 'waloops-otp-login' ); ?></label>
							<input type="text" id="email_delivery_host" name="email_delivery_host" value="<?php echo esc_attr( $cfg['host'] ); ?>" placeholder="mail.yourdomain.com" />
						</p>
						<p>
							<label for="email_delivery_port"><?php esc_html_e( 'Port', 'waloops-otp-login' ); ?></label>
							<input type="number" id="email_delivery_port" name="email_delivery_port" min="1" max="65535" value="<?php echo esc_attr( (string) $cfg['port'] ); ?>" />
						</p>
						<p>
							<label for="email_delivery_secure"><?php esc_html_e( 'Security', 'waloops-otp-login' ); ?></label>
							<select id="email_delivery_secure" name="email_delivery_secure">
								<option value="tls" <?php selected( $cfg['secure'], 'tls' ); ?>><?php esc_html_e( 'STARTTLS (port 587)', 'waloops-otp-login' ); ?></option>
								<option value="ssl" <?php selected( $cfg['secure'], 'ssl' ); ?>><?php esc_html_e( 'SSL/TLS (port 465)', 'waloops-otp-login' ); ?></option>
								<option value="" <?php selected( $cfg['secure'], '' ); ?>><?php esc_html_e( 'None (port 25)', 'waloops-otp-login' ); ?></option>
							</select>
						</p>
					</div>
				</details>
				<div class="wa-otp-mailer-grid">
					<p>
						<label for="email_delivery_username" data-mailer="user-label"><?php echo esc_html( $methods[ $current ]['user_label'] ?? '' ); ?></label>
						<input type="text" id="email_delivery_username" name="email_delivery_username" value="<?php echo esc_attr( $cfg['username'] ); ?>" autocomplete="off" spellcheck="false" />
					</p>
					<p>
						<label for="email_delivery_password" data-mailer="pass-label"><?php echo esc_html( $methods[ $current ]['pass_label'] ?? '' ); ?></label>
						<input type="password" id="email_delivery_password" name="email_delivery_password" value="" autocomplete="new-password" <?php echo $has_pwd ? 'data-saved="1" placeholder="' . esc_attr__( 'Saved. Leave blank to keep it.', 'waloops-otp-login' ) . '"' : ''; ?> />
					</p>
				</div>
			</div>

			<div class="wa-otp-mailer-grid" data-mailer="from" <?php echo 'wp_mail' === $current ? 'hidden' : ''; ?>>
				<p>
					<label for="email_delivery_from_email" data-mailer="from-label"><?php esc_html_e( 'From email', 'waloops-otp-login' ); ?></label>
					<input type="email" id="email_delivery_from_email" name="email_delivery_from_email" value="<?php echo esc_attr( $cfg['from_email'] ); ?>" placeholder="orders@yourdomain.com" />
				</p>
				<p>
					<label for="email_delivery_from_name"><?php esc_html_e( 'Sender name (optional)', 'waloops-otp-login' ); ?></label>
					<input type="text" id="email_delivery_from_name" name="email_delivery_from_name" value="<?php echo esc_attr( $cfg['from_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
				</p>
			</div>

			<p class="wa-otp-mailer-test">
				<label for="email_delivery_test_to"><?php esc_html_e( 'Send a test email to', 'waloops-otp-login' ); ?></label><br />
				<input type="email" id="email_delivery_test_to" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" data-mailer="test-to" />
				<button type="button" class="button" data-mailer="test"><?php esc_html_e( 'Send test', 'waloops-otp-login' ); ?></button>
				<span class="wa-otp-mailer-status" data-mailer="status" role="status"></span>
			</p>
			<p class="description"><?php esc_html_e( 'The test uses what is in the form now, so you can try settings before saving.', 'waloops-otp-login' ); ?></p>
		</div>
		<?php
	}
}

WA_OTP_Mailer::init();
