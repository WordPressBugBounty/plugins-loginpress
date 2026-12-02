<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName
/**
 * LoginPress Password Strength Class.
 *
 * Handles password strength validation and requirements.
 *
 * @package LoginPress
 * @since 4.0.0
 * @version 6.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'LoginPress_Password_Strength' ) ) :

	/**
	 * LoginPress Password Strength class.
	 *
	 * @since 4.0.0
	 */
	class LoginPress_Password_Strength {

		/**
		 * LoginPress settings array containing password strength configuration.
		 *
		 * @var array<string, mixed> Settings array with password strength requirements and options.
		 */
		public $loginpress_setting;

		/**
		 * LoginPress integration settings array containing password strength configuration.
		 *
		 * @var array
		 * @since 6.1.1
		 */
		public $loginpress_integration_setting;

		/**
		 * Class constructor.
		 *
		 * @since 4.0.0
		 * @return void
		 */
		public function __construct() {
			$this->loginpress_setting             = loginpress_normalize_option_array( get_option( 'loginpress_setting' ) );
			$this->loginpress_integration_setting = loginpress_get_integration_settings();
			$this->hooks();
		}

		/**
		 * Hook into actions and filters.
		 *
		 * @since 4.0.0
		 * @version 7.0.0
		 * @return void
		 */
		public function hooks() {

			$enable_password_strength = isset( $this->loginpress_setting['enable_pass_strength'] ) ? $this->loginpress_setting['enable_pass_strength'] : 'off';
			if ( 'on' !== $enable_password_strength ) {
				return;
			}

			$this->loginpress_register_password_strength_hooks();
		}

		/**
		 * Register password-strength hooks when the feature is enabled.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		private function loginpress_register_password_strength_hooks() {
			$enable_pass_strength  = isset( $this->loginpress_setting['enable_pass_strength_forms'] ) && is_array( $this->loginpress_setting['enable_pass_strength_forms'] )
				? $this->loginpress_setting['enable_pass_strength_forms']
				: array();
			$strength_meter_enable = isset( $this->loginpress_setting['password_strength_meter'] ) ? $this->loginpress_setting['password_strength_meter'] : 'off';
			$register              = ! empty( $enable_pass_strength['register'] );
			$wc_reset              = ! empty( $enable_pass_strength['wc_forms'] );
			$wp_reset              = ! empty( $enable_pass_strength['reset'] );

			if ( $register ) {
				add_filter( 'registration_errors', array( $this, 'validate_password_requirements' ), 10, 3 );
				if ( 'on' === $strength_meter_enable ) {
					add_action( 'login_enqueue_scripts', array( $this, 'loginpress_password_strength_meter' ) );
				}
			}

			// Integration registration forms are controlled by Integration toggles,
			// not by the WP "Register Form" checkbox under Password Strength.
			$this->loginpress_register_integration_strength_hooks( $register, $strength_meter_enable );
			$this->loginpress_register_reset_strength_hooks( $wp_reset, $wc_reset );
		}

		/**
		 * Whether LoginPress password rules apply to LearnDash registration.
		 *
		 * @since 7.0.0
		 * @param bool $register_strength Register Form checkbox under Password Strength.
		 * @return bool
		 */
		private function loginpress_ld_strength_applies( $register_strength = false ) {
			if ( loginpress_is_integration_enabled( 'loginpress_enable_pass_ld' ) ) {
				return true;
			}
			if ( $register_strength ) {
				return true;
			}
			// Custom Password on the LD modal must enforce strength when the feature is on.
			return 'on' === ( $this->loginpress_setting['enable_reg_pass_field'] ?? 'off' );
		}

		/**
		 * Registration-form strength validation hooks for third-party integrations.
		 *
		 * @since 7.0.0
		 * @param bool   $register_strength Whether WP Register Form strength is enabled.
		 * @param string $strength_meter_enable Meter setting on|off.
		 * @return void
		 */
		private function loginpress_register_integration_strength_hooks( $register_strength = false, $strength_meter_enable = 'off' ) {
			$ld_strength = $this->loginpress_ld_strength_applies( $register_strength );
			if ( $ld_strength ) {
				add_filter( 'learndash_registration_errors', array( $this, 'loginpress_ld_reg_pass_errors' ), 10 );
				add_filter( 'registration_errors', array( $this, 'loginpress_ld_validate_password_requirements' ), 10, 3 );
				add_filter( 'learndash_weak_password_stop_register', array( $this, 'loginpress_ld_filter_weak_password_stop_register' ) );
			}
			if ( $ld_strength && 'on' === $strength_meter_enable && defined( 'LEARNDASH_VERSION' ) ) {
				add_action( 'wp_enqueue_scripts', array( $this, 'loginpress_ld_enqueue_password_strength_meter' ), 20 );
			}
			if ( loginpress_is_integration_enabled( 'loginpress_enable_pass_llms_co' ) ) {
				// Must use registration_data (WP_Error|true), not required_data — returning an
				// empty WP_Error still fails LifterLMS is_wp_error() and blocks valid signups.
				add_filter( 'lifterlms_user_registration_data', array( $this, 'validate_password_requirements' ), 11, 3 );
			}
			if ( ( loginpress_is_integration_enabled( 'loginpress_enable_pass_bp' ) || loginpress_is_integration_enabled( 'loginpress_enable_pass_bb' ) )
				&& function_exists( 'buddypress' ) ) {
				add_action( 'bp_signup_validate', array( $this, 'validate_password_requirements' ), 20 );
			}
			if ( loginpress_is_integration_enabled( 'loginpress_enable_pass_woo_co' )
				&& 'no' === get_option( 'woocommerce_registration_generate_password' ) ) {
				add_filter( 'woocommerce_process_registration_errors', array( $this, 'validate_password_requirements' ), 20, 4 );
			}
			if ( loginpress_is_integration_enabled( 'loginpress_enable_pass_edd_co' ) ) {
				add_action( 'edd_process_register_form', array( $this, 'validate_password_requirements' ), 20 );
			}
		}

		/**
		 * Reset-password strength hooks for WP and WooCommerce.
		 *
		 * @since 7.0.0
		 * @param bool $wp_reset Whether WP reset is enabled.
		 * @param bool $wc_reset Whether WC reset is enabled.
		 * @return void
		 */
		private function loginpress_register_reset_strength_hooks( $wp_reset, $wc_reset ) {
			if ( $wp_reset || $wc_reset ) {
				add_action( 'validate_password_reset', array( $this, 'validate_password_requirements' ), 20 );
			}
			if ( $wp_reset ) {
				add_filter( 'password_hint', array( $this, 'loginpress_password_hint' ) );
				add_filter( 'random_password', array( $this, 'loginpress_filter_generated_password' ), 10, 4 );
			}
			if ( $wc_reset ) {
				add_filter( 'woocommerce_get_script_data', array( $this, 'loginpress_wc_reset_password_hint' ), 10, 2 );
			} else {
				add_filter( 'woocommerce_get_script_data', array( $this, 'loginpress_wc_reset_remove_hint' ), 10, 2 );
			}
		}

		/**
		 * Append a strength error for EDD, WP_Error, and BuddyBoss collectors.
		 *
		 * @since 7.0.0
		 * @param string             $code             Error code.
		 * @param string             $error_msg        Message.
		 * @param WP_Error           $errors           Errors object.
		 * @param bool               $edd_filter       Whether EDD filter is active.
		 * @param bool               $buddyboss_filter Whether BuddyBoss filter is active.
		 * @param array<int, string> $edd_add_message  EDD message bucket (by ref).
		 * @param array<int, string> $bp_core_add_message BuddyBoss message bucket (by ref).
		 * @return void
		 */
		private function loginpress_add_strength_error( $code, $error_msg, $errors, $edd_filter, $buddyboss_filter, &$edd_add_message, &$bp_core_add_message ) {
			if ( $edd_filter ) {
				$edd_add_message[] = $error_msg;
				return;
			}
			$errors->add( $code, $error_msg );
			if ( $buddyboss_filter ) {
				$bp_core_add_message[] = $error_msg;
			}
		}

		/**
		 * Handles password field errors for registration form.
		 *
		 * @since 4.0.0
		 * @version 7.0.0
		 * @param WP_Error $errors           WP_Error object.
		 * @param string   $username         Optional username (WooCommerce).
		 * @param string   $posted_password  Optional password from the filter (WooCommerce).
		 * @param string   $email            Optional email (WooCommerce).
		 * @return WP_Error object.
		 */
		public function validate_password_requirements( $errors, $username = '', $posted_password = '', $email = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			if ( ! is_wp_error( $errors ) ) {
				$errors = new WP_Error();
			}

			// LearnDash posts: WP "Register Form" strength must not run here.
			// LD strength is handled by loginpress_ld_validate_password_requirements().
			if ( current_filter() === 'registration_errors'
				&& isset( $_POST['learndash-registration-form'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				return $errors;
			}

			$edd_add_message      = array();
			$bp_core_add_message  = array();
			$enable_pass_strength = isset( $this->loginpress_setting['enable_pass_strength_forms'] ) && is_array( $this->loginpress_setting['enable_pass_strength_forms'] )
				? $this->loginpress_setting['enable_pass_strength_forms']
				: array();
			$wc_reset             = ! empty( $enable_pass_strength['wc_forms'] );
			$wp_reset             = ! empty( $enable_pass_strength['reset'] );
			$validate_filter      = current_filter() === 'validate_password_reset' ? true : false;
			$buddyboss_filter     = current_filter() === 'bp_signup_validate' ? true : false;
			$edd_filter           = current_filter() === 'edd_process_register_form' ? true : false;
			$llms_filter          = current_filter() === 'lifterlms_user_registration_data' ? true : false;
			$llms_posted_data     = ( $llms_filter && is_array( $username ) ) ? $username : array();
			// LifterLMS passes true|WP_Error; keep prior errors and collect ours separately.
			if ( $llms_filter && is_wp_error( $errors ) && $errors->has_errors() ) {
				return $errors;
			}

			$password = $this->loginpress_extract_password_from_request( $validate_filter, $buddyboss_filter, $edd_filter, $llms_filter, $errors );
			if ( '' === $password && ! empty( $llms_posted_data['password'] ) && is_string( $llms_posted_data['password'] ) ) {
				$password = $llms_posted_data['password'];
			}
			// WooCommerce passes password as the 3rd filter arg; WP registration_errors
			// passes email there — only trust $posted_password on the Woo filter.
			if ( '' === $password
				&& current_filter() === 'woocommerce_process_registration_errors'
				&& is_string( $posted_password )
				&& '' !== $posted_password ) {
				$password = $posted_password;
			}

			// No password posted (e.g. default WP registration without Custom Password Fields).
			if ( '' === $password && current_filter() === 'registration_errors' ) {
				return $errors;
			}

			if ( $this->loginpress_should_skip_reset_validation( $wc_reset, $wp_reset, $validate_filter ) ) {
				return $errors;
			}

			$min_length                 = isset( $this->loginpress_setting['minimum_pass_char'] ) ? $this->loginpress_setting['minimum_pass_char'] : 8;
			$require_upper_lower        = isset( $this->loginpress_setting['pass_strength']['lower_upper_char_must'] ) ? $this->loginpress_setting['pass_strength']['lower_upper_char_must'] : 'off';
			$require_special_char       = isset( $this->loginpress_setting['pass_strength']['special_char_must'] ) ? $this->loginpress_setting['pass_strength']['special_char_must'] : 'off';
			$integer_number_must        = isset( $this->loginpress_setting['pass_strength']['integer_no_must'] ) ? $this->loginpress_setting['pass_strength']['integer_no_must'] : 'off';
			$require_extra_special_char = isset( $this->loginpress_setting['pass_strength']['extra_special_char_must'] ) ? $this->loginpress_setting['pass_strength']['extra_special_char_must'] : 'off';

			if ( $min_length && strlen( $password ) < $min_length ) {
				$error_msg = sprintf(
					// translators: %d: Minimum password length.
					esc_html__( 'Password must be at least %d characters long.', 'loginpress' ),
					$min_length
				);
				$this->loginpress_add_strength_error( 'password_too_short', $error_msg, $errors, $edd_filter, $buddyboss_filter, $edd_add_message, $bp_core_add_message );
			}

			if ( 'off' !== $require_upper_lower
				&& ( ! preg_match( '/[A-Z]/', $password ) || ! preg_match( '/[a-z]/', $password ) )
			) {
				$error_msg = esc_html__( 'Password must contain at least one both upper and lower case letters.', 'loginpress' );
				$this->loginpress_add_strength_error( 'password_upper_lower_case', $error_msg, $errors, $edd_filter, $buddyboss_filter, $edd_add_message, $bp_core_add_message );
			}

			if ( 'off' !== $require_special_char && ! preg_match( '/[^a-zA-Z0-9]/', $password ) ) {
				$error_msg = esc_html__( 'Password must contain at least one special character.', 'loginpress' );
				$this->loginpress_add_strength_error( 'password_special_character', $error_msg, $errors, $edd_filter, $buddyboss_filter, $edd_add_message, $bp_core_add_message );
			}

			if ( 'off' !== $integer_number_must && ! preg_match( '/\d/', $password ) ) {
				$error_msg = esc_html__( 'Password must contain at least one integer number.', 'loginpress' );
				$this->loginpress_add_strength_error( 'password_integer_number', $error_msg, $errors, $edd_filter, $buddyboss_filter, $edd_add_message, $bp_core_add_message );
			}

			if ( 'off' !== $require_extra_special_char && ! preg_match( '/[\-_ \]\[{}<>~`+=,.;:\/?|]/', $password ) ) {
				$error_msg = esc_html__( 'Password must contain at least one extra special character (e.g. - _ [ ] { } < > ~ ` + = , . ; : / ? |).', 'loginpress' );
				$this->loginpress_add_strength_error( 'password_extra_special_character', $error_msg, $errors, $edd_filter, $buddyboss_filter, $edd_add_message, $bp_core_add_message );
			}

			$result = $this->loginpress_flush_integration_strength_errors( $errors, $edd_filter, $buddyboss_filter, $edd_add_message, $bp_core_add_message );

			// LifterLMS treats any WP_Error (even empty) as failure — return true when valid.
			if ( $llms_filter ) {
				return ( is_wp_error( $result ) && $result->has_errors() ) ? $result : true;
			}

			return $result;
		}

		/**
		 * Extract raw password from the current request for the active filter.
		 *
		 * @since 7.0.0
		 * @param bool     $validate_filter  Reset validation filter.
		 * @param bool     $buddyboss_filter BuddyBoss filter.
		 * @param bool     $edd_filter       EDD filter.
		 * @param bool     $llms_filter      LifterLMS filter.
		 * @param WP_Error $errors           Errors (may be replaced for LLMS).
		 * @return string
		 */
		private function loginpress_extract_password_from_request( $validate_filter, $buddyboss_filter, $edd_filter, $llms_filter, &$errors ) {
			// Note: passwords are intentionally NOT run through sanitize_text_field();
			// it strips characters like < and > which are valid in passwords and
			// would cause false strength-validation failures. Values are only
			// compared/matched here, never output or persisted.
			$password = '';
			if ( current_filter() === 'registration_errors' ) {
				$password = isset( $_POST['loginpress-reg-pass'] ) ? (string) wp_unslash( $_POST['loginpress-reg-pass'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Registration form validation; raw password required for strength check.
				// LearnDash modal often has no ld_register_id — still posts password as `password`.
				if ( empty( $password )
					&& ( isset( $_POST['learndash-registration-form'] ) || isset( $_POST['ld_register_id'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw password required for strength check.
				}
			} elseif ( $validate_filter ) {
				$wc_password = isset( $_POST['password_1'] ) ? (string) wp_unslash( $_POST['password_1'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw password required for strength check.
				$wp_password = isset( $_POST['pass1'] ) ? (string) wp_unslash( $_POST['pass1'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw password required for strength check.

				if ( $wc_password ) {
					$password = $wc_password;
				} elseif ( $wp_password ) {
					$password = $wp_password;
				}
			} elseif ( $buddyboss_filter ) {
				global $bp;
				if ( ! is_object( $errors ) && ! is_a( $errors, 'WP_Error' ) ) {
					$errors = new WP_Error();
				}
				$password = isset( $_POST['signup_password'] ) ? (string) wp_unslash( $_POST['signup_password'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw password required for strength check.
			} elseif ( current_filter() === 'woocommerce_process_registration_errors' ) {
				if ( isset( $_POST['password'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$password = (string) wp_unslash( $_POST['password'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw password required for strength check.
				} elseif ( isset( $_POST['account_password'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
					$password = (string) wp_unslash( $_POST['account_password'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw password required for strength check.
				}
			} elseif ( $edd_filter ) {
				$password = isset( $_POST['edd_user_pass'] ) ? (string) wp_unslash( $_POST['edd_user_pass'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw password required for strength check.
			} elseif ( $llms_filter ) {
				$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw password required for strength check.
			}

			return $password;
		}

		/**
		 * Whether reset-password validation should bail early for this request.
		 *
		 * @since 7.0.0
		 * @param bool $wc_reset         WC reset enabled.
		 * @param bool $wp_reset         WP reset enabled.
		 * @param bool $validate_filter  On validate_password_reset.
		 * @return bool
		 */
		private function loginpress_should_skip_reset_validation( $wc_reset, $wp_reset, $validate_filter ) {
			if ( isset( $_POST['password_1'] ) && false === $wc_reset && $validate_filter ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Password validation logic.
				return true;
			}
			if ( ! isset( $_POST['password_1'] ) && $wc_reset && false === $wp_reset && $validate_filter ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Password validation logic.
				return true;
			}
			if ( ! isset( $_POST['pass1'] ) && ! isset( $_POST['password_1'] ) && $validate_filter ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Password validation logic.
				return true;
			}
			return false;
		}

		/**
		 * Flush EDD / BuddyBoss strength messages after WP_Error collection.
		 *
		 * @since 7.0.0
		 * @param WP_Error           $errors             Errors.
		 * @param bool               $edd_filter         EDD active.
		 * @param bool               $buddyboss_filter   BuddyBoss active.
		 * @param array<int, string> $edd_add_message    EDD messages.
		 * @param array<int, string> $bp_core_add_message BuddyBoss messages.
		 * @return WP_Error|null
		 */
		private function loginpress_flush_integration_strength_errors( $errors, $edd_filter, $buddyboss_filter, $edd_add_message, $bp_core_add_message ) {
			if ( $edd_filter && ! empty( $edd_add_message ) ) {
				edd_set_error( 'pass_strength_error', implode( '<br>', $edd_add_message ) );
				return null;
			}

			if ( $buddyboss_filter && is_wp_error( $errors ) && ! empty( $bp_core_add_message ) ) {
				global $bp;
				$bp_core_add_messages = implode( "\n", $bp_core_add_message );
				bp_core_add_message( $bp_core_add_messages, 'error' );

				if ( isset( $bp ) && is_object( $bp ) && isset( $bp->signup ) && is_object( $bp->signup ) ) {
					$error_messages                          = $errors->get_error_messages();
					$error_message                           = '<div class="bb-recaptcha-register error">' . implode( '<br>', array_map( 'esc_html', $error_messages ) ) . '</div>';
					$bp->signup->errors['password_strength'] = $error_message;
				}
			}

			return $errors;
		}

		/**
		 * Enqueue password strength meter script.
		 *
		 * @since 4.0.0
		 * @access public
		 * @return void
		 */
		public function loginpress_password_strength_meter() {
			// password-strength-meter.js expects wp.i18n on the front end (not loaded by default).
			wp_enqueue_script( 'wp-i18n' );
			wp_enqueue_script( 'password-strength-meter' );
			$handle = 'loginpress-pasword-strength-meter';
			loginpress_enqueue_script_asset(
				$handle,
				'js/password-strength-meter.js',
				array( 'jquery', 'wp-i18n', 'password-strength-meter' ),
				true
			);
			wp_localize_script(
				$handle,
				'loginpressPasswordStrength',
				array(
					'blacklistedWords' => array( 'admin', 'happy', 'hello', '1234' ),
					'bindEdd'          => function_exists( 'edd_set_error' ),
					'bindLearndash'    => defined( 'LEARNDASH_VERSION' ),
					'disableSubmit'    => true,
				)
			);
		}

		/**
		 * Enqueue strength meter for LearnDash front-end registration forms.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		public function loginpress_ld_enqueue_password_strength_meter() {
			if ( is_admin() || $this->loginpress_ld_should_skip_native_registerform_meter() ) {
				return;
			}
			$this->loginpress_password_strength_meter();
		}

		/**
		 * Keep LearnDash's native meter on learndash_registerform; LoginPress meter elsewhere.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		private function loginpress_ld_should_skip_native_registerform_meter() {
			if ( ! function_exists( 'loginpress_ld_native_password_enabled' )
				|| ! loginpress_ld_native_password_enabled() ) {
				return false;
			}
			if ( function_exists( 'loginpress_ld_is_registration_page' ) && loginpress_ld_is_registration_page() ) {
				return true;
			}
			return function_exists( 'loginpress_ld_is_registerform_post' ) && loginpress_ld_is_registerform_post();
		}

		/**
		 * Only bypass LD's zxcvbn submit lock on the login modal / custom password fields.
		 *
		 * @since 7.0.0
		 * @param bool $stop Whether LearnDash should block weak passwords on submit.
		 * @return bool
		 */
		public function loginpress_ld_filter_weak_password_stop_register( $stop ) {
			if ( $this->loginpress_ld_should_skip_native_registerform_meter() ) {
				return $stop;
			}
			return false;
		}

		/**
		 * Show password hint message based on password strength settings.
		 *
		 * @since 4.0.0
		 * @version 7.0.0
		 * @access public
		 * @param string $hint the password hint message.
		 * @return string the modified hint message.
		 */
		public function loginpress_password_hint( $hint ) {
			unset( $hint );
			return self::loginpress_hint_creator();
		}

		/**
		 * Modify WooCommerce password strength meter hint message with LoginPress password strength message.
		 *
		 * @since 4.0.0
		 * @access public
		 * @param array<string, mixed> $params the password strength meter parameters.
		 * @param string               $handle the handle of the script.
		 * @return array<string, mixed> the modified password strength meter parameters.
		 */
		public function loginpress_wc_reset_password_hint( $params, $handle ) {
			$hint = self::loginpress_hint_creator();
			if ( 'wc-password-strength-meter' === $handle && isset( $params['i18n_password_hint'] ) ) {
				$params['i18n_password_hint'] = $hint;
			}
			return $params;
		}

		/**
		 * Remove the password strength meter hint message on WooCommerce reset password page.
		 *
		 * @since 4.0.0
		 * @access public
		 * @param array<string, mixed> $params the password strength meter parameters.
		 * @param string               $handle the handle of the script.
		 * @return array<string, mixed> the modified password strength meter parameters.
		 */
		public function loginpress_wc_reset_remove_hint( $params, $handle ) {
			if ( 'wc-password-strength-meter' === $handle && isset( $params['i18n_password_hint'] ) ) {
				$params['i18n_password_hint'] = '';
			}
			return $params;
		}

		/**
		 * Create a hint based on password strength settings.
		 *
		 * @since 4.0.0
		 * @version 7.0.0
		 * @access public
		 * @return string the hint message.
		 */
		public static function loginpress_hint_creator() {
			$loginpress_setting         = get_option( 'loginpress_setting' );
			$min_length                 = isset( $loginpress_setting['minimum_pass_char'] ) ? $loginpress_setting['minimum_pass_char'] : '8';
			$require_upper_lower        = isset( $loginpress_setting['pass_strength']['lower_upper_char_must'] ) ? $loginpress_setting['pass_strength']['lower_upper_char_must'] : 'off';
			$require_special_char       = isset( $loginpress_setting['pass_strength']['special_char_must'] ) ? $loginpress_setting['pass_strength']['special_char_must'] : 'off';
			$integer_number_must        = isset( $loginpress_setting['pass_strength']['integer_no_must'] ) ? $loginpress_setting['pass_strength']['integer_no_must'] : 'off';
			$require_extra_special_char = isset( $loginpress_setting['pass_strength']['extra_special_char_must'] ) ? $loginpress_setting['pass_strength']['extra_special_char_must'] : 'off';
			$upper_lower_text           = 'off' !== $require_upper_lower ? esc_html__( 'Require upper and lower case letters.', 'loginpress' ) : '';
			$special_char_text          = 'off' !== $require_special_char ? esc_html__( 'Require special characters like ! " ? $ % ^ & *', 'loginpress' ) : '';
			$integer_number_text        = 'off' !== $integer_number_must ? esc_html__( 'Require numbers.', 'loginpress' ) : '';
			$extra_special_char_text    = 'off' !== $require_extra_special_char ? esc_html__( 'Require extra special characters like - _ [ ] { } < > ~ ` + = , . ; : / ? |', 'loginpress' ) : '';

			return sprintf(
				// translators: Minimum password length.
				__( 'Hint: The password should be at least %1$d characters long. %2$s %3$s %4$s %5$s ', 'loginpress' ),
				$min_length,
				$upper_lower_text,
				$integer_number_text,
				$special_char_text,
				$extra_special_char_text
			);
		}

		/**
		 * Handles password field errors for ld registration form.
		 *
		 * Password_too_short will not have exactly same error message as registration_errors.
		 * because LearnDash adds the error prior to the registration_errors filter.
		 *
		 * @since 6.1.1
		 *
		 * @param array $errors The errors array.
		 *
		 * @return array
		 */
		public function loginpress_ld_reg_pass_errors( $errors ) {

			if ( ! is_array( $errors ) ) {
				$errors = array();
			}

			// Only expose messages for the requirements that are actually enabled,
			// mirroring the checks in validate_password_requirements().
			$pass_strength = isset( $this->loginpress_setting['pass_strength'] ) && is_array( $this->loginpress_setting['pass_strength'] )
				? $this->loginpress_setting['pass_strength']
				: array();

			$ld_errors = array();

			if ( ! empty( $this->loginpress_setting['minimum_pass_char'] ) || ! isset( $this->loginpress_setting['minimum_pass_char'] ) ) {
				$ld_errors['password_too_short'] = esc_html__( 'Password requires more characters.', 'loginpress' );
			}
			if ( ! empty( $pass_strength['lower_upper_char_must'] ) && 'off' !== $pass_strength['lower_upper_char_must'] ) {
				$ld_errors['password_upper_lower_case'] = esc_html__( 'Password must contain at least one both upper and lower case letters.', 'loginpress' );
			}
			if ( ! empty( $pass_strength['special_char_must'] ) && 'off' !== $pass_strength['special_char_must'] ) {
				$ld_errors['password_special_character'] = esc_html__( 'Password must contain at least one special character.', 'loginpress' );
			}
			if ( ! empty( $pass_strength['integer_no_must'] ) && 'off' !== $pass_strength['integer_no_must'] ) {
				$ld_errors['password_integer_number'] = esc_html__( 'Password must contain at least one integer number.', 'loginpress' );
			}
			if ( ! empty( $pass_strength['extra_special_char_must'] ) && 'off' !== $pass_strength['extra_special_char_must'] ) {
				$ld_errors['password_extra_special_character'] = esc_html__( 'Password must contain at least one extra special character (e.g. - _ [ ] { } < > ~ ` + = , . ; : / ? |).', 'loginpress' );
			}

			return array_merge( $errors, $ld_errors );
		}

		/**
		 * Read password from a LearnDash registration POST (Custom Password or LD native).
		 *
		 * @since 7.0.0
		 * @return string
		 */
		private function loginpress_ld_get_registration_password() {
			// Custom Password Fields on the LD modal — always prefer these when posted.
			if ( isset( $_POST['loginpress-reg-pass'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				return (string) wp_unslash( $_POST['loginpress-reg-pass'] ); // phpcs:ignore
			}
			if ( isset( $_POST['password'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				return (string) wp_unslash( $_POST['password'] ); // phpcs:ignore
			}
			return '';
		}

		/**
		 * Enforce password strength on LearnDash registration posts.
		 *
		 * @since 7.0.0
		 * @param WP_Error $errors               Registration errors.
		 * @param string   $sanitized_user_login Sanitized login.
		 * @param string   $user_email           User email.
		 * @return WP_Error
		 */
		public function loginpress_ld_validate_password_requirements( $errors, $sanitized_user_login = '', $user_email = '' ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
			if ( ! isset( $_POST['learndash-registration-form'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				return $errors;
			}
			if ( ! ( $errors instanceof WP_Error ) ) {
				$errors = new WP_Error();
			}

			$password = $this->loginpress_ld_get_registration_password();
			if ( '' === $password ) {
				return $errors;
			}

			$min_length                 = isset( $this->loginpress_setting['minimum_pass_char'] ) ? $this->loginpress_setting['minimum_pass_char'] : 8;
			$require_upper_lower        = isset( $this->loginpress_setting['pass_strength']['lower_upper_char_must'] ) ? $this->loginpress_setting['pass_strength']['lower_upper_char_must'] : 'off';
			$require_special_char       = isset( $this->loginpress_setting['pass_strength']['special_char_must'] ) ? $this->loginpress_setting['pass_strength']['special_char_must'] : 'off';
			$integer_number_must        = isset( $this->loginpress_setting['pass_strength']['integer_no_must'] ) ? $this->loginpress_setting['pass_strength']['integer_no_must'] : 'off';
			$require_extra_special_char = isset( $this->loginpress_setting['pass_strength']['extra_special_char_must'] ) ? $this->loginpress_setting['pass_strength']['extra_special_char_must'] : 'off';

			if ( $min_length && strlen( $password ) < $min_length ) {
				if ( ! in_array( 'password_too_short', $errors->get_error_codes(), true ) ) {
					$errors->add(
						'password_too_short',
						sprintf(
							/* translators: %d: Minimum password length. */
							esc_html__( 'Password must be at least %d characters long.', 'loginpress' ),
							$min_length
						)
					);
				}
			}
			if ( 'off' !== $require_upper_lower
				&& ( ! preg_match( '/[A-Z]/', $password ) || ! preg_match( '/[a-z]/', $password ) ) ) {
				if ( ! in_array( 'password_upper_lower_case', $errors->get_error_codes(), true ) ) {
					$errors->add(
						'password_upper_lower_case',
						esc_html__( 'Password must contain at least one both upper and lower case letters.', 'loginpress' )
					);
				}
			}
			if ( 'off' !== $require_special_char && ! preg_match( '/[^a-zA-Z0-9]/', $password ) ) {
				if ( ! in_array( 'password_special_character', $errors->get_error_codes(), true ) ) {
					$errors->add(
						'password_special_character',
						esc_html__( 'Password must contain at least one special character.', 'loginpress' )
					);
				}
			}
			if ( 'off' !== $integer_number_must && ! preg_match( '/\d/', $password ) ) {
				if ( ! in_array( 'password_integer_number', $errors->get_error_codes(), true ) ) {
					$errors->add(
						'password_integer_number',
						esc_html__( 'Password must contain at least one integer number.', 'loginpress' )
					);
				}
			}
			if ( 'off' !== $require_extra_special_char && ! preg_match( '/[\-_ \]\[{}<>~`+=,.;:\/?|]/', $password ) ) {
				if ( ! in_array( 'password_extra_special_character', $errors->get_error_codes(), true ) ) {
					$errors->add(
						'password_extra_special_character',
						esc_html__( 'Password must contain at least one extra special character (e.g. - _ [ ] { } < > ~ ` + = , . ; : / ? |).', 'loginpress' )
					);
				}
			}

			return $errors;
		}

		/**
		 * Whether wp_generate_password() is producing a user-facing account password.
		 *
		 * Limits the random_password filter to the "Generate Password" AJAX call and the
		 * user add/edit/profile screens, so other 24-character secrets (application
		 * passwords, tokens, keys generated by plugins) are never rewritten.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		private function loginpress_is_user_password_generator_request() {
			if ( wp_doing_ajax() ) {
				return doing_action( 'wp_ajax_generate-password' );
			}

			if ( ! is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
				return false;
			}

			return did_action( 'load-user-edit.php' ) || did_action( 'load-profile.php' ) || did_action( 'load-user-new.php' );
		}

		/**
		 * Filters the randomly-generated password to match LoginPress strength settings.
		 * Used when "Generate Password" is clicked (e.g. reset password / user profile) so
		 * special-character options are respected without shortening WP's strong default
		 * length (24), which made the meter report "weak".
		 *
		 * @since 6.2.0
		 * @version 7.0.0
		 * @param string $password            The generated password.
		 * @param int    $length              The length of password to generate.
		 * @return string Filtered password.
		 */
		public function loginpress_filter_generated_password( $password, $length ) {

			// WordPress admin "Generate Password" uses length 24; other callers use different lengths.
			if ( 24 !== (int) $length || ! $this->loginpress_is_user_password_generator_request() ) {
				return $password;
			}
			$min_length = isset( $this->loginpress_setting['minimum_pass_char'] ) ? absint( $this->loginpress_setting['minimum_pass_char'] ) : 8;
			// Never shorten below WP's requested length — short mins (e.g. 8) score as weak.
			$target_length = max( $min_length, (int) $length );

			$pass_strength           = isset( $this->loginpress_setting['pass_strength'] ) && is_array( $this->loginpress_setting['pass_strength'] )
				? $this->loginpress_setting['pass_strength']
				: array();
			$use_special_chars       = ! empty( $pass_strength['special_char_must'] );
			$use_extra_special_chars = ! empty( $pass_strength['extra_special_char_must'] );
			remove_filter( 'random_password', array( $this, 'loginpress_filter_generated_password' ), 10 );
			$regenerated = wp_generate_password( $target_length, $use_special_chars, $use_extra_special_chars );
			add_filter( 'random_password', array( $this, 'loginpress_filter_generated_password' ), 10, 4 );
			return $regenerated;
		}
	}

endif;
