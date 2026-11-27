<?php
/**
 * "Integrations" submenu under WhatsApp OTP: every place the plugin plugs
 * into (login form placements and the "WhatsApp OTP Verify" field for form
 * plugins), whether that plugin is active on this site, and step-by-step
 * setup for each. Read-only — nothing here is saved.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Integrations {

	const PAGE_SLUG = 'wa-otp-integrations';

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'add_menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
	}

	public static function add_menu() {
		add_submenu_page(
			WA_OTP_Settings::PAGE_SLUG,
			__( 'Integrations', 'waloops-otp-login' ),
			__( 'Integrations', 'waloops-otp-login' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	public static function enqueue_admin_assets( $hook ) {
		if ( strpos( (string) $hook, self::PAGE_SLUG ) === false ) {
			return;
		}
		wp_enqueue_style( 'wa-otp-admin', WA_OTP_LOGIN_URL . 'assets/css/admin.css', array(), WA_OTP_LOGIN_VERSION );
	}

	/**
	 * Each integration: name, what it adds, whether its plugin is active
	 * (null = built in, always available), and the setup steps. Steps may
	 * contain <code>/<strong> only (run through wp_kses on output).
	 */
	public static function get_integrations() {
		$settings_url = admin_url( 'admin.php?page=' . WA_OTP_Settings::PAGE_SLUG );

		return array(
			'login' => array(
				'title' => __( 'Login & registration form', 'waloops-otp-login' ),
				'intro' => __( 'Let visitors log in or create an account with a WhatsApp code.', 'waloops-otp-login' ),
				'items' => array(
					array(
						'name'   => class_exists( 'WooCommerce' ) ? __( 'WooCommerce My Account & checkout', 'waloops-otp-login' ) : __( 'WordPress login & registration pages', 'waloops-otp-login' ),
						'adds'   => __( 'Built in', 'waloops-otp-login' ),
						'active' => null,
						'steps'  => array(
							/* translators: %s: link to the settings page */
							sprintf( __( 'Open <a href="%s">WhatsApp OTP → Settings</a>.', 'waloops-otp-login' ), esc_url( $settings_url ) ),
							__( 'Under <strong>Where it shows</strong>, tick the pages you want.', 'waloops-otp-login' ),
							__( 'Click <strong>Save Settings</strong>. The WhatsApp option now appears on those pages.', 'waloops-otp-login' ),
						),
					),
					array(
						'name'   => __( 'Shortcode (any page or widget)', 'waloops-otp-login' ),
						'adds'   => __( 'Built in', 'waloops-otp-login' ),
						'active' => null,
						'steps'  => array(
							__( 'Edit the page, post or widget where the form should go.', 'waloops-otp-login' ),
							__( 'Add <code>[wa_otp_login]</code> for the login form, or <code>[wa_otp_login context="register"]</code> for the registration form.', 'waloops-otp-login' ),
							__( 'Fields on the registration form are chosen in <strong>WhatsApp OTP → Form Builder</strong>.', 'waloops-otp-login' ),
						),
					),
					array(
						'name'   => 'Elementor',
						'adds'   => __( 'Widget', 'waloops-otp-login' ),
						'active' => class_exists( '\Elementor\Plugin' ),
						'steps'  => array(
							__( 'Edit the page with Elementor.', 'waloops-otp-login' ),
							__( 'Search the widget panel for <strong>WhatsApp OTP Login</strong> (in the General group) and drag it onto the page.', 'waloops-otp-login' ),
							__( 'In the widget settings, set <strong>Mode</strong> to Login or Register, then Update.', 'waloops-otp-login' ),
						),
					),
					array(
						'name'   => 'WPBakery Page Builder',
						'adds'   => __( 'Element', 'waloops-otp-login' ),
						'active' => defined( 'WPB_VC_VERSION' ),
						'steps'  => array(
							__( 'Edit the page with WPBakery and click <strong>Add Element</strong>.', 'waloops-otp-login' ),
							__( 'Pick <strong>WhatsApp OTP Login</strong> from the Content tab.', 'waloops-otp-login' ),
							__( 'Set <strong>Mode</strong> to Login or Register, save the element, then Update the page.', 'waloops-otp-login' ),
						),
					),
				),
			),
			'verify' => array(
				'title' => __( 'Verify phone numbers on your forms', 'waloops-otp-login' ),
				'intro' => __( 'Add a "WhatsApp OTP Verify" field to a form. The form can\'t be sent until the visitor confirms their number with a WhatsApp code, which stops fake numbers and spam.', 'waloops-otp-login' ),
				'items' => array(
					array(
						'name'   => 'Contact Form 7',
						'adds'   => __( 'Form tag', 'waloops-otp-login' ),
						'active' => class_exists( 'WPCF7' ),
						'steps'  => array(
							__( 'Go to <strong>Contact → Contact Forms</strong> and edit your form.', 'waloops-otp-login' ),
							__( 'In the Form tab, add <code>[wa_otp_verify* your-phone]</code> where the phone field should be (the * makes it required).', 'waloops-otp-login' ),
							__( 'Optional: <code>country:SG</code> sets the default dial code, and <code>autosubmit</code> sends the form as soon as the number is verified, for example <code>[wa_otp_verify* your-phone country:SG autosubmit]</code>.', 'waloops-otp-login' ),
							__( 'Optional: <code>atsubmit</code> keeps the number field where you put the tag but moves the Send OTP button and the code box to the end of the form, in place of the submit button. Verifying the code sends the form, for example <code>[wa_otp_verify* your-phone atsubmit]</code>.', 'waloops-otp-login' ),
							__( 'Optional: change the button text with quoted words at the end. The first sets the send button, the second the Verify button, for example <code>[wa_otp_verify* your-phone atsubmit "Verify with WhatsApp" "Confirm"]</code>.', 'waloops-otp-login' ),
							__( 'To get the number in the email, add <code>[your-phone]</code> in the Mail tab. Save the form.', 'waloops-otp-login' ),
							__( 'Verify an email address instead: turn on <strong>Email code (OTP)</strong> under Login methods in Settings, then add <code>[wa_otp_email_verify* your-email]</code>. The visitor gets a 6-digit code by email (sent the way you set under Email delivery). <code>autosubmit</code> and <code>atsubmit</code> work here too. With Email code off, the tag is a normal email field.', 'waloops-otp-login' ),
						),
					),
					array(
						'name'   => 'WPForms',
						'adds'   => __( 'Field', 'waloops-otp-login' ),
						'active' => function_exists( 'wpforms' ),
						'steps'  => array(
							__( 'Go to <strong>WPForms → All Forms</strong> and edit your form.', 'waloops-otp-login' ),
							__( 'Under <strong>Fancy Fields</strong>, drag <strong>WhatsApp OTP Verify</strong> into the form.', 'waloops-otp-login' ),
							__( 'Set its label (and Required if you like), then Save.', 'waloops-otp-login' ),
						),
					),
					array(
						'name'   => 'Gravity Forms',
						'adds'   => __( 'Field', 'waloops-otp-login' ),
						'active' => class_exists( 'GFForms' ),
						'steps'  => array(
							__( 'Go to <strong>Forms</strong> and edit your form.', 'waloops-otp-login' ),
							__( 'Under <strong>Advanced Fields</strong>, add <strong>WhatsApp OTP Verify</strong>.', 'waloops-otp-login' ),
							__( 'Set its label, then Save Form.', 'waloops-otp-login' ),
						),
					),
					array(
						'name'   => 'Formidable Forms',
						'adds'   => __( 'Field', 'waloops-otp-login' ),
						'active' => class_exists( 'FrmForm' ),
						'steps'  => array(
							__( 'Go to <strong>Formidable → Forms</strong> and edit your form.', 'waloops-otp-login' ),
							__( 'In the field list, add <strong>WhatsApp OTP Verify</strong>.', 'waloops-otp-login' ),
							__( 'Set its label, then Update.', 'waloops-otp-login' ),
						),
					),
					array(
						'name'   => 'Ninja Forms',
						'adds'   => __( 'Field (beta)', 'waloops-otp-login' ),
						'active' => class_exists( 'Ninja_Forms' ),
						'steps'  => array(
							__( 'Go to <strong>Ninja Forms → Dashboard</strong> and edit your form.', 'waloops-otp-login' ),
							__( 'Add a field and pick <strong>WhatsApp OTP Verify</strong> from the Miscellaneous section.', 'waloops-otp-login' ),
							__( 'Publish the form. Ninja Forms support is in beta, so send yourself a test entry first.', 'waloops-otp-login' ),
						),
					),
				),
			),
		);
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings   = wa_otp_login_get_settings();
		$step_html  = array(
			'a'      => array( 'href' => array() ),
			'code'   => array(),
			'strong' => array(),
		);
		?>
		<div class="wrap wa-otp-settings wa-otp-integrations">
			<h1><?php esc_html_e( 'Integrations', 'waloops-otp-login' ); ?></h1>
			<p class="wa-otp-section-intro"><?php esc_html_e( 'Everywhere WhatsApp OTP works on your site. Click "How to configure" on any card for the steps.', 'waloops-otp-login' ); ?></p>

			<?php if ( empty( $settings['api_key'] ) ) : ?>
				<div class="notice notice-warning inline"><p>
					<?php
					printf(
						/* translators: %s: link to the settings page */
						wp_kses( __( 'Add your API key in <a href="%s">Settings</a> first; none of these send codes without it.', 'waloops-otp-login' ), $step_html ),
						esc_url( admin_url( 'admin.php?page=' . WA_OTP_Settings::PAGE_SLUG ) )
					);
					?>
				</p></div>
			<?php endif; ?>

			<?php foreach ( self::get_integrations() as $group ) : ?>
				<h2 class="wa-otp-integrations-group"><?php echo esc_html( $group['title'] ); ?></h2>
				<p class="wa-otp-section-intro"><?php echo esc_html( $group['intro'] ); ?></p>
				<div class="wa-otp-integrations-grid">
					<?php foreach ( $group['items'] as $item ) : ?>
						<div class="wa-otp-integration">
							<div class="wa-otp-integration-head">
								<strong><?php echo esc_html( $item['name'] ); ?></strong>
								<?php if ( null === $item['active'] ) : ?>
									<span class="wa-otp-badge is-builtin"><?php esc_html_e( 'Always available', 'waloops-otp-login' ); ?></span>
								<?php elseif ( $item['active'] ) : ?>
									<span class="wa-otp-badge is-active"><?php esc_html_e( 'Active on this site', 'waloops-otp-login' ); ?></span>
								<?php else : ?>
									<span class="wa-otp-badge"><?php esc_html_e( 'Not installed', 'waloops-otp-login' ); ?></span>
								<?php endif; ?>
							</div>
							<span class="wa-otp-integration-adds"><?php echo esc_html( $item['adds'] ); ?></span>
							<details>
								<summary class="button"><?php esc_html_e( 'How to configure', 'waloops-otp-login' ); ?></summary>
								<ol>
									<?php foreach ( $item['steps'] as $step ) : ?>
										<li><?php echo wp_kses( $step, $step_html ); ?></li>
									<?php endforeach; ?>
								</ol>
							</details>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endforeach; ?>

			<div class="wa-otp-card">
				<h2><?php esc_html_e( 'Using another form plugin?', 'waloops-otp-login' ); ?></h2>
				<p><?php esc_html_e( 'Elementor Pro Forms, Fluent Forms and SureForms aren\'t supported yet. Tell us which one you use and we\'ll look at adding it.', 'waloops-otp-login' ); ?></p>
				<p><a class="button" href="<?php echo esc_url( WA_OTP_Settings::dashboard_link_url( 'dashboard' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open WALoops dashboard ↗', 'waloops-otp-login' ); ?></a></p>
			</div>
		</div>
		<?php
	}
}

WA_OTP_Integrations::init();
