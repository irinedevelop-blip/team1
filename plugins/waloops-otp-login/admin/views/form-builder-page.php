<?php
/**
 * Form Builder page view. Rendered by WA_OTP_Form_Builder::render_page() —
 * expects $settings, $catalog in scope.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$wa_otp_enabled_fields = is_array( $settings['register_fields'] ) ? $settings['register_fields'] : array();
?>
<div class="wrap wa-otp-settings">
	<h1><?php esc_html_e( 'Form Builder', 'waloops-otp-login' ); ?></h1>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display flag from handle_save()'s own wp_safe_redirect(), not a state-changing action. ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Form fields saved.', 'waloops-otp-login' ); ?></p></div>
	<?php endif; ?>

	<div class="wa-otp-card">
		<h2><?php esc_html_e( 'Login Form', 'waloops-otp-login' ); ?></h2>
		<p><label><input type="checkbox" checked="checked" disabled="disabled" /> <?php esc_html_e( 'Mobile Number (WhatsApp)', 'waloops-otp-login' ); ?></label></p>
		<p class="description"><?php esc_html_e( 'The Login form only ever asks for a WhatsApp number — that\'s all OTP login needs, so this isn\'t configurable.', 'waloops-otp-login' ); ?></p>
	</div>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="wa-otp-card">
		<?php wp_nonce_field( 'wa_otp_save_form_fields' ); ?>
		<input type="hidden" name="action" value="wa_otp_save_form_fields" />

		<h2><?php esc_html_e( 'Register Form', 'waloops-otp-login' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Mobile Number and Full Name are always collected at registration. Tick any other fields you\'d like to add.', 'waloops-otp-login' ); ?></p>

		<p><label><input type="checkbox" checked="checked" disabled="disabled" /> <?php esc_html_e( 'Mobile Number (WhatsApp)', 'waloops-otp-login' ); ?> — <em><?php esc_html_e( 'always included', 'waloops-otp-login' ); ?></em></label></p>
		<p><label><input type="checkbox" checked="checked" disabled="disabled" /> <?php esc_html_e( 'Full Name', 'waloops-otp-login' ); ?> — <em><?php esc_html_e( 'always included', 'waloops-otp-login' ); ?></em></label></p>

		<?php foreach ( $catalog as $key => $field ) : ?>
			<?php if ( ! empty( $field['locked'] ) ) : continue; endif; ?>
			<p>
				<label>
					<input type="checkbox" name="register_fields[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $wa_otp_enabled_fields, true ) ); ?> />
					<?php echo esc_html( $field['label'] ); ?>
				</label>
			</p>
		<?php endforeach; ?>

		<?php submit_button( __( 'Save Form Fields', 'waloops-otp-login' ) ); ?>
	</form>
</div>
