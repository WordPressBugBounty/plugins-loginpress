<?php // phpcs:ignore WordPress.Files.FileName.InvalidClassFileName
/**
 * LoginPress Sysinfo Trait
 *
 * Section builders for system info log output.
 * Methods extracted from `class-loginpress-log-info.php` to keep cognitive complexity low.
 *
 * @package    LoginPress
 * @subpackage Traits
 * @since      7.0.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! trait_exists( 'LoginPress_Sysinfo_Trait' ) ) {
	/**
	 * LoginPress Sysinfo Trait
	 *
	 * Builds system info log sections for support debugging.
	 *
	 * @package    LoginPress
	 * @subpackage Traits
	 * @since      7.0.0
	 */
	trait LoginPress_Sysinfo_Trait {

		/**
		 * Builds the WordPress configuration section.
		 *
		 * @since 7.0.0
		 * @param bool $disable_default_style Whether default style is disabled via filter.
		 * @return string
		 */
		private static function loginpress_sysinfo_wp_config_section( $disable_default_style ) {
			global $wpdb;

			$html  = '-- WordPress Configuration --' . "\n\n";
			$html .= 'Site URL:                 ' . site_url() . "\n";
			$html .= 'Home URL:                 ' . home_url() . "\n";
			$html .= 'Multisite:                ' . ( is_multisite() ? 'Yes' : 'No' ) . "\n";
			$html .= 'Version:                  ' . get_bloginfo( 'version' ) . "\n";
			$html .= 'Language:                 ' . get_locale() . "\n";
			$html .= 'Table Prefix:             Length: ' . strlen( $wpdb->prefix ) . "\n";
			$html .= 'WP_DEBUG:                 ' . ( defined( 'WP_DEBUG' ) ? ( WP_DEBUG ? 'Enabled' : 'Disabled' ) : 'Not set' ) . "\n";
			$html .= 'Memory Limit:             ' . ( defined( 'WP_MEMORY_LIMIT' ) ? WP_MEMORY_LIMIT : 'Not defined' ) . "\n";

			/**
			 * Add a filter to disable the LoginPress default template style.
			 *
			 * @since 1.6.4
			 */
			if ( $disable_default_style ) {
				$html .= "\n" . '-- *LoginPress Default Style is disabled by using Hook* --' . "\n";
			}

			return $html;
		}

		/**
		 * Builds the LoginPress free configuration section.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed>|false $loginpress_setting LoginPress settings option.
		 * @param array<string, mixed>|false $loginpress_config  LoginPress customization option.
		 * @param bool                       $disable_default_style Whether default style is disabled.
		 * @return string
		 */
		private static function loginpress_sysinfo_loginpress_config_section( $loginpress_setting, $loginpress_config, $disable_default_style ) {
			$session_expiration = ( isset( $loginpress_setting['session_expiration'] ) && '0' !== $loginpress_setting['session_expiration'] ) ? $loginpress_setting['session_expiration'] . ' Minute' : 'Not Set';
			$login_order        = isset( $loginpress_setting['login_order'] ) ? $loginpress_setting['login_order'] : 'Default';
			$customization      = isset( $loginpress_config ) ? wp_json_encode( $loginpress_config, JSON_PRETTY_PRINT ) : 'No customization yet'; // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_print_r -- Used for system info logging.
			$lostpassword_url   = isset( $loginpress_setting['lostpassword_url'] ) ? $loginpress_setting['lostpassword_url'] : 'Off';

			$lang_switcher = 'Off';
			if ( version_compare( $GLOBALS['wp_version'], '5.9', '>=' ) && ! empty( get_available_languages() ) ) {
				$lang_switcher = isset( $loginpress_setting['enable_language_switcher'] ) ? $loginpress_setting['enable_language_switcher'] : 'Off';
			}
			$pci_compliance        = isset( $loginpress_setting['enable_pci_compliance'] ) ? $loginpress_setting['enable_pci_compliance'] : 'Off';
			$login_password_url    = ( 'on' === $lostpassword_url ) ? 'WordPress Default' : 'WooCommerce Custom URL';
			$loginpress_uninstall  = isset( $loginpress_setting['loginpress_uninstall'] ) ? $loginpress_setting['loginpress_uninstall'] : 'Off';
			$enable_password_reset = isset( $loginpress_setting['enable_password_reset'] ) ? $loginpress_setting['enable_password_reset'] : 'Off';

			// Plugin Configuration.
			$html  = "\n" . '-- LoginPress Configuration --' . "\n\n";
			$html .= 'Plugin Version:           ' . ( defined( 'LOGINPRESS_VERSION' ) ? LOGINPRESS_VERSION : 'Not defined' ) . "\n";
			$html .= 'Expiration:           	' . $session_expiration . "\n";
			$html .= 'Login Order:              ' . ucfirst( $login_order ) . "\n";
			$html .= 'PCI Compliance:           ' . ucfirst( $pci_compliance ) . "\n";
			$html .= 'Force Password Reset:     ' . ucfirst( $enable_password_reset ) . "\n";
			$html .= 'Trust Proxy IP Headers:   ' . ( function_exists( 'loginpress_trust_proxy_headers' ) && loginpress_trust_proxy_headers() ? 'On' : 'Off' ) . ( function_exists( 'loginpress_proxy_headers_detected' ) && loginpress_proxy_headers_detected() ? ' (proxy detected)' : '' ) . "\n";

			if ( class_exists( 'WooCommerce' ) ) {
				$html .= 'Lost Password URL:        ' . $login_password_url . "\n";
			}

			/**
			 * Add a filter to disable the LoginPress default template style.
			 *
			 * @since 1.6.4
			 */
			if ( $disable_default_style ) {
				$html .= "\n" . '-- *LoginPress Default Style is disabled by using Hook* --' . "\n";
			}

			/**
			 * Add option to remove language switcher option.
			 *
			 * @since 1.5.13
			 */
			if ( version_compare( $GLOBALS['wp_version'], '5.9', '>=' ) && ! empty( get_available_languages() ) ) {
				$html .= 'Language Switcher:        ' . ucfirst( $lang_switcher ) . "\n";
			}
			$html .= 'Uninstallation:       	  ' . $loginpress_uninstall . "\n";
			$html .= 'Total Customized Fields:  ' . count( $loginpress_config ) . "\n";
			$html .= 'Customization Detail:     ' . $customization . "\n";

			return $html;
		}

		/**
		 * Builds the LoginPress Pro configuration section (captcha, addons, integrations).
		 *
		 * @since 7.0.0
		 * @param array<string, mixed>|false $loginpress_setting LoginPress settings option.
		 * @param array<string, mixed>|false $loginpress_captcha Captcha settings option.
		 * @return string
		 */
		private static function loginpress_sysinfo_pro_config_section( $loginpress_setting, $loginpress_captcha ) {
			if ( ! class_exists( 'LoginPress_Pro' ) ) {
				return '';
			}

			$captchas_enabled  = isset( $loginpress_captcha['enable_captchas'] ) ? $loginpress_captcha['enable_captchas'] : 'off';
			$type_recaptcha    = ( 'off' !== $captchas_enabled && isset( $loginpress_captcha['captchas_type'] ) && 'type_recaptcha' === $loginpress_captcha['captchas_type'] ) ? 'on' : 'off';
			$type_hcaptcha     = ( 'off' !== $captchas_enabled && isset( $loginpress_captcha['captchas_type'] ) && 'type_hcaptcha' === $loginpress_captcha['captchas_type'] ) ? 'on' : 'off';
			$type_cloudflare   = ( 'off' !== $captchas_enabled && isset( $loginpress_captcha['captchas_type'] ) && 'type_cloudflare' === $loginpress_captcha['captchas_type'] ) ? 'on' : 'off';
			$enable_force      = ( isset( $loginpress_setting['force_login'] ) ) ? $loginpress_setting['force_login'] : 'Off';
			$loginpress_preset = loginpress_get_customize_preset();
			$license_key       = LoginPress_Pro::get_registered_license_status();

			$html  = "\n" . '-- LoginPress Pro Configuration --' . "\n\n";
			$html .= 'Plugin Version:           ' . ( defined( 'LOGINPRESS_PRO_VERSION' ) ? LOGINPRESS_PRO_VERSION : 'Not defined' ) . "\n";
			$html .= 'LoginPress Template:      ' . $loginpress_preset . "\n";
			$html .= 'License Status:           ' . $license_key . "\n";
			$html .= 'Force Login:              ' . $enable_force . "\n";
			$html .= 'Google Recaptcha Status:  ' . $type_recaptcha . "\n";
			$html .= self::loginpress_sysinfo_recaptcha_details( $loginpress_captcha, $type_recaptcha );
			$html .= 'hCaptcha Status:          ' . $type_hcaptcha . "\n";
			$html .= self::loginpress_sysinfo_hcaptcha_details( $loginpress_captcha, $type_hcaptcha );
			$html .= 'Cloudflare Turnstile Status: ' . $type_cloudflare . "\n";
			$html .= self::loginpress_sysinfo_cloudflare_details( $loginpress_captcha, $type_cloudflare );

			// Retrieve the LoginPress Pro Addons settings.
			$loginpress_pro_addons = get_option( 'loginpress_pro_addons', array() );

			$addon_log_callbacks = array(
				'limit-login-attempts' => array( __CLASS__, 'get_limit_login_attempts_logs' ),
				'hide-login'           => array( __CLASS__, 'get_hide_login_logs' ),
				'social-login'         => array( __CLASS__, 'get_social_login_logs' ),
				'login-redirects'      => array( __CLASS__, 'loginpress_get_login_redirects_logs' ),
				'login-widget'         => array( __CLASS__, 'loginpress_get_login_widget_logs' ),
			);

			foreach ( $addon_log_callbacks as $slug => $callback ) {
				$html .= self::loginpress_get_addon_logs_if_active( $loginpress_pro_addons, $slug, $callback );
			}

			$integration_settings = get_option( 'loginpress_integration_settings', false );
			if ( false !== $integration_settings && ! empty( $integration_settings ) ) {
				$html .= self::loginpress_get_integration_logs( $integration_settings );
			}

			return $html;
		}

		/**
		 * Builds Google reCAPTCHA detail lines when enabled.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed>|false $loginpress_captcha Captcha settings.
		 * @param string                     $type_recaptcha     'on' or 'off'.
		 * @return string
		 */
		private static function loginpress_sysinfo_recaptcha_details( $loginpress_captcha, $type_recaptcha ) {
			if ( 'off' === $type_recaptcha ) {
				return '';
			}

			$site_key          = ( isset( $loginpress_captcha['site_key'] ) ) ? $loginpress_captcha['site_key'] : 'Not Set';
			$secret_key        = ( isset( $loginpress_captcha['secret_key'] ) ) ? $loginpress_captcha['secret_key'] : 'Not Set';
			$captcha_theme     = ( isset( $loginpress_captcha['captcha_theme'] ) ) ? $loginpress_captcha['captcha_theme'] : 'Light';
			$captcha_language  = ( isset( $loginpress_captcha['captcha_language'] ) ) ? $loginpress_captcha['captcha_language'] : 'English (US)';
			$captcha_enable_on = ( isset( $loginpress_captcha['captcha_enable'] ) ) ? $loginpress_captcha['captcha_enable'] : 'Not Set';
			$cap_type          = ( isset( $loginpress_captcha['recaptcha_type'] ) ) ? $loginpress_captcha['recaptcha_type'] : 'v2-robot';
			if ( 'v2-invisible' === $cap_type ) {
				$site_key   = ( isset( $loginpress_captcha['site_key_v2_invisible'] ) ) ? $loginpress_captcha['site_key_v2_invisible'] : 'Not Set';
				$secret_key = ( isset( $loginpress_captcha['secret_key_v2_invisible'] ) ) ? $loginpress_captcha['secret_key_v2_invisible'] : 'Not Set';
			} elseif ( 'v3' === $cap_type ) {
				$site_key   = ( isset( $loginpress_captcha['site_key_v3'] ) ) ? $loginpress_captcha['site_key_v3'] : 'Not Set';
				$secret_key = ( isset( $loginpress_captcha['secret_key_v3'] ) ) ? $loginpress_captcha['secret_key_v3'] : 'Not Set';
			}

			$html  = 'Recaptcha Site Key:        ' . LoginPress_Pro::mask_license( $site_key ) . "\n";
			$html .= 'Recaptcha Secret Key:      ' . LoginPress_Pro::mask_license( $secret_key ) . "\n";
			$html .= 'Recaptcha Type:            ' . $cap_type . "\n";
			$html .= 'Recaptcha Theme Used:      ' . $captcha_theme . "\n";
			$html .= 'Recaptcha Language Used:   ' . $captcha_language . "\n";
			if ( is_array( $captcha_enable_on ) ) {
				foreach ( $captcha_enable_on as $key ) {
					$html .= 'Recaptcha Enable On:       ' . ucfirst( str_replace( '_', ' ', $key ) ) . "\n";
				}
			}

			return $html;
		}

		/**
		 * Builds hCaptcha detail lines when enabled.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed>|false $loginpress_captcha Captcha settings.
		 * @param string                     $type_hcaptcha      'on' or 'off'.
		 * @return string
		 */
		private static function loginpress_sysinfo_hcaptcha_details( $loginpress_captcha, $type_hcaptcha ) {
			if ( 'off' === $type_hcaptcha ) {
				return '';
			}

			$site_key          = ( isset( $loginpress_captcha['hcaptcha_site_key'] ) ) ? $loginpress_captcha['hcaptcha_site_key'] : 'Not Set';
			$secret_key        = ( isset( $loginpress_captcha['hcaptcha_secret_key'] ) ) ? $loginpress_captcha['hcaptcha_secret_key'] : 'Not Set';
			$captcha_theme     = ( isset( $loginpress_captcha['hcaptcha_theme'] ) ) ? $loginpress_captcha['hcaptcha_theme'] : 'Light';
			$captcha_language  = ( isset( $loginpress_captcha['hcaptcha_language'] ) ) ? $loginpress_captcha['hcaptcha_language'] : 'English (US)';
			$captcha_enable_on = ( isset( $loginpress_captcha['hcaptcha_enable'] ) ) ? $loginpress_captcha['hcaptcha_enable'] : 'Not Set';
			$hcaptcha_type     = ( isset( $loginpress_captcha['hcaptcha_type'] ) ) ? $loginpress_captcha['hcaptcha_type'] : 'normal';

			$html  = 'hCaptcha Site Key:        ' . LoginPress_Pro::mask_license( $site_key ) . "\n";
			$html .= 'hCaptcha Secret Key:      ' . LoginPress_Pro::mask_license( $secret_key ) . "\n";
			$html .= 'hCaptcha Type:            ' . $hcaptcha_type . "\n";
			$html .= 'hCaptcha Theme Used:      ' . $captcha_theme . "\n";
			$html .= 'hCaptcha Language Used:   ' . $captcha_language . "\n";
			if ( is_array( $captcha_enable_on ) ) {
				foreach ( $captcha_enable_on as $key ) {
					$html .= 'hCaptcha Enable On:       ' . ucfirst( str_replace( '_', ' ', $key ) ) . "\n";
				}
			}

			return $html;
		}

		/**
		 * Builds Cloudflare Turnstile detail lines when enabled.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed>|false $loginpress_captcha Captcha settings.
		 * @param string                     $type_cloudflare    'on' or 'off'.
		 * @return string
		 */
		private static function loginpress_sysinfo_cloudflare_details( $loginpress_captcha, $type_cloudflare ) {
			if ( 'off' === $type_cloudflare ) {
				return '';
			}

			$site_key          = ( isset( $loginpress_captcha['site_key_cf'] ) ) ? $loginpress_captcha['site_key_cf'] : 'Not Set';
			$secret_key        = ( isset( $loginpress_captcha['secret_key_cf'] ) ) ? $loginpress_captcha['secret_key_cf'] : 'Not Set';
			$captcha_theme     = ( isset( $loginpress_captcha['cf_theme'] ) ) ? $loginpress_captcha['cf_theme'] : 'Light';
			$captcha_enable_on = ( isset( $loginpress_captcha['captcha_enable_cf'] ) ) ? $loginpress_captcha['captcha_enable_cf'] : 'Not Set';

			$html  = 'Turnstile Site Key:        ' . LoginPress_Pro::mask_license( $site_key ) . "\n";
			$html .= 'Turnstile Secret Key:      ' . LoginPress_Pro::mask_license( $secret_key ) . "\n";
			$html .= 'Turnstile Theme Used:      ' . $captcha_theme . "\n";
			if ( is_array( $captcha_enable_on ) ) {
				foreach ( $captcha_enable_on as $key ) {
					$html .= 'Turnstile Enable On:       ' . ucfirst( str_replace( '_', ' ', $key ) ) . "\n";
				}
			}

			return $html;
		}

		/**
		 * Builds the server and PHP configuration sections.
		 *
		 * @since 7.0.0
		 * @return string
		 */
		private static function loginpress_sysinfo_server_php_section() {
			global $wpdb;

			// Server Configuration.
			$html  = "\n" . '-- Server Configuration --' . "\n\n";
			$html .= 'Operating System:         ' . php_uname( 's' ) . "\n";
			$html .= 'PHP Version:              ' . PHP_VERSION . "\n";
			$html .= 'MySQL Version:            ' . $wpdb->db_version() . "\n";

			$html .= 'Server Software:          ' . sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ?? '' ) ) . "\n";

			// PHP configs... now we're getting to the important stuff.
			$html .= "\n" . '-- PHP Configuration --' . "\n\n";
			$html .= 'Memory Limit:             ' . ini_get( 'memory_limit' ) . "\n";
			$html .= 'Post Max Size:            ' . ini_get( 'post_max_size' ) . "\n";
			$html .= 'Upload Max Filesize:      ' . ini_get( 'upload_max_filesize' ) . "\n";
			$html .= 'Time Limit:               ' . ini_get( 'max_execution_time' ) . "\n";
			$html .= 'Max Input Vars:           ' . ini_get( 'max_input_vars' ) . "\n";
			$html .= 'Display Errors:           ' . ( ini_get( 'display_errors' ) ? 'On (' . ini_get( 'display_errors' ) . ')' : 'N/A' ) . "\n";

			return $html;
		}

		/**
		 * Builds the theme and plugins sections (active, inactive, network).
		 *
		 * @since 7.0.0
		 * @return string
		 */
		private static function loginpress_sysinfo_theme_plugins_section() {
			// WordPress active themes.
			$html     = "\n" . '-- WordPress Active Theme --' . "\n\n";
			$my_theme = wp_get_theme();
			$html    .= 'Name:                     ' . $my_theme->get( 'Name' ) . "\n";
			$html    .= 'URI:                      ' . $my_theme->get( 'ThemeURI' ) . "\n";
			$html    .= 'Author:                   ' . $my_theme->get( 'Author' ) . "\n";
			$html    .= 'Version:                  ' . $my_theme->get( 'Version' ) . "\n";

			// WordPress active plugins.
			$html          .= "\n" . '-- WordPress Active Plugins --' . "\n\n";
			$plugins        = get_plugins();
			$active_plugins = get_option( 'active_plugins', array() );
			foreach ( $plugins as $plugin_path => $plugin ) {
				if ( ! in_array( $plugin_path, $active_plugins, true ) ) {
					continue;
				}
				$html .= $plugin['Name'] . ': v(' . $plugin['Version'] . ")\n";
			}

			// WordPress inactive plugins.
			$html .= "\n" . '-- WordPress Inactive Plugins --' . "\n\n";
			foreach ( $plugins as $plugin_path => $plugin ) {
				if ( in_array( $plugin_path, $active_plugins, true ) ) {
					continue;
				}
				$html .= $plugin['Name'] . ': v(' . $plugin['Version'] . ")\n";
			}

			if ( is_multisite() ) {
				$html .= self::loginpress_sysinfo_network_plugins_section();
			}

			return $html;
		}

		/**
		 * Builds the network active plugins section (multisite only).
		 *
		 * @since 7.0.0
		 * @return string
		 */
		private static function loginpress_sysinfo_network_plugins_section() {
			// WordPress Multisite active plugins.
			$html           = "\n" . '-- Network Active Plugins --' . "\n\n";
			$plugins        = wp_get_active_network_plugins();
			$active_plugins = get_site_option( 'active_sitewide_plugins', array() );
			foreach ( $plugins as $plugin_path ) {
				$plugin_base = plugin_basename( $plugin_path );
				if ( ! array_key_exists( $plugin_base, $active_plugins ) ) {
					continue;
				}
				$plugin = get_plugin_data( $plugin_path );
				$html  .= $plugin['Name'] . ': v(' . $plugin['Version'] . ")\n";
			}

			return $html;
		}
	}
}
