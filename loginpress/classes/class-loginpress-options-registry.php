<?php
/**
 * LoginPress stored option keys (log + import/export).
 *
 * @package LoginPress
 * @since 7.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Direct file access guard.
}

if ( ! class_exists( 'LoginPress_Options_Registry' ) ) {

	/**
	 * Central list of LoginPress option names and log redaction helpers.
	 */
	class LoginPress_Options_Registry {

		/**
		 * Legacy captcha keys kept inside loginpress_setting.
		 *
		 * @var string[]
		 */
		private const LEGACY_CAPTCHA_KEYS = array(
			'captcha_enable',
			'captcha_language',
			'captcha_theme',
			'recaptcha_type',
			'secret_key',
			'secret_key_v2_invisible',
			'secret_key_v3',
			'site_key',
			'site_key_v2_invisible',
			'site_key_v3',
			'good_score',
			'enable_repatcha',
		);

		/**
		 * Maximum recursion depth when redacting nested option values.
		 *
		 * @var int
		 */
		private const REDACT_MAX_DEPTH = 20;

		/**
		 * Checks if the Pro addon is active.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		public static function loginpress_is_pro_active() {
			return class_exists( 'LoginPress_Pro' ) && LoginPress_Pro::is_activated();
		}

		/**
		 * Legacy captcha keys kept inside loginpress_setting.
		 *
		 * @return string[]
		 */
		public static function loginpress_get_legacy_setting_exclude_keys() {
			return self::LEGACY_CAPTCHA_KEYS;
		}

		/**
		 * Whole options included in support logs (secrets redacted).
		 *
		 * @return string[]
		 */
		public static function loginpress_get_stored_option_keys() {
			$keys = array(
				'loginpress_captcha_settings',
				'customize_presets_settings',
				'loginpress_integration_settings',
				'loginpress_pass_strength_legacy',
			);

			if ( self::loginpress_is_pro_active() ) {
				$keys = array_merge(
					$keys,
					array(
						'loginpress_pro_addons',
						'loginpress_social_logins',
						'loginpress_hidelogin',
						'loginpress_redirects_role',
						'loginpress_redirects_group',
						'loginpress_redirects_llms',
						'loginpress_block_attributes',
						'loginpress_limit_login_attempts',
						'loginpress_llla_lockout',
					)
				);
			}

			return apply_filters( 'loginpress_stored_option_keys', $keys );
		}

		/**
		 * Option keys deleted when "remove data on uninstall" is enabled.
		 *
		 * @since 7.0.0
		 * @return string[]
		 */
		public static function loginpress_get_uninstall_option_keys() {
			$keys = array(
				'loginpress_customization',
				'loginpress_setting',
				'customize_presets_settings',
				'loginpress_captcha_settings',
				'loginpress_integration_settings',
				'loginpress_addon_active_time',
				'loginpress_addon_dismiss_1',
				'loginpress_review_dismiss',
				'loginpress_active_time',
				'_loginpress_optin',
				'loginpress_meta',
				'loginpress_friday_sale_active_time',
				'loginpress_friday_sale_dismiss',
				'loginpress_friday_21_sale_dismiss',
				'_transient_timeout_loginpress_rdn_fetch_notifications',
				'_transient_loginpress_rdn_fetch_notifications',
				'loginpress_pro_intro_dismiss',
				'loginpress_premium',
				'loginpress_autologin',
				'loginpress_hidelogin',
				'loginpress_limit_login_attempts',
				'loginpress_login_redirects',
				'loginpress_social_logins',
				'wpb_sdk_module_id',
				'wpb_sdk_loginpress',
				'wpb_sdk_loginpress_fallback_verify_token',
				'wpb_sdk_loginpress_initial_log_sent',
				'wpb_sdk_loginpress_legacy_upgrade_optin',
				'wpb_sdk_loginpress_uninstall_manifest',
				'wpb_sdk_module_slug',
				'_transient_loginpress_pro_pop_up',
				// Created by Free (LoginPress_Addons_Meta) even when Pro is inactive.
				'loginpress_pro_addons',
				// Random log file name suffix (error logger), since 7.0.0.
				'loginpress_error_log_key',
				// One-time 6.x password strength compatibility flag, since 7.0.0.
				'loginpress_pass_strength_legacy',
				// One-time "Trust Proxy IP Headers was turned on" notice flag, since 7.0.0.
				'loginpress_proxy_auto_enabled',
			);

			return array_values(
				array_unique(
					array_merge( $keys, self::loginpress_get_stored_option_keys() )
				)
			);
		}

		/**
		 * Checks if a key is sensitive.
		 *
		 * @since 7.0.0
		 * @param string $key Option or array key name.
		 * @return bool
		 */
		public static function loginpress_is_sensitive_key( $key ) {
			$key_lower = strtolower( (string) $key );
			$patterns  = array( 'secret', 'key', 'token', 'password', 'license', 'oauth', 'credential' );

			foreach ( $patterns as $pattern ) {
				// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- Substring match is intentional for key names.
				if ( false !== strpos( $key_lower, $pattern ) ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Redacts sensitive values from an option value.
		 *
		 * @since 7.0.0
		 * @param mixed $value Option value.
		 * @param int   $depth Current depth of recursion.
		 * @return mixed
		 */
		public static function loginpress_redact_sensitive( $value, $depth = 0 ) {
			if ( $depth > self::REDACT_MAX_DEPTH ) {
				return '[max depth]';
			}

			if ( is_array( $value ) ) {
				$redacted = array();
				foreach ( $value as $key => $item ) {
					$redacted[ $key ] = self::loginpress_is_sensitive_key( $key )
						? '[redacted]'
						: self::loginpress_redact_sensitive( $item, $depth + 1 );
				}
				return $redacted;
			}

			return $value;
		}

		/**
		 * JSON-encode a value for support logs.
		 *
		 * @since 7.0.0
		 * @param mixed $value Value to encode.
		 * @return string
		 */
		public static function loginpress_encode_for_log( $value ) {
			$json = wp_json_encode( $value, JSON_PRETTY_PRINT );

			return false !== $json ? $json : '[encoding error]';
		}

		/**
		 * JSON block for the help log file.
		 *
		 * @return string
		 */
		public static function loginpress_get_stored_options_log_section() {
			$html = "\n" . '-- LoginPress Stored Options --' . "\n\n";

			$setting = get_option( 'loginpress_setting', false ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Support log reads a small fixed set of options.
			if ( false !== $setting ) {
				$filtered = array();
				foreach ( (array) $setting as $key => $value ) {
					if ( in_array( $key, self::LEGACY_CAPTCHA_KEYS, true ) ) {
						continue;
					}
					$filtered[ $key ] = $value;
				}
				$html .= "loginpress_setting:\n";
				$html .= self::loginpress_encode_for_log( self::loginpress_redact_sensitive( $filtered ) ) . "\n\n";
			}

			$preset = get_option( 'customize_presets_settings', false ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Support log reads a small fixed set of options.
			if ( false !== $preset ) {
				$html .= 'customize_presets_settings: ' . esc_html( (string) $preset ) . "\n\n";
			}

			foreach ( self::loginpress_get_stored_option_keys() as $option_key ) {
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Support log reads a small fixed set of options.
				$value = get_option( $option_key, false );
				if ( false === $value ) {
					continue;
				}

				if ( 'loginpress_hidelogin' === $option_key && is_array( $value ) ) {
					unset( $value['hidelogin_attempts'] );
				}

				$html .= $option_key . ":\n";
				$html .= self::loginpress_encode_for_log( self::loginpress_redact_sensitive( $value ) ) . "\n\n";
			}

			return apply_filters( 'loginpress_stored_options_log_section', $html );
		}
	}
}
