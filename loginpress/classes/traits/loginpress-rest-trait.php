<?php
/**
 * LoginPress REST Endpoints Trait
 *
 * Registers REST routes for LoginPress settings.
 * Handles read/update of settings data for the React Settings page.
 * Methods originally defined in `loginpress/loginpress.php` to keep the main file slim.
 *
 * @package   LoginPress
 * @subpackage Traits
 * @since     6.1.0
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! trait_exists( 'LoginPress_Rest_Trait' ) ) {
	/**
	 * LoginPress REST Endpoints Trait
	 *
	 * Handles REST API endpoints for LoginPress settings.
	 *
 * @package   LoginPress
 * @subpackage Traits
	 * @since     6.1.0
	 */
	trait LoginPress_Rest_Trait {

		/**
		 * Register the rest routes
		 *
		 * @since  6.0.0
		 * @version 7.0.0
		 * @return void
		 */
		public function loginpress_register_routes() {
			register_rest_route(
				LOGINPRESS_REST_NAMESPACE,
				'/settings',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'loginpress_get_settings' ),
					'permission_callback' => array( $this, 'loginpress_rest_can_manage_options' ),
				)
			);

			register_rest_route(
				LOGINPRESS_REST_NAMESPACE,
				'/settings',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'loginpress_update_settings' ),
					'permission_callback' => array( $this, 'loginpress_rest_can_manage_options' ),
				)
			);

			// Error logs endpoints.
			register_rest_route(
				LOGINPRESS_REST_NAMESPACE,
				'/error-logs',
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'loginpress_get_error_logs' ),
					'permission_callback' => array( $this, 'loginpress_rest_can_manage_options' ),
					'args'                => array(
						'feature'  => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_key',
						),
						'level'    => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_key',
						),
						'search'   => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
						),
						// Validated in the callback, so bad values fall back instead of erroring.
						'page'     => array(
							'default' => 1,
						),
						'per_page' => array(
							'default' => 100,
						),
					),
				)
			);

			register_rest_route(
				LOGINPRESS_REST_NAMESPACE,
				'/error-logs',
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'loginpress_delete_all_error_logs' ),
					'permission_callback' => array( $this, 'loginpress_rest_can_manage_options' ),
					'args'                => array(
						'feature' => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_key',
						),
					),
				)
			);

			register_rest_route(
				LOGINPRESS_REST_NAMESPACE,
				'/error-logs/js',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'loginpress_save_js_error' ),
					'permission_callback' => array( $this, 'loginpress_rest_can_manage_options' ),
					'args'                => array(
						'feature' => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_key',
							'default'           => 'admin-js',
						),
						'message' => array(
							'type'              => 'string',
							'sanitize_callback' => 'sanitize_text_field',
							'required'          => true,
						),
					),
				)
			);

			register_rest_route(
				LOGINPRESS_REST_NAMESPACE,
				'/error-logs/retention',
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'loginpress_save_error_log_retention' ),
					'permission_callback' => array( $this, 'loginpress_rest_can_manage_options' ),
					'args'                => array(
						'period' => array(
							'type'     => 'string',
							'enum'     => array_keys( loginpress_get_error_log_retention_periods() ),
							'required' => true,
						),
					),
				)
			);
		}

		/**
		 * Get loginpress settings
		 *
		 * @since 6.0.0
		 * @version 7.0.0
		 * @return array<string, mixed>
		 */
		public function loginpress_get_settings() { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Parameter required by WordPress REST API.
			$settings = get_option( 'loginpress_setting', array() );
			if ( ! is_array( $settings ) ) {
				$settings = array();
			}

			if ( empty( $settings['error_log_retention_period'] ) ) {
				$settings['error_log_retention_period'] = 'weekly';
			}
			// Convert restrict_domains_textarea from array back to string for frontend.
			if ( isset( $settings['restrict_domains_textarea'] ) && is_array( $settings['restrict_domains_textarea'] ) ) {
				$settings['restrict_domains_textarea'] = implode( "\n", $settings['restrict_domains_textarea'] );
			}

			$settings['exclude_force_login_ids'] = $this->loginpress_prepare_exclude_force_login_ids_for_ui(
				isset( $settings['exclude_force_login_ids'] ) ? $settings['exclude_force_login_ids'] : array(),
				$settings
			);

			return array(
				'settings'    => $settings,
				'userRoles'   => wp_roles()->roles,
				'upgradeLink' => loginpress_admin_upgrade_link( 'settings-tab' ),
			);
		}

		/**
		 * Update loginpress settings
		 *
		 * @since 6.0.0
		 * @version 7.0.0
		 * @param WP_REST_Request $request The REST request object.
		 * @return array<string, mixed>|WP_Error
		 */
		public function loginpress_update_settings( WP_REST_Request $request ) {
			$settings = $request->get_json_params();
			if ( ! is_array( $settings ) ) {
				$settings = array();
			}

			$current_settings = get_option( 'loginpress_setting', array() );
			if ( ! is_array( $current_settings ) ) {
				$current_settings = array();
			}

			if ( isset( $settings['restrict_domains_textarea'] ) && is_string( $settings['restrict_domains_textarea'] ) ) {
				$raw_domains                           = $settings['restrict_domains_textarea'];
				$invalid_domains                       = array();
				$settings['restrict_domains_textarea'] = $this->loginpress_normalize_restrict_domains_textarea( $raw_domains, $invalid_domains );

				// Never turn the restriction off silently: an all-invalid list is rejected.
				if ( '' !== trim( $raw_domains ) && empty( $settings['restrict_domains_textarea'] ) ) {
					return new WP_Error(
						'loginpress_invalid_domains',
						__( 'None of the Restrict Domains entries is a valid domain, so the settings were not saved. Enter domains like @example.com.', 'loginpress' ),
						array( 'status' => 400 )
					);
				}

				// Never drop entries silently either: name the ones that cannot be used.
				if ( ! empty( $invalid_domains ) ) {
					$message = sprintf(
						/* translators: %s: Comma-separated list of rejected domain entries. */
						__( 'These Restrict Domains entries are not valid domains, so the settings were not saved: %s.', 'loginpress' ),
						implode( ', ', $invalid_domains )
					);
					if ( ! function_exists( 'idn_to_ascii' ) && preg_match( '/[^\x00-\x7F]/', implode( '', $invalid_domains ) ) ) {
						$message .= ' ' . __( 'Unicode domains need the PHP intl extension on your server. Enter them in their punycode (xn--) form instead.', 'loginpress' );
					}
					return new WP_Error( 'loginpress_invalid_domains', $message, array( 'status' => 400 ) );
				}
			}

			$settings = $this->loginpress_filter_settings_payload( $settings, $current_settings );

			if ( isset( $settings['error_log_retention_period'] ) ) {
				$settings['error_log_retention_period'] = loginpress_sanitize_error_log_retention_period( $settings['error_log_retention_period'] );
			}

			$settings = array_merge( $current_settings, $settings );

			if ( function_exists( 'loginpress_maybe_end_pass_strength_legacy_mode' ) ) {
				loginpress_maybe_end_pass_strength_legacy_mode( $current_settings, $settings );
			}

			if ( isset( $settings['exclude_force_login_ids'] ) ) {
				$settings['exclude_force_login_ids'] = $this->loginpress_normalize_exclude_force_login_ids(
					$settings['exclude_force_login_ids']
				);
			} else {
				$settings['exclude_force_login_ids'] = array();
			}

			$settings['exclude_force_login_urls'] = $this->loginpress_build_exclude_force_login_urls(
				$settings['exclude_force_login_ids']
			);

			unset( $settings['exclude_force_login_homepage'] );

			$settings = $this->loginpress_handle_reset_settings( $settings );

			if ( isset( $settings['session_expiration'] ) ) {
				$settings['session_expiration'] = $this->loginpress_clamp_session_expiration(
					$settings['session_expiration']
				);
			}

			$saved = $this->loginpress_save_settings_option( $settings );

			return is_wp_error( $saved ) ? $saved : array( 'success' => true );
		}

		/**
		 * Save the loginpress_setting option, treating "nothing changed" as success.
		 *
		 * The update_option() call also returns false when the value is unchanged, so only a
		 * changed value that still isn't stored counts as a failure (logged, WP_Error).
		 *
		 * @since 7.0.0
		 * @param array<string, mixed> $settings Full settings array to store.
		 * @return true|WP_Error
		 */
		private function loginpress_save_settings_option( $settings ) {
			if ( maybe_serialize( get_option( 'loginpress_setting', array() ) ) === maybe_serialize( $settings ) ) {
				return true;
			}

			if ( update_option( 'loginpress_setting', $settings ) ) {
				return true;
			}

			$message = __( 'Settings could not be saved: the loginpress_setting option was not updated.', 'loginpress' );
			loginpress_log_error( 'general', $message, array( 'code' => 'settings_save_failed' ) );

			return new WP_Error( 'loginpress_settings_save_failed', $message, array( 'status' => 500 ) );
		}

		/**
		 * Field types for keys the general settings save accepts.
		 *
		 * Built from the registered settings fields (filterable by Pro through
		 * `loginpress_pro_settings` / `loginpress_settings_fields`) plus the keys
		 * the React settings page renders itself.
		 *
		 * @since 7.0.0
		 * @return array<string, string> Field name => type.
		 */
		private function loginpress_get_settings_field_types() {
			$types = array(
				'force_login'                 => 'checkbox',
				'trust_proxy_headers'         => 'checkbox',
				'exclude_force_login_ids'     => 'multicheck',
				'allow_bots'                  => 'checkbox',
				'allowed_bots'                => 'multicheck',
				'enable_user_verification'    => 'checkbox',
				'enable_special_chars'        => 'checkbox',
				'allowed_username_characters' => 'multicheck',
				'restrict_domains_radio'      => 'radio',
				'restrict_domains_textarea'   => 'multicheck',
				'error_log_retention_period'  => 'radio',
				'enable_language_switcher'    => 'checkbox',
				'lostpassword_url'            => 'checkbox',
				'loginpress_uninstall'        => 'checkbox',
				'loginpress_pro_uninstall'    => 'checkbox',
				'roles_for_password_reset'    => 'roles',
			);

			$settings_object = isset( $this->settings ) ? $this->settings : null;
			if ( is_object( $settings_object ) && method_exists( $settings_object, 'get_settings_fields' ) ) {
				$fields = $settings_object->get_settings_fields();
				$fields = isset( $fields['loginpress_setting'] ) && is_array( $fields['loginpress_setting'] ) ? $fields['loginpress_setting'] : array();
				foreach ( $fields as $field ) {
					if ( is_array( $field ) && ! empty( $field['name'] ) && is_string( $field['name'] ) && ! isset( $types[ $field['name'] ] ) ) {
						$types[ $field['name'] ] = isset( $field['type'] ) ? (string) $field['type'] : 'text';
					}
				}
			}

			/**
			 * Filters the keys (and their field types) accepted by the general settings REST save.
			 *
			 * @since 7.0.0
			 * @param array<string, string> $types Field name => type (checkbox, radio, text, number, textarea, multicheck, roles, wysiwyg).
			 */
			$types = apply_filters( 'loginpress_settings_rest_field_types', $types );

			return is_array( $types ) ? $types : array();
		}

		/**
		 * Keep only known settings keys and sanitize each by its field type.
		 *
		 * Unknown keys are dropped unless they already exist in the stored option
		 * (e.g. values written by older versions or Pro), which keep the generic sanitizer.
		 *
		 * @since 7.0.0
		 * @param array<mixed>         $settings         Raw posted settings.
		 * @param array<string, mixed> $current_settings Stored settings.
		 * @return array<string, mixed>
		 */
		private function loginpress_filter_settings_payload( $settings, $current_settings ) {
			$types = $this->loginpress_get_settings_field_types();
			$clean = array();

			foreach ( $settings as $key => $value ) {
				if ( ! is_string( $key ) || '' === $key ) {
					continue;
				}

				if ( isset( $types[ $key ] ) ) {
					$type = $types[ $key ];
				} elseif ( array_key_exists( $key, $current_settings ) ) {
					$type = 'text';
				} else {
					continue;
				}

				if ( 'roles' === $type ) {
					$clean[ $key ] = $this->loginpress_sanitize_roles_setting( $value );
				} elseif ( 'textarea' === $type && is_string( $value ) ) {
					$clean[ $key ] = sanitize_textarea_field( $value );
				} elseif ( 'wysiwyg' === $type && is_string( $value ) ) {
					$clean[ $key ] = wp_kses_post( $value );
				} else {
					$clean[ $key ] = $this->loginpress_sanitize_setting_value( $value );
				}
			}

			return $clean;
		}

		/**
		 * Sanitize a role map while keeping role slugs exactly as registered.
		 *
		 * @since 7.0.0
		 * @param mixed $value Raw role map (slug => role name).
		 * @return array<string, string>
		 */
		private function loginpress_sanitize_roles_setting( $value ) {
			if ( ! is_array( $value ) ) {
				return array();
			}

			// Map every form older saves used to the real slug: the slug, the display name,
			// or either one passed through sanitize_key() (e.g. "Shop Manager" => "shopmanager").
			$lookup = array();
			foreach ( wp_roles()->get_names() as $slug => $name ) {
				foreach ( array( $slug, $name, sanitize_key( $slug ), sanitize_key( $name ) ) as $alias ) {
					$lookup[ (string) $alias ] = $slug;
				}
			}

			$clean = array();
			foreach ( $value as $role_key => $role_name ) {
				$role_key = (string) $role_key;
				if ( isset( $lookup[ $role_key ] ) ) {
					$clean[ $lookup[ $role_key ] ] = sanitize_text_field( is_scalar( $role_name ) ? (string) $role_name : '' );
				}
			}

			return $clean;
		}

		/**
		 * Recursively sanitize a settings payload.
		 *
		 * Known keys keep dedicated sanitizers; everything else is text-sanitized.
		 *
		 * @since 7.0.0
		 * @param array<mixed> $settings Raw settings.
		 * @return array<mixed>
		 */
		private function loginpress_sanitize_settings_payload( $settings ) {
			if ( ! is_array( $settings ) ) {
				return array();
			}

			$clean = array();
			foreach ( $settings as $key => $value ) {
				if ( is_string( $key ) ) {
					$safe_key = sanitize_key( $key );
				} elseif ( is_int( $key ) ) {
					$safe_key = $key;
				} else {
					continue;
				}

				if ( '' === $safe_key && 0 !== $safe_key ) {
					continue;
				}

				$clean[ $safe_key ] = $this->loginpress_sanitize_setting_value( $value );
			}

			return $clean;
		}

		/**
		 * Sanitize a single settings value.
		 *
		 * @since 7.0.0
		 * @param mixed $value Raw value.
		 * @return mixed
		 */
		private function loginpress_sanitize_setting_value( $value ) {
			if ( is_array( $value ) ) {
				return $this->loginpress_sanitize_settings_payload( $value );
			}

			if ( is_bool( $value ) || is_int( $value ) || is_float( $value ) ) {
				return $value;
			}

			if ( is_string( $value ) ) {
				return sanitize_text_field( $value );
			}

			return '';
		}

		/**
		 * Normalize restrict_domains_textarea string into @-prefixed domain array.
		 *
		 * @since 7.0.0
		 * @param string             $domains_string  Newline-separated domains.
		 * @param array<int, string> $invalid_domains Optional. Receives the entries that were dropped as invalid.
		 * @return array<int, string>
		 */
		private function loginpress_normalize_restrict_domains_textarea( $domains_string, &$invalid_domains = array() ) {
			$domains_array = array();
			$domains       = explode( "\n", $domains_string );

			foreach ( $domains as $domain ) {
				$domain = trim( $domain );
				if ( empty( $domain ) ) {
					continue;
				}

				// Ensure domain starts with @ (compatible with PHP < 8).
				if ( function_exists( 'str_starts_with' ) ) {
					if ( ! str_starts_with( $domain, '@' ) ) {
						$domain = '@' . $domain;
					}
				} elseif ( substr( $domain, 0, 1 ) !== '@' ) {
					$domain = '@' . $domain;
				}

				// Keep only entries the registration check can use (IDN accepted).
				if ( class_exists( 'LoginPress_Domains' ) && ! LoginPress_Domains::loginpress_is_valid_domain( $domain ) ) {
					$invalid_domains[] = sanitize_text_field( $domain );
					continue;
				}

				$domains_array[] = sanitize_text_field( $domain );
			}

			return $domains_array;
		}

		/**
		 * Normalize exclude_force_login_ids to post IDs plus optional homepage token.
		 *
		 * @since 7.0.0
		 * @param mixed $raw Array, string, or numeric ID input.
		 * @return array<int, int|string>
		 */
		private function loginpress_normalize_exclude_force_login_ids( $raw ) {
			$homepage_id = function_exists( 'loginpress_force_login_exclude_homepage_id' )
				? loginpress_force_login_exclude_homepage_id()
				: 'homepage';

			$normalized = array();
			$items      = is_array( $raw ) ? $raw : array( $raw );

			if ( is_string( $raw ) && ! is_array( $raw ) ) {
				$items = preg_split( '/[\s,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY );
			}

			foreach ( $items as $item ) {
				if ( is_string( $item ) && sanitize_key( $item ) === $homepage_id ) {
					$normalized[] = $homepage_id;
					continue;
				}

				$id = absint( $item );
				if ( $id > 0 ) {
					$normalized[] = $id;
				}
			}

			return array_values( array_unique( $normalized, SORT_REGULAR ) );
		}

		/**
		 * Merge legacy homepage checkbox into multiselect values for the settings UI.
		 *
		 * @since 7.0.0
		 * @param mixed                $raw_ids  Stored exclusion IDs.
		 * @param array<string, mixed> $settings Full settings option.
		 * @return array<int, int|string>
		 */
		private function loginpress_prepare_exclude_force_login_ids_for_ui( $raw_ids, $settings ) {
			$ids = $this->loginpress_normalize_exclude_force_login_ids( $raw_ids );

			if ( isset( $settings['exclude_force_login_homepage'] ) && 'on' === $settings['exclude_force_login_homepage'] ) {
				$homepage_id = function_exists( 'loginpress_force_login_exclude_homepage_id' )
					? loginpress_force_login_exclude_homepage_id()
					: 'homepage';
				if ( ! in_array( $homepage_id, $ids, true ) ) {
					$ids[] = $homepage_id;
				}
			}

			return $ids;
		}

		/**
		 * Build cached exclude_force_login_urls from post IDs and homepage token.
		 *
		 * @since 7.0.0
		 * @param array<int, int|string> $ids Post IDs and optional homepage token.
		 * @return array<int, string>
		 */
		private function loginpress_build_exclude_force_login_urls( $ids ) {
			$urls     = array();
			$post_ids = array();
			$homepage = function_exists( 'loginpress_force_login_exclude_homepage_id' )
				? loginpress_force_login_exclude_homepage_id()
				: 'homepage';

			foreach ( (array) $ids as $item ) {
				if ( is_string( $item ) && sanitize_key( $item ) === $homepage ) {
					$urls = array_merge( $urls, $this->loginpress_get_force_login_homepage_exclude_urls() );
					continue;
				}

				$post_id = absint( $item );
				if ( $post_id > 0 ) {
					$post_ids[] = $post_id;
				}
			}

			if ( ! empty( $post_ids ) ) {
				$posts = get_posts(
					array(
						'post__in'       => $post_ids,
						'posts_per_page' => -1,
						'post_type'      => 'any',
						'post_status'    => 'publish',
						'fields'         => 'ids',
						'no_found_rows'  => true,
					)
				);
				foreach ( $posts as $post_id ) {
					$urls[] = rtrim( get_permalink( $post_id ), '/' );
				}
			}

			return array_values( array_unique( array_filter( $urls ) ) );
		}

		/**
		 * Homepage URLs to exclude from force login (root and index.php variants).
		 *
		 * @since 7.0.0
		 * @return array<int, string>
		 */
		private function loginpress_get_force_login_homepage_exclude_urls() {
			$urls = array();

			$home = rtrim( home_url( '/' ), '/' );
			if ( is_string( $home ) && '' !== $home ) {
				$urls[] = $home;
			}

			$index_php = rtrim( home_url( '/index.php' ), '/' );
			if ( is_string( $index_php ) && '' !== $index_php && ! in_array( $index_php, $urls, true ) ) {
				$urls[] = $index_php;
			}

			return $urls;
		}

		/**
		 * Handle reset_settings when set to 'on'.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed> $settings Settings array.
		 * @return array<string, mixed>
		 */
		private function loginpress_handle_reset_settings( $settings ) {
			if ( ! isset( $settings['reset_settings'] ) || 'on' !== $settings['reset_settings'] ) {
				return $settings;
			}

			$loginpress_last_reset = array( 'last_reset_on' => gmdate( 'Y-m-d' ) );
			update_option( 'loginpress_customization', $loginpress_last_reset );
			update_option( 'customize_presets_settings', 'minimalist' );
			$settings['reset_settings'] = 'off';
			add_action( 'admin_notices', array( $this, 'settings_reset_message' ) );

			return $settings;
		}

		/**
		 * Clamp session_expiration to the allowed maximum.
		 *
		 * @since 7.0.0
		 * @param mixed $session_expiration Raw session expiration value.
		 * @return int
		 */
		private function loginpress_clamp_session_expiration( $session_expiration ) {
			$session_expiration = absint( $session_expiration );
			$session_max        = loginpress_session_expiration_max();

			if ( $session_expiration > $session_max ) {
				$session_expiration = $session_max;
			}

			return $session_expiration;
		}

		/**
		 * Check user permissions
		 *
		 * @since  6.0.0
		 * @version 7.0.0
		 * @return bool
		 */
		public function loginpress_rest_can_manage_options() {
			return loginpress_can_manage_options();
		}

		/**
		 * Get error logs: one page of entries plus totals, the features that have
		 * entries and the retention period.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response
		 * @since 7.0.0
		 */
		public function loginpress_get_error_logs( WP_REST_Request $request ) {
			$page     = $request->get_param( 'page' );
			$per_page = $request->get_param( 'per_page' );
			$page     = is_numeric( $page ) && (int) $page >= 1 ? (int) $page : 1;
			$per_page = is_numeric( $per_page ) && (int) $per_page >= 1 ? min( (int) $per_page, 200 ) : 100;
			$level    = (string) $request->get_param( 'level' );

			$result = loginpress_query_error_logs(
				array(
					'feature' => (string) $request->get_param( 'feature' ),
					'level'   => in_array( $level, loginpress_get_error_log_levels(), true ) ? $level : '',
					'search'  => mb_substr( (string) $request->get_param( 'search' ), 0, 200 ),
					'limit'   => $per_page,
					'offset'  => ( $page - 1 ) * $per_page,
				)
			);

			return new WP_REST_Response(
				array(
					'success'          => true,
					'data'             => $result['logs'],
					'total'            => $result['total'],
					'overall_total'    => $result['overall_total'],
					'page'             => $page,
					'per_page'         => $per_page,
					'pages'            => max( 1, (int) ceil( $result['total'] / $per_page ) ),
					'features'         => $result['features'],
					'retention_period' => loginpress_get_error_log_retention_period(),
				),
				200
			);
		}

		/**
		 * Delete error logs: one feature's when `feature` is given, otherwise all.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response
		 * @since 7.0.0
		 */
		public function loginpress_delete_all_error_logs( WP_REST_Request $request ) {
			$feature = (string) $request->get_param( 'feature' );

			if ( ! loginpress_delete_all_error_logs( $feature ) ) {
				return new WP_REST_Response(
					array(
						'success' => false,
						'message' => __( 'Failed to delete error logs', 'loginpress' ),
					),
					500
				);
			}

			return new WP_REST_Response(
				array(
					'success' => true,
					'feature' => $feature,
					'message' => '' === $feature ? __( 'All logs deleted successfully', 'loginpress' ) : __( 'Logs deleted successfully', 'loginpress' ),
				),
				200
			);
		}

		/**
		 * Save a JavaScript error reported by the LoginPress admin screens.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response
		 * @since 7.0.0
		 */
		public function loginpress_save_js_error( WP_REST_Request $request ) {
			$message = (string) $request->get_param( 'message' );
			$feature = (string) $request->get_param( 'feature' );

			if ( '' === trim( $message ) ) {
				return new WP_REST_Response(
					array(
						'success' => false,
						'message' => __( 'Error message is required', 'loginpress' ),
					),
					400
				);
			}

			$log_ref = loginpress_log_error(
				'' === $feature ? 'admin-js' : $feature,
				$message,
				array( 'code' => 'js_error' )
			);

			return new WP_REST_Response(
				array(
					'success' => true,
					'log_ref' => $log_ref,
				),
				200
			);
		}

		/**
		 * Save the error log retention period without running the full settings save.
		 *
		 * @param WP_REST_Request $request Request object.
		 * @return WP_REST_Response|WP_Error
		 * @since 7.0.0
		 */
		public function loginpress_save_error_log_retention( WP_REST_Request $request ) {
			$settings = get_option( 'loginpress_setting', array() );
			$settings = is_array( $settings ) ? $settings : array();
			$period   = loginpress_sanitize_error_log_retention_period( $request->get_param( 'period' ) );

			$settings['error_log_retention_period'] = $period;

			$saved = $this->loginpress_save_settings_option( $settings );
			if ( is_wp_error( $saved ) ) {
				return $saved;
			}

			return new WP_REST_Response(
				array(
					'success' => true,
					'period'  => $period,
				),
				200
			);
		}

		/**
		 * Add a link to the settings page to the plugins list.
		 *
		 * @since  1.0.11
		 * @version 3.0.8
		 * @param array<string> $links Array of existing action links.
		 * @param string        $file  Plugin file path.
		 * @return array<string> Modified action links array.
		 */
		public function loginpress_action_links( $links, $file ) {

			static $this_plugin;

			if ( empty( $this_plugin ) ) {
				$this_plugin = 'loginpress/loginpress.php';
			}

			if ( $file === $this_plugin ) {
				// Build the initial settings and customize links.
				$settings_link = sprintf(
					// translators: Build links.
					esc_html__( '%1$s Settings %2$s | %3$s Customize %4$s', 'loginpress' ),
					'<a href="' . admin_url( 'admin.php?page=loginpress-settings' ) . '">',
					'</a>',
					'<a href="' . admin_url( 'admin.php?page=loginpress' ) . '">',
					'</a>'
				);

				// Add the settings link to the array.
				array_unshift( $links, $settings_link );

				$welcome_link = sprintf(
					'<a href="%1$s">%2$s</a>',
					esc_url( admin_url( 'admin.php?page=loginpress-welcome' ) ),
					esc_html__( 'Welcome Screen', 'loginpress' )
				);
				$links[]      = $welcome_link;

				// Add Pro upgrade link if not already present.
				if ( ! has_action( 'loginpress_pro_add_template' ) ) {
					$pro_link = sprintf(
						// translators: Pro upgrade link.
						esc_html__( '%1$s %3$s Upgrade Pro %4$s %2$s', 'loginpress' ),
						'<a href="https://loginpress.pro/lite/?utm_source=loginpress-lite&utm_medium=plugins&utm_campaign=pro-upgrade&utm_content=Upgrade+Pro" target="_blank" rel="noopener noreferrer" style="color:#3db634;font-weight:600;">',
						'</a>',
						'<span class="loginpress-dashboard-pro-link">',
						'</span>'
					);
					array_push( $links, $pro_link );
				}
			}

			return $links;
		}

		/**
		 * Session Expiration.
		 *
		 * Kept for backward compatibility; the `auth_cookie_expiration` filter uses
		 * LoginPress::_change_auth_cookie_expiration().
		 *
		 * @since 1.0.18
		 * @version 7.0.0
		 * @deprecated 7.0.0 Use LoginPress::_change_auth_cookie_expiration().
		 * @param int  $expiration Default expiration time in seconds.
		 * @param int  $user_id    The user ID.
		 * @param bool $remember   Whether to remember the user.
		 * @return int Modified expiration time in seconds.
		 */
		public function change_auth_cookie_expiration( $expiration, $user_id, $remember ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Parameters kept for backward compatibility.
			return $this->_change_auth_cookie_expiration( $expiration, $user_id );
		}
	}
}
