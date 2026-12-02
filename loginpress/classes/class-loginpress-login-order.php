<?php
/**
 * LoginPress Login Order Class.
 *
 * Enable user to login using their username and/or email address.
 *
 * @package LoginPress
 * @since 1.0.18
 * @version 6.2.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'LoginPress_Login_Order' ) ) :

	/**
	 * LoginPress Login Order Class.
	 *
	 * Handles login order functionality allowing users to login with username or email.
	 *
	 * @since 1.0.18
	 * @version 3.0.0
	 */
	class LoginPress_Login_Order {

		/**
		 * Variable that Check for LoginPress Key.
		 *
		 * @access public
		 * @var array<string, mixed>|false
		 */
		public $loginpress_key;

		/**
		 * Class constructor
		 *
		 * @since 1.0.18
		 * @version 3.0.0
		 */
		public function __construct() {

			$this->loginpress_key = get_option( 'loginpress_customization' );
			$this->hooks();
		}

		/**
		 * Hooks for the Login Order Class.
		 *
		 * @since 1.0.18
		 * @version 3.0.0
		 * @return void
		 */
		public function hooks() {
			$wp_version         = get_bloginfo( 'version' );
			$loginpress_setting = get_option( 'loginpress_setting' );
			$login_order        = isset( $loginpress_setting['login_order'] ) ? $loginpress_setting['login_order'] : '';

			if ( ! empty( $login_order ) ) {
				remove_filter( 'authenticate', 'wp_authenticate_username_password', 20 );
			}

			add_filter( 'authenticate', array( $this, 'loginpress_authenticate_by_login_order' ), 20, 3 );

			if ( 'username' === $login_order && '4.5.0' < $wp_version ) {
				// For WP 4.5.0 remove email authentication.
				remove_filter( 'authenticate', 'wp_authenticate_email_password', 20 );
			}
		}

		/**
		 * If an email address is entered in the username field, then look up the matching username and authenticate as per normal, using that.
		 *
		 * @since 1.0.18
		 * @version 7.0.0
		 * @param mixed       $user     WP_User object if authentication was successful, WP_Error or null otherwise.
		 * @param string|null $username Username or email address entered by user.
		 * @param string|null $password Password entered by user.
		 * @return mixed Results of authenticating via wp_authenticate_username_password(), using the username found when looking up via email.
		 */
		public function loginpress_authenticate_by_login_order( $user, $username, $password ) {

			if ( $user instanceof WP_User ) {
				return $user;
			}

			if ( $this->loginpress_is_woocommerce_login_request() ) {
				return $this->loginpress_authenticate_default( $username, $password );
			}

			$empty_result = $this->loginpress_handle_empty_credentials( $user, $username, $password );
			if ( null !== $empty_result ) {
				return $empty_result;
			}

			$loginpress_setting = get_option( 'loginpress_setting' );
			$login_order        = isset( $loginpress_setting['login_order'] ) ? $loginpress_setting['login_order'] : '';

			if ( 'email' === $login_order ) {
				$email_result = $this->loginpress_authenticate_email_order( $username, $password );
				if ( null !== $email_result ) {
					return $email_result;
				}
			}

			if ( 'username' === $login_order ) {
				$username_result = $this->loginpress_authenticate_username_order( $username, $password );
				if ( null !== $username_result ) {
					return $username_result;
				}
			}

			return $user;
		}

		/**
		 * Whether the current request is a WooCommerce login form submission.
		 *
		 * Login Order applies to wp-login.php only; WooCommerce forms keep core behavior.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		private function loginpress_is_woocommerce_login_request() {
			if ( ! isset( $_POST['woocommerce-login-nonce'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				return false;
			}

			return (bool) wp_verify_nonce(
				sanitize_text_field( wp_unslash( $_POST['woocommerce-login-nonce'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
				'woocommerce-login'
			);
		}

		/**
		 * Authenticate with default WordPress username/email behavior.
		 *
		 * @since 7.0.0
		 * @param string|null $username Username or email.
		 * @param string|null $password Password.
		 * @return mixed
		 */
		private function loginpress_authenticate_default( $username, $password ) {
			$username = str_replace( '&', '&amp;', stripslashes( (string) $username ) );

			if ( is_email( $username ) ) {
				$user = get_user_by( 'email', $username );
				if ( $user instanceof WP_User ) {
					$username = $user->user_login;
				}
			}

			return wp_authenticate_username_password( null, $username, $password ); // phpcs:ignore
		}

		/**
		 * Customization message for a loginpress_key, with fallback.
		 *
		 * @since 7.0.0
		 * @param string $key     Option key under loginpress_customization.
		 * @param string $default_val Default translated HTML message.
		 * @return string
		 */
		private function loginpress_get_custom_error_message( $key, $default_val ) {
			if ( is_array( $this->loginpress_key )
				&& isset( $this->loginpress_key[ $key ] )
				&& ! empty( $this->loginpress_key[ $key ] )
			) {
				return $this->loginpress_key[ $key ];
			}
			return $default_val;
		}

		/**
		 * Handle empty username/password authentication errors.
		 *
		 * @since 7.0.0
		 * @param mixed       $user     Existing auth result.
		 * @param string|null $username Username.
		 * @param string|null $password Password.
		 * @return WP_Error|WP_User|null Null when credentials are present (continue).
		 */
		private function loginpress_handle_empty_credentials( $user, $username, $password ) {
			if ( ! empty( $username ) && ! empty( $password ) ) {
				return null;
			}

			if ( is_wp_error( $user ) ) {
				return $user; // phpcs:ignore
			}

			$error              = new WP_Error();
			$loginpress_setting = get_option( 'loginpress_setting' );
			$login_order        = isset( $loginpress_setting['login_order'] ) ? $loginpress_setting['login_order'] : '';
			$is_email_only      = ( 'email' === $login_order );

			if ( empty( $username ) ) {
				if ( $is_email_only ) {
					$empty_field = $this->loginpress_get_custom_error_message(
						'empty_email',
						sprintf(
							// translators: Email field empty.
							__( '%1$sError:%2$s Please type your email address.', 'loginpress' ), // phpcs:ignore
							'<strong>',
							'</strong>'
						)
					);
					$error->add( 'empty_email', $empty_field );
				} else {
					$empty_username = $this->loginpress_get_custom_error_message(
						'empty_username',
						sprintf(
							// translators: Username field empty.
							__( '%1$sError:%2$s The username field is empty.', 'loginpress' ), // phpcs:ignore
							'<strong>',
							'</strong>'
						)
					);
					$error->add( 'empty_username', $empty_username );
				}
			}

			$empty_password = $this->loginpress_get_custom_error_message(
				'empty_password',
				sprintf(
					// translators: Password field empty.
					__( '%1$sError:%2$s The password field is empty.', 'loginpress' ), // phpcs:ignore
					'<strong>',
					'</strong>'
				)
			);

			if ( empty( $password ) ) {
				$error->add( 'empty_password', $empty_password );
			}

			return $error; // phpcs:ignore
		}

		/**
		 * Authenticate when login order is email-only.
		 *
		 * @since 7.0.0
		 * @param string $username Username or email.
		 * @param string $password Password.
		 * @return mixed
		 */
		private function loginpress_authenticate_email_order( $username, $password ) {
			if ( ! empty( $username ) && ! is_email( $username ) ) {
				$error = new WP_Error();

				$force_email_login = $this->loginpress_get_custom_error_message(
					'force_email_login',
					sprintf(
						// translators: Email address not valid.
						__( '%1$sError:%2$s Invalid Email Address', 'loginpress' ), // phpcs:ignore
						'<strong>',
						'</strong>'
					)
				);

				$error->add( 'loginpress_use_email', $force_email_login );

				return $error;  // phpcs:ignore
			}

			if ( ! empty( $username ) && is_email( $username ) ) {
				$username = str_replace( '&', '&amp;', stripslashes( $username ) );
				$user     = get_user_by( 'email', $username );

				if ( ! $user ) {
					$invalid_email = $this->loginpress_get_custom_error_message(
						'invalid_email',
						sprintf(
							// translators: Incorrect email.
							__( '%1$sError:%2$s The email address isn\'t correct.', 'loginpress' ), // phpcs:ignore
							'<strong>',
							'</strong>'
						)
					);

					return new WP_Error( 'invalid_email', $invalid_email ); // phpcs:ignore
				}

				$username = $this->loginpress_resolve_active_user_login( $user, $username );
				$result   = wp_authenticate_username_password( null, $username, $password );

				// Never surface WP's core message that embeds the username when logging in by email.
				if ( is_wp_error( $result ) && in_array( 'incorrect_password', $result->get_error_codes(), true ) ) {
					$invalid_password = $this->loginpress_get_custom_error_message(
						'incorrect_password',
						sprintf(
							// translators: Password not valid.
							__( '%1$sError:%2$s Invalid Password.', 'loginpress' ), // phpcs:ignore
							'<strong>',
							'</strong>'
						)
					);

					return new WP_Error( 'incorrect_password', $invalid_password ); // phpcs:ignore
				}

				return $result; // phpcs:ignore
			}

			return null;
		}

		/**
		 * Authenticate when login order is username-only.
		 *
		 * @since 7.0.0
		 * @param string $username Username.
		 * @param string $password Password.
		 * @return mixed
		 */
		private function loginpress_authenticate_username_order( $username, $password ) {
			$user = get_user_by( 'login', $username );

			$invalid_username = $this->loginpress_get_custom_error_message(
				'incorrect_username',
				sprintf(
					// translators: Username field invalid.
					__( '%1$sError:%2$s Invalid Username.', 'loginpress' ), // phpcs:ignore
					'<strong>',
					'</strong>'
				)
			);

			// Match prior key lookup (array_key_exists) for incorrect_username.
			if ( is_array( $this->loginpress_key )
				&& array_key_exists( 'incorrect_username', $this->loginpress_key )
				&& ! empty( $this->loginpress_key['incorrect_username'] )
			) {
				$invalid_username = $this->loginpress_key['incorrect_username'];
			}

			if ( ! $user ) {
				return new WP_Error( 'invalid_username', $invalid_username ); // phpcs:ignore
			}

			if ( empty( $username ) && empty( $password ) ) {
				return null;
			}

			$username = str_replace( '&', '&amp;', stripslashes( $username ) );
			$user     = get_user_by( 'login', $username );
			$username = $this->loginpress_resolve_active_user_login( $user, $username );

			if ( ! empty( $username ) && is_email( $username ) ) {
				return wp_authenticate_username_password( null, '', '' ); // phpcs:ignore
			}

			return wp_authenticate_username_password( null, $username, $password ); // phpcs:ignore
		}

		/**
		 * Prefer active user login when user status is 0.
		 *
		 * @since 7.0.0
		 * @param WP_User|false $user     User object.
		 * @param string        $username Fallback username.
		 * @return string
		 */
		private function loginpress_resolve_active_user_login( $user, $username ) {
			if ( isset( $user, $user->user_login, $user->user_status ) && 0 === intval( $user->user_status ) ) {
				return $user->user_login;
			}
			return $username;
		}
	} // End Of Class.
endif;
