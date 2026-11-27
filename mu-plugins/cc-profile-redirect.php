<?php
/**
 * Plugin Name: CSS Cable — редирект на заполнение профиля
 * Description: Сразу после регистрации или при входе, если поля профиля пользователя не заполнены, отправляет на страницу /my-account/edit-account/.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Куда отправлять на заполнение профиля.
 */
function cc_profile_redirect_target(): string {
	return 'https://cssteam.kz/my-account/edit-account/';
}

/**
 * Обязательные поля профиля.
 *
 * Поля WordPress: first_name, last_name, billing_phone и т.д.
 * Поля B2B-плагина: _cc_company_name, _cc_contract_number и т.д.
 *
 * Список можно изменить фильтром cc_profile_required_fields.
 */
function cc_profile_get_required_fields(): array {
	return apply_filters(
		'cc_profile_required_fields',
		array( 'first_name', 'last_name', )
	);
}

/**
 * Все ли обязательные поля заполнены.
 */
function cc_profile_fields_filled( int $user_id ): bool {
	$user = get_userdata( $user_id );

	if ( ! $user ) {
		return true;
	}

	foreach ( cc_profile_get_required_fields() as $field ) {
		$field = (string) $field;

		$value = 0 === strpos( $field, '_cc_' )
			? (string) get_user_meta( $user_id, $field, true )
			: (string) $user->get( $field );

		if ( '' === trim( $value ) ) {
			return false;
		}
	}

	return true;
}

/**
 * 1. Сразу после регистрации (wp-login.php?action=register и форма WooCommerce).
 */
add_filter( 'registration_redirect', function (): string {
	return cc_profile_redirect_target();
}, 999 );

add_filter( 'woocommerce_registration_redirect', function (): string {
	return cc_profile_redirect_target();
}, 999 );

/**
 * 2. При входе в кабинет, если поля не заполнены.
 */
function cc_profile_login_redirect( string $redirect_to, int $user_id ): string {
	if ( ! cc_profile_fields_filled( $user_id ) ) {
		return cc_profile_redirect_target();
	}

	return $redirect_to;
}

add_filter( 'login_redirect', function ( $redirect_to, $requested, $user ) {
	if ( $user instanceof WP_User ) {
		return cc_profile_login_redirect( (string) $redirect_to, $user->ID );
	}

	return $redirect_to;
}, 999, 3 );

add_filter( 'woocommerce_login_redirect', function ( string $redirect_to, $user ) {
	$user_id = $user instanceof WP_User ? $user->ID : 0;

	return $user_id
		? cc_profile_login_redirect( $redirect_to, $user_id )
		: $redirect_to;
}, 999, 2 );

/**
 * 3. Страховка: если пользователь с незаполненным профилем гуляет по сайту
 *    (автовход после регистрации, соцсети, пароль из письма и т.п.) —
 *    отправляем на заполнение профиля.
 */
add_action( 'template_redirect', function (): void {
	if ( is_admin() || wp_doing_ajax() || is_feed() ) {
		return;
	}

	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return;
	}

	if ( defined( 'WP_CLI' ) && WP_CLI ) {
		return;
	}

	$user_id = get_current_user_id();

	if ( ! $user_id ) {
		return;
	}

	// Администраторам не мешаем — они работают из консоли.
	if ( current_user_can( 'manage_options' ) ) {
		return;
	}

	// Профиль заполнен — ничего не делаем.
	if ( cc_profile_fields_filled( $user_id ) ) {
		return;
	}

	// Уже на странице редактирования профиля — не зацикливаемся.
	$edit_url = cc_profile_redirect_target();
	$current  = home_url( add_query_arg( array() ) );

	if ( 0 === strpos( $current, untrailingslashit( $edit_url ) ) ) {
		return;
	}

	// Не мешаем сохранению формы профиля.
	if ( isset( $_POST['save_account_details'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}

	wp_safe_redirect( $edit_url, 302 );
	exit;
}, 999 );
