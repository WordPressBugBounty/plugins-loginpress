<?php
/**
 * LoginPress Customizer Layout Trait.
 *
 * Defines functions related to customizer.
 * Contains logic moved from `class-loginpress-customizer.php`
 *
 * @package   LoginPress
 * @subpackage Traits\Customizer
 * @since     6.1.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! trait_exists( 'LoginPress_Customizer_Layout' ) ) {
	/**
	 * LoginPress Customizer Layout Trait.
	 *
	 * Handles customizer layout functionality for LoginPress.
	 *
	 * @package   LoginPress
	 * @subpackage Traits\Customizer
	 * @since     6.1.0
	 */
	trait LoginPress_Customizer_Layout {
		/**
		 * Set Redirect Path of Logo.
		 *
		 * @since   1.0.0
		 * @version 1.5.3
		 * @return string The logo URL.
		 */
		public function login_page_logo_url() {
			if ( $this->loginpress_key && is_array( $this->loginpress_key ) && array_key_exists( 'customize_logo_hover', $this->loginpress_key ) && ! empty( $this->loginpress_key['customize_logo_hover'] ) ) {
				return esc_url( $this->loginpress_key['customize_logo_hover'] );
			} else {
				return home_url();
			}
		}

		/**
		 * Remove the filter login_errors from WooCommerce login form.
		 *
		 * @since   1.0.16
		 * @param mixed $validation_error The validation error.
		 * @param mixed $arg1 First argument.
		 * @param mixed $arg2 Second argument.
		 * @return mixed The validation error.
		 */
		public function loginpress_woo_login_errors( $validation_error, $arg1, $arg2 ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Parameters required by WordPress filter.

			remove_filter( 'login_errors', array( $this, 'login_error_messages' ) );
			return $validation_error;
		}


		/**
		 * Set hover Title of Logo.
		 *
		 * @since   1.0.0
		 * @version 1.5.3
		 *
		 * @return mixed
		 */
		public function login_page_logo_title() {

			if ( $this->loginpress_key && is_array( $this->loginpress_key ) && array_key_exists( 'customize_logo_hover_title', $this->loginpress_key ) && ! empty( $this->loginpress_key['customize_logo_hover_title'] ) ) {
                return __( $this->loginpress_key['customize_logo_hover_title'], 'loginpress' ); // @codingStandardsIgnoreLine.
			} else {
				return home_url();
			}
		}

		/**
		 * Set Errors Messages to Show off.
		 *
		 * @since 1.0.0
		 * @version 7.0.0
		 * @param string $error The error message.
		 * @return string
		 */
		public function login_error_messages( $error ) {

			global $errors;

			// Prefer the core global; fall back to the WP_Error captured on the login screen
			// when wp-login.php was loaded outside the global scope (e.g. Hide Login).
			$wp_error = ( isset( $errors ) && $errors instanceof WP_Error ) ? $errors : $this->loginpress_login_screen_errors;

			if ( ! ( $wp_error instanceof WP_Error ) || ! apply_filters( 'loginpress_display_custom_errors', true ) ) {
				return $error;
			}

			// Apply LoginPress defaults even when no Customizer messages are saved yet.
			if ( ! is_array( $this->loginpress_key ) ) {
				$this->loginpress_key = array();
			}

			$custom_message = $this->loginpress_match_error_message( $wp_error->get_error_codes() );
			return null !== $custom_message ? $custom_message : $error;
		}

		/**
		 * Keep a reference to the login-screen WP_Error passed through core filters.
		 *
		 * Used only as a fallback by `login_error_messages()` when `global $errors`
		 * is unavailable. The error object is returned unchanged.
		 *
		 * @since 7.0.0
		 * @param mixed $errors WP_Error from wp_login_errors / registration_errors / lostpassword_errors.
		 * @return mixed Unchanged value.
		 */
		public function loginpress_capture_login_screen_errors( $errors ) {
			if ( $errors instanceof WP_Error && did_action( 'login_init' ) ) {
				$this->loginpress_login_screen_errors = $errors;
			}
			return $errors;
		}

		/**
		 * Resolve a customization message for a setting key, or a default.
		 *
		 * @since 7.0.0
		 * @param string $key     Option key under loginpress_customization.
		 * @param string $default_val Default translated HTML message.
		 * @return string
		 */
		private function loginpress_custom_error_text( $key, $default_val ) {
			if ( array_key_exists( $key, $this->loginpress_key ) && ! empty( $this->loginpress_key[ $key ] ) ) {
				return $this->loginpress_key[ $key ];
			}
			return $default_val;
		}

		/**
		 * Whether the current login screen request is the registration form.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		private function loginpress_is_register_form_context() {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display context only.
			return isset( $_REQUEST['action'] ) && 'register' === sanitize_text_field( wp_unslash( $_REQUEST['action'] ) );
		}

		/**
		 * Match the first known error code to a custom LoginPress message.
		 *
		 * @since 7.0.0
		 * @param array<int, string> $error_codes Error codes from WP_Error.
		 * @return string|null Custom message or null when no match.
		 */
		private function loginpress_match_error_message( $error_codes ) {
			$strong                   = array( '<strong>', '</strong>' );
			$login_order              = isset( $this->loginpress_settings['login_order'] ) ? $this->loginpress_settings['login_order'] : '';
			$is_email_only_login      = ( 'email' === $login_order ) && ! $this->loginpress_is_register_form_context();
			$is_register_email_only   = $this->loginpress_is_register_form_context()
				&& ! empty( $this->loginpress_settings['register_with_email_only'] )
				&& 'on' === $this->loginpress_settings['register_with_email_only'];
			$use_email_field_messages = $is_email_only_login || $is_register_email_only;

			if ( $use_email_field_messages ) {
				$invalid_username_message = $this->loginpress_custom_error_text(
					'invalid_email',
					// translators: Incorrect email.
					sprintf( __( '%1$sError:%2$s The email address isn\'t correct.', 'loginpress' ), $strong[0], $strong[1] )
				);
				$empty_username_message = $this->loginpress_custom_error_text(
					'empty_email',
					// translators: Enter email.
					sprintf( __( '%1$sError:%2$s Please type your email address.', 'loginpress' ), $strong[0], $strong[1] )
				);
			} else {
				$invalid_username_message = $this->loginpress_custom_error_text(
					'incorrect_username',
					// translators: Username not valid.
					sprintf( __( '%1$sError:%2$s Invalid Username.', 'loginpress' ), $strong[0], $strong[1] )
				);
				$empty_username_message = $this->loginpress_custom_error_text(
					'empty_username',
					// translators: Username field empty.
					sprintf( __( '%1$sError:%2$s The username field is empty.', 'loginpress' ), $strong[0], $strong[1] )
				);
			}

			$messages = array(
				'invalid_username'     => $invalid_username_message,
				'incorrect_password'   => $this->loginpress_custom_error_text(
					'incorrect_password',
					// translators: Password not valid.
					sprintf( __( '%1$sError:%2$s Invalid Password.', 'loginpress' ), $strong[0], $strong[1] )
				),
				'empty_username'       => $empty_username_message,
				'empty_password'       => $this->loginpress_custom_error_text(
					'empty_password',
					// translators: Password field empty.
					sprintf( __( '%1$sError:%2$s The password field is empty.', 'loginpress' ), $strong[0], $strong[1] )
				),
				'invalid_email'        => $this->loginpress_custom_error_text(
					'invalid_email',
					// translators: Incorrect email.
					sprintf( __( '%1$sError:%2$s The email address isn\'t correct.', 'loginpress' ), $strong[0], $strong[1] )
				),
				'empty_email'          => $this->loginpress_custom_error_text(
					'empty_email',
					// translators: Enter email.
					sprintf( __( '%1$sError:%2$s Please type your email address.', 'loginpress' ), $strong[0], $strong[1] )
				),
				'loginpress_use_email' => $this->loginpress_custom_error_text(
					'force_email_login',
					// translators: Email address not valid.
					sprintf( __( '%1$sError:%2$s Invalid Email Address', 'loginpress' ), $strong[0], $strong[1] )
				),
				'username_exists'      => $this->loginpress_custom_error_text(
					'username_exists',
					// translators: Username already taken.
					sprintf( __( '%1$sError:%2$s This username is already registered. Please choose another one.', 'loginpress' ), $strong[0], $strong[1] )
				),
				'email_exists'         => $this->loginpress_custom_error_text(
					'email_exists',
					// translators: Email already taken.
					sprintf( __( '%1$sError:%2$s This email is already registered, please choose another one.', 'loginpress' ), $strong[0], $strong[1] )
				),
				'invalidcombo'         => $this->loginpress_custom_error_text(
					'invalidcombo_message',
					// translators: Username or Password not vaild.
					sprintf( __( '%1$sError:%2$s Invalid username or email.', 'loginpress' ), $strong[0], $strong[1] )
				),
				'password_mismatch'    => $this->loginpress_custom_error_text(
					'password_mismatch',
					// translators: Password mismatch.
					sprintf( __( '%1$sError:%2$s Passwords Don\'t match.', 'loginpress' ), $strong[0], $strong[1] )
				),
			);

			foreach ( $messages as $code => $message ) {
				if ( in_array( $code, $error_codes, true ) ) {
					return $message;
				}
			}

			return null;
		}

		/**
		 * Redirecting the Lost Password url to default lost post password page when Woocommerce is active.
		 *
		 * @since 3.1.1
		 * @return string
		 */
		public function loginpress_reset_pass_url_in_notify() {
			$site_url  = get_option( 'siteurl' );
			$login_url = wp_login_url();
			$login_url = explode( '/', $login_url );
			$path      = $login_url[3];
			return "{$site_url}/{$path}?action=lostpassword";
		}

		/**
		 * Checks if the Lost password URL is enabled.
		 *
		 * @since 3.1.1
		 * @version 6.0.0
		 * @return void
		 */
		public function loginpress_lostpassword_url_changed() {

			$lostpassword_url = isset( $this->loginpress_settings['lostpassword_url'] ) ? $this->loginpress_settings['lostpassword_url'] : 'off';

			if ( 'on' === $lostpassword_url ) {
				add_filter( 'lostpassword_url', array( $this, 'loginpress_reset_pass_url_in_notify' ), 11, 0 );
			}
		}

		/**
		 * Change Lost Password Text from Form.
		 *
		 * @param string $translated_text The translated text.
		 * @param string $text The original text.
		 * @param string $domain The text domain.
		 * @since   1.0.0
		 * @version 3.0.0
		 *
		 * @return string
		 */
		public function change_lostpassword_message( $translated_text, $text, $domain ) {

			if ( is_array( $this->loginpress_key ) && array_key_exists( 'login_footer_text', $this->loginpress_key ) && 'Lost your password?' === $text && 'default' === $domain && trim( $this->loginpress_key['login_footer_text'] ) ) {

                return trim( __( $this->loginpress_key['login_footer_text'], 'loginpress' ) ); // @codingStandardsIgnoreLine.
			}

			return $translated_text;
		}

		/**
		 * Change Label of the Username from login Form.
		 *
		 * @param string $translated_text Translated text.
		 * @param string $text The text to translate.
		 * @param string $domain The text domain.
		 *
		 * @since 1.1.3
		 * @version 6.0.0
		 * @return string
		 */
		public function change_username_label( $translated_text, $text, $domain ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Parameters required by WordPress filter.

			if ( $this->loginpress_settings ) {

				$default     = 'Username or Email Address';
				$login_order = isset( $this->loginpress_settings['login_order'] ) ? $this->loginpress_settings['login_order'] : '';

				// If the option does not exist, return the text unchanged.
				if ( empty( $this->loginpress_settings ) && $default === $text ) {
					return $translated_text;
				}

				// If options exist, then translate away.
				if ( ! empty( $this->loginpress_settings ) && $default === $text ) {
					// Check if the option exists.
					if ( '' !== $login_order && 'default' !== $login_order ) {
						if ( 'username' === $login_order ) {
							$label = __( 'Username', 'loginpress' );
						} elseif ( 'email' === $login_order ) {
							$label = __( 'Email Address', 'loginpress' );
						} else {
							$label = __( 'Username or Email Address', 'loginpress' );
						}
						$translated_text = esc_html( $label );
					}
					$translated_text = esc_html( apply_filters( 'loginpress_username_label', $translated_text ) );
				}
			}
			return $translated_text;
		}
		/**
		 * Change Password Label from Form.
		 *
		 * @param string $translated_text The translated text.
		 * @param string $text The original text.
		 * @param string $domain The text domain.
		 * @since 1.1.3
		 *
		 * @return string
		 */
		public function change_password_label( $translated_text, $text, $domain ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Parameters required by WordPress filter.

			if ( is_array( $this->loginpress_key ) ) {
				$default = 'Password';
				$options = $this->loginpress_key;
				$label   = array_key_exists( 'form_password_label', $options ) ? $options['form_password_label'] : '';

				// If the option does not exist, return the text unchanged.
				if ( empty( $options ) && $default === $text ) {
					return $translated_text;
				}

				// If options exist, then translate away.
				if ( ! empty( $options ) && $default === $text ) {

					// Check if the option exists.
					if ( array_key_exists( 'form_password_label', $options ) ) {
						$translated_text = esc_html( $label );
					} else {
						return $translated_text;
					}
				}
			}
			return $translated_text;
		}

		/**
		 * Manage Welcome Messages.
		 *
		 * @param string $message The welcome message.
		 * @since   1.0.0
		 * @version 1.5.3
		 *
		 * @return string
		 */
		public function change_welcome_message( $message ) {

			if ( is_array( $this->loginpress_key ) ) {

				// Check, User Logged out.
				if ( isset( $_GET['loggedout'] ) && 'true' === sanitize_text_field( wp_unslash( $_GET['loggedout'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for display purposes.

					if ( array_key_exists( 'logout_message', $this->loginpress_key ) && ! empty( $this->loginpress_key['logout_message'] ) ) {

                        $loginpress_message = __( $this->loginpress_key['logout_message'], 'loginpress' ); // @codingStandardsIgnoreLine.
					}
				} else { // phpcs:ignore
					// Logged In messages.
					if ( isset( $_GET['action'] ) && 'lostpassword' === sanitize_text_field( wp_unslash( $_GET['action'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for display purposes.

						if ( array_key_exists( 'lostpwd_welcome_message', $this->loginpress_key ) && ! empty( $this->loginpress_key['lostpwd_welcome_message'] ) ) {

	                        $loginpress_message = __( $this->loginpress_key['lostpwd_welcome_message'], 'loginpress' ); // @codingStandardsIgnoreLine.
						}
					} elseif ( isset( $_GET['action'] ) && 'register' === sanitize_text_field( wp_unslash( $_GET['action'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for display purposes.

						if ( array_key_exists( 'register_welcome_message', $this->loginpress_key ) && ! empty( $this->loginpress_key['register_welcome_message'] ) ) {

	                        $loginpress_message = __( $this->loginpress_key['register_welcome_message'], 'loginpress' ); // @codingStandardsIgnoreLine.
						}
					} elseif ( strpos( $message, __( 'Your password has been reset.', 'loginpress' ) ) !== false ) {

						$loginpress_message = __( 'Your password has been reset.', 'loginpress' ) . ' <a href="' . esc_url( wp_login_url() ) . '">' . __( 'Log in', 'loginpress' ) . '</a></p>';
					} elseif ( array_key_exists( 'welcome_message', $this->loginpress_key ) && ! empty( $this->loginpress_key['welcome_message'] ) ) {

	                        $loginpress_message = __( $this->loginpress_key['welcome_message'], 'loginpress' ); // @codingStandardsIgnoreLine.
					}
				}

				return ! empty( $loginpress_message ) ? "<p class='custom-message'>" . $loginpress_message . '</p>' : $message;
			}

			return $message;
		}

		/**
		 * Set WordPress login page title.
		 *
		 * @param string $title The page title.
		 * @since   1.4.6
		 * @version 1.5.3
		 * @return  string
		 */
		public function login_page_title( $title ) {

			if ( $this->loginpress_key && is_array( $this->loginpress_key ) && array_key_exists( 'customize_login_page_title', $this->loginpress_key ) && ! empty( $this->loginpress_key['customize_login_page_title'] ) ) {
                return __( $this->loginpress_key['customize_login_page_title'], 'loginpress' ); // @codingStandardsIgnoreLine.
			} else {
				return $title;
			}
		}

		/**
		 * Hook to Redirect Page for Customize.
		 *
		 * @since 1.1.3
		 * @version 7.0.0
		 * @return void
		 */
		public function redirect_to_custom_page() {
			if ( ! is_user_logged_in() || ! current_user_can( 'manage_options' ) ) {
				return;
			}

			if ( empty( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Page parameter for display purposes.
				return;
			}

			$page = sanitize_text_field( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Page parameter for display purposes.
			if ( 'abw' !== $page && 'loginpress' !== $page ) {
				return;
			}

			$open_section = $this->loginpress_customizer_open_section();

			if ( is_multisite() ) {
				$this->loginpress_redirect_customizer_multisite( $open_section );
				return;
			}

			$this->loginpress_redirect_customizer_single( $open_section );
		}

		/**
		 * Allowed customizer section slug from the request, if present.
		 *
		 * @since 7.0.0
		 * @return string
		 */
		private function loginpress_customizer_open_section() {
			if ( empty( $_GET['loginpress_open_section'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Redirect flag for customizer UI.
				return '';
			}

			$section = sanitize_key( wp_unslash( $_GET['loginpress_open_section'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Redirect flag for customizer UI.
			return 'customize_presets' === $section ? $section : '';
		}

		/**
		 * Redirect to the customizer on multisite installs.
		 *
		 * @version 7.0.0
		 * @param string $open_section Optional section to autofocus.
		 * @return void
		 */
		private function loginpress_redirect_customizer_multisite( $open_section ) {
			$loginpress_obj  = new LoginPress();
			$loginpress_page = $loginpress_obj->get_loginpress_page();
			$page            = get_permalink( $loginpress_page );

			$url = add_query_arg(
				array(
					'autofocus' => array(
						'panel' => 'loginpress_panel',
					),
					'url'       => rawurlencode( $page ? $page : '' ),
					'return'    => rawurlencode( admin_url( 'admin.php?page=loginpress-settings' ) ),
				),
				admin_url( 'customize.php' )
			);

			if ( $open_section ) {
				$url = add_query_arg( 'loginpress_open_section', $open_section, $url );
			}

			wp_safe_redirect( $url );
			exit;
		}

		/**
		 * Redirect to the customizer on single-site installs.
		 *
		 * @version 7.0.0
		 * @param string $open_section Optional section to autofocus.
		 * @return void
		 */
		private function loginpress_redirect_customizer_single( $open_section ) {
			$parsed_login_url = wp_parse_url( wp_login_url() );
			$parsed_site_url  = wp_parse_url( site_url() );

			$login_path   = isset( $parsed_login_url['path'] ) ? $parsed_login_url['path'] : '/wp-login.php';
			$subdirectory = isset( $parsed_site_url['path'] ) ? $parsed_site_url['path'] : '';

			if ( ! empty( $subdirectory ) && strpos( $login_path, $subdirectory ) === 0 ) {
				$login_path = substr( $login_path, strlen( $subdirectory ) );
			}

			$login_path = sanitize_text_field( rtrim( $login_path, '/' ) );
			$url        = add_query_arg(
				array(
					'url'       => rawurlencode( site_url( $login_path, 'login_post' ) ),
					'autofocus' => array(
						'panel' => 'loginpress_panel',
					),
					'return'    => rawurlencode( admin_url( 'admin.php?page=loginpress-settings' ) ),
				),
				admin_url( 'customize.php' )
			);

			if ( $open_section ) {
				$url = add_query_arg( 'loginpress_open_section', $open_section, $url );
			}

			wp_safe_redirect( $url );
			exit;
		}

		/**
		 * Whether extended username sanitization (special / script characters) is enabled.
		 *
		 * @since 6.3.0
		 *
		 * @return bool
		 */
		protected function loginpress_ext_username_enabled() {
			return isset( $this->loginpress_settings['enable_special_chars'] )
				&& 'on' === $this->loginpress_settings['enable_special_chars']
				&& isset( $this->loginpress_settings['allowed_username_characters'] )
				&& ! empty( $this->loginpress_settings['allowed_username_characters'] );
		}

		/**
		 * Whether multisite signup username validation extension is enabled.
		 *
		 * Kept separate from sanitize_user gating so multisite behavior can be controlled independently.
		 *
		 * @since 7.0.0
		 *
		 * @return bool
		 */
		protected function loginpress_multisite_ext_username_enabled() {
			$enabled = $this->loginpress_ext_username_enabled();
			/**
			 * Filter whether LoginPress extends multisite signup username validation.
			 *
			 * @since 7.0.0
			 *
			 * @param bool $enabled Current enabled state.
			 */
			return (bool) apply_filters( 'loginpress_multisite_ext_username_enabled', $enabled );
		}

		/**
		 * Allow extended usernames on multisite registration after core rejects non [a-z0-9] logins.
		 *
		 * @since 7.0.0
		 *
		 * @param array<string, mixed> $result Result from wpmu_validate_user_signup().
		 * @return array<string, mixed>
		 */
		public function loginpress_wpmu_validate_user_signup( $result ) {
			if ( ! is_multisite() || ! $this->loginpress_multisite_ext_username_enabled() ) {
				return $result;
			}

			if ( ! isset( $result['orig_username'], $result['errors'] ) || ! ( $result['errors'] instanceof WP_Error ) ) {
				return $result;
			}

			$orig_username = $result['orig_username'];
			$sanitized     = preg_replace( '/\s+/', '', sanitize_user( $orig_username, true ) );

			if ( ! $this->loginpress_ms_username_ok( $orig_username, $sanitized ) ) {
				return $result;
			}

			$errors   = $result['errors'];
			$messages = $errors->get_error_messages( 'user_name' );
			$core_msg = __( 'Usernames can only contain lowercase letters (a-z) and numbers.', 'loginpress' );

			if ( ! in_array( $core_msg, $messages, true ) ) {
				return $result;
			}

			$errors->remove( 'user_name' );
			foreach ( $messages as $msg ) {
				if ( $core_msg !== $msg ) {
					$errors->add( 'user_name', $msg );
				}
			}

			$result['user_name'] = $sanitized;

			if ( $sanitized !== $orig_username ) {
				$this->loginpress_ms_recheck_collisions( $sanitized, $errors );
			}

			return $result;
		}

		/**
		 * Whether the login is acceptable for multisite when LoginPress extended rules apply.
		 *
		 * Rejects silent stripping: sanitized login must match the original with only whitespace removed.
		 *
		 * @since 6.3.0
		 * @version 7.0.0
		 * @param string $orig_username Raw submitted username.
		 * @param string $sanitized     sanitize_user( strict ), whitespace removed (same as core).
		 * @return bool
		 */
		private function loginpress_ms_username_ok( $orig_username, $sanitized ) {
			if ( '' === $sanitized ) {
				return false;
			}

			if ( preg_replace( '/\s+/', '', $orig_username ) !== $sanitized ) {
				return false;
			}

			return ( $sanitized !== $orig_username )
				|| (bool) preg_match( '/[^a-z0-9]/', $sanitized );
		}

		/**
		 * Re-run collision checks when the stored login differs from the value core validated.
		 *
		 * @since 6.3.0
		 *
		 * @param string   $user_login Sanitized user login.
		 * @param WP_Error $errors     Error object.
		 * @return void
		 */
		private function loginpress_ms_recheck_collisions( $user_login, WP_Error $errors ) {
			global $wpdb;

			if ( username_exists( $user_login ) ) {
				$errors->add( 'user_name', __( 'Sorry, that username already exists!', 'loginpress' ) );
			}

			$signup = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->signups WHERE user_login = %s", $user_login ) ); // phpcs:ignore
			if ( $signup instanceof stdClass ) {
				$registered_at = mysql2date( 'U', $signup->registered );
				$diff          = time() - $registered_at;
				if ( $diff <= 2 * DAY_IN_SECONDS ) {
					$errors->add(
						'user_name',
						__( 'That username is currently reserved but may be available in a couple of days.', 'loginpress' )
					);
				} else {
					$wpdb->delete( $wpdb->signups, array( 'user_login' => $user_login ) ); // phpcs:ignore
				}
			}
		}

		/**
		 * Sanitize username with allowed characters.
		 *
		 * @since 6.0.0
		 * @version 7.0.0
		 * @param string $username The username to sanitize.
		 * @param string $raw_username The raw username input.
		 * @param bool   $strict Whether to apply strict sanitization.
		 * @return string Sanitized username.
		 */
		public function loginpress_sanitize_username( $username, $raw_username, $strict ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Parameters required by WordPress filter.

			$allowed_chars = isset( $this->loginpress_settings['allowed_username_characters'] ) && is_array( $this->loginpress_settings['allowed_username_characters'] ) ? array_keys( $this->loginpress_settings['allowed_username_characters'] ) : array();

			$unicode_map = array(
				'arabic'   => '\\p{Arabic}',
				'latin'    => '\\p{Latin}',
				'armenian' => '\\p{Armenian}',
				'bengali'  => '\\p{Bengali}',
				'bopomofo' => '\\p{Bopomofo}',
				'cyrillic' => '\\p{Cyrillic}',
				'georgian' => '\\p{Georgian}',
				'greek'    => '\\p{Greek}',
			);
			// Validate unicode_map keys to prevent injection.
			$allowed_chars = array_intersect( (array) $allowed_chars, array_keys( $unicode_map ) );
			$pattern       = '|[^a-z0-9 _.\-@' . implode( '', array_intersect_key( $unicode_map, array_flip( $allowed_chars ) ) ) . ']|iu';

			$sanitized_username = wp_strip_all_tags( $raw_username );
			$sanitized_username = remove_accents( $sanitized_username );
			$sanitized_username = preg_replace(
				array( '|%([a-fA-F0-9][a-fA-F0-9])|', '/&.+?;/', $pattern, '|\s+|' ),
				array( '', '', '', ' ' ),
				trim( $sanitized_username )
			);
			return $sanitized_username ? $sanitized_username : '';
		}

		/**
		 * Redirect to the Admin Panel After Closing LoginPress Customizer.
		 *
		 * @since   1.0.0
		 * @version 3.0.6
		 * @return  void
		 */
		public function menu_url() {

			global $submenu; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Required for menu modification.

			$parent = 'index.php';
			$page   = 'abw';

			// Create specific url for login view.
			$login_url  = wp_login_url();
			$parsed_url = wp_parse_url( $login_url );
			$login_url  = isset( $parsed_url['path'] ) ? sanitize_text_field( $parsed_url['path'] ) : 'wp-login.php';
			$url        = add_query_arg(
				array(
					'url'       => rawurlencode( site_url( $login_url, 'login_post' ) ),
					'return'    => rawurlencode( admin_url( 'themes.php' ) ),
					'autofocus' => array(
						'panel' => 'loginpress_panel',
					),
				),
				admin_url( 'customize.php' )
			);

			// If is Not Design Menu, return.
			if ( ! isset( $submenu[ $parent ] ) ) {
				exit;
			}

			foreach ( $submenu[ $parent ] as $key => $value ) {
				// Set new URL for menu item.
				if ( $page === $value[2] ) {
					$submenu[ $parent ][ $key ][2] = $url;	// phpcs:ignore
					break;
				}
			}
		}

		/**
		 * This function is removed the error messages in the customizer.
		 *
		 * @since 1.2.0
		 * @version 7.0.0
		 * @param WP_Error $errors The error object.
		 * @param string   $redirect_to The redirect URL.
		 * @return WP_Error
		 */
		public function remove_error_messages_in_wp_customizer( $errors, $redirect_to ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Parameters required by WordPress filter.

			if ( is_customize_preview() && version_compare( $GLOBALS['wp_version'], '5.2', '>=' ) ) {
				return new WP_Error( '', '' );
			}
			// If Logout message is set and not empty then remove the default logout message from WordPress.
			if ( is_array( $this->loginpress_key ) && array_key_exists( 'logout_message', $this->loginpress_key ) && ! empty( $this->loginpress_key['logout_message'] )
				&& isset( $_GET['loggedout'] ) && 'true' === sanitize_text_field( wp_unslash( $_GET['loggedout'] ) ) && isset( $errors->errors['loggedout'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- GET parameter for display purposes.
			) {
				unset( $errors->errors['loggedout'] );
			}
			return $errors;
		}

		/**
		 * Disable the login form autofocus inside the Customizer preview.
		 *
		 * WordPress' wp_attempt_focus() runs in the preview iframe without user
		 * activation, so the browser logs a focus-without-user-activation
		 * violation and the Customizer reports blocked autofocus.
		 *
		 * @since 7.0.0
		 * @param bool $enable Whether to print the autofocus script.
		 * @return bool
		 */
		public function loginpress_disable_customizer_autofocus( $enable ) {
			if ( is_customize_preview() ) {
				return false;
			}
			return $enable;
		}
	}
}
