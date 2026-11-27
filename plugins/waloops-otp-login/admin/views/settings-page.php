<?php
/**
 * Settings page view. Rendered by WA_OTP_Settings::render_page() — expects
 * $settings, $usage, $plan_key, $is_member, $sender_mode, $can_edit_number in scope.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap wa-otp-settings">
	<h1><?php esc_html_e( 'WhatsApp OTP Login', 'waloops-otp-login' ); ?></h1>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display flag from handle_save()'s own wp_safe_redirect(), not a state-changing action. ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'waloops-otp-login' ); ?></p></div>
	<?php endif; ?>

	<?php if ( empty( $settings['api_key'] ) ) : ?>
		<div class="wa-otp-card wa-otp-signup-card">
			<h2><?php esc_html_e( 'Get your free API key', 'waloops-otp-login' ); ?></h2>
			<p><?php esc_html_e( '100 WhatsApp OTP messages every month, free — sent from our shared WhatsApp number. No credit card required.', 'waloops-otp-login' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="wa-otp-quick-email"><?php esc_html_e( 'Email', 'waloops-otp-login' ); ?></label></th>
					<td><input type="email" id="wa-otp-quick-email" class="regular-text" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="wa-otp-quick-phone"><?php esc_html_e( 'Your WhatsApp number', 'waloops-otp-login' ); ?></label></th>
					<td>
						<?php wa_otp_login_render_country_select( '', 'wa-otp-quick-country' ); ?>
						<input type="tel" id="wa-otp-quick-phone" placeholder="<?php esc_attr_e( 'Mobile number', 'waloops-otp-login' ); ?>" />
					</td>
				</tr>
				<tr>
					<th scope="row"></th>
					<td>
						<label><input type="checkbox" id="wa-otp-quick-consent" value="1" /> <?php esc_html_e( 'Message me on WhatsApp to help me set this up (optional). I can reply STOP at any time.', 'waloops-otp-login' ); ?></label>
					</td>
				</tr>
			</table>
			<p>
				<button type="button" class="button button-primary" id="wa-otp-quick-signup-btn"><?php esc_html_e( 'Get Free API Key', 'waloops-otp-login' ); ?></button>
			</p>
			<p id="wa-otp-quick-signup-status" class="description"></p>
			<p class="description">
				<?php esc_html_e( 'This also creates your WALoops account — we\'ll email you the password so you can log in later to upgrade your plan.', 'waloops-otp-login' ); ?>
				<a href="<?php echo esc_url( WALoops_Telemetry_1_0::utm( 'https://app.waloops.com/#/login', 'waloops-otp-login' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Already have an account?', 'waloops-otp-login' ); ?></a>
			</p>
		</div>
	<?php else : ?>
		<div class="wa-otp-card wa-otp-account-card">
			<div class="wa-otp-account-head">
				<h2><?php esc_html_e( 'Your account', 'waloops-otp-login' ); ?></h2>
				<a class="button" href="<?php echo esc_url( WA_OTP_Settings::dashboard_link_url( 'dashboard' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open WALoops dashboard ↗', 'waloops-otp-login' ); ?></a>
			</div>
			<?php if ( is_wp_error( $usage ) ) : ?>
				<p class="wa-otp-error"><?php echo esc_html( $usage->get_error_message() ); ?></p>
			<?php elseif ( is_array( $usage ) && empty( $usage['error'] ) ) : ?>
				<?php
				$wa_otp_limit  = $usage['plan']['monthly_limit'] ?? null;
				$wa_otp_sent   = (int) ( $usage['usage']['sent_this_month'] ?? 0 );
				$wa_otp_on_own = ( $usage['sender']['preferred'] ?? 'platform' ) === 'own';
				$wa_otp_pct    = $wa_otp_limit ? min( 100, (int) round( $wa_otp_sent * 100 / max( 1, (int) $wa_otp_limit ) ) ) : 0;
				?>
				<div class="wa-otp-account-grid">
					<div class="wa-otp-stat">
						<span class="wa-otp-stat-label"><?php esc_html_e( 'Plan', 'waloops-otp-login' ); ?></span>
						<strong class="wa-otp-stat-value"><?php echo esc_html( $usage['plan']['name'] ?? '—' ); ?></strong>
					</div>
					<div class="wa-otp-stat">
						<span class="wa-otp-stat-label"><?php esc_html_e( 'OTPs this month', 'waloops-otp-login' ); ?></span>
						<?php if ( null === $wa_otp_limit ) : ?>
							<strong class="wa-otp-stat-value">
								<?php
								/* translators: %s: OTPs sent this month */
								echo esc_html( sprintf( __( '%s · Unlimited', 'waloops-otp-login' ), number_format_i18n( $wa_otp_sent ) ) );
								?>
							</strong>
						<?php else : ?>
							<strong class="wa-otp-stat-value">
								<?php
								/* translators: 1: OTPs sent this month, 2: monthly limit */
								echo esc_html( sprintf( __( '%1$s of %2$s', 'waloops-otp-login' ), number_format_i18n( $wa_otp_sent ), number_format_i18n( (int) $wa_otp_limit ) ) );
								?>
							</strong>
							<span class="wa-otp-meter<?php echo $wa_otp_pct >= 80 ? ' is-high' : ''; ?>"><span style="width: <?php echo esc_attr( $wa_otp_pct ); ?>%"></span></span>
						<?php endif; ?>
					</div>
					<div class="wa-otp-stat">
						<span class="wa-otp-stat-label"><?php esc_html_e( 'Sender number', 'waloops-otp-login' ); ?></span>
						<strong class="wa-otp-stat-value"><?php echo $wa_otp_on_own ? esc_html__( 'Your own number', 'waloops-otp-login' ) : esc_html__( 'Shared WALoops number', 'waloops-otp-login' ); ?></strong>
						<?php if ( $can_edit_number && ! $wa_otp_on_own ) : ?>
							<a href="<?php echo esc_url( WA_OTP_Settings::dashboard_link_url( 'whatsapp' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Connect your own number →', 'waloops-otp-login' ); ?></a>
						<?php elseif ( 'choice' === $sender_mode && $wa_otp_on_own ) : ?>
							<button type="button" class="button-link" id="wa-otp-use-platform-btn"><?php esc_html_e( 'Use shared number instead', 'waloops-otp-login' ); ?></button>
						<?php endif; ?>
					</div>
				</div>
				<?php if ( 'own_number_required' === $sender_mode && ! $wa_otp_on_own ) : ?>
					<p class="wa-otp-error"><?php esc_html_e( 'Your plan sends from your own WhatsApp number. Connect it in your WALoops dashboard (WhatsApp page) with Facebook; it takes about two minutes.', 'waloops-otp-login' ); ?></p>
				<?php elseif ( $can_edit_number && ! $wa_otp_on_own ) : ?>
					<p class="description"><?php esc_html_e( 'Your plan can send codes from your own WhatsApp Business number. Connect it with Facebook in your WALoops dashboard; until then codes come from our shared number.', 'waloops-otp-login' ); ?></p>
					<p class="description"><?php esc_html_e( 'Meta only allows login codes from your own number once that WhatsApp account has a payment method and is past Meta\'s starting limit (verify your business, or build a sending history). Template review can take up to 24 hours on new accounts.', 'waloops-otp-login' ); ?></p>
				<?php endif; ?>
				<p id="wa-otp-connect-status" class="description"></p>
			<?php else : ?>
				<p class="wa-otp-error"><?php echo esc_html( $usage['error'] ?? __( 'Could not load usage.', 'waloops-otp-login' ) ); ?></p>
			<?php endif; ?>
		</div>

		<?php if ( is_array( $usage ) && empty( $usage['error'] ) && 'platform_default' !== $sender_mode && null !== ( $usage['plan']['monthly_limit'] ?? null ) ) : ?>
			<div class="wa-otp-card wa-otp-brand-banner wa-otp-unlimited-banner">
				<div class="wa-otp-brand-copy">
					<span class="wa-otp-brand-tag"><?php esc_html_e( 'Starter Ecommerce · $9.99/month', 'waloops-otp-login' ); ?></span>
					<h2><?php esc_html_e( 'Go unlimited: never run out of login codes', 'waloops-otp-login' ); ?></h2>
					<p><?php esc_html_e( 'When your monthly OTPs run out, customers can\'t log in or register until next month. Starter removes the limit.', 'waloops-otp-login' ); ?></p>
					<ul>
						<li><?php esc_html_e( 'Unlimited WhatsApp OTPs, every month', 'waloops-otp-login' ); ?></li>
						<li>
							<?php
							printf(
								/* translators: 1: OTPs sent this month, 2: current monthly limit */
								esc_html__( 'No more counting: you\'ve used %1$s of %2$s this month', 'waloops-otp-login' ),
								esc_html( number_format_i18n( (int) ( $usage['usage']['sent_this_month'] ?? 0 ) ) ),
								esc_html( number_format_i18n( (int) $usage['plan']['monthly_limit'] ) )
							);
							?>
						</li>
						<li><?php esc_html_e( 'WhatsApp reminders for abandoned WooCommerce carts', 'waloops-otp-login' ); ?></li>
						<li><?php esc_html_e( 'Codes from your own WhatsApp Business number, with priority support', 'waloops-otp-login' ); ?></li>
					</ul>
					<p class="wa-otp-brand-actions">
						<a class="button button-primary" href="<?php echo esc_url( WA_OTP_Settings::dashboard_link_url( 'membership' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to unlimited', 'waloops-otp-login' ); ?></a>
						<a href="https://waloops.com/wordpress-otp-login#pricing" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Compare plans', 'waloops-otp-login' ); ?></a>
					</p>
				</div>
				<div class="wa-otp-unlimited-figure" aria-hidden="true">
					<span class="wa-otp-unlimited-from"><?php echo esc_html( number_format_i18n( (int) $usage['plan']['monthly_limit'] ) ); ?></span>
					<span class="wa-otp-chat-arrow">↓</span>
					<span class="wa-otp-unlimited-to">∞</span>
					<small><?php esc_html_e( 'OTPs a month', 'waloops-otp-login' ); ?></small>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( is_array( $usage ) && empty( $usage['error'] ) && 'platform_default' === $sender_mode ) : ?>
			<?php $wa_otp_brand = get_bloginfo( 'name' ) ? get_bloginfo( 'name' ) : __( 'Your Store', 'waloops-otp-login' ); ?>
			<div class="wa-otp-card wa-otp-brand-banner">
				<div class="wa-otp-brand-copy">
					<span class="wa-otp-brand-tag"><?php esc_html_e( 'Introduction plan · $5/month', 'waloops-otp-login' ); ?></span>
					<h2><?php esc_html_e( 'Send login codes from your own brand number', 'waloops-otp-login' ); ?></h2>
					<p><?php esc_html_e( 'Right now your customers get codes from our shared WALoops number. Switch to your own WhatsApp Business number and they see your name and logo instead, so they trust the message and finish logging in.', 'waloops-otp-login' ); ?></p>
					<ul>
						<li><?php esc_html_e( 'Your business name and logo on every code', 'waloops-otp-login' ); ?></li>
						<li><?php esc_html_e( 'Codes arrive in the same chat as your orders and support', 'waloops-otp-login' ); ?></li>
						<li>
							<?php
							printf(
								/* translators: 1: OTPs sent this month, 2: Free plan monthly limit */
								esc_html__( '1,000 OTPs a month, 10× Free (you\'ve used %1$d of %2$d this month)', 'waloops-otp-login' ),
								(int) ( $usage['usage']['sent_this_month'] ?? 0 ),
								(int) ( $usage['plan']['monthly_limit'] ?? 100 )
							);
							?>
						</li>
						<li><?php esc_html_e( 'Not sure how to connect your number? Our team sets it up with you.', 'waloops-otp-login' ); ?></li>
					</ul>
					<p class="wa-otp-brand-actions">
						<a class="button button-primary" href="<?php echo esc_url( WA_OTP_Settings::dashboard_link_url( 'membership' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade for $5/month', 'waloops-otp-login' ); ?></a>
						<a href="https://waloops.com/wordpress-otp-login#pricing" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Compare plans', 'waloops-otp-login' ); ?></a>
					</p>
					<p class="wa-otp-brand-note"><?php esc_html_e( 'Your own number needs a payment method on your WhatsApp account and a verified business (or a sending history) before Meta allows login codes from it. Until then, codes keep coming from our shared number.', 'waloops-otp-login' ); ?></p>
				</div>
				<div class="wa-otp-brand-preview" aria-hidden="true">
					<div class="wa-otp-chat is-shared">
						<span class="wa-otp-chat-avatar">W</span>
						<span class="wa-otp-chat-name"><?php esc_html_e( 'WALoops', 'waloops-otp-login' ); ?><small><?php esc_html_e( 'Now', 'waloops-otp-login' ); ?></small></span>
					</div>
					<span class="wa-otp-chat-arrow">↓</span>
					<div class="wa-otp-chat is-own">
						<span class="wa-otp-chat-avatar"><?php echo esc_html( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $wa_otp_brand, 0, 1 ) ) : strtoupper( substr( $wa_otp_brand, 0, 1 ) ) ); ?></span>
						<span class="wa-otp-chat-name"><?php echo esc_html( $wa_otp_brand ); ?><small><?php esc_html_e( 'With Introduction', 'waloops-otp-login' ); ?></small></span>
					</div>
					<div class="wa-otp-chat-bubble"><?php esc_html_e( '123456 is your verification code.', 'waloops-otp-login' ); ?></div>
				</div>
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wa-otp-settings-form">
		<?php wp_nonce_field( 'wa_otp_save_settings' ); ?>
		<input type="hidden" name="action" value="wa_otp_save_settings" />

		<div class="wa-otp-card">
		<h2><?php esc_html_e( 'Connection', 'waloops-otp-login' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="api_key"><?php esc_html_e( 'API Key', 'waloops-otp-login' ); ?></label></th>
				<td><input type="text" id="api_key" name="api_key" class="regular-text" value="<?php echo esc_attr( $settings['api_key'] ); ?>" /></td>
			</tr>
		</table>
		</div>

		<div class="wa-otp-card">
		<h2><?php esc_html_e( 'Login methods', 'waloops-otp-login' ); ?></h2>
		<p class="wa-otp-section-intro"><?php esc_html_e( 'How visitors receive their one-time code.', 'waloops-otp-login' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Send codes by', 'waloops-otp-login' ); ?></th>
				<td>
					<label><input type="checkbox" name="login_method_phone_enabled" <?php checked( ! empty( $settings['login_method_phone_enabled'] ) ); ?> /> <?php esc_html_e( 'WhatsApp OTP', 'waloops-otp-login' ); ?></label>
					<p class="description"><?php esc_html_e( 'Needs an API key (above). Ignored until you add one.', 'waloops-otp-login' ); ?></p>
					<label><input type="checkbox" name="login_method_email_otp_enabled" <?php checked( ! empty( $settings['login_method_email_otp_enabled'] ) ); ?> /> <?php esc_html_e( 'Email code (OTP)', 'waloops-otp-login' ); ?></label>
					<p class="description"><?php esc_html_e( 'Emails a 6-digit code — no API key or WhatsApp needed. A new email address becomes a new account; an existing one is logged in. Choose how the email is sent under Email delivery below.', 'waloops-otp-login' ); ?></p>
					<p>
						<label for="login_method_default"><?php esc_html_e( 'Open on', 'waloops-otp-login' ); ?></label>
						<select id="login_method_default" name="login_method_default">
							<option value="phone" <?php selected( $settings['login_method_default'], 'phone' ); ?>><?php esc_html_e( 'WhatsApp OTP', 'waloops-otp-login' ); ?></option>
							<option value="email" <?php selected( $settings['login_method_default'], 'email' ); ?>><?php esc_html_e( 'Email code', 'waloops-otp-login' ); ?></option>
						</select>
					</p>
					<p class="description"><?php esc_html_e( 'When both are on, visitors get tabs to switch between them; this is the tab shown first.', 'waloops-otp-login' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Email delivery', 'waloops-otp-login' ); ?></th>
				<td><?php WA_OTP_Mailer::render_fields( WA_OTP_Mailer::config( $settings ) ); ?></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Message style', 'waloops-otp-login' ); ?></th>
				<td>
					<select name="template_variant">
						<option value="expiry_security" <?php selected( $settings['template_variant'], 'expiry_security' ); ?>><?php esc_html_e( 'Code + "do not share" security notice', 'waloops-otp-login' ); ?></option>
						<option value="plain" disabled><?php esc_html_e( 'Code only (coming soon)', 'waloops-otp-login' ); ?></option>
						<option value="expiry" disabled><?php esc_html_e( 'Code + expiry notice (coming soon)', 'waloops-otp-login' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'WhatsApp only allows pre-approved wording for one-time-passcode messages. Only one is approved right now; more styles appear here automatically once additional ones are approved.', 'waloops-otp-login' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Username & password login', 'waloops-otp-login' ); ?></th>
				<td>
					<label><input type="checkbox" name="allow_password_fallback" <?php checked( ! empty( $settings['allow_password_fallback'] ) ); ?> /> <?php esc_html_e( 'Let visitors switch back to the normal username & password fields', 'waloops-otp-login' ); ?></label>
					<p class="description"><?php esc_html_e( 'WhatsApp OTP shows as the primary way to log in or register; the site\'s own username/password fields are tucked behind a small link. Turn this off to make WhatsApp OTP the only way in.', 'waloops-otp-login' ); ?></p>
				</td>
			</tr>
		</table>
		</div>

		<div class="wa-otp-card">
		<h2><?php esc_html_e( 'Appearance', 'waloops-otp-login' ); ?></h2>
		<p class="wa-otp-section-intro"><?php esc_html_e( 'How the login form looks on your site.', 'waloops-otp-login' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Form style', 'waloops-otp-login' ); ?></th>
				<td>
					<label><input type="radio" name="form_style" value="modern" <?php checked( $settings['form_style'], 'modern' ); ?> /> <?php esc_html_e( 'Modern', 'waloops-otp-login' ); ?></label><br />
					<label><input type="radio" name="form_style" value="minimal" <?php checked( $settings['form_style'], 'minimal' ); ?> /> <?php esc_html_e( 'Minimal', 'waloops-otp-login' ); ?></label><br />
					<label><input type="radio" name="form_style" value="card" <?php checked( $settings['form_style'], 'card' ); ?> /> <?php esc_html_e( 'Card', 'waloops-otp-login' ); ?></label>
				</td>
			</tr>
		</table>
		</div>

		<div class="wa-otp-card">
		<h2><?php esc_html_e( 'Where it shows', 'waloops-otp-login' ); ?></h2>
		<p class="wa-otp-section-intro"><?php esc_html_e( 'Pages that show the WhatsApp login form.', 'waloops-otp-login' ); ?></p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Show on', 'waloops-otp-login' ); ?></th>
				<td>
					<?php if ( class_exists( 'WooCommerce' ) ) : ?>
						<label><input type="checkbox" name="show_on_login" <?php checked( ! empty( $settings['show_on_login'] ) ); ?> /> <?php esc_html_e( 'WooCommerce My Account — Login', 'waloops-otp-login' ); ?></label><br />
						<label><input type="checkbox" name="show_on_register" <?php checked( ! empty( $settings['show_on_register'] ) ); ?> /> <?php esc_html_e( 'WooCommerce My Account — Register', 'waloops-otp-login' ); ?></label><br />
						<label><input type="checkbox" name="show_on_checkout" <?php checked( ! empty( $settings['show_on_checkout'] ) ); ?> /> <?php esc_html_e( 'WooCommerce checkout', 'waloops-otp-login' ); ?></label><br />
					<?php else : ?>
						<label><input type="checkbox" name="show_on_login" <?php checked( ! empty( $settings['show_on_login'] ) ); ?> /> <?php esc_html_e( 'Login page', 'waloops-otp-login' ); ?></label><br />
						<label><input type="checkbox" name="show_on_register" <?php checked( ! empty( $settings['show_on_register'] ) ); ?> /> <?php esc_html_e( 'Registration page', 'waloops-otp-login' ); ?></label><br />
					<?php endif; ?>
					<p class="description"><?php esc_html_e( 'Or place it anywhere with the [wa_otp_login] shortcode.', 'waloops-otp-login' ); ?></p>
				</td>
			</tr>
			<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'WordPress Login Page', 'waloops-otp-login' ); ?></th>
				<td>
					<label><input type="checkbox" name="show_on_wp_login" <?php checked( ! empty( $settings['show_on_wp_login'] ) ); ?> /> <?php esc_html_e( 'Login (wp-login.php)', 'waloops-otp-login' ); ?></label><br />
					<label><input type="checkbox" name="show_on_wp_register" <?php checked( ! empty( $settings['show_on_wp_register'] ) ); ?> /> <?php esc_html_e( 'Registration (wp-login.php)', 'waloops-otp-login' ); ?></label>
					<p class="description"><?php esc_html_e( 'Off by default — wp-login.php is WordPress\'s own backend login, typically used by site staff and admins rather than customers. Turn these on only if you also want WhatsApp OTP there.', 'waloops-otp-login' ); ?></p>
				</td>
			</tr>
			<?php endif; ?>
			<?php if ( defined( 'PMPRO_VERSION' ) ) : ?>
			<tr>
				<th scope="row"><?php esc_html_e( 'Paid Memberships Pro', 'waloops-otp-login' ); ?></th>
				<td>
					<label><input type="checkbox" name="pmpro_checkout_verify" <?php checked( ! empty( $settings['pmpro_checkout_verify'] ) ); ?> /> <?php esc_html_e( 'Verify the WhatsApp number on membership checkout', 'waloops-otp-login' ); ?></label>
					<p class="description"><?php esc_html_e( 'New members must verify their WhatsApp number with a code before checkout. The number is saved so they can log in with WhatsApp later.', 'waloops-otp-login' ); ?></p>
				</td>
			</tr>
			<?php endif; ?>
		</table>
		</div>

		<?php if ( class_exists( 'WooCommerce' ) && 'starter' === $plan_key && $is_member ) : ?>
		<div class="wa-otp-card">
		<h2><?php esc_html_e( 'WooCommerce', 'waloops-otp-login' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><?php esc_html_e( 'Abandoned Cart Reminder', 'waloops-otp-login' ); ?></th>
				<td>
					<label><input type="checkbox" name="abandoned_cart_tracking" <?php checked( ! empty( $settings['abandoned_cart_tracking'] ) ); ?> /> <?php esc_html_e( 'Send a WhatsApp reminder when a shopper enters a phone number at checkout and leaves without ordering', 'waloops-otp-login' ); ?></label><br />
					<p class="description">
						<?php esc_html_e( 'Wait', 'waloops-otp-login' ); ?>
						<input type="number" min="1" name="abandoned_cart_delay_minutes" value="<?php echo esc_attr( $settings['abandoned_cart_delay_minutes'] ); ?>" style="width: 60px;" />
						<?php esc_html_e( 'minute(s) of inactivity before treating a cart as abandoned. Build the actual reminder message as a "Checkout Abandoned" Connection under Automation in your WALoops account — this only controls whether WordPress reports the cart to it.', 'waloops-otp-login' ); ?>
					</p>
					<p class="description">
						<?php
						printf(
							/* translators: %s: the site's own wp-cron.php URL */
							esc_html__( 'This timer relies on WordPress\'s own cron, which only runs when someone visits your site — on a low-traffic store, reminders can go out later than the wait time above. For reliable, on-time delivery, ask your host to add a real server cron job calling %s every minute or two (most hosts have a "Cron Jobs" section in their control panel).', 'waloops-otp-login' ),
							'<code>' . esc_html( site_url( 'wp-cron.php' ) ) . '</code>'
						);
						?>
					</p>
				</td>
			</tr>
		</table>
		</div>
		<?php endif; ?>

		<?php submit_button( __( 'Save Settings', 'waloops-otp-login' ) ); ?>
	</form>

</div>
