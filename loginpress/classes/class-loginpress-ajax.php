<?php
/**
 * LoginPress AJAX Handler
 *
 * This file handles all AJAX requests for the LoginPress plugin.
 * It manages addon activation, deactivation, import/export, and other plugin operations.
 *
 * @package LoginPress
 * @since 1.0.19
 * @version 7.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	// Exit if accessed directly.
	exit;
}

require_once LOGINPRESS_DIR_PATH . 'classes/traits/loginpress-import-export-trait.php';

if ( ! class_exists( 'LoginPress_AJAX' ) ) :

	/**
	 * LoginPress AJAX Class
	 *
	 * Handles all AJAX requests for the LoginPress plugin.
	 * This includes import/export, addon activation, and various admin operations.
	 *
	 * @since 1.0.19
	 * @version 7.0.0
	 */
	class LoginPress_AJAX {

		use LoginPress_Import_Export_Trait;

		/**
		 * Database table name for login limit details.
		 *
		 * @var string
		 */
		private $table_name;

		/**
		 * Class constructor.
		 *
		 * @since 1.0.19
		 * @return void
		 */
		public function __construct() {
			global $wpdb;
			$this->table_name = $wpdb->prefix . 'loginpress_limit_login_details';
			$this->init();
		}

		/**
		 * Initialize AJAX calls.
		 *
		 * Sets up all AJAX action hooks for the plugin.
		 *
		 * @since 1.0.19
		 * @return void
		 */
		public function init() {
			$ajax_calls = array(
				'export'            => false,
				'import'            => false,
				'help'              => false,
				'deactivate'        => false,
				'presets'           => false,
				'video_url'         => false,
				'youtube_video_url' => false,
				'activate_addon'    => false,
				'deactivate_addon'  => false,
			);

			foreach ( $ajax_calls as $ajax_call => $no_priv ) {
				if ( $no_priv ) {
					add_action( 'wp_ajax_nopriv_loginpress_' . $ajax_call, array( $this, $ajax_call ) );
				} else {
					add_action( 'wp_ajax_loginpress_' . $ajax_call, array( $this, $ajax_call ) );
				}
			}
		}

		/**
		 * Activate Plugins.
		 *
		 * @since 1.2.2
		 * @version 7.0.0
		 * @return void
		 */
		public function activate_addon() {
			if ( ! isset( $_POST['slug'] ) ) {
				wp_die( esc_html__( 'Invalid request.', 'loginpress' ) );
			}
			$plugin_slug = sanitize_text_field( wp_unslash( $_POST['slug'] ) );

			check_ajax_referer( 'install-plugin_' . $plugin_slug, '_wpnonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'No cheating, huh!', 'loginpress' ) );
			}

			$activated = $this->loginpress_is_pro_addons_runtime()
				? $this->loginpress_activate_pro_addon( $plugin_slug )
				: $this->loginpress_activate_free_addon( $plugin_slug );

			if ( $activated ) {
				echo esc_attr( wp_create_nonce( 'uninstall_' . $plugin_slug ) );
			}

			wp_die();
		}

		/**
		 * Whether LoginPress Pro addons runtime (3.0.0+) is available.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		private function loginpress_is_pro_addons_runtime() {
			return defined( 'LOGINPRESS_PRO_VERSION' )
				&& version_compare( LOGINPRESS_PRO_VERSION, '3.0.0', '>=' );
		}

		/**
		 * Resolve free-plugin path for activate/deactivate (login-logout-menu special case).
		 *
		 * @since 7.0.0
		 *
		 * @param string $plugin_slug Addon slug.
		 * @return string
		 */
		private function loginpress_free_addon_plugin_file( $plugin_slug ) {
			if ( 'login-logout-menu' === $plugin_slug ) {
				return $plugin_slug . '/' . $plugin_slug . '.php';
			}

			return $plugin_slug;
		}

		/**
		 * Die with the standard erroneous AJAX response.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		private function loginpress_die_erroneous() {
			echo 'erroneous';
			wp_die();
		}

		/**
		 * Activate a Pro-managed addon and mark it active in options.
		 *
		 * @since 7.0.0
		 * @param string $plugin_slug Addon slug.
		 * @return bool True when activation succeeded.
		 */
		private function loginpress_activate_pro_addon( $plugin_slug ) {
			$addons = get_option( 'loginpress_pro_addons' );

			if ( ! $addons || ! is_array( $addons ) ) {
				$this->loginpress_die_erroneous();
			}

			$addons = $this->loginpress_mark_pro_addon_active( $plugin_slug, $addons );
			if ( false === $addons ) {
				$this->loginpress_die_erroneous();
			}

			return $this->loginpress_persist_pro_addon_activation( $plugin_slug, $addons );
		}

		/**
		 * Find addon by slug, activate free plugin file if needed, mark is_active.
		 *
		 * @since 7.0.0
		 * @param string               $plugin_slug Addon slug.
		 * @param array<string, mixed> $addons      loginpress_pro_addons option.
		 * @return array<string, mixed>|false Updated addons or false if slug not found.
		 */
		private function loginpress_mark_pro_addon_active( $plugin_slug, array $addons ) {
			foreach ( $addons as $addon ) {
				if ( $plugin_slug !== $addon['slug'] ) {
					continue;
				}

				if ( true === $addon['is_free'] ) {
					activate_plugins( $addon['slug'] . '/' . $addon['slug'] . '.php' );
				}

				$addons[ $plugin_slug ]['is_active'] = true;
				return $addons;
			}

			return false;
		}

		/**
		 * Persist Pro addon activation (login-logout-menu or LoginPress_Pro wrapper).
		 *
		 * @since 7.0.0
		 * @param string               $plugin_slug Addon slug.
		 * @param array<string, mixed> $addons      Updated addons array.
		 * @return bool
		 */
		private function loginpress_persist_pro_addon_activation( $plugin_slug, array $addons ) {
			if ( 'login-logout-menu' === $plugin_slug ) {
				update_option( 'loginpress_pro_addons', $addons );
				return true;
			}

			if ( ! class_exists( 'LoginPress_Pro' ) ) {
				return false;
			}

			if ( ! LoginPress_Pro::addon_wrapper( $plugin_slug ) ) {
				$this->loginpress_die_erroneous();
			}

			update_option( 'loginpress_pro_addons', $addons );
			do_action( 'loginpress_pro_addon_activation', $plugin_slug );
			return true;
		}

		/**
		 * Activate a free (non-Pro-runtime) addon plugin.
		 *
		 * @since 7.0.0
		 * @param string $plugin_slug Addon slug.
		 * @return bool Always true on success path.
		 */
		private function loginpress_activate_free_addon( $plugin_slug ) {
			$free_slug = $this->loginpress_free_addon_plugin_file( $plugin_slug );
			if ( ! is_plugin_active( $free_slug ) ) {
				activate_plugins( $free_slug );
			}

			return true;
		}

		/**
		 * Deactivate Plugins.
		 *
		 * @since 1.2.2
		 * @version 7.0.0
		 * @return void
		 */
		public function deactivate_addon() {
			if ( ! isset( $_POST['slug'] ) ) {
				wp_die( esc_html__( 'Invalid request.', 'loginpress' ) );
			}
			$plugin_slug = sanitize_text_field( wp_unslash( $_POST['slug'] ) );

			check_ajax_referer( 'uninstall_' . $plugin_slug, '_wpnonce' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'No cheating, huh!', 'loginpress' ) );
			}

			if ( $this->loginpress_is_pro_addons_runtime() ) {
				$this->loginpress_deactivate_pro_addon( $plugin_slug );
			} else {
				$this->loginpress_deactivate_free_addon( $plugin_slug );
			}

			echo esc_attr( wp_create_nonce( 'install-plugin_' . $plugin_slug ) );
			wp_die();
		}

		/**
		 * Deactivate a Pro-managed addon and mark it inactive in options.
		 *
		 * @since 7.0.0
		 * @param string $plugin_slug Addon slug.
		 * @return void
		 */
		private function loginpress_deactivate_pro_addon( $plugin_slug ) {
			$addons = get_option( 'loginpress_pro_addons' );

			if ( ! $addons || ! is_array( $addons ) ) {
				return;
			}

			$addons = $this->loginpress_mark_pro_addon_inactive( $plugin_slug, $addons );
			update_option( 'loginpress_pro_addons', $addons );
		}

		/**
		 * Find addon by slug, deactivate free plugin file if needed, mark is_active false.
		 *
		 * @since 7.0.0
		 * @param string               $plugin_slug Addon slug.
		 * @param array<string, mixed> $addons      loginpress_pro_addons option.
		 * @return array<string, mixed> Updated addons array.
		 */
		private function loginpress_mark_pro_addon_inactive( $plugin_slug, array $addons ) {
			foreach ( $addons as $addon ) {
				// Robust code when addon entry is malformed. Since 6.3.0.
				if ( ! is_array( $addon ) || empty( $addon['slug'] ) ) {
					continue;
				}
				if ( $plugin_slug !== $addon['slug'] ) {
					continue;
				}

				if ( true === $addon['is_free'] ) {
					deactivate_plugins( $addon['slug'] . '/' . $addon['slug'] . '.php' );
				}

				$addons[ $plugin_slug ]['is_active'] = false;
				break;
			}

			return $addons;
		}

		/**
		 * Deactivate a free (non-Pro-runtime) addon plugin.
		 *
		 * @since 7.0.0
		 * @param string $plugin_slug Addon slug.
		 * @return void
		 */
		private function loginpress_deactivate_free_addon( $plugin_slug ) {
			deactivate_plugins( $this->loginpress_free_addon_plugin_file( $plugin_slug ) );
		}

		/**
		 * Import LoginPress Settings, update loginPress settings meta.
		 *
		 * @since 1.0.19
		 * @version 7.0.0
		 * @return void
		 */
		public function import() {
			check_ajax_referer( 'loginpress-import-nonce', 'security' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'No cheating, huh!', 'loginpress' ) );
			}

			// Validate file upload.
			if ( ! isset( $_FILES['file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File validation is done by is_uploaded_file().
				loginpress_log_error( 'import-export', __( 'Import failed: the settings file was not uploaded.', 'loginpress' ), array( 'code' => 'import_upload_failed' ) );
				wp_die( esc_html__( 'Invalid file upload.', 'loginpress' ) );
			}

			$import_tmp_name = $_FILES['file']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- File path is validated by is_uploaded_file().
			$loginpress_json = $this->loginpress_decode_import_upload( $import_tmp_name );

			if ( false === $loginpress_json ) {
				loginpress_log_error( 'import-export', __( 'Import failed: the settings file could not be read or is not valid JSON.', 'loginpress' ), array( 'code' => 'import_invalid_json' ) );
				echo esc_html( 'error' );
				wp_die();
			}

			$image_error = $this->loginpress_process_import_payload( $loginpress_json );

			if ( true === $image_error ) {
				loginpress_log_error(
					'import-export',
					__( 'Import: an image could not be downloaded from its remote source.', 'loginpress' ),
					array(
						'code'  => 'import_image_download_failed',
						'level' => 'warning',
					)
				);
				wp_send_json_success(
					array(
						'status'  => 'error',
						'message' => esc_html__( 'Could not download image from remote source.', 'loginpress' ),
					)
				);
			}
			wp_die();
		}

		/**
		 * Decode uploaded import JSON file.
		 *
		 * @since 7.0.0
		 * @param string $import_tmp_name Temporary uploaded file path.
		 * @return array<string, mixed>|false Decoded data or false on failure.
		 */
		private function loginpress_decode_import_upload( $import_tmp_name ) {
			$file_content = file_get_contents( $import_tmp_name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file reading is safe here.
			if ( false === $file_content ) {
				return false;
			}

			$loginpress_json = json_decode( $file_content, true );
			if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $loginpress_json ) ) {
				return false;
			}

			return $loginpress_json;
		}

		/**
		 * Process a full import payload and fire after-import hooks.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed> $loginpress_json Imported data.
		 * @return bool True when a remote image download failed.
		 */
		private function loginpress_process_import_payload( array $loginpress_json ) {
			$image_error        = false;
			$importable_options = array_merge(
				array( 'customize_presets_settings' ),
				$this->get_loginpress_import_export_option_keys()
			);

			foreach ( $loginpress_json as $object_val => $array_val ) {
				if ( $this->loginpress_import_object( $object_val, $array_val, $importable_options ) ) {
					$image_error = true;
				}
			}

			$this->loginpress_maybe_migrate_captcha_settings_from_legacy();

			/**
			 * Fires after LoginPress settings import completes.
			 *
			 * @since 6.2.0
			 *
			 * @param array<string, mixed> $loginpress_json Imported data.
			 */
			do_action( 'loginpress_after_import', $loginpress_json );

			return $image_error;
		}

		/**
		 * Import a single top-level object from the JSON payload.
		 *
		 * @since 7.0.0
		 * @param string             $object_val         Option / object key.
		 * @param mixed              $array_val              Object data.
		 * @param array<int, string> $importable_options Allowed option keys.
		 * @return bool True when a remote image download failed for customization.
		 */
		private function loginpress_import_object( $object_val, $array_val, array $importable_options ) {
			$image_error = false;

			if ( 'loginpress_customization' === $object_val && is_array( $array_val ) ) {
				$image_error = $this->loginpress_import_customization( $array_val );
			}

			if ( 'loginpress_setting' === $object_val && is_array( $array_val ) ) {
				$this->loginpress_import_setting( $array_val );
			}

			$this->loginpress_import_secondary_object( $object_val, $array_val, $importable_options );

			return $image_error;
		}

		/**
		 * Import non-customization / non-setting objects (lists, users, generic options).
		 *
		 * @since 7.0.0
		 * @param string             $object_val             Option / object key.
		 * @param mixed              $array_val              Object data.
		 * @param array<int, string> $importable_options Allowed option keys.
		 * @return void
		 */
		private function loginpress_import_secondary_object( $object_val, $array_val, array $importable_options ) {
			if ( 'loginpress_limit_login_details' === $object_val ) {
				$this->loginpress_import_limit_login_lists( $this->table_name, $array_val );
				return;
			}

			if ( 'loginpress_redirects_users' === $object_val ) {
				$this->loginpress_import_redirect_users( $array_val );
				return;
			}

			if ( 'loginpress_autologin_users' === $object_val ) {
				$this->loginpress_import_autologin_users( $array_val );
				return;
			}

			if ( in_array( $object_val, $importable_options, true ) ) {
				$this->loginpress_import_option( $object_val, $array_val, $importable_options );
			}
		}

		/**
		 * Import loginpress_customization and re-sideload missing images.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed> $array_val Customization settings.
		 * @return bool True when any remote image download failed.
		 */
		private function loginpress_import_customization( array $array_val ) {
			$sanitized = $this->loginpress_sanitize_import_value( $array_val, 'loginpress_customization' );
			if ( ! is_array( $sanitized ) ) {
				$sanitized = array();
			}

			update_option( 'loginpress_customization', $sanitized );

			$image_error  = false;
			$images_check = $this->get_loginpress_customization_image_keys();

			foreach ( $sanitized as $key => $value ) {
				if ( ! in_array( $key, $images_check, true ) ) {
					continue;
				}

				if ( $this->loginpress_import_customization_image( $key, $value ) ) {
					$image_error = true;
				}
			}

			return $image_error;
		}

		/**
		 * Sideload a customization image URL when it is not already in the media library.
		 *
		 * @since 7.0.0
		 * @param string $key   Customization image setting key.
		 * @param mixed  $value Remote or local image URL.
		 * @return bool True when download_url failed.
		 */
		private function loginpress_import_customization_image( $key, $value ) {
			global $wpdb;

			$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(guid) FROM {$wpdb->posts} WHERE guid=%s", $value ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Direct query needed for image validation.

			if ( $count >= 1 || empty( $value ) ) {
				return false;
			}

			$file             = array();
			$file['name']     = basename( $value );
			$file['tmp_name'] = download_url( $value );

			if ( is_wp_error( $file['tmp_name'] ) ) {
				return true;
			}

			$id  = media_handle_sideload( $file, 0 );
			$src = '';
			if ( ! is_wp_error( $id ) ) {
				$src = wp_get_attachment_url( $id );
			}

			$loginpress_options         = get_option( 'loginpress_customization' );
			$loginpress_options[ $key ] = esc_url_raw( $src );
			update_option( 'loginpress_customization', $loginpress_options );

			return false;
		}

		/**
		 * Import loginpress_setting, splitting legacy captcha keys when present.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed> $array_val Setting values from import JSON.
		 * @return void
		 */
		private function loginpress_import_setting( array $array_val ) {
			$loginpress_options = get_option( 'loginpress_setting' );
			$exclude_keys       = $this->get_loginpress_legacy_setting_exclude_keys();
			$legacy_captcha     = array();

			if ( ! empty( $loginpress_options ) && is_array( $loginpress_options ) ) {
				$merged = $this->loginpress_merge_imported_setting_keys(
					$array_val,
					$loginpress_options,
					$exclude_keys,
					$legacy_captcha
				);
				update_option( 'loginpress_setting', $merged['settings'] );
				$legacy_captcha = $merged['legacy_captcha'];
			} else {
				$merged = $this->loginpress_merge_imported_setting_keys(
					$array_val,
					array(),
					$exclude_keys,
					$legacy_captcha
				);
				update_option( 'loginpress_setting', $merged['settings'] );
				$legacy_captcha = $merged['legacy_captcha'];
			}

			if ( ! empty( $legacy_captcha ) ) {
				$this->loginpress_merge_captcha_settings( $legacy_captcha );
			}
		}

		/**
		 * Merge imported setting keys into a target array; legacy captcha keys are separated.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed> $array_val           Imported key/value pairs.
		 * @param array<string, mixed> $target          Existing or empty settings array.
		 * @param string[]             $exclude_keys    Legacy captcha keys.
		 * @param array<string, mixed> $legacy_captcha  Accumulator for captcha keys.
		 * @return array{settings: array<string, mixed>, legacy_captcha: array<string, mixed>}
		 */
		private function loginpress_merge_imported_setting_keys( array $array_val, array $target, array $exclude_keys, array $legacy_captcha ) {
			foreach ( $array_val as $key => $value ) {
				$safe_key = sanitize_key( $key );
				if ( '' === $safe_key ) {
					continue;
				}
				if ( in_array( $safe_key, $exclude_keys, true ) ) {
					$legacy_captcha[ $safe_key ] = $this->loginpress_sanitize_import_value(
						$value,
						'loginpress_captcha_settings'
					);
					continue;
				}

				$target[ $safe_key ] = $this->loginpress_sanitize_import_value( $value );
			}

			return array(
				'settings'       => $target,
				'legacy_captcha' => $legacy_captcha,
			);
		}

		/**
		 * Export LoginPress Settings.
		 *
		 * @since 1.0.19
		 * @version 7.0.0
		 * @return void
		 */
		public function export() {
			check_ajax_referer( 'loginpress-export-nonce', 'security' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'No cheating, huh!', 'loginpress' ) );
			}

			$loginpress_db            = array();
			$loginpress_setting_out   = array();
			$loginpress_customization = get_option( 'loginpress_customization' );
			$loginpress_setting       = get_option( 'loginpress_setting' );
			$loginpress_preset        = get_option( 'customize_presets_settings', false );
			$exclude_keys             = $this->get_loginpress_legacy_setting_exclude_keys();

			if ( $loginpress_customization ) {
				$loginpress_db['loginpress_customization'] = $loginpress_customization;
			}

			if ( $loginpress_setting ) {
				foreach ( $loginpress_setting as $key => $value ) {
					if ( ! in_array( $key, $exclude_keys, true ) ) {
						$loginpress_setting_out[ $key ] = $value;
					}
				}
				$loginpress_db['loginpress_setting'] = $loginpress_setting_out;
			}

			if ( false !== $loginpress_preset ) {
				$loginpress_db['customize_presets_settings'] = $loginpress_preset;
			}

			$this->loginpress_append_export_options( $loginpress_db );

			$loginpress_limit_login_details = $this->loginpress_export_limit_login_lists( $this->table_name );
			if ( ! empty( $loginpress_limit_login_details ) ) {
				$loginpress_db['loginpress_limit_login_details'] = $loginpress_limit_login_details;
			}

			/**
			 * Filter LoginPress export payload before encoding.
			 *
			 * @since 6.2.0
			 *
			 * @param array<string, mixed> $loginpress_db Export data.
			 */
			$loginpress_db = apply_filters( 'loginpress_export_data', $loginpress_db );

			$loginpress_db = wp_json_encode( $loginpress_db );
			if ( false === $loginpress_db ) {
				loginpress_log_error( 'import-export', __( 'Export failed: the settings could not be encoded as JSON.', 'loginpress' ), array( 'code' => 'export_encode_failed' ) );
			}

			// Send the JSON untouched: running it through an HTML filter turned "&", "<", ">"
			// in custom CSS/JS into entities and could make the file invalid JSON.
			// text/plain keeps jQuery from parsing it and browsers from rendering it as HTML.
			if ( ! headers_sent() ) {
				header( 'Content-Type: text/plain; charset=' . get_option( 'blog_charset' ) );
				header( 'X-Content-Type-Options: nosniff' );
			}
			echo (string) $loginpress_db; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download for an administrator, served as text/plain.

			wp_die();
		}

		/**
		 * Download the log file from Help page.
		 *
		 * @since 1.0.19
		 * @version 3.0.0
		 * @return void
		 */
		public function help() {
			check_ajax_referer( 'loginpress-log-nonce', 'security' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'No cheating, huh!', 'loginpress' ) );
			}

			require_once (defined( 'LOGINPRESS_DIR_PATH' ) ? LOGINPRESS_DIR_PATH : '') . 'classes/class-loginpress-log-info.php'; //phpcs:ignore

			echo LoginPress_Log_Info::get_sysinfo(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output is pre-formatted system info.

			wp_die();
		}

		/**
		 * Get response from user on plugin deactivation.
		 *
		 * @since 1.0.15
		 * @version 7.0.0
		 * @return void
		 */
		public function deactivate() {
			check_ajax_referer( 'loginpress-deactivate-nonce', 'security' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'No cheating, huh!', 'loginpress' ) );
			}

			$email         = get_option( 'admin_email' );
			$reason_code   = isset( $_POST['reason'] ) ? sanitize_text_field( wp_unslash( $_POST['reason'] ) ) : '';
			$reason_detail = isset( $_POST['reason_detail'] ) ? sanitize_text_field( wp_unslash( $_POST['reason_detail'] ) ) : '';
			$reason        = '';

			if ( '1' === $reason_code ) {
				$reason = 'I only needed the plugin for a short period';
			} elseif ( '2' === $reason_code ) {
				$reason = 'I found a better plugin';
			} elseif ( '3' === $reason_code ) {
				$reason = 'The plugin broke my site';
			} elseif ( '4' === $reason_code ) {
				$reason = 'The plugin suddenly stopped working';
			} elseif ( '5' === $reason_code ) {
				$reason = 'I no longer need the plugin';
			} elseif ( '6' === $reason_code ) {
				$reason = 'It\'s a temporary deactivation. I\'m just debugging an issue.';
			} elseif ( '7' === $reason_code ) {
				$reason = 'Other';
			}
			$fields = array(
				'email'             => sanitize_email( $email ),
				'website'           => esc_url( get_site_url() ),
				'action'            => 'Deactivate',
				'reason'            => $reason,
				'reason_detail'     => $reason_detail,
				'blog_language'     => sanitize_text_field( get_bloginfo( 'language' ) ),
				'wordpress_version' => sanitize_text_field( get_bloginfo( 'version' ) ),
				'php_version'       => sanitize_text_field( PHP_VERSION ),
				'plugin_version'    => sanitize_text_field( defined( 'LOGINPRESS_VERSION' ) ? LOGINPRESS_VERSION : '' ),
				'plugin_name'       => 'LoginPress Free',
			);

			$response = wp_remote_post(
				( defined( 'LOGINPRESS_FEEDBACK_SERVER' ) ? LOGINPRESS_FEEDBACK_SERVER : '' ),
				array(
					'method'      => 'POST',
					'httpversion' => '1.0',
					'blocking'    => false,
					'headers'     => array(),
					'body'        => $fields,
				)
			);

			wp_die();
		}

		/**
		 * Handle presets.
		 *
		 * @since 1.1.22
		 * @return void
		 */
		public static function presets() {
			check_ajax_referer( 'loginpress-preset-nonce', 'security' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'No cheating, huh!', 'loginpress' ) );
			}

			$selected_preset = loginpress_get_customize_preset();

			if ( 'default1' === $selected_preset ) {
				require_once (defined( 'LOGINPRESS_ROOT_PATH' ) ? LOGINPRESS_ROOT_PATH : '') . 'classes/customizer/css/themes/default-1.php'; //phpcs:ignore
				if ( function_exists( 'first_presets' ) ) {
					echo wp_kses_post( first_presets() );
				}
			} elseif ( 'minimalist' === $selected_preset ) {
				require_once (defined( 'LOGINPRESS_ROOT_PATH' ) ? LOGINPRESS_ROOT_PATH : '') . 'classes/customizer/css/themes/free-minimalist.php'; //phpcs:ignore
				if ( function_exists( 'free_minimalist_presets' ) ) {
					echo wp_kses_post( free_minimalist_presets() );
				}
			} else {
				do_action( 'loginpress_add_pro_theme', $selected_preset );
			}
			wp_die();
		}

		/**
		 * Get video attachment URL.
		 *
		 * @since 1.1.22
		 * @version 3.0.0
		 * @return void
		 */
		public static function video_url() {
			check_ajax_referer( 'loginpress-attachment-nonce', 'security' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'No cheating, huh!', 'loginpress' ) );
			}

			$attachment_id  = isset( $_POST['src'] ) ? absint( $_POST['src'] ) : 0;
			$attachment_url = wp_get_attachment_url( $attachment_id );
			if ( false !== $attachment_url ) {
				echo esc_url( $attachment_url );
			}

			wp_die();
		}

		/**
		 * YouTube Video URL.
		 *
		 * @since 1.1.22
		 * @version 7.0.0
		 * @return void
		 */
		public static function youtube_video_url() {
			check_ajax_referer( 'loginpress-attachment-nonce', 'security' );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'No cheating, huh!', 'loginpress' ) );
			}
			$video_id = isset( $_POST['src'] ) ? sanitize_text_field( wp_unslash( $_POST['src'] ) ) : '';
			// YouTube IDs are exactly 11 URL-safe characters; reject anything else before the request.
			if ( 1 !== preg_match( '/^[A-Za-z0-9_-]{11}$/', $video_id ) ) {
				echo esc_html( '0' );
				wp_die();
			}
			$url      = 'https://img.youtube.com/vi/' . $video_id . '/maxresdefault.jpg';
			$response = wp_safe_remote_get( $url, array( 'timeout' => 10 ) );
			if ( 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
				echo esc_html( $video_id );
			} else {
				echo esc_html( '0' );
			}
			wp_die();
		}
	}

endif;
$loginpress_ajax = new LoginPress_AJAX();
