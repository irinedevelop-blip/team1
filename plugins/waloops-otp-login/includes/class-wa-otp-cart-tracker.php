<?php
/**
 * WooCommerce abandoned-cart reminder — Starter-plan members only. Unlike a
 * typical "abandoned cart" integration, this plugin doesn't need to poll a
 * remote tracking table: it already runs inside WordPress, so it holds the
 * cart snapshot itself (a transient, keyed by the visitor's WC_Session id)
 * and schedules its own delayed WP-Cron check — rescheduled on every
 * checkout field change, cancelled outright once the order completes.
 * WA_OTP_Api_Client::notify_cart_abandoned() is only ever called once that
 * check fires and finds the cart still there. See
 * api/automation/woocommerce_abandoned_cart.php on the backend for what
 * happens next.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class WA_OTP_Cart_Tracker {

	const CRON_HOOK = 'wa_otp_cart_abandoned_check';

	public static function init() {
		// Same plugins_loaded/priority-20 timing as WA_OTP_Auth::register_form_hooks()
		// — class_exists('WooCommerce') is unreliable any earlier (see that
		// method's docblock for why).
		add_action( 'plugins_loaded', array( __CLASS__, 'register_hooks' ), 20 );
		add_action( self::CRON_HOOK, array( __CLASS__, 'check_abandoned' ) );
	}

	/**
	 * Deliberately independent of show_on_login/show_on_register/
	 * show_on_checkout — this reminder isn't the OTP login widget, it's its
	 * own feature keyed only on abandoned_cart_tracking, and must keep
	 * working even on a site that has the WhatsApp OTP login/register/
	 * checkout widget switched off entirely.
	 */
	public static function register_hooks() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		// WALoops WhatsApp for WooCommerce owns abandoned cart reminders when
		// it is active — two trackers would send the shopper two reminders.
		if ( defined( 'WLWA_VERSION' ) ) {
			return;
		}

		$settings = wa_otp_login_get_settings();
		if ( empty( $settings['abandoned_cart_tracking'] ) || empty( $settings['api_key'] ) ) {
			return;
		}

		// Starter-plan + member gate: enforced for real in cart_abandoned.php
		// (this is only what decides whether the plugin bothers watching
		// checkout at all). Cached by class-wa-otp-settings.php's usage()
		// call rather than fetched here, so a storefront checkout page load
		// never makes its own API round trip just to check eligibility.
		if ( 'starter' !== ( $settings['_cached_plan_key'] ?? '' ) || empty( $settings['_cached_is_member'] ) ) {
			return;
		}

		add_action( 'woocommerce_checkout_update_order_review', array( __CLASS__, 'track_checkout_fields' ) );
		add_action( 'woocommerce_thankyou', array( __CLASS__, 'clear_on_order_complete' ) );
	}

	/**
	 * Stores the current cart snapshot in a transient and (re)schedules a
	 * single WP-Cron event `abandoned_cart_delay_minutes` from now to check
	 * whether it's still there — unscheduling any previous check for this
	 * session first, so only the latest checkout activity's timer counts.
	 * Nothing is sent to the WALoops backend from here. Fires as soon as
	 * either a phone number or an email is present — a phone-having cart is
	 * tagged channel=phone (the only channel actually sent today), an
	 * email-only cart is tagged channel=email (reported, not yet acted on).
	 */
	public static function track_checkout_fields( $post_data ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		parse_str( (string) $post_data, $fields );
		$phone = isset( $fields['billing_phone'] ) ? sanitize_text_field( wp_unslash( $fields['billing_phone'] ) ) : '';
		$has_phone = strlen( preg_replace( '/[^0-9]/', '', $phone ) ) >= 8;
		if ( ! $has_phone ) {
			$phone = '';
		}

		$email = isset( $fields['billing_email'] ) ? sanitize_email( wp_unslash( $fields['billing_email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			$email = '';
		}

		if ( ! $has_phone && ! $email ) {
			return; // nothing to reach this shopper with yet
		}

		// 'phone' whenever we have one — that's the only channel this plugin
		// can actually send a reminder through today (WhatsApp). 'email' is
		// carried along and reported either way so a future email-send path
		// (see readme.txt/roadmap) has something to key off without another
		// round of plugin changes; the backend doesn't act on it yet.
		$channel = $has_phone ? 'phone' : 'email';

		$session_token = self::get_session_token();
		if ( ! $session_token ) {
			return;
		}

		$items = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$product = $item['data'];
			$items[]  = array(
				'name' => $product ? $product->get_name() : '',
				'sku'  => $product ? $product->get_sku() : '',
				'qty'  => (int) $item['quantity'],
			);
		}

		$first_name = isset( $fields['billing_first_name'] ) ? sanitize_text_field( wp_unslash( $fields['billing_first_name'] ) ) : '';
		$last_name  = isset( $fields['billing_last_name'] ) ? sanitize_text_field( wp_unslash( $fields['billing_last_name'] ) ) : '';

		$snapshot = array(
			'session_token' => $session_token,
			'phone'         => $phone,
			'email'         => $email,
			'channel'       => $channel,
			'name'          => trim( $first_name . ' ' . $last_name ),
			'total'         => (string) WC()->cart->get_total( 'edit' ),
			'currency'      => get_woocommerce_currency(),
			'checkout_url'  => wc_get_checkout_url(),
			'coupon_codes'  => implode( ', ', WC()->cart->get_applied_coupons() ),
			'items'         => $items,
			'site_url'      => home_url(),
		);

		set_transient( 'wa_otp_cart_' . $session_token, $snapshot, DAY_IN_SECONDS );

		$settings      = wa_otp_login_get_settings();
		$delay_minutes = max( 1, (int) ( $settings['abandoned_cart_delay_minutes'] ?? 30 ) );

		wp_clear_scheduled_hook( self::CRON_HOOK, array( $session_token ) );
		wp_schedule_single_event( time() + ( $delay_minutes * MINUTE_IN_SECONDS ), self::CRON_HOOK, array( $session_token ) );
	}

	/**
	 * WP-Cron callback: if the snapshot is still there — the cart wasn't
	 * cleared by a completed order, and no newer checkout activity
	 * rescheduled this same check to a later time — the cart is genuinely
	 * abandoned. Reports it to the backend exactly once and clears the
	 * transient either way.
	 */
	public static function check_abandoned( $session_token ) {
		$snapshot = get_transient( 'wa_otp_cart_' . $session_token );
		if ( ! $snapshot ) {
			return;
		}
		delete_transient( 'wa_otp_cart_' . $session_token );

		WA_OTP_Api_Client::notify_cart_abandoned( $snapshot );
	}

	public static function clear_on_order_complete( $order_id ) {
		$session_token = self::get_session_token();
		if ( ! $session_token ) {
			return;
		}
		delete_transient( 'wa_otp_cart_' . $session_token );
		wp_clear_scheduled_hook( self::CRON_HOOK, array( $session_token ) );
	}

	private static function get_session_token() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return '';
		}
		return (string) WC()->session->get_customer_id();
	}
}

WA_OTP_Cart_Tracker::init();
