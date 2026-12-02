<?php
/**
 * LoginPress Custom Password Class.
 *
 * Enable Custom Password for Register User.
 *
 * @package LoginPress
 * @since 1.0.22
 * @version 7.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'LoginPress_Custom_Password' ) ) :

	/**
	 * LoginPress Custom Passwords class.
	 *
	 * @since 1.0.22
	 * @version 7.0.0
	 */
	class LoginPress_Custom_Password {
		/**
		 * LoginPress customization options.
		 *
		 * @var array<string, mixed>|false
		 */
		public $loginpress_key;

		/**
		 * Class Constructor.
		 *
		 * @since 1.0.22
		 * @return void
		 */
		public function __construct() {
			$this->loginpress_key = get_option( 'loginpress_customization' );
			$this->hooks();
			$this->includes();
		}

		/**
		 * Include password strength helpers when available.
		 *
		 * @since 4.0.0
		 * @return void
		 */
		public function includes() {
			if ( defined( 'LOGINPRESS_DIR_PATH' ) ) {
				require_once LOGINPRESS_DIR_PATH . 'classes/class-loginpress-password-strength.php';
			}
		}

		/**
		 * Hook into actions and filters.
		 *
		 * @since 1.0.22
		 * @version 7.0.0
		 * @return void
		 */
		public function hooks() {
			add_action( 'register_form', array( $this, 'loginpress_reg_password_fields' ) );
			add_action( 'register_new_user', array( $this, 'loginpress_default_password_nag' ) );
			add_filter( 'registration_errors', array( $this, 'loginpress_reg_pass_errors' ), 10, 3 );
			add_filter( 'wp_new_user_notification_email', array( $this, 'loginpress_new_user_email_notification' ), 11 );
			add_filter( 'learndash_registration_errors', array( $this, 'loginpress_ld_reg_pass_error_messages' ) );
			add_action( 'login_enqueue_scripts', array( $this, 'loginpress_enqueue_register_password_assets' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'loginpress_enqueue_front_password_assets' ), 20 );
		}

		/**
		 * Whether LearnDash already shows its own password fields on the dedicated page.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		private function loginpress_ld_native_password_enabled() {
			return function_exists( 'loginpress_ld_native_password_enabled' )
				&& loginpress_ld_native_password_enabled();
		}

		/**
		 * Whether Custom Password fields should render on this register_form.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		private function loginpress_should_render_reg_password_fields() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only.
			$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
			if ( 'register' === $action ) {
				return true;
			}

			// LearnDash modal fires register_form on the front end.
			if ( ! doing_action( 'register_form' ) || ! defined( 'LEARNDASH_VERSION' ) ) {
				return false;
			}

			// learndash_registerform (ld-login-registration-functions.php) already outputs
			// password + confirm_password before register_form — do not duplicate them.
			if ( $this->loginpress_ld_native_password_enabled()
				&& did_action( 'learndash_registration_form_fields_after' ) ) {
				return false;
			}

			return true;
		}

		/**
		 * Default password mismatch message.
		 *
		 * @since 7.0.0
		 * @return string
		 */
		private function loginpress_get_password_mismatch_message() {
			if ( is_array( $this->loginpress_key ) && ! empty( $this->loginpress_key['password_mismatch'] ) ) {
				return (string) $this->loginpress_key['password_mismatch'];
			}

			return sprintf(
				/* translators: 1: Opening strong tag, 2: Closing strong tag. */
				__( '%1$sError:%2$s Passwords don\'t match.', 'loginpress' ),
				'<strong>',
				'</strong>'
			);
		}

		/**
		 * Inline CSS for registration password fields.
		 *
		 * @since 7.0.0
		 * @return string
		 */
		private function loginpress_get_reg_password_field_styles() {
			return '
				#pass-strength-result:empty,
				.loginpress-pass-strength-result:empty{display:none!important}
				.loginpress-reg-pass-wrap-1.password-field,
				.loginpress-reg-pass-wrap-2.password-field{
					display:block;
					width:100%;
					position:relative;
				}
				.loginpress-reg-pass-wrap-1 .custom-password-input,
				.loginpress-reg-pass-wrap-2 .custom-password-input{
					box-sizing:border-box;
					width:100%;
					padding-inline-end:2.5em;
				}
				.loginpress-reg-pass-wrap-1 .show-password-toggle,
				.loginpress-reg-pass-wrap-2 .show-password-toggle{
					position:absolute;
					inset-inline-end:10px;
					top:50%;
					transform:translateY(-50%);
					z-index:2;
					cursor:pointer;
					pointer-events:auto;
					line-height:1;
				}
				html[dir="rtl"] .loginpress-reg-pass-wrap-1 .custom-password-input,
				html[dir="rtl"] .loginpress-reg-pass-wrap-2 .custom-password-input{
					padding-right:0;
					padding-left:2.5em;
				}
				html[dir="rtl"] .loginpress-reg-pass-wrap-1 .show-password-toggle,
				html[dir="rtl"] .loginpress-reg-pass-wrap-2 .show-password-toggle{
					right:auto;
					left:10px;
				}
			';
		}

		/**
		 * Custom Password Fields on Registration Form.
		 *
		 * @since 1.0.22
		 * @version 7.0.0
		 * @return void
		 */
		public function loginpress_reg_password_fields() {
			if ( ! $this->loginpress_should_render_reg_password_fields() ) {
				return;
			}

			$loginpress_setting       = loginpress_normalize_option_array( get_option( 'loginpress_setting' ) );
			$enable_password_strength = isset( $loginpress_setting['enable_pass_strength'] ) ? $loginpress_setting['enable_pass_strength'] : 'off';
			$show_hint                = 'on' === $enable_password_strength;
			?>
			<p class="loginpress-reg-pass-wrap">
				<label for="loginpress-reg-pass"><?php esc_html_e( 'Password', 'loginpress' ); ?></label>
				<span class="loginpress-reg-pass-wrap-1 password-field">
					<input autocomplete="off" name="loginpress-reg-pass" id="loginpress-reg-pass" class="input custom-password-input" size="20" value="" type="password" required="required" aria-required="true" />
					<span
						class="show-password-toggle dashicons dashicons-visibility"
						role="button"
						tabindex="0"
						aria-label="<?php esc_attr_e( 'Show password', 'loginpress' ); ?>"
					></span>
				</span>
			</p>

			<p class="loginpress-reg-pass-2-wrap">
				<label for="loginpress-reg-pass-2"><?php esc_html_e( 'Confirm Password', 'loginpress' ); ?></label>
				<span class="loginpress-reg-pass-wrap-2 password-field">
					<input autocomplete="off" name="loginpress-reg-pass-2" id="loginpress-reg-pass-2" class="input custom-password-input" size="20" value="" type="password" required="required" aria-required="true" />
					<span
						class="show-password-toggle dashicons dashicons-visibility"
						role="button"
						tabindex="0"
						aria-label="<?php esc_attr_e( 'Show password', 'loginpress' ); ?>"
					></span>
				</span>
			</p>

			<p class="loginpress-pass-strength-result-wrap">
				<span id="pass-strength-result" class="loginpress-pass-strength-result"></span>
			</p>
			<style><?php echo wp_strip_all_tags( $this->loginpress_get_reg_password_field_styles() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></style>
			<script>
			(function () {
				if (window.loginpressRegPassToggleBound) {
					return;
				}
				window.loginpressRegPassToggleBound = true;

				function loginpressTogglePassword(toggle) {
					var wrap = toggle.closest('.password-field');
					var input = wrap && wrap.querySelector('input');
					if (!input) {
						return;
					}
					var isHidden = 'password' === input.type;
					input.type = isHidden ? 'text' : 'password';
					toggle.classList.toggle('dashicons-visibility', !isHidden);
					toggle.classList.toggle('dashicons-hidden', isHidden);
					toggle.setAttribute(
						'aria-label',
						isHidden
							? '<?php echo esc_js( __( 'Hide password', 'loginpress' ) ); ?>'
							: '<?php echo esc_js( __( 'Show password', 'loginpress' ) ); ?>'
					);
				}

				document.addEventListener('click', function (event) {
					var toggle = event.target.closest('.show-password-toggle');
					if (!toggle) {
						return;
					}
					event.preventDefault();
					loginpressTogglePassword(toggle);
				});

				document.addEventListener('keydown', function (event) {
					if ('Enter' !== event.key && ' ' !== event.key) {
						return;
					}
					var toggle = event.target.closest('.show-password-toggle');
					if (!toggle) {
						return;
					}
					event.preventDefault();
					loginpressTogglePassword(toggle);
				});
			})();
			</script>
			<?php if ( $show_hint && class_exists( 'LoginPress_Password_Strength' ) ) { ?>
			<p class="hint-custom-reg">
				<?php echo wp_kses_post( LoginPress_Password_Strength::loginpress_hint_creator() ); ?>
			</p>
			<?php } ?>
			<?php
		}

		/**
		 * Ensure dashicons are available on the registration screen.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		public function loginpress_enqueue_register_password_assets() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only.
			$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
			if ( 'register' !== $action ) {
				return;
			}

			wp_enqueue_style( 'dashicons' );
		}

		/**
		 * Front-end assets for LearnDash forms that show Custom Password Fields.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		public function loginpress_enqueue_front_password_assets() {
			if ( is_admin() || ! defined( 'LEARNDASH_VERSION' ) ) {
				return;
			}
			if ( $this->loginpress_ld_native_password_enabled()
				&& function_exists( 'loginpress_ld_is_registration_page' )
				&& loginpress_ld_is_registration_page() ) {
				return;
			}
			wp_enqueue_style( 'dashicons' );

			$loginpress_setting = loginpress_normalize_option_array( get_option( 'loginpress_setting' ) );
			if ( ( $loginpress_setting['enable_pass_strength'] ?? 'off' ) !== 'on' ) {
				return;
			}
			if ( ( $loginpress_setting['password_strength_meter'] ?? 'off' ) !== 'on' ) {
				return;
			}

			$loginpress = function_exists( 'loginpress_loader' ) ? loginpress_loader() : null;
			if ( isset( $loginpress->password_strength )
				&& $loginpress->password_strength instanceof LoginPress_Password_Strength ) {
				$loginpress->password_strength->loginpress_password_strength_meter();
			}
		}

		/**
		 * Map Custom Password codes for LearnDash registration redirects.
		 *
		 * @since 7.0.0
		 * @param array $registration_errors Error map.
		 * @return array
		 */
		public function loginpress_ld_reg_pass_error_messages( $registration_errors ) {
			if ( ! is_array( $registration_errors ) ) {
				return $registration_errors;
			}
			$registration_errors['empty_password'] = sprintf(
				/* translators: 1: Opening strong tag, 2: Closing strong tag. */
				__( '%1$sError:%2$s Please enter your password twice.', 'loginpress' ),
				'<strong>',
				'</strong>'
			);
			$registration_errors['password_mismatch'] = $this->loginpress_get_password_mismatch_message();
			return $registration_errors;
		}

		/**
		 * Validate Custom Password fields (WP register + LearnDash when our fields are posted).
		 *
		 * @version 7.0.0
		 * @param WP_Error $errors               Errors.
		 * @param string   $sanitized_user_login Login.
		 * @param string   $user_email           Email.
		 * @return WP_Error
		 */
		public function loginpress_reg_pass_errors( $errors, $sanitized_user_login = '', $user_email = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
			if ( ! ( $errors instanceof WP_Error ) ) {
				return $errors;
			}

			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Registration validation.
			$has_lp_pass = ( isset( $_POST['loginpress-reg-pass'] ) && '' !== (string) wp_unslash( $_POST['loginpress-reg-pass'] ) ) // phpcs:ignore
				|| ( isset( $_POST['loginpress-reg-pass-2'] ) && '' !== (string) wp_unslash( $_POST['loginpress-reg-pass-2'] ) ); // phpcs:ignore
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$is_ld = isset( $_POST['learndash-registration-form'] ) || isset( $_POST['ld_register_id'] );

			// LearnDash native password form — leave validation to LearnDash.
			if ( $is_ld && ! $has_lp_pass ) {
				return $errors;
			}

			// Our fields were not rendered (theme or plugin signup form outside wp-login.php):
			// that form handles its own password, so do not demand ours.
			if ( ! isset( $_POST['loginpress-reg-pass'] ) && ! isset( $_POST['loginpress-reg-pass-2'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				return $errors;
			}

			// Do not sanitize passwords with sanitize_text_field(); it can strip valid characters.
			$pass         = isset( $_POST['loginpress-reg-pass'] ) ? (string) wp_unslash( $_POST['loginpress-reg-pass'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$pass2        = isset( $_POST['loginpress-reg-pass-2'] ) ? (string) wp_unslash( $_POST['loginpress-reg-pass-2'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$user_pass    = isset( $_POST['user_pass'] ) ? (string) wp_unslash( $_POST['user_pass'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$user_confirm = isset( $_POST['user_confirm_pass'] ) ? (string) wp_unslash( $_POST['user_confirm_pass'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

			if ( '' === $pass && '' !== $user_pass ) {
				$pass = $user_pass;
			}
			if ( '' === $pass2 && '' !== $user_confirm ) {
				$pass2 = $user_confirm;
			}

			if ( ( '' === $pass || '' === $pass2 ) && ( '' === $user_pass || '' === $user_confirm ) ) {
				if ( ! in_array( 'empty_password', $errors->get_error_codes(), true ) ) {
					$errors->add(
						'empty_password',
						sprintf(
							/* translators: 1: Opening strong tag, 2: Closing strong tag. */
							__( '%1$sError:%2$s Please enter your password twice.', 'loginpress' ),
							'<strong>',
							'</strong>'
						)
					);
				}
				return $errors;
			}

			if ( $pass !== $pass2 ) {
				if ( ! in_array( 'password_mismatch', $errors->get_error_codes(), true ) ) {
					$errors->add( 'password_mismatch', $this->loginpress_get_password_mismatch_message() );
				}
				return $errors;
			}

			$_POST['user_pass']             = $pass; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$_POST['password']              = $pass; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$_POST['confirm_password']      = $pass2; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$_POST['loginpress-reg-pass']   = $pass; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$_POST['loginpress-reg-pass-2'] = $pass2; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return $errors;
		}

		/**
		 * Persist the password chosen at registration.
		 *
		 * @param int $user_id User ID.
		 * @return void
		 */
		public function loginpress_default_password_nag( $user_id ) {
			update_user_meta( $user_id, 'default_password_nag', false );
			if ( ! empty( $_POST['user_pass'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				wp_set_password( (string) wp_unslash( $_POST['user_pass'] ), $user_id ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			}
		}

		/**
		 * Adjust new-user email when the user already set a password.
		 *
		 * @param array<string, mixed> $email Email args.
		 * @return array<string, mixed>
		 */
		public function loginpress_new_user_email_notification( $email ) {
			// Never build a partial array (missing to/subject/headers) from a non-array value.
			if ( ! is_array( $email ) ) {
				return $email;
			}

			// Registration flow; passwords must not be sanitized with sanitize_text_field().
			// phpcs:disable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$has_custom_password = ( isset( $_POST['loginpress-reg-pass'] ) && '' !== (string) wp_unslash( $_POST['loginpress-reg-pass'] ) )
				|| ( isset( $_POST['user_pass'] ) && '' !== (string) wp_unslash( $_POST['user_pass'] ) );
			// phpcs:enable WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

			if ( ! $has_custom_password ) {
				return $email;
			}

			$email['message']  = "\r\n" . esc_html__( 'You have already set your own password, use the password you have already set to login.', 'loginpress' );
			$email['message'] .= "\r\n\r\n" . wp_login_url() . "\r\n";
			return $email;
		}
	}

endif;
