<?php
defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WALoops_Telemetry_1_0' ) ) {
	class WALoops_Telemetry_1_0 {
		const ENDPOINT = 'https://app.waloops.com/api/plugin_events.php';

		private $slug;
		private $key_slug;
		private $name;
		private $file;
		private $version;
		private $option;
		private $choice_action;
		private $feedback_action;

		public function __construct( $args ) {
			$this->slug            = sanitize_key( isset( $args['slug'] ) ? $args['slug'] : '' );
			$this->key_slug        = preg_replace( '/[^a-z0-9_]/', '_', $this->slug );
			$this->name            = sanitize_text_field( isset( $args['name'] ) ? $args['name'] : '' );
			$this->file            = isset( $args['file'] ) ? $args['file'] : '';
			$this->version         = sanitize_text_field( isset( $args['version'] ) ? $args['version'] : '' );
			$this->option          = 'waloops_tel_' . $this->key_slug;
			$this->choice_action   = 'waloops_tel_' . $this->key_slug;
			$this->feedback_action = 'waloops_tel_fb_' . $this->key_slug;

			add_action( 'admin_notices', array( $this, 'admin_notice' ) );
			add_action( 'admin_post_' . $this->choice_action, array( $this, 'handle_choice' ) );
			add_action( 'wp_ajax_' . $this->feedback_action, array( $this, 'handle_feedback' ) );
			add_action( 'admin_footer-plugins.php', array( $this, 'feedback_modal' ) );

			if ( $this->file ) {
				register_activation_hook( $this->file, array( $this, 'on_activation' ) );
				register_deactivation_hook( $this->file, array( $this, 'on_deactivation' ) );
			}
		}

		public function admin_notice() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( ! $screen || ( 'plugins' !== $screen->id && false === strpos( $screen->id, $this->slug ) ) ) {
				return;
			}
			if ( '' !== get_option( $this->option, '' ) ) {
				return;
			}

			$yes_url = wp_nonce_url(
				admin_url( 'admin-post.php?action=' . $this->choice_action . '&choice=yes' ),
				'waloops_tel_choice_' . $this->key_slug
			);
			$no_url  = wp_nonce_url(
				admin_url( 'admin-post.php?action=' . $this->choice_action . '&choice=no' ),
				'waloops_tel_choice_' . $this->key_slug
			);
			?>
			<div class="notice notice-info">
				<p><strong><?php echo esc_html( $this->name ); ?></strong>: help us improve it. Share your site URL and WordPress/PHP/WooCommerce versions with WALoops? No personal or customer data is sent.
					<a class="button button-primary" style="margin-left:8px" href="<?php echo esc_url( $yes_url ); ?>"><?php echo esc_html( 'Allow' ); ?></a>
					<a class="button" style="margin-left:4px" href="<?php echo esc_url( $no_url ); ?>"><?php echo esc_html( 'No thanks' ); ?></a>
				</p>
			</div>
			<?php
		}

		public function handle_choice() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html( 'You are not allowed to do this.' ) );
			}
			check_admin_referer( 'waloops_tel_choice_' . $this->key_slug );
			$choice = isset( $_GET['choice'] ) ? sanitize_key( wp_unslash( $_GET['choice'] ) ) : '';
			if ( in_array( $choice, array( 'yes', 'no' ), true ) ) {
				update_option( $this->option, $choice );
				if ( 'yes' === $choice ) {
					$this->send_event( 'optin' );
				}
			}

			$redirect = wp_get_referer();
			wp_safe_redirect( $redirect ? $redirect : admin_url( 'plugins.php' ) );
			exit;
		}

		public function on_activation() {
			if ( 'yes' === get_option( $this->option, '' ) ) {
				$this->send_event( 'activate' );
			}
		}

		public function on_deactivation() {
			if ( 'yes' !== get_option( $this->option, '' ) ) {
				return;
			}
			$sent_key = 'waloops_tel_sent_' . $this->key_slug;
			if ( get_transient( $sent_key ) ) {
				return;
			}
			$this->send_event( 'deactivate' );
		}

		public function handle_feedback() {
			check_ajax_referer( 'waloops_tel_fb_nonce_' . $this->key_slug, 'nonce' );
			if ( ! current_user_can( 'activate_plugins' ) ) {
				wp_send_json_error( array( 'message' => 'Not allowed.' ), 403 );
			}

			$reason = isset( $_POST['reason'] ) ? sanitize_key( wp_unslash( $_POST['reason'] ) ) : '';
			$allowed = array( 'no_longer_needed', 'not_working', 'found_better', 'temporary', 'missing_feature', 'too_expensive', 'other' );
			if ( ! in_array( $reason, $allowed, true ) ) {
				wp_send_json_error( array( 'message' => 'Invalid reason.' ), 400 );
			}
			$text = isset( $_POST['reason_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reason_text'] ) ) : '';
			$text = function_exists( 'mb_substr' ) ? mb_substr( $text, 0, 300 ) : _mb_substr( $text, 0, 300 );

			set_transient( 'waloops_tel_sent_' . $this->key_slug, 1, 60 );
			$this->send_event( 'deactivate', $reason, $text );
			wp_send_json_success();
		}

		private function send_event( $event, $reason = '', $reason_text = '' ) {
			$payload = array(
				'plugin'    => $this->slug,
				'version'   => $this->version,
				'event'     => $event,
				'site_id'   => md5( home_url() . wp_salt( 'auth' ) ),
				'site_url'  => 'yes' === get_option( $this->option, '' ) ? home_url() : '',
				'wp'        => get_bloginfo( 'version' ),
				'php'       => PHP_VERSION,
				'wc'        => defined( 'WC_VERSION' ) ? WC_VERSION : '',
				'locale'    => get_locale(),
				'multisite' => (bool) is_multisite(),
			);
			if ( 'deactivate' === $event ) {
				$payload['reason']      = $reason;
				$payload['reason_text'] = $reason_text;
			}

			wp_remote_post(
				self::ENDPOINT,
				array(
					'timeout'  => 5,
					'blocking' => false,
					'headers'  => array( 'Content-Type' => 'application/json' ),
					'body'     => wp_json_encode( $payload ),
				)
			);
		}

		public function feedback_modal() {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}
			$id = 'waloops-tel-' . $this->key_slug;
			$reasons = array(
				'no_longer_needed' => 'I no longer need it',
				'not_working'      => "It didn't work / I couldn't set it up",
				'found_better'     => 'I found a better plugin',
				'temporary'        => "It's temporary, just debugging",
				'missing_feature'  => "It's missing a feature I need",
				'too_expensive'    => 'The paid plan is too expensive',
				'other'            => 'Other',
			);
			$config = wp_json_encode(
				array(
					'plugin' => plugin_basename( $this->file ),
					'nonce'  => wp_create_nonce( 'waloops_tel_fb_nonce_' . $this->key_slug ),
					'action' => $this->feedback_action,
				),
				JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
			);
			?>
			<style>
				#<?php echo esc_attr( $id ); ?>-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:100000}
				#<?php echo esc_attr( $id ); ?>-box{background:#fff;max-width:480px;margin:10vh auto;padding:24px;border-radius:4px;box-shadow:0 4px 24px rgba(0,0,0,.3)}
				#<?php echo esc_attr( $id ); ?>-box label{display:block;margin:10px 0}
				#<?php echo esc_attr( $id ); ?>-details{display:none;width:100%;margin:12px 0}
			</style>
			<div id="<?php echo esc_attr( $id ); ?>-overlay" role="dialog" aria-modal="true" aria-labelledby="<?php echo esc_attr( $id ); ?>-title">
				<div id="<?php echo esc_attr( $id ); ?>-box">
					<h2 id="<?php echo esc_attr( $id ); ?>-title"><?php echo esc_html( 'Quick question: why are you deactivating ' . $this->name . '?' ); ?></h2>
					<form id="<?php echo esc_attr( $id ); ?>-form">
						<?php foreach ( $reasons as $key => $label ) : ?>
							<label><input type="radio" name="reason" value="<?php echo esc_attr( $key ); ?>" required> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
						<textarea id="<?php echo esc_attr( $id ); ?>-details" maxlength="300" rows="3" placeholder="<?php echo esc_attr( 'Tell us a bit more (optional)' ); ?>"></textarea>
						<p>
							<button type="submit" class="button button-primary"><?php echo esc_html( 'Submit & Deactivate' ); ?></button>
							<a href="#" id="<?php echo esc_attr( $id ); ?>-skip"><?php echo esc_html( 'Skip & Deactivate' ); ?></a>
						</p>
					</form>
				</div>
			</div>
			<script>
			(function(){
				var cfg=<?php echo $config; ?>, overlay=document.getElementById(<?php echo wp_json_encode( $id . '-overlay' ); ?>),
					form=document.getElementById(<?php echo wp_json_encode( $id . '-form' ); ?>),
					details=document.getElementById(<?php echo wp_json_encode( $id . '-details' ); ?>),
					skip=document.getElementById(<?php echo wp_json_encode( $id . '-skip' ); ?>), target='';
				var extra=['not_working','missing_feature','found_better','other'];
				function close(){ overlay.style.display='none'; target=''; }
				function go(){ if(target){ window.location.href=target; } }
				document.querySelectorAll('tr[data-plugin] .deactivate a').forEach(function(link){
					var row=link.closest('tr');
					if(row && row.getAttribute('data-plugin')===cfg.plugin){
						link.addEventListener('click',function(e){e.preventDefault();target=link.href;form.reset();details.style.display='none';overlay.style.display='block';});
					}
				});
				overlay.addEventListener('click',function(e){if(e.target===overlay){close();}});
				document.addEventListener('keydown',function(e){if(e.key==='Escape'&&overlay.style.display==='block'){close();}});
				skip.addEventListener('click',function(e){e.preventDefault();go();});
				form.addEventListener('change',function(e){
					if(e.target.name==='reason'){details.style.display=extra.indexOf(e.target.value)!==-1?'block':'none';}
				});
				form.addEventListener('submit',function(e){
					e.preventDefault();
					if(!form.querySelector('input[name="reason"]:checked')){return;}
					var data=new URLSearchParams();
					data.append('action',cfg.action);data.append('nonce',cfg.nonce);
					data.append('reason',form.querySelector('input[name="reason"]:checked').value);
					data.append('reason_text',details.value);
					var done=false;
					function navigate(){if(!done){done=true;go();}}
					window.setTimeout(navigate,3000);
					fetch(ajaxurl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'},body:data.toString()})
						.then(navigate,navigate);
				});
			})();
			</script>
			<?php
		}

		public static function utm( $url, $slug, $medium = 'settings' ) {
			$parts = explode( '#', $url, 2 );
			$base  = add_query_arg(
				array(
					'utm_source'   => 'wp-plugin',
					'utm_medium'   => $medium,
					'utm_campaign' => $slug,
				),
				$parts[0]
			);
			return $base . ( isset( $parts[1] ) ? '#' . $parts[1] : '' );
		}
	}
}
