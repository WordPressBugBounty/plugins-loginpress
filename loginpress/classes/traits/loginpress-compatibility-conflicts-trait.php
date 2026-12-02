<?php
/**
 * LoginPress Compatibility Conflicts Trait
 *
 * Contains compatibility helpers that remove conflicts with third-party plugins.
 *
 * @package   LoginPress
 * @subpackage Traits
 * @since     7.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! trait_exists( 'LoginPress_Compatibility_Conflicts_Trait' ) ) {
	/**
	 * LoginPress Compatibility Conflicts Trait
	 *
	 * Handles third-party plugin conflict removal and compatibility callbacks.
	 *
	 * @package   LoginPress
	 * @subpackage Traits
	 * @since     7.0.0
	 */
	trait LoginPress_Compatibility_Conflicts_Trait {
		/**
		 * WebArx Compatibility Fix for wp_redirect filter.
		 *
		 * @since 1.2.3
		 * @version 7.0.0
		 * @param string $location The current location.
		 * @return string $location Modified current location.
		 */
		public function wp_redirect_remove_filter( $location ) {

			if ( ! function_exists( 'is_user_logged_in' ) ) {
				return $location;
			}

			$webarx_login   = get_option( 'webarx_mv_wp_login' );
			$user_logged_in = is_user_logged_in();

			if ( true === $user_logged_in && ( isset( $webarx_login ) && '1' === $webarx_login ) ) {
				/**
				 * Remove WebArx wp_redirect filter.
				 *
				 * @phpstan-ignore-next-line
				 */
				remove_filter( 'wp_redirect', array( webarx()->hide_login, 'wp_redirect' ) );
			}
			return $location;
		}

		/**
		 * WebArx Compatibility Fix for site URL removal.
		 *
		 * @since 1.2.3
		 * @version 7.0.0
		 * @param string $url The URL.
		 * @return string $url Modified URL.
		 */
		public function site_url_remove_filter( $url ) {
			if ( ! function_exists( 'is_user_logged_in' ) ) {
				return $url;
			}
			$webarx_login   = get_option( 'webarx_mv_wp_login' );
			$user_logged_in = is_user_logged_in();
			if ( true === $user_logged_in && ( isset( $webarx_login ) && '1' === $webarx_login ) ) {
				/**
				 * Remove WebArx site_url filter.
				 *
				 * @phpstan-ignore-next-line
				 */
				remove_filter( 'site_url', array( webarx()->hide_login, 'site_url' ) );
			}
			return $url;
		}

		/**
		 * WebArx Compatibility Fix for multi-site URL removal.
		 *
		 * @since 1.2.3
		 * @version 7.0.0
		 * @param string $url The URL.
		 * @return string $url Modified URL.
		 */
		public function network_site_url_remove_filter( $url ) {
			if ( ! function_exists( 'is_user_logged_in' ) ) {
				return $url;
			}
			$webarx_login   = get_option( 'webarx_mv_wp_login' );
			$user_logged_in = is_user_logged_in();

			if ( true === $user_logged_in && ( isset( $webarx_login ) && '1' === $webarx_login ) ) {
				/**
				 * Remove WebArx network_site_url filter.
				 *
				 * @phpstan-ignore-next-line
				 */
				remove_filter( 'network_site_url', array( webarx()->hide_login, 'network_site_url' ) );
			}
			return $url;
		}

		/**
		 * WebArx Compatibility Fix for multi-site URL removal.
		 *
		 * @since 1.2.3
		 * @version 7.0.0
		 * @return void
		 */
		public function plugins_loaded_remove_action() {
			if ( class_exists( 'Webarx' ) ) {

				if ( ! function_exists( 'is_user_logged_in' ) ) {
					return;
				}

				$webarx_login   = get_option( 'webarx_mv_wp_login' );
				$user_logged_in = is_user_logged_in();

				if ( true === $user_logged_in && ( isset( $webarx_login ) && '1' === $webarx_login ) ) {
					/**
					 * Remove WebArx plugins_loaded action.
					 *
					 * @phpstan-ignore-next-line
					 */
					remove_action( 'plugins_loaded', array( webarx()->hide_login, 'plugins_loaded' ), 9999 );
				}
			}
		}

		/**
		 * Remove wp_loaded action hook for WebArx compatibility.
		 *
		 * @since 1.2.3
		 * @version 7.0.0
		 * @return void
		 */
		public function wp_loaded_remove_action() {

			if ( ! function_exists( 'is_user_logged_in' ) ) {
				return;
			}

			$webarx_login   = get_option( 'webarx_mv_wp_login' );
			$user_logged_in = is_user_logged_in();

			if ( true === $user_logged_in && ( isset( $webarx_login ) && '1' === $webarx_login ) ) {
				/**
				 * Remove WebArx wp_loaded action.
				 *
				 * @phpstan-ignore-next-line
				 */
				remove_action( 'wp_loaded', array( webarx()->hide_login, 'wp_loaded' ) );
			}
		}

		/**
		 * Remove init action hook for WebArx compatibility.
		 *
		 * @since 1.2.3
		 * @version 7.0.0
		 * @return void
		 */
		public function init_remove_action() {

			if ( ! function_exists( 'is_user_logged_in' ) ) {
				return;
			}

			$webarx_login   = get_option( 'webarx_mv_wp_login' );
			$user_logged_in = is_user_logged_in();

			if ( true === $user_logged_in && ( isset( $webarx_login ) && '1' === $webarx_login ) ) {
				/**
				 * Remove WebArx init action.
				 *
				 * @phpstan-ignore-next-line
				 */
				remove_action( 'init', array( webarx()->hide_login, 'denyRequestsToWpLogin' ) );
			}
		}

		/**
		 * Remove login security check in customizer screen only.
		 * No need for this check as the user is already logged in and using customizer.
		 *
		 * @since 1.4.0
		 * @version 7.0.0
		 * @return void
		 */
		public function aiowps_login_init_remove_action() {
			if ( ! is_customize_preview() ) {
				return;
			}

			if ( ! class_exists( 'AIO_WP_Security' ) ) {
				return;
			}

			global $aio_wp_security;

			if ( ! is_a( $aio_wp_security, 'AIO_WP_Security' ) ) {
				return;
			}

			if ( remove_action( 'wp_loaded', array( $aio_wp_security, 'aiowps_wp_loaded_handler' ) ) ) {
				add_filter( 'option_aio_wp_security_configs', array( $this, 'aiowps_filter_options' ) );
			}
		}

		/**
		 * Filter options aio_wp_security_configs.
		 *
		 * @since 1.4.0
		 * @version 7.0.0
		 * @param array<string, mixed> $option The option array.
		 * @return array<string, mixed>
		 */
		public function aiowps_filter_options( $option ) {

			unset( $option['aiowps_enable_rename_login_page'] );
			return $option;
		}

		/**
		 * Enqueue the Divi Login script.
		 *
		 * @since 1.0.3
		 * @version 7.0.0
		 * @return void
		 */
		public function dequeue_conflicted_script() {

			/**
			 * Dequeue the Divi Login script.
			 *
			 * Hooked to the wp_print_scripts action, with a late priority (100),
			 * so that it is after the script was enqueued.
			 *
			 * @since 1.0.3
			 */
			if ( class_exists( 'ET_Divi_100_Custom_Login_Page_Config' ) ) {
				wp_dequeue_style( 'custom-login-pages' );
				wp_dequeue_script( 'custom-login-pages-icon-font' );
				wp_dequeue_script( 'custom-login-pages-scripts' );
			}
		}

		/**
		 * Remove the Divi login_footer hook 'print_styles'.
		 *
		 * @since 1.0.3
		 * @version 7.0.0
		 * @return void
		 */
		public function remove_conflicted_action() {

			/**
			 * Remove the Divi login_footer hook 'print_styles'
			 * So that conflict is removed.
			 *
			 * @since 1.0.3
			 */
			if ( class_exists( 'ET_Divi_100_Custom_Login_Page_Config' ) ) {
				/**
				 * Remove Divi login footer action.
				 *
				 * @phpstan-ignore-next-line
				 */
				remove_action( 'login_footer', array( ET_Divi_100_Custom_Login_Page::instance(), 'print_styles' ) );
			}
		}

		/**
		 * Password protected plugin compatibility with logo url.
		 *
		 * @since 1.3.1
		 * @version 7.0.0
		 * @return string
		 */
		public function password_protected_login_headerurl_cb() {

			$logo_url = home_url( '/' );
			if ( is_array( $this->loginpress_key ) && isset( $this->loginpress_key['customize_logo_hover'] ) && ! empty( $this->loginpress_key['customize_logo_hover'] ) ) {
				$logo_url = $this->loginpress_key['customize_logo_hover'];
			}

			return $logo_url;
		}

		/**
		 * Password protected plugin compatibility with logo title.
		 *
		 * @since 1.3.2
		 * @version 7.0.0
		 * @return string
		 */
		public function password_protected_login_headertitle_cb() {

			$logo_title = get_bloginfo( 'name' );
			if ( is_array( $this->loginpress_key ) && isset( $this->loginpress_key['customize_logo_hover_title'] ) && ! empty( $this->loginpress_key['customize_logo_hover_title'] ) ) {
				$logo_title = $this->loginpress_key['customize_logo_hover_title'];
			}

			return $logo_title;
		}

		/**
		 * The redirect of Hide Login compatibility with LoginPress.
		 *
		 * @since 1.0.19
		 * @version 7.0.0
		 * @return string
		 */
		public function wps_hide_login_redirect() {
			return wp_login_url();
		}

		/**
		 * Filters the "Go to site" link displayed in the login page footer.
		 *
		 * @since 1.0.19
		 * @version 7.0.0
		 * @param string        $redirect_to The page where it will be redirected to.
		 * @param string        $requested_redirect_to The requested page to redirect.
		 * @param WP_User|false $user The user object.
		 * @return string
		 */
		public function wps_hide_login_compatibility( $redirect_to, $requested_redirect_to, $user ) {
			if ( ! headers_sent() ) {
				// Create these variables to overcome couple PHP Warnings in customizer while calling wp-login.php.
				$GLOBALS['user_login'] = isset( $user->user_login ) ? $user->user_login : ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
				$GLOBALS['error']      = isset( $user->error ) ? $user->error : ''; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited

				/**
				 * Include WordPress login file.
				 *
				 * @phpstan-ignore-next-line
				 */
				require_once ABSPATH . 'wp-login.php';
				die();
			}
			return false;
		}
	}
}
