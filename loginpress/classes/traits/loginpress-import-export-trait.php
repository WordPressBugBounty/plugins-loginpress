<?php
/**
 * LoginPress import/export helpers.
 *
 * @package LoginPress
 * @since 7.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Direct file access guard.
}

if ( ! trait_exists( 'LoginPress_Import_Export_Trait' ) ) {

	/**
	 * Shared option lists and sanitization for settings import/export.
	 */
	trait LoginPress_Import_Export_Trait {

		/**
		 * Legacy captcha keys stored in loginpress_setting (migrated to loginpress_captcha_settings).
		 *
		 * @var string[]
		 */
		private static $loginpress_legacy_setting_exclude_keys = array(
			'captcha_enable',
			'captcha_enable_cf',
			'captcha_language',
			'captcha_theme',
			'captchas_type',
			'cf_theme',
			'enable_captchas',
			'enable_repatcha',
			'good_score',
			'hcaptcha_enable',
			'hcaptcha_language',
			'hcaptcha_secret_key',
			'hcaptcha_site_key',
			'hcaptcha_theme',
			'hcaptcha_type',
			'hcaptcha_verified',
			'math_captcha_enable',
			'math_captcha_types',
			'recaptcha_type',
			'secret_key',
			'secret_key_cf',
			'secret_key_v2_invisible',
			'secret_key_v3',
			'site_key',
			'site_key_cf',
			'site_key_v2_invisible',
			'site_key_v3',
			'validate_cf',
			'v2_robot_verified',
			'v3_ever_validated',
			'v3_verified',
		);

		/**
		 * Users per batch when exporting redirect user meta.
		 *
		 * @var int
		 */
		private static $loginpress_export_users_per_page = 500;

		/**
		 * Customization keys that store image URLs on import.
		 *
		 * @var string[]
		 */
		private static $loginpress_customization_image_keys = array(
			'setting_logo',
			'setting_background',
			'setting_form_background',
			'forget_form_background',
			'gallery_background',
			'login_favicon',
		);

		/**
		 * Customization keys the Customizer saves with wp_kses_post (messages that allow HTML).
		 *
		 * @var string[]
		 */
		private static $loginpress_customization_html_keys = array(
			'incorrect_username',
			'incorrect_password',
			'empty_username',
			'empty_password',
			'invalid_email',
			'empty_email',
			'username_exists',
			'email_exists',
			'invalidcombo_message',
			'force_email_login',
			'password_mismatch',
			'lostpwd_welcome_message',
			'welcome_message',
			'register_welcome_message',
			'logout_message',
			'login_footer_text',
			'login_footer_copy_right',
			// Pro Customizer messages.
			'recaptcha_error_message',
			'hcaptcha_error_message',
			'turnstile_error_message',
			'math_error_message',
			'reset_hint_text',
		);

		/**
		 * Legacy captcha keys stored in loginpress_setting (migrated to loginpress_captcha_settings).
		 *
		 * @return string[]
		 */
		protected function get_loginpress_legacy_setting_exclude_keys() {
			return self::$loginpress_legacy_setting_exclude_keys;
		}

		/**
		 * Customization option keys that store image URLs.
		 *
		 * @return string[]
		 */
		protected function get_loginpress_customization_image_keys() {
			return self::$loginpress_customization_image_keys;
		}

		/**
		 * Whether the current user may import or export LoginPress settings.
		 *
		 * @return bool
		 */
		protected function loginpress_current_user_can_import_export() {
			return current_user_can( 'manage_options' );
		}

		/**
		 * Pro option keys exported/imported as whole options.
		 *
		 * License keys and live OAuth tokens (loginpress_twitter_oauth,
		 * loginpress_twitter_access) are intentionally excluded: they are
		 * site-specific runtime credentials and must never leave the site.
		 *
		 * @return string[]
		 */
		protected function get_loginpress_pro_import_export_option_keys() {
			return array(
				'loginpress_pro_addons',
				'loginpress_social_logins',
				'loginpress_hidelogin',
				'loginpress_integration_settings',
				'loginpress_redirects_role',
				'loginpress_redirects_group',
				'loginpress_redirects_llms',
				'loginpress_block_attributes',
				'loginpress_limit_login_attempts',
				'loginpress_llla_lockout',
			);
		}

		/**
		 * Option keys exported/imported as whole options (Pro addon + captcha settings).
		 *
		 * License keys are intentionally excluded.
		 *
		 * @return string[]
		 */
		protected function get_loginpress_import_export_option_keys() {
			$keys = array_merge(
				array( 'loginpress_captcha_settings' ),
				$this->get_loginpress_pro_import_export_option_keys()
			);

			/**
			 * Filter exportable/importable LoginPress option keys.
			 *
			 * @since 7.0.0
			 *
			 * @param string[] $keys Option names.
			 */
			return apply_filters( 'loginpress_import_export_option_keys', $keys );
		}

		/**
		 * Whether Pro addon options should be included in export/import.
		 *
		 * Uses plugin presence (installed or active), not license activation.
		 *
		 * @return bool
		 */
		protected function loginpress_is_pro_export_enabled() {
			$enabled = function_exists( 'loginpress_is_pro_installed' ) && loginpress_is_pro_installed();

			if ( ! $enabled ) {
				foreach ( $this->get_loginpress_pro_import_export_option_keys() as $option_key ) {
					$value = get_option( $option_key, null );
					if ( null !== $value && false !== $value && array() !== $value ) {
						$enabled = true;
						break;
					}
				}
			}

			/**
			 * Filter whether Pro settings are included in import/export.
			 *
			 * @since 7.0.0
			 *
			 * @param bool $enabled Whether Pro options are included.
			 */
			return (bool) apply_filters( 'loginpress_is_pro_export_enabled', $enabled );
		}

		/**
		 * Build captcha settings for export, falling back to legacy loginpress_setting keys.
		 *
		 * @return array<string, mixed>|null
		 */
		protected function loginpress_build_captcha_settings_for_export() {
			$captcha_settings = get_option( 'loginpress_captcha_settings', null );
			$legacy_settings  = get_option( 'loginpress_setting', array() );
			$built            = is_array( $captcha_settings ) ? $captcha_settings : array();

			if ( ! is_array( $legacy_settings ) ) {
				$legacy_settings = array();
			}

			foreach ( $this->get_loginpress_legacy_setting_exclude_keys() as $key ) {
				if ( ! isset( $legacy_settings[ $key ] ) ) {
					continue;
				}

				if ( ! array_key_exists( $key, $built ) ) {
					$built[ $key ] = $legacy_settings[ $key ];
				}
			}

			if ( ! isset( $built['enable_captchas'] ) && isset( $legacy_settings['enable_repatcha'] ) ) {
				$built['enable_captchas'] = ( 'on' === $legacy_settings['enable_repatcha'] ) ? 'on' : 'off';
			}

			if (
				isset( $built['enable_captchas'], $built['captchas_type'] )
				&& 'on' === $built['enable_captchas']
				&& '' === $built['captchas_type']
			) {
				$built['captchas_type'] = 'type_recaptcha';
			}

			return ! empty( $built ) ? $built : null;
		}

		/**
		 * Persist captcha settings migrated from legacy loginpress_setting keys.
		 *
		 * @return void
		 */
		protected function loginpress_maybe_migrate_captcha_settings_from_legacy() {
			if ( ! $this->loginpress_current_user_can_import_export() ) {
				return;
			}

			$captcha_settings = get_option( 'loginpress_captcha_settings', null );
			if ( is_array( $captcha_settings ) && ! empty( $captcha_settings ) ) {
				return;
			}

			$legacy_settings = get_option( 'loginpress_setting', array() );
			if ( ! is_array( $legacy_settings ) || empty( $legacy_settings ) ) {
				return;
			}

			$migrated = $this->loginpress_build_captcha_settings_for_export();
			if ( null === $migrated ) {
				return;
			}

			update_option( 'loginpress_captcha_settings', $migrated );

			$remaining = $legacy_settings;
			foreach ( $this->get_loginpress_legacy_setting_exclude_keys() as $key ) {
				unset( $remaining[ $key ] );
			}

			update_option( 'loginpress_setting', $remaining );
		}

		/**
		 * Merge captcha settings imported from legacy loginpress_setting keys.
		 *
		 * @param array<string, mixed> $captcha_data Captcha settings.
		 * @return void
		 */
		protected function loginpress_merge_captcha_settings( array $captcha_data ) {
			if ( ! $this->loginpress_current_user_can_import_export() || empty( $captcha_data ) ) {
				return;
			}

			$existing = get_option( 'loginpress_captcha_settings', array() );
			if ( ! is_array( $existing ) ) {
				$existing = array();
			}

			update_option(
				'loginpress_captcha_settings',
				array_merge(
					$existing,
					$this->loginpress_sanitize_import_value( $captcha_data, 'loginpress_captcha_settings' )
				)
			);
		}

		/**
		 * Append addon and captcha options to the export payload.
		 *
		 * @param array<string, mixed> $loginpress_db Export data.
		 * @return void
		 */
		protected function loginpress_append_export_options( array &$loginpress_db ) {
			if ( ! $this->loginpress_current_user_can_import_export() ) {
				return;
			}

			foreach ( $this->get_loginpress_import_export_option_keys() as $option_key ) {
				if ( isset( $loginpress_db[ $option_key ] ) ) {
					continue;
				}

				if ( 'loginpress_captcha_settings' === $option_key ) {
					continue;
				}

				$value = get_option( $option_key, null );
				if ( null !== $value && false !== $value ) {
					$loginpress_db[ $option_key ] = $value;
				}
			}

			$captcha_settings = $this->loginpress_build_captcha_settings_for_export();
			if ( null !== $captcha_settings ) {
				$loginpress_db['loginpress_captcha_settings'] = $captcha_settings;
			}

			$redirect_users = $this->loginpress_export_redirect_users();
			if ( ! empty( $redirect_users ) ) {
				$loginpress_db['loginpress_redirects_users'] = $redirect_users;
			}

			$autologin_users = $this->loginpress_export_autologin_users();
			if ( ! empty( $autologin_users ) ) {
				$loginpress_db['loginpress_autologin_users'] = $autologin_users;
			}

			if (
				isset( $loginpress_db['loginpress_hidelogin'] )
				&& is_array( $loginpress_db['loginpress_hidelogin'] )
			) {
				$loginpress_db['loginpress_hidelogin']['rename_login_slug'] = '';
				unset( $loginpress_db['loginpress_hidelogin']['hidelogin_attempts'] );
			}
		}

		/**
		 * Export per-user login/logout redirect URLs (stored in user meta).
		 *
		 * @return array<int, array<string, string>>
		 */
		protected function loginpress_export_redirect_users() {
			if ( ! $this->loginpress_current_user_can_import_export() ) {
				return array();
			}

			$export   = array();
			$page     = 1;
			$per_page = self::$loginpress_export_users_per_page;

			do {
				$user_query = new WP_User_Query(
					array(
						'number'     => $per_page,
						'paged'      => $page,
						'fields'     => array( 'ID', 'user_login', 'user_email' ),
						'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Required to find users with redirect meta.
							'relation' => 'OR',
							array(
								'key'     => 'loginpress_login_redirects_url',
								'compare' => 'EXISTS',
							),
							array(
								'key'     => 'loginpress_logout_redirects_url',
								'compare' => 'EXISTS',
							),
						),
					)
				);

				$results = $user_query->get_results();
				if ( empty( $results ) ) {
					break;
				}

				foreach ( $results as $user ) {
					$login  = get_user_meta( $user->ID, 'loginpress_login_redirects_url', true );
					$logout = get_user_meta( $user->ID, 'loginpress_logout_redirects_url', true );

					if ( '' === (string) $login && '' === (string) $logout ) {
						continue;
					}

					$export[] = array(
						'user_login'      => $user->user_login,
						'user_email'      => $user->user_email,
						'login_redirect'  => esc_url_raw( (string) $login ),
						'logout_redirect' => esc_url_raw( (string) $logout ),
					);
				}

				$batch_count = count( $results );
				++$page;
			} while ( $batch_count === $per_page );

			return $export;
		}

		/**
		 * Import per-user redirect URLs, matching users by login or email.
		 *
		 * @version 7.0.0
		 * @param mixed $users Exported user redirect rows.
		 * @return void
		 */
		protected function loginpress_import_redirect_users( $users ) {
			if ( ! $this->loginpress_current_user_can_import_export() || ! is_array( $users ) ) {
				return;
			}

			foreach ( $users as $user_data ) {
				if ( ! is_array( $user_data ) ) {
					continue;
				}

				$user = $this->loginpress_resolve_import_user( $user_data );
				if ( ! $user ) {
					continue;
				}

				$login  = isset( $user_data['login_redirect'] ) ? esc_url_raw( (string) $user_data['login_redirect'] ) : '';
				$logout = isset( $user_data['logout_redirect'] ) ? esc_url_raw( (string) $user_data['logout_redirect'] ) : '';
				$this->loginpress_store_user_redirect_urls( $user->ID, $login, $logout );
			}
		}

		/**
		 * Resolve a WP_User from imported login/email fields.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed> $user_data Exported user row.
		 * @return WP_User|false
		 */
		private function loginpress_resolve_import_user( $user_data ) {
			if ( ! empty( $user_data['user_login'] ) && is_string( $user_data['user_login'] ) ) {
				$user = get_user_by( 'login', sanitize_user( $user_data['user_login'], true ) );
				if ( $user ) {
					return $user;
				}
			}

			if ( ! empty( $user_data['user_email'] ) && is_string( $user_data['user_email'] ) ) {
				return get_user_by( 'email', sanitize_email( $user_data['user_email'] ) );
			}

			return false;
		}

		/**
		 * Persist login/logout redirect URLs for a user.
		 *
		 * @since 7.0.0
		 * @param int    $user_id User ID.
		 * @param string $login   Login redirect URL.
		 * @param string $logout  Logout redirect URL.
		 * @return void
		 */
		private function loginpress_store_user_redirect_urls( $user_id, $login, $logout ) {
			if ( ! is_multisite() ) {
				update_user_meta( $user_id, 'loginpress_login_redirects_url', $login );
				update_user_meta( $user_id, 'loginpress_logout_redirects_url', $logout );
				return;
			}

			update_user_option( $user_id, 'loginpress_login_redirects_url', $login, true );
			update_user_option( $user_id, 'loginpress_logout_redirects_url', $logout, true );
		}

		/**
		 * Export auto-login user configuration stored in user meta.
		 *
		 * The login code is left out: it is a working login secret, not a setting.
		 * Import creates a new code for each user.
		 *
		 * @since 7.0.0
		 * @return array<int, array<string, mixed>>
		 */
		protected function loginpress_export_autologin_users() {
			if ( ! $this->loginpress_current_user_can_import_export() ) {
				return array();
			}

			$export   = array();
			$page     = 1;
			$per_page = self::$loginpress_export_users_per_page;

			do {
				$user_query = new WP_User_Query(
					array(
						'number'       => $per_page,
						'paged'        => $page,
						'fields'       => array( 'ID', 'user_login', 'user_email' ),
						'meta_key'     => 'loginpress_autologin_user', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Required to find auto-login users.
						'meta_compare' => 'EXISTS',
					)
				);

				$results = $user_query->get_results();
				if ( empty( $results ) ) {
					break;
				}

				foreach ( $results as $user ) {
					$meta = get_user_meta( $user->ID, 'loginpress_autologin_user', true );
					if ( ! is_array( $meta ) || empty( $meta ) ) {
						continue;
					}

					$meta = $this->loginpress_sanitize_autologin_meta( $meta );
					unset( $meta['code'], $meta['link_click'] );

					$export[] = array(
						'user_login' => $user->user_login,
						'user_email' => $user->user_email,
						'meta'       => $meta,
					);
				}

				$batch_count = count( $results );
				++$page;
			} while ( $batch_count === $per_page );

			return $export;
		}

		/**
		 * Import auto-login user meta, matching users by login or email.
		 *
		 * Every imported user gets a new login code and a reset click counter, so a
		 * code from another site (or an older export that still has one) never works here.
		 *
		 * @param mixed $users Exported auto-login rows.
		 * @return void
		 */
		protected function loginpress_import_autologin_users( $users ) {
			if ( ! $this->loginpress_current_user_can_import_export() || ! is_array( $users ) ) {
				return;
			}

			foreach ( $users as $user_data ) {
				if ( ! is_array( $user_data ) || empty( $user_data['meta'] ) || ! is_array( $user_data['meta'] ) ) {
					continue;
				}

				$user = null;

				if ( ! empty( $user_data['user_login'] ) && is_string( $user_data['user_login'] ) ) {
					$user = get_user_by( 'login', sanitize_user( $user_data['user_login'], true ) );
				}

				if ( ! $user && ! empty( $user_data['user_email'] ) && is_string( $user_data['user_email'] ) ) {
					$user = get_user_by( 'email', sanitize_email( $user_data['user_email'] ) );
				}

				if ( ! $user ) {
					continue;
				}

				$meta               = $this->loginpress_sanitize_autologin_meta( $user_data['meta'] );
				$meta['code']       = wp_generate_password( 32, false );
				$meta['link_click'] = 0;

				update_user_meta( $user->ID, 'loginpress_autologin_user', $meta );
			}
		}

		/**
		 * Sanitize auto-login user meta for import/export.
		 *
		 * @param mixed $meta Raw auto-login meta.
		 * @return array<string, mixed>
		 */
		protected function loginpress_sanitize_autologin_meta( $meta ) {
			if ( ! is_array( $meta ) ) {
				return array();
			}

			$sanitized = array();

			foreach ( $meta as $key => $value ) {
				if ( ! is_string( $key ) ) {
					continue;
				}

				$safe_key = sanitize_key( $key );

				if ( 'emails' === $safe_key && is_array( $value ) ) {
					$sanitized[ $safe_key ] = array_map(
						static function ( $email ) {
							return sanitize_email( (string) $email );
						},
						$value
					);
					continue;
				}

				if ( 'link_count' === $safe_key ) {
					$sanitized[ $safe_key ] = absint( $value );
					continue;
				}

				if ( is_array( $value ) ) {
					$sanitized[ $safe_key ] = $this->loginpress_sanitize_autologin_meta( $value );
					continue;
				}

				$sanitized[ $safe_key ] = sanitize_text_field( (string) $value );
			}

			return $sanitized;
		}

		/**
		 * Validate the limit-login details table name.
		 *
		 * @param string $table_name Full table name including prefix.
		 * @return string|false
		 */
		protected function loginpress_get_valid_limit_login_table( $table_name ) {
			global $wpdb;

			$allowed = $wpdb->prefix . 'loginpress_limit_login_details';

			if ( ! is_string( $table_name ) || $table_name !== $allowed ) {
				return false;
			}

			return $allowed;
		}

		/**
		 * Whether the limit-login details table exists.
		 *
		 * @param string $table_name Full table name including prefix.
		 * @return bool
		 */
		protected function loginpress_limit_login_table_exists( $table_name ) {
			global $wpdb;

			$validated = $this->loginpress_get_valid_limit_login_table( $table_name );
			if ( false === $validated ) {
				return false;
			}

			$table_exists = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->prepare(
					'SHOW TABLES LIKE %s',
					$validated
				)
			);

			return $table_exists === $validated;
		}

		/**
		 * Fetch whitelist/blacklist rows for export.
		 *
		 * @param string $table_name Full table name including prefix.
		 * @return array<int, array<string, mixed>>
		 */
		protected function loginpress_export_limit_login_lists( $table_name ) {
			global $wpdb;

			if ( ! $this->loginpress_current_user_can_import_export() ) {
				return array();
			}

			$validated = $this->loginpress_get_valid_limit_login_table( $table_name );
			if ( false === $validated || ! $this->loginpress_limit_login_table_exists( $validated ) ) {
				return array();
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Table name is validated against an allowlist; identifiers cannot be bound.
			$rows = $wpdb->get_results(
				"SELECT ip, username, datentime, gateway, whitelist, blacklist FROM `{$validated}` WHERE whitelist = 1 OR blacklist = 1", // phpcs:ignore
				ARRAY_A
			);

			return is_array( $rows ) ? $rows : array();
		}

		/**
		 * Whether a limit-login list row has all required fields.
		 *
		 * @param mixed $record Imported row.
		 * @return bool
		 */
		protected function loginpress_is_valid_limit_login_record( $record ) {
			if ( ! is_array( $record ) ) {
				return false;
			}

			foreach ( array( 'ip', 'username', 'datentime', 'gateway', 'whitelist', 'blacklist' ) as $key ) {
				if ( ! isset( $record[ $key ] ) ) {
					return false;
				}
			}

			return true;
		}

		/**
		 * Replace whitelist/blacklist rows on import.
		 *
		 * @param string            $table_name Full table name including prefix.
		 * @param array<int, mixed> $records    Imported rows.
		 * @return void
		 */
		protected function loginpress_import_limit_login_lists( $table_name, $records ) {
			global $wpdb;

			if ( ! $this->loginpress_current_user_can_import_export() || ! is_array( $records ) ) {
				return;
			}

			$validated = $this->loginpress_get_valid_limit_login_table( $table_name );
			if ( false === $validated || ! $this->loginpress_limit_login_table_exists( $validated ) ) {
				return;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Table name is validated against an allowlist; identifiers cannot be bound.
			$wpdb->query(
				"DELETE FROM `{$validated}` WHERE whitelist = 1 OR blacklist = 1" // phpcs:ignore
			);

			foreach ( $records as $record ) {
				if ( ! $this->loginpress_is_valid_limit_login_record( $record ) ) {
					continue;
				}

				$sanitized_record = array(
					'ip'        => sanitize_text_field( (string) $record['ip'] ),
					'username'  => sanitize_text_field( (string) $record['username'] ),
					'datentime' => absint( $record['datentime'] ),
					'gateway'   => sanitize_text_field( (string) $record['gateway'] ),
					'whitelist' => absint( $record['whitelist'] ),
					'blacklist' => absint( $record['blacklist'] ),
				);

				$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$validated,
					$sanitized_record,
					array(
						'%s',
						'%s',
						'%d',
						'%s',
						'%d',
						'%d',
					)
				);
			}
		}

		/**
		 * Import a single allowed option.
		 *
		 * @param string               $option_key Option name.
		 * @param mixed                $data       Option value.
		 * @param array<string, mixed> $allowed    Allowed option keys.
		 * @return void
		 */
		protected function loginpress_import_option( $option_key, $data, array $allowed ) {
			if ( ! $this->loginpress_current_user_can_import_export() ) {
				return;
			}

			if ( ! is_string( $option_key ) || ! in_array( $option_key, $allowed, true ) ) {
				return;
			}

			if ( 'loginpress_hidelogin' === $option_key && is_array( $data ) ) {
				$existing = get_option( 'loginpress_hidelogin', array() );
				if (
					empty( $data['rename_login_slug'] )
					&& is_array( $existing )
					&& ! empty( $existing['rename_login_slug'] )
				) {
					$data['rename_login_slug'] = $existing['rename_login_slug'];
				}
			}

			update_option( $option_key, $this->loginpress_sanitize_import_value( $data, $option_key ) );
		}

		/**
		 * Whether an import array key should be treated as a URL field.
		 *
		 * @param mixed $key Array key.
		 * @return bool
		 */
		protected function loginpress_is_url_import_key( $key ) {
			if ( ! is_string( $key ) ) {
				return false;
			}

			// phpcs:ignore WordPress.PHP.StrictInArray.MissingTrueStrict -- Substring match is intentional for option keys.
			return '_url' === substr( $key, -4 ) || false !== strpos( $key, 'redirect' );
		}

		/**
		 * Sanitize the value of a URL-named import key.
		 *
		 * Key names alone are not enough: toggles such as `loginpress_enable_redirects_woo_co`
		 * ("on"/"off") or Social Login's `enable_social_login_links['login']` ("login") are not
		 * URLs, and esc_url_raw() would turn them into "http://on" / "http://login".
		 *
		 * @since 7.0.0
		 * @param string $value Raw value.
		 * @return string
		 */
		protected function loginpress_sanitize_import_url_value( $value ) {
			$value = trim( $value );

			return preg_match( '#[/:?]#', $value ) ? esc_url_raw( $value ) : sanitize_text_field( $value );
		}

		/**
		 * Sanitize imported text that holds %placeholders% (e.g. %date%).
		 *
		 * WordPress's sanitize_text_field() strips "%" plus two hex characters as an
		 * encoded octet, so "%date%" became "te%". Each "%" is swapped out while sanitizing.
		 *
		 * @since 7.0.0
		 * @param string $value     Raw text.
		 * @param bool   $multiline Keep line breaks.
		 * @return string
		 */
		protected function loginpress_sanitize_import_placeholder_text( $value, $multiline ) {
			$token = '__loginpress_pct__';
			$value = str_replace( '%', $token, $value );
			$value = $multiline ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );

			return str_replace( $token, '%', $value );
		}

		/**
		 * Sanitize redirect option maps (role, group, LifterLMS) without mangling keys.
		 *
		 * @param mixed $value Raw value.
		 * @return array<string, array<string, string>>
		 */
		protected function loginpress_sanitize_redirect_map( $value ) {
			if ( ! is_array( $value ) ) {
				return array();
			}

			$sanitized = array();

			foreach ( $value as $key => $item ) {
				if ( ! is_string( $key ) || ! is_array( $item ) ) {
					continue;
				}

				$safe_key = sanitize_text_field( $key );

				$sanitized[ $safe_key ] = array(
					'login'  => isset( $item['login'] ) ? esc_url_raw( (string) $item['login'] ) : '',
					'logout' => isset( $item['logout'] ) ? esc_url_raw( (string) $item['logout'] ) : '',
				);
			}

			return $sanitized;
		}

		/**
		 * Sanitize limit-login option values while preserving all setting keys.
		 *
		 * @param mixed $value Raw value.
		 * @return array<string, mixed>
		 */
		protected function loginpress_sanitize_limit_login_settings( $value ) {
			if ( ! is_array( $value ) ) {
				return array();
			}

			$list_keys = array( 'whitelisted_endpoints', 'exclude_roles' );
			$sanitized = array();

			foreach ( $value as $key => $item ) {
				if ( ! is_string( $key ) ) {
					continue;
				}

				$safe_key = sanitize_key( $key );

				if ( in_array( $safe_key, $list_keys, true ) && is_array( $item ) ) {
					$sanitized[ $safe_key ] = array_map(
						static function ( $entry ) {
							return sanitize_text_field( (string) $entry );
						},
						$item
					);
					continue;
				}

				if ( is_array( $item ) ) {
					$sanitized[ $safe_key ] = $this->loginpress_sanitize_import_value( $item, '' );
					continue;
				}

				if ( is_bool( $item ) || is_int( $item ) || is_float( $item ) ) {
					$sanitized[ $safe_key ] = $item;
					continue;
				}

				// Lockout email text: keep %placeholders% and, for the body, line breaks.
				if ( 'notification_subject' === $safe_key || 'notification_body' === $safe_key ) {
					$sanitized[ $safe_key ] = $this->loginpress_sanitize_import_placeholder_text( (string) $item, 'notification_body' === $safe_key );
					continue;
				}

				$sanitized[ $safe_key ] = $this->loginpress_is_url_import_key( $safe_key )
					? esc_url_raw( (string) $item )
					: sanitize_text_field( (string) $item );
			}

			return $sanitized;
		}

		/**
		 * Recursively sanitize imported option values.
		 *
		 * @version 7.0.0
		 * @param mixed  $value      Raw value.
		 * @param string $option_key Parent option name for context-aware sanitization.
		 * @return mixed
		 */
		protected function loginpress_sanitize_import_value( $value, $option_key = '' ) {
			if ( ! is_string( $option_key ) ) {
				$option_key = '';
			}

			if ( in_array( $option_key, array( 'loginpress_redirects_role', 'loginpress_redirects_group', 'loginpress_redirects_llms' ), true ) ) {
				return $this->loginpress_sanitize_redirect_map( $value );
			}

			if ( 'loginpress_limit_login_attempts' === $option_key ) {
				return $this->loginpress_sanitize_limit_login_settings( $value );
			}

			if ( 'loginpress_customization' === $option_key ) {
				return is_array( $value )
					? $this->loginpress_sanitize_import_array( $value, $option_key )
					: array();
			}

			if ( is_array( $value ) ) {
				return $this->loginpress_sanitize_import_array( $value, $option_key );
			}

			if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
				return $value;
			}

			if ( is_string( $value ) && $this->loginpress_is_url_import_key( $option_key ) ) {
				return $this->loginpress_sanitize_import_url_value( $value );
			}

			// Login Widget link lists are multi-line text with %placeholders% (e.g. %admin_url%);
			// sanitize_text_field() would drop the newlines and strip "%ad" as an encoded octet.
			if ( is_string( $value ) && 'loginpress_block_attributes' === $option_key ) {
				return wp_kses_post( $value );
			}

			if ( ! is_scalar( $value ) ) {
				return '';
			}

			return sanitize_text_field( (string) $value );
		}

		/**
		 * Recursively sanitize an imported array value.
		 *
		 * @since 7.0.0
		 * @param array<mixed> $value      Raw array.
		 * @param string       $option_key Parent option name.
		 * @return array<mixed>
		 */
		private function loginpress_sanitize_import_array( $value, $option_key ) {
			$sanitized = array();

			foreach ( $value as $key => $item ) {
				if ( 'loginpress_customization' === $option_key && is_string( $key ) ) {
					$safe_key = sanitize_text_field( $key );

					if (
						in_array( $safe_key, array( 'loginpress_custom_css', 'loginpress_custom_js' ), true )
						&& is_string( $item )
					) {
						$sanitized[ $safe_key ] = wp_strip_all_tags( $item );
						continue;
					}

					if (
						in_array( $safe_key, self::$loginpress_customization_html_keys, true )
						&& is_string( $item )
					) {
						$sanitized[ $safe_key ] = wp_kses_post( $item );
						continue;
					}

					if (
						in_array( $safe_key, $this->get_loginpress_customization_image_keys(), true )
						&& is_scalar( $item )
					) {
						$sanitized[ $safe_key ] = esc_url_raw( (string) $item );
						continue;
					}
				}

				if (
					'loginpress_captcha_settings' === $option_key
					&& is_string( $key )
					&& function_exists( 'loginpress_captcha_api_key_fields' )
					&& in_array( $key, loginpress_captcha_api_key_fields(), true )
					&& is_string( $item )
				) {
					$sanitized[ sanitize_text_field( $key ) ] = loginpress_sanitize_captcha_api_key( $item );
					continue;
				}

				if ( is_string( $key ) && in_array( $key, array( 'login', 'logout' ), true ) && is_string( $item ) ) {
					$sanitized[ $key ] = $this->loginpress_sanitize_import_url_value( $item );
					continue;
				}

				if ( is_string( $key ) && is_string( $item ) && $this->loginpress_is_url_import_key( $key ) ) {
					$sanitized[ $key ] = $this->loginpress_sanitize_import_url_value( $item );
					continue;
				}

				$safe_key = is_string( $key ) ? sanitize_text_field( $key ) : $key;
				// A customization value is sanitized by its own key: passing the option name again would turn every plain value into an empty array.
				$child_context          = 'loginpress_customization' === $option_key ? $safe_key : $option_key;
				$sanitized[ $safe_key ] = $this->loginpress_sanitize_import_value( $item, $child_context );
			}

			return $sanitized;
		}
	}
}
