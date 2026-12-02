<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName
/**
 * Register with email only (hide username field; username equals email).
 *
 * @package LoginPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! trait_exists( 'LoginPress_Register_Email_Only_Trait' ) ) {

	/**
	 * Register with email only trait.
	 *
	 * @package   LoginPress
	 * @subpackage Traits
	 * @since     6.3.0
	 */
	trait LoginPress_Register_Email_Only_Trait {

		/**
		 * Register hooks for email-only registration.
		 *
		 * @return void
		 * @since 6.3.0
		 */
		public function loginpress_register_email_only_init() {
			add_action( 'login_init', array( $this, 'loginpress_register_email_only_prefill_login' ), 1 );
			add_action( 'login_enqueue_scripts', array( $this, 'loginpress_register_email_only_assets' ), 20 );
		}

		/**
		 * Whether email-only registration is enabled.
		 *
		 * @return bool
		 * @since 6.3.0
		 */
		public function loginpress_register_email_only_is_enabled() {
			if ( is_multisite() ) {
				return false;
			}
			if ( ! get_option( 'users_can_register' ) ) {
				return false;
			}
			$settings = get_option( 'loginpress_setting', array() );
			return isset( $settings['register_with_email_only'] ) && 'on' === $settings['register_with_email_only'];
		}

		/**
		 * On register POST, set user_login from user_email before core reads POST.
		 *
		 * @return void
		 * @since 6.3.0
		 * @version 7.0.0
		 */
		public function loginpress_register_email_only_prefill_login() {
			if ( ! $this->loginpress_register_email_only_is_enabled() ) {
				return;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Core login/registration flow.
			$action = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';
			if ( 'register' !== $action ) {
				return;
			}

			if ( ! isset( $_SERVER['REQUEST_METHOD'] ) || 'POST' !== $_SERVER['REQUEST_METHOD'] ) {
				return;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core login/registration flow.
			if ( ! isset( $_POST['user_email'] ) || ! is_string( $_POST['user_email'] ) ) {
				return;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core login/registration flow.
			$user_email = sanitize_email( wp_unslash( $_POST['user_email'] ) );

			if ( '' === $user_email || ! is_email( $user_email ) ) {
				return;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core login/registration flow.
			$_POST['user_login'] = $this->loginpress_register_email_only_username( $user_email );
		}

		/**
		 * Username for an email-only signup: the email itself, or a unique name derived
		 * from it when the email is longer than the 60-character user_login limit.
		 *
		 * @since 7.0.0
		 * @param string $user_email Sanitized email address.
		 * @return string
		 */
		private function loginpress_register_email_only_username( $user_email ) {
			$max_length = 60;
			if ( strlen( $user_email ) <= $max_length ) {
				return $user_email;
			}

			$local_part = strstr( $user_email, '@', true );
			$base       = substr( sanitize_user( false === $local_part ? '' : $local_part, true ), 0, 50 );
			if ( '' === $base ) {
				$base = 'user';
			}

			$username = $base;
			$suffix   = 1;
			while ( username_exists( $username ) && $suffix < 100 ) {
				$username = $base . '-' . $suffix;
				++$suffix;
			}

			if ( username_exists( $username ) ) {
				$username = $base . '-' . strtolower( wp_generate_password( 8, false, false ) );
			}

			return substr( $username, 0, $max_length );
		}

		/**
		 * Hide username field on register screen and relax HTML5 required on hidden input.
		 *
		 * @return void
		 * @since 6.3.0
		 */
		public function loginpress_register_email_only_assets() {
			if ( ! $this->loginpress_register_email_only_is_enabled() ) {
				return;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Login screen routing only.
			$action = isset( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';

			if ( 'register' !== $action ) {
				return;
			}

			$handle = 'loginpress-register-email-only';
			$ver    = defined( 'LOGINPRESS_VERSION' ) ? LOGINPRESS_VERSION : '1.0.0';
			wp_register_script( $handle, false, array(), $ver, true );
			wp_enqueue_script( $handle );

			$js = <<<'JS'
			document.addEventListener("DOMContentLoaded",function(){var f=document.getElementById("registerform");if(!f){return;}var i=f.querySelector("input[name=\"user_login\"]");if(!i){return;}i.removeAttribute("required");var p=i.closest("p");if(p){p.style.display="none";}});
			JS;

			wp_add_inline_script( $handle, $js );
		}
	}
}
