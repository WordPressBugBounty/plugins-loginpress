<?php
/**
 * LoginPress Addons Meta Class.
 *
 * Meta class about Add-Ons.
 *
 * @package LoginPress
 * @since 3.0.5
 * @version 6.3.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'LoginPress_Addons_Meta' ) ) :

	/**
	 * LoginPress Addons Meta Class.
	 *
	 * Handles metadata for LoginPress addons.
	 *
	 * @package LoginPress
	 * @since 3.0.5
	 */
	class LoginPress_Addons_Meta {

		/**
		 * Class constructor.
		 *
		 * @since 1.0.19
		 * @return void
		 */
		public function __construct() {
			// Run on init (after textdomain) so __() is safe; Pro constants exist by then.
			add_action( 'init', array( $this, 'addons_options_array' ), 20 );
			add_filter( 'loginpress_excluded_addons', array( $this, 'loginpress_exclude_unavailable_pro_addons' ) );
		}

		/**
		 * Whether Register Fields exists in the installed Pro package (filesystem; min Pro 6.3.0 expected).
		 *
		 * @since 6.3.1
		 * @version 7.0.0
		 * @return bool
		 */
		public static function loginpress_register_fields_available() {
			if ( ! defined( 'LOGINPRESS_PRO_ROOT_PATH' ) ) {
				return false;
			}

			// Cache the filesystem check for the request; it runs on every init.
			static $available = null;
			if ( null === $available ) {
				$available = is_readable( LOGINPRESS_PRO_ROOT_PATH . '/addons/register-fields/register-fields.php' );
			}

			return $available;
		}

		/**
		 * Whether LoginPress Pro is loaded in this request.
		 *
		 * @since 7.0.0
		 * @return bool
		 */
		private static function loginpress_is_pro_loaded() {
			return defined( 'LOGINPRESS_PRO_ROOT_PATH' );
		}

		/**
		 * Show Register Fields in Lite/Pro UI: hide when Pro is active but the addon is not in the Pro package yet.
		 *
		 * @since 6.3.0
		 * @return bool
		 */
		public static function loginpress_show_register_fields_addon_ui() {
			return ! class_exists( 'LoginPress_Pro' ) || self::loginpress_register_fields_available();
		}

		/**
		 * Exclude Pro-bundled addons that are advertised in Core but missing from the Pro package.
		 *
		 * @since 7.0.0
		 * @param array<int, string> $excluded_slugs Addon slugs to hide.
		 * @return array<int, string>
		 */
		public static function loginpress_exclude_unavailable_pro_addons( $excluded_slugs ) {
			if ( ! is_array( $excluded_slugs ) ) {
				$excluded_slugs = array();
			}

			if ( ! self::loginpress_show_register_fields_addon_ui() ) {
				$excluded_slugs[] = 'register-fields';
			}

			return array_values( array_unique( $excluded_slugs ) );
		}

		/**
		 * The addons options array.
		 *
		 * @since 3.0.5
		 * @version 7.0.0
		 * @return void
		 */
		public static function addons_options_array() {

			// Guard against duplicate runs within the same request (hooked on init).
			static $ran = false;
			if ( $ran ) {
				return;
			}
			$ran = true;

			$register_fields_active = self::loginpress_register_fields_available();
			$addons_array           = self::loginpress_canonical_addons_option( $register_fields_active );

			if ( ! get_option( 'loginpress_pro_addons' ) ) {
				add_option( 'loginpress_pro_addons', $addons_array );
			}

			$stored = get_option( 'loginpress_pro_addons', array() );
			if ( ! is_array( $stored ) ) {
				$stored = array();
			}

			if ( self::loginpress_addons_option_needs_sync( $addons_array, $stored ) ) {
				self::loginpress_sync_addons_option( $addons_array, $stored, $register_fields_active );
			}

			self::loginpress_deactivate_missing_register_fields();
		}

		/**
		 * Canonical loginpress_pro_addons option shape.
		 *
		 * @since 7.0.0
		 * @param bool $register_fields_active Whether Register Fields bootstrap is readable.
		 * @return array<string, array<string, mixed>>
		 */
		private static function loginpress_canonical_addons_option( $register_fields_active ) {
			return array(
				'login-logout-menu'    => array(
					'title'      => __( 'Login Logout Menu', 'loginpress' ),
					'short_desc' => __( 'Login Logout Menu Section', 'loginpress' ),
					'slug'       => 'login-logout-menu',
					'is_free'    => true,
					'is_active'  => false,
				),
				'auto-login'           => array(
					'title'      => __( 'Auto Login', 'loginpress' ),
					'short_desc' => __( 'No More Manual Login', 'loginpress' ),
					'slug'       => 'auto-login',
					'is_free'    => false,
					'is_active'  => false,
				),
				'login-redirects'      => array(
					'title'      => __( 'Login Redirects', 'loginpress' ),
					'short_desc' => __( 'Automatically redirects the login', 'loginpress' ),
					'slug'       => 'login-redirects',
					'is_free'    => false,
					'is_active'  => false,
				),
				'limit-login-attempts' => array(
					'title'      => __( 'Limit Login Attempts', 'loginpress' ),
					'short_desc' => __( 'Limits for login attempts', 'loginpress' ),
					'slug'       => 'limit-login-attempts',
					'is_free'    => false,
					'is_active'  => false,
				),
				'hide-login'           => array(
					'title'      => __( 'Hide Login', 'loginpress' ),
					'short_desc' => __( 'Hide your login page', 'loginpress' ),
					'slug'       => 'hide-login',
					'is_free'    => false,
					'is_active'  => false,
				),
				'social-login'         => array(
					'title'      => __( 'Social Login', 'loginpress' ),
					'short_desc' => __( 'Third Party login access', 'loginpress' ),
					'slug'       => 'social-login',
					'is_free'    => false,
					'is_active'  => false,
				),
				'login-widget'         => array(
					'title'      => __( 'Login Widget', 'loginpress' ),
					'short_desc' => __( 'Creates a login widget', 'loginpress' ),
					'slug'       => 'login-widget',
					'is_free'    => false,
					'is_active'  => false,
				),
				'register-fields'      => array( // added a new addon for registration fields. since 6.3.0.
					'title'      => __( 'Register Fields', 'loginpress' ),
					'short_desc' => __( 'Custom fields for registration', 'loginpress' ),
					'slug'       => 'register-fields',
					'is_free'    => false,
					'is_active'  => $register_fields_active,
				),
			);
		}

		/**
		 * Whether stored addons option is missing keys or has invalid entries.
		 *
		 * @since 7.0.0
		 * @param array<string, mixed> $addons_array Canonical addons.
		 * @param array<string, mixed> $stored       Stored option.
		 * @return bool
		 */
		private static function loginpress_addons_option_needs_sync( array $addons_array, array $stored ) {
			if ( count( $addons_array ) !== count( $stored ) ) {
				return true;
			}

			foreach ( array_keys( $addons_array ) as $canonical_key ) {
				if ( ! array_key_exists( $canonical_key, $stored ) ) {
					return true;
				}
				if ( ! is_array( $stored[ $canonical_key ] ) ) {
					return true;
				}
			}

			return false;
		}

		/**
		 * Merge stored is_active flags into canonical addons and persist.
		 *
		 * @since 7.0.0
		 * @param array<string, array<string, mixed>> $addons_array           Canonical addons.
		 * @param array<string, mixed>                $stored                 Stored option.
		 * @param bool                                $register_fields_active Whether RF is available.
		 * @return void
		 */
		private static function loginpress_sync_addons_option( array $addons_array, array $stored, $register_fields_active ) {
			foreach ( array_keys( $addons_array ) as $key ) {
				if ( isset( $stored[ $key ] ) && is_array( $stored[ $key ] ) && array_key_exists( 'is_active', $stored[ $key ] ) ) {
					$addons_array[ $key ]['is_active'] = $stored[ $key ]['is_active'];
				}
			}

			$rf_in_stored = isset( $stored['register-fields'] ) && is_array( $stored['register-fields'] )
				&& array_key_exists( 'is_active', $stored['register-fields'] );
			$stored_rf_on = $rf_in_stored && ! empty( $stored['register-fields']['is_active'] );

			if ( ! self::loginpress_is_pro_loaded() ) {
				// Pro inactive: keep the value Pro stored; Free must not decide Pro add-on state.
				$addons_array['register-fields']['is_active'] = $stored_rf_on;
			} else {
				// Existing option without the key (upgrade): stay off until the admin enables it.
				$addons_array['register-fields']['is_active'] = $register_fields_active && $stored_rf_on;
			}
			update_option( 'loginpress_pro_addons', $addons_array );
		}

		/**
		 * Clear Register Fields is_active when the Pro package lacks the addon.
		 *
		 * @since 7.0.0
		 * @return void
		 */
		private static function loginpress_deactivate_missing_register_fields() {
			// Pro not updated: option can still say active while the addon file is missing.
			// Only an active Pro package can tell; while Pro is inactive keep the stored value.
			if ( ! self::loginpress_is_pro_loaded() ) {
				return;
			}

			$live = get_option( 'loginpress_pro_addons', array() );
			if ( ! is_array( $live )
				|| empty( $live['register-fields']['is_active'] )
				|| self::loginpress_register_fields_available() ) {
				return;
			}

			$live['register-fields']['is_active'] = false;
			update_option( 'loginpress_pro_addons', $live );
		}

		/**
		 * The addon details.
		 *
		 * @since 3.0.5
		 * @version 7.0.0
		 * @return array<string, array<string, string>>
		 */
		public static function addons_details() {

			return array(
				'login-logout-menu'    => array(
					'title'   => 'Login Logout Menu',
					'excerpt' => __( 'Add login, logout, register, and profile links directly to your selected menus. This add-on makes it easy to manage user navigation and improves accessibility across your site without requiring any custom code or complex configuration.', 'loginpress' ),
				),
				'login-redirects'      => array(
					'title'   => 'Login Redirects',
					'excerpt' => __( 'Redirect users based on their roles after login or logout. This helps guide admins, editors, subscribers, or customers to the most relevant pages. Easily manage rules through a simple interface to create a more personalized user experience.', 'loginpress' ),
				),
				'social-login'         => array(
					'title'   => 'Social Login',
					'excerpt' => __( 'Allow users to log in or register using 15+ popular social platforms like Facebook, Google, and Twitter. This simplifies the registration process, reduces friction, and improves user experience by eliminating the need to create new credentials.', 'loginpress' ),
				),
				'login-widget'         => array(
					'title'   => 'Login Widget',
					'excerpt' => __( 'Add a flexible login widget to your sidebar for quick user access. It supports AJAX login for a seamless experience. You can customize its appearance using HTML/CSS to match your site’s design and branding.', 'loginpress' ),
				),
				'limit-login-attempts' => array(
					'title'   => 'Limit Login Attempts',
					'excerpt' => __( 'Protect your site by limiting the number of login attempts per user. This helps prevent brute-force attacks and unauthorized access. You can configure lockout duration and attempt limits to strengthen your site’s overall security.', 'loginpress' ),
				),
				'auto-login'           => array(
					'title'   => 'Auto Login',
					'excerpt' => __( 'Generate secure, unique login URLs for selected users without requiring passwords. This is ideal for quick access scenarios. You can manage, disable, or revoke access at any time, giving you full control over user authentication and security.', 'loginpress' ),
				),
				'hide-login'           => array(
					'title'   => 'Hide Login',
					'excerpt' => __( 'Customize your login page URL to make it harder for bots and attackers to find. This simple yet effective security feature reduces spam and brute-force attempts. You can also save or receive your custom login URL for easy access.', 'loginpress' ),
				),
				'register-fields'      => array(
					'title'   => 'Register Fields',
					'excerpt' => __( 'Extend your registration forms by adding custom fields as per your needs. Collect additional user information with ease and manage it efficiently. This add-on helps you create more flexible, personalized forms without technical difficulty.', 'loginpress' ),
				),
			);
		}
	}

endif;
