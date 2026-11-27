<?php
/**
 * A one-time "rate us" notice, shown only after the store has seen the plugin
 * work: 20 visitors signed in with a WhatsApp code, at least a week after it
 * was first activated.
 *
 * It appears to administrators on the Dashboard, the Plugins screen and this
 * plugin's own settings page, never anywhere else. It is dismissible, and every
 * button settles it: "Leave a review" and "I already did" hide it for good,
 * "Maybe later" hides it for 30 days. Nothing is sent anywhere; the review
 * link simply opens the plugin's page on WordPress.org.
 *
 * @package WA_OTP_Login
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Review_Notice {

	const OPTION     = 'wa_otp_login_review_notice';
	const LOGINS     = 20;
	const MIN_DAYS   = 7;
	const SNOOZE     = 30;
	const REVIEW_URL = 'https://wordpress.org/support/plugin/waloops-otp-login/reviews/#new-post';

	public static function init() {
		add_action( 'wa_otp_login_verified', array( __CLASS__, 'count_login' ) );
		if ( is_admin() ) {
			add_action( 'admin_notices', array( __CLASS__, 'render' ) );
			add_action( 'admin_post_wa_otp_login_review_notice', array( __CLASS__, 'handle' ) );
		}
	}

	/**
	 * Stored state: first seen, sign-ins counted, and the notice's status
	 * ('' = not settled, 'later' = snoozed until `until`, 'done' = never again).
	 *
	 * @return array
	 */
	private static function state() {
		$state = get_option( self::OPTION );
		if ( ! is_array( $state ) ) {
			$state = array(
				'since'  => time(),
				'logins' => 0,
				'status' => '',
				'until'  => 0,
			);
			update_option( self::OPTION, $state, false );
		}
		return $state;
	}

	public static function count_login() {
		$state = self::state();
		if ( 'done' === $state['status'] || $state['logins'] >= self::LOGINS ) {
			return;
		}
		++$state['logins'];
		update_option( self::OPTION, $state, false );
	}

	private static function due() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return false;
		}
		$state = self::state();
		if ( 'done' === $state['status'] || ( 'later' === $state['status'] && time() < $state['until'] ) ) {
			return false;
		}
		return $state['logins'] >= self::LOGINS && time() - $state['since'] >= self::MIN_DAYS * DAY_IN_SECONDS;
	}

	public static function render() {
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins', 'toplevel_page_' . WA_OTP_Settings::PAGE_SLUG ), true ) ) {
			return;
		}
		if ( ! self::due() ) {
			return;
		}
		$link = static function ( $choice ) {
			return wp_nonce_url( admin_url( 'admin-post.php?action=wa_otp_login_review_notice&choice=' . $choice ), 'wa_otp_login_review_notice' );
		};
		?>
		<div class="notice notice-info">
			<p><strong><?php esc_html_e( 'Your visitors are signing in with WhatsApp OTP Login.', 'waloops-otp-login' ); ?></strong></p>
			<p><?php esc_html_e( 'If it is working well for your store, would you leave a short review on WordPress.org? It takes a minute and helps other site owners find the plugin.', 'waloops-otp-login' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( $link( 'review' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Leave a review', 'waloops-otp-login' ); ?></a>
				<a class="button" href="<?php echo esc_url( $link( 'later' ) ); ?>"><?php esc_html_e( 'Maybe later', 'waloops-otp-login' ); ?></a>
				<a class="button-link" style="margin-left:8px;" href="<?php echo esc_url( $link( 'done' ) ); ?>"><?php esc_html_e( 'I already did', 'waloops-otp-login' ); ?></a>
			</p>
		</div>
		<?php
	}

	public static function handle() {
		check_admin_referer( 'wa_otp_login_review_notice' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'waloops-otp-login' ) );
		}
		$choice = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : '';
		$state  = self::state();
		if ( 'later' === $choice ) {
			$state['status'] = 'later';
			$state['until']  = time() + self::SNOOZE * DAY_IN_SECONDS;
		} else {
			$state['status'] = 'done';
		}
		update_option( self::OPTION, $state, false );

		if ( 'review' === $choice ) {
			wp_redirect( self::REVIEW_URL ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- fixed WordPress.org URL, not user input.
			exit;
		}
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
}

WA_OTP_Review_Notice::init();
