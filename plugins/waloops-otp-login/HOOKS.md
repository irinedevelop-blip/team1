# WALoops OTP Login — Hooks Reference

This plugin builds on WordPress's and WooCommerce's own login/registration
APIs — it never reimplements `wp_insert_user()`, `wp_set_auth_cookie()`, or
core's `wp_login`/`user_register` actions. Because of that, **standard
WordPress/WooCommerce hooks still fire** exactly as they would for a normal
password login (see "Standard hooks that already work" below). The hooks
below are this plugin's *own* actions/filters, added so a theme or plugin can
customize its behavior without editing plugin files.

All hook names are prefixed `wa_otp_login_`.

## Actions

| Hook | Fires | Arguments |
|---|---|---|
| `wa_otp_login_before_render` | Immediately before the OTP form markup is built (shortcode, auto-injected login/register hooks, or checkout) | `$context` ('login' or 'register') |
| `wa_otp_login_after_render` | Immediately after the OTP form markup is built | `$context, $html` |

WordPress's own **`wp_login`** action fires after a successful OTP login
(see `WA_OTP_User::log_in()`), and **`user_register`** fires when a
brand-new account is created on first-ever OTP registration (via
`wp_insert_user()`) — so welcome emails, CRM sync, or anything else already
hooked into normal WordPress login/registration keeps working for accounts
created via WhatsApp OTP.

## Filters

| Hook | Filters | Arguments | Return |
|---|---|---|---|
| `wa_otp_login_show_logged_in_notice` | Whether a logged-in visitor sees the "You are already logged in as X. Log out?" notice in place of the form (shortcode and login/register hooks only — the checkout placement just stays silent for a logged-in shopper instead, since that's the expected case there) | `$show (bool, default true), $context` | `bool` |
| `wa_otp_login_form_title` | The heading shown above the phone field | `$title, $context` | `string` |
| `wa_otp_login_form_description` | The short description shown under the title | `$description, $context` | `string` |
| `wa_otp_login_redirect` | Where a successful OTP login/registration redirects to | `$redirect_url, $user (WP_User)` | `string` |
| `wa_otp_login_email_login_allowed` | Whether a verified emailed code may log in as the account that owns the email (email-code login only) | `$allowed (bool, default true), $user (WP_User)` | `bool` |
| `wa_otp_login_new_user_role` | The WordPress role assigned to a brand-new account created on first-ever OTP login. Use this to map Listeo's account-type (guest/owner) or any other signal to a custom role. The role is always checked against `get_role()` so an unrecognised slug is ignored by `wp_insert_user()`. | `$role (string, default 'subscriber'), $method ('phone'\|'email')` | `string` |
| `wa_otp_login_listeo_roles` | Array of Listeo account-type slugs (posted as `wa_otp_role` from the register form) that the plugin will accept and map to a WordPress role. Any slug not in this list, not registered with `register_role()`, or that carries a privileged capability (`manage_options`, `edit_users`, etc.) is silently ignored. | `$roles (array, default ['guest','owner','seller'])` | `array` |

Note: `$context` ('login' or 'register') only ever changes the title/description
wording — a verified WhatsApp number resolves to (or auto-creates) the same
account either way, so there's no separate "login-only" or "register-only"
outcome to filter.

## Example: hide the "already logged in" notice everywhere

```php
add_filter( 'wa_otp_login_show_logged_in_notice', '__return_false' );
```

## Example: redirect new customers to the shop instead of wp-admin

```php
add_filter( 'wa_otp_login_redirect', function ( $url, $user ) {
    return wc_get_page_permalink( 'shop' );
}, 10, 2 );
```

## Standard hooks that already work

Because this plugin calls WordPress's and WooCommerce's own APIs directly
rather than hand-rolling them, the following core hooks fire exactly as they
do for a normal password login — no OTP-specific equivalent is needed:

- `wp_login`, `wp_login_failed`, `set_current_user`, `clear_auth_cookie` —
  fired via `wp_set_auth_cookie()`/`do_action( 'wp_login' )` in
  `WA_OTP_User::log_in()`, the same entry point core's own `wp_signon()` uses.
- `user_register`, `profile_update` — fired by `wp_insert_user()` in
  `WA_OTP_User::find_or_create()` when a new account is created.
- `login_form`, `register_form`, `woocommerce_login_form`,
  `woocommerce_register_form` — this plugin is itself a callback on these,
  so anything else also hooked into them still renders alongside it.

## Example: no email-code login for administrators

```php
add_filter( 'wa_otp_login_email_login_allowed', function ( $allowed, $user ) {
    return $allowed && ! user_can( $user, 'manage_options' );
}, 10, 2 );
```
